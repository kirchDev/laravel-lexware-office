# laravel-lexware-office

The PHP reference client for Lexware Office. Laravel for Go and Laravel for Rust share its wire contract and fixtures.

## Commands

Install with `composer install` and `pnpm install`. The gate is `pnpm check && composer pint && composer larastan && composer test`. Use `pnpm check:fix` and `composer pint:fix` for formatting, and `composer test:fast` for parallel Pest. Keep the TypeScript configs and policy-parity check. Work on branches off `dev` and target `dev` in PRs.

## Architecture

`Client` exposes the resource groups in `src/Resources`. The facade resolves that same singleton. `Support/Transport` owns the Laravel HTTP client, pacing, retries and error mapping. The readonly constructors in `src/Data` describe wire fields. `Support/Json` handles exact decimals. The service provider loads the optional webhook routes and their verifier.

Update [CONVENTIONS.md](CONVENTIONS.md) and the relevant fixture tests whenever the public API changes. The porting contract links to the official endpoint documentation.

## Things that are easy to get wrong

- All workers sharing an API key need a common clock, rate, physical cache namespace and atomic add and increment. Verify the consistency of failover, storage and DynamoDB configurations in the application. Process-local caches coordinate only clients in that process. For mixed-language Redis, match prefixes and use plain integer counters with connection-level serialization and compression disabled.
- Check the original pacing deadline before each cache operation. Retry a missing or rolled-over window using the current second. Keep every window counter expiring after two seconds, even if an increment reaches the store after expiry. Custom and failover stores must preserve expiry on an increment and either leave a missing key absent or give a recreated counter the two-second TTL atomically. Arrange physical cleanup for file and database stores that expire records lazily. Set backend I/O timeouts within the pacing budget because a blocking cache call can outlast the client timeout.
- Preserve JSON object/list distinctions. An empty customer role serializes to `{}`. A decimal serializes to an unquoted number, including trailing zeros.
- A write returns an action result. Supply the revision from the last read on contact and article updates. Retrying an ambiguous write can duplicate a voucher.
- A voucher update without the `files` list would delete its receipts, so the client rejects it. Contact and voucher number searches need HTML-encoded `&`, `<` and `>`, article filters do not.
- The subscription list has a `content` envelope and no pagination. Updating a subscription changes its ID and can fail after deletion.
- Preserve the exact bytes of the key and signed fixtures. Webhook verification preserves whitespace inside strings and the original member order.
- CI workflows call pinned reusable bodies. Keep policy rule spellings in sync across the Claude and Codex files.
