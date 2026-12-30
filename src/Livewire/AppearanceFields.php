<?php

namespace Aura\Base\Livewire;

/** The Fields tab of the Appearance page: the style guide's field samples, bound to sample data only. */
class AppearanceFields extends Styleguide
{
    public function render()
    {
        return view('aura::settings.appearance.fields', ['specimens' => $this->fieldSpecimens()]);
    }
}
