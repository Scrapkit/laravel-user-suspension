<?php

namespace Scrapkit\UserSuspension;

use Illuminate\Routing\Router;
use Scrapkit\UserSuspension\Commands\ClearExpiredSuspensionsCommand;
use Scrapkit\UserSuspension\Http\Middleware\EnsureUserIsNotSuspended;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

class UserSuspensionServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        $package
            ->name('laravel-user-suspension')
            ->hasConfigFile()
            ->hasMigration('add_suspension_columns_to_users_table')
            ->hasCommand(ClearExpiredSuspensionsCommand::class);
    }

    public function packageBooted(): void
    {
        $this->app->make(Router::class)
            ->aliasMiddleware('not-suspended', EnsureUserIsNotSuspended::class);
    }
}
