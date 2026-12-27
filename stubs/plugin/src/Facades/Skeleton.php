<?php

namespace VendorName\Skeleton\Facades;

use Illuminate\Support\Facades\Facade as SkeletonFacade;

/**
 * @see \VendorName\Skeleton\Skeleton
 */
class Skeleton extends SkeletonFacade
{
    protected static function getFacadeAccessor()
    {
        return \VendorName\Skeleton\Skeleton::class;
    }
}
