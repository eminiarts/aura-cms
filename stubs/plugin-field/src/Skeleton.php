<?php

namespace VendorName\Skeleton;

use Aura\Base\Fields\Field as SkeletonField;

class Skeleton extends SkeletonField
{
    public $edit = ':vendor_slug-skeleton::fields.skeleton';

    public $view = ':vendor_slug-skeleton::fields.skeleton-view';
}
