<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice;

use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

final class LexwareOfficeServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        $package->name('lexware-office')->hasConfigFile()->hasRoute('webhooks');
    }

    public function packageRegistered(): void
    {
        $this->app->singleton(Client::class);
    }
}
