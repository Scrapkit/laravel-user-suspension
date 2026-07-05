<?php

namespace Vscoz\UserSuspension;

use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;
use Vscoz\UserSuspension\Commands\UserSuspensionCommand;

class UserSuspensionServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        /*
         * This class is a Package Service Provider
         *
         * More info: https://github.com/spatie/laravel-package-tools
         */
        $package
            ->name('laravel-user-suspension')
            ->hasConfigFile()
            ->hasViews()
            ->hasMigration('create_laravel_user_suspension_table')
            ->hasCommand(UserSuspensionCommand::class);
    }
}
