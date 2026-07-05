<?php

namespace Vscoz\UserSuspension;

use Illuminate\Routing\Router;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;
use Vscoz\UserSuspension\Commands\ClearExpiredSuspensionsCommand;
use Vscoz\UserSuspension\Http\Middleware\EnsureUserIsNotSuspended;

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
