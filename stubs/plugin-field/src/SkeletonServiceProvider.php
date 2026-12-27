<?php

namespace VendorName\Skeleton;

use Aura\Base\Aura;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;
use VendorName\Skeleton\Skeleton as PluginField;

class SkeletonServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        $package->name('skeleton')->hasViews(':vendor_slug-skeleton');

        $this->callAfterResolving(Aura::class, function (Aura $aura): void {
            $aura->registerFields([PluginField::class]);
        });
    }
}
