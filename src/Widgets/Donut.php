<?php

namespace Aura\Base\Widgets;

use Illuminate\Contracts\View\View;

class Donut extends Pie
{
    public function render(): View
    {
        return view('aura::components.widgets.donut');
    }
}
