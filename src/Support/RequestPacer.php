<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice\Support;

use Illuminate\Cache\ApcStore;
use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\DatabaseStore;
use Illuminate\Cache\DynamoDbStore;
use Illuminate\Cache\FileStore;
use Illuminate\Cache\MemcachedStore;
use Illuminate\Cache\NullStore;
use Illuminate\Cache\RedisStore;
use Illuminate\Cache\SessionStore;
use Illuminate\Cache\StorageStore;
use Illuminate\Contracts\Cache\Store;
use Illuminate\Redis\Connections\PhpRedisConnection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Sleep;
use InvalidArgumentException;
use KirchDev\LexwareOffice\Exceptions\LexwareOfficeException;
use KirchDev\LexwareOffice\Exceptions\RateLimited;

final class RequestPacer
{
    public function acquire(string $keyPrefix, int $timeout): void
    {
        $rate = Settings::integer('requests_per_second', config('lexware-office.requests_per_second'), 2);
        if ($rate === 0) {
            return;
        }

        $deadline = hrtime(true) + $timeout * 1_000_000_000;
        $cache = Cache::store(Settings::optional(config('lexware-office.cache_store')));
        $store = $cache->getStore();
        if ($store instanceof NullStore) {
            throw new InvalidArgumentException('Pacing requires a stateful cache with shared atomic increment.');
        }

        while (true) {
            $second = now()->getTimestamp();
            $key = $keyPrefix.':'.$second;
            $this->remaining($deadline);
            if (method_exists($store, 'add')) {
                $cache->add($key, 0, 2);
            } elseif ($cache->get($key) === null) {
                // Laravel's fallback add is a read and write. Recheck the deadline between them.
                $this->remaining($deadline);
                $cache->put($key, 0, 2);
            }
            if (now()->getTimestamp() !== $second) {
                continue;
            }

            $count = $this->increment($store, $key, $deadline);
            $remaining = $this->remaining($deadline);
            if ($count === false || $count === 0 || now()->getTimestamp() !== $second) {
                continue;
            }
            if (! is_int($count) || $count < 1) {
                throw new LexwareOfficeException('Unable to increment the pacing counter.');
            }
            if ($count <= $rate) {
                return;
            }

            $boundary = ($second + 1) * 1_000_000;
            $wait = max(0, $boundary + random_int(0, 50_000) - (int) now()->format('Uu'));
            Sleep::usleep(min($wait, $remaining));
            if ($wait >= $remaining) {
                break;
            }
        }

        throw new RateLimited('Timed out waiting for the local rate limit.');
    }

    private function increment(Store $store, string $key, int $deadline): int|bool
    {
        $this->remaining($deadline);
        if ($store instanceof RedisStore) {
            // Redis INCR alone creates an immortal key on a miss. Check expiry and increment atomically.
            $script = <<<'LUA'
                local ttl = redis.call('pttl', KEYS[1])
                if ttl == -2 then return 0 end
                if ttl == -1 then redis.call('expire', KEYS[1], 2) end
                return redis.call('incr', KEYS[1])
                LUA;
            $connection = $store->connection();
            $prefixed = $store->getPrefix().$key;
            $this->remaining($deadline);

            return $connection instanceof PhpRedisConnection
                ? $connection->eval($script, 1, $prefixed)
                : $connection->command('eval', [$script, 1, $prefixed]);
        }
        if ($store instanceof MemcachedStore) {
            // A miss initializes an expiring zero and signals a retry.
            return $store->getMemcached()->increment($store->getPrefix().$key, 1, 0, 2);
        }
        if ($store instanceof ApcStore) {
            return apcu_inc($store->getPrefix().$key, 1, $success, 2);
        }
        if ($store instanceof ArrayStore || $store instanceof FileStore || $store instanceof StorageStore || $store instanceof SessionStore) {
            // These drivers implement increment as read/modify/write and write forever on a miss.
            $current = $store->get($key);
            if ($current === null) {
                return false;
            }
            $count = (int) $current + 1;
            $this->remaining($deadline);

            return $store->put($key, $count, 2) ? $count : false;
        }

        $count = $store->increment($key);
        if ($count === 1 && ! $store instanceof DatabaseStore && ! $store instanceof DynamoDbStore) {
            // Repair a first counter without overwriting increments by another worker.
            $this->remaining($deadline);
            if (! $store->touch($key, 2)) {
                return false;
            }
        }

        return $count;
    }

    private function remaining(int $deadline): int
    {
        $microseconds = intdiv($deadline - hrtime(true), 1000);
        if ($microseconds <= 0) {
            throw new RateLimited('Timed out waiting for the local rate limit.');
        }

        return $microseconds;
    }
}
