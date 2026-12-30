{{-- A small, realistic page first, then the parts it is made of. Sample content, nothing here is saved. --}}
@php
    $stats = [
        ['label' => __('Contract value'), 'value' => 'CHF 184,500', 'filled' => 26, 'note' => __('CHF 132,000 active'), 'trend' => '+20%', 'color' => 'rgb(var(--gray-800))', 'dark' => 'dark:!bg-gray-200'],
        ['label' => __('Tasks completed'), 'value' => '48', 'filled' => 30, 'note' => __('48 of 56 done'), 'trend' => '+29%', 'color' => 'rgb(var(--primary-500))', 'dark' => ''],
    ];
    $rows = [
        [__('Website relaunch'), 'Acme AG', __('Active'), 'bg-blue-100 text-blue-700 dark:bg-blue-900/50 dark:text-blue-400', 'CHF 48,000'],
        [__('Intranet on Aura'), 'Bergwerk GmbH', __('On hold'), 'bg-orange-100 text-orange-700 dark:bg-orange-900/50 dark:text-orange-400', 'CHF 36,000'],
        [__('Brand portal'), 'Lumen Studio', __('Done'), 'bg-green-100 text-green-700 dark:bg-green-900/50 dark:text-green-400', 'CHF 24,500'],
    ];
    $shades = \Aura\Base\ThemePalettes::SHADES;
@endphp

<div class="flex flex-col aura-layout-grid">
    <section class="p-4 sm:p-5 aura-canvas aura-radius-panel aura-outline" data-appearance-page>
        <p class="mb-3 font-medium aura-meta">{{ __('Page preview') }}</p>

        <div class="p-4 bg-white sm:p-5 aura-radius-panel aura-outline dark:bg-gray-900">
            <div class="flex flex-wrap gap-3 justify-between items-start mb-5">
                <div>
                    <h2 class="aura-page-title">{{ __('Projects') }}<span class="aura-page-count">12</span></h2>
                    <p class="mt-1 aura-meta">{{ __('Active client work across Q4') }}</p>
                </div>
                <div class="flex gap-2">
                    <x-aura::button.border size="sm">{{ __('Export') }}</x-aura::button.border>
                    <x-aura::button size="sm">
                        <x-slot:icon><x-aura::icon.plus /></x-slot:icon>
                        {{ __('New project') }}
                    </x-aura::button>
                </div>
            </div>

            <div class="grid mb-5 aura-layout-grid sm:grid-cols-2">
                @foreach ($stats as $stat)
                    <div class="aura-card">
                        <p class="text-sm text-gray-600 dark:text-gray-300">{{ $stat['label'] }}</p>
                        <p class="mt-3 aura-stat-value text-gray-900 dark:text-white">{{ $stat['value'] }}</p>
                        <div class="flex justify-between mt-4 h-3" aria-hidden="true">
                            @for ($i = 0; $i < 36; $i++)
                                <span @class(['w-0.5 h-full', $stat['dark'] => $i < $stat['filled'], 'opacity-20' => $i >= $stat['filled']]) style="background-color: {{ $stat['color'] }}"></span>
                            @endfor
                        </div>
                        <p class="mt-1.5 aura-meta">{{ $stat['note'] }}</p>
                        <p class="mt-3 aura-meta"><span class="font-medium text-green-700 dark:text-green-400">{{ $stat['trend'] }}</span> {{ __('vs. prior 30d') }}</p>
                    </div>
                @endforeach
            </div>

            <div class="overflow-hidden mb-5 aura-radius-panel aura-outline">
                <table class="w-full text-sm text-left">
                    <thead class="border-b border-aura-hairline">
                        <tr>
                            <th class="pl-4 w-10 aura-table-heading-cell"><x-aura::input.checkbox hideLabel :label="__('Select all')" /></th>
                            <th class="px-2 aura-table-heading-cell"><span class="aura-table-header">{{ __('Project') }}</span></th>
                            <th class="hidden px-2 sm:table-cell aura-table-heading-cell"><span class="aura-table-header">{{ __('Client') }}</span></th>
                            <th class="px-2 aura-table-heading-cell"><span class="aura-table-header">{{ __('Status') }}</span></th>
                            <th class="pr-4 pl-2 text-right aura-table-heading-cell"><span class="aura-table-header">{{ __('Budget') }}</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-aura-hairline">
                        @foreach ($rows as [$name, $client, $status, $tone, $budget])
                            <tr>
                                <td class="pl-4 aura-table-cell"><x-aura::input.checkbox hideLabel :label="$name" :checked="$loop->first" /></td>
                                <td class="px-2 font-medium text-gray-900 aura-table-cell dark:text-white">{{ $name }}</td>
                                <td class="hidden px-2 text-gray-500 sm:table-cell aura-table-cell dark:text-gray-400">{{ $client }}</td>
                                <td class="px-2 aura-table-cell"><span class="aura-tag aura-tag-status {{ $tone }}"><svg class="aura-tag-dot" viewBox="0 0 6 6" aria-hidden="true"><circle cx="3" cy="3" r="3" /></svg>{{ $status }}</span></td>
                                <td class="pr-4 pl-2 font-medium text-right text-gray-900 aura-table-cell dark:text-gray-100">{{ $budget }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="grid gap-3 items-end p-4 bg-gray-50/60 aura-radius-panel aura-outline sm:grid-cols-3 dark:bg-white/[0.02]">
                <label>
                    <span class="block mb-1.5 aura-control-label">{{ __('Project name') }}</span>
                    <x-aura::input.text value="{{ __('Website relaunch') }}" />
                </label>
                <div>
                    <span class="block mb-1.5 aura-control-label">{{ __('Status') }}</span>
                    <x-aura::input.select name="appearance-sample-status" :options="['active' => __('Active'), 'hold' => __('On hold'), 'done' => __('Done')]" />
                </div>
                <div class="flex gap-2 justify-between items-center" x-data="{ on: true }">
                    <span class="flex gap-2 items-center">
                        <span class="text-sm text-gray-700 dark:text-gray-300">{{ __('Notify client') }}</span>
                        <button type="button" role="switch" class="aura-switch aura-toggle" aria-label="{{ __('Notify client') }}" x-bind:aria-checked="on ? 'true' : 'false'" x-on:click="on = ! on"><span aria-hidden="true"></span></button>
                    </span>
                    <x-aura::button>{{ __('Save') }}</x-aura::button>
                </div>
            </div>
        </div>
    </section>

    <section class="aura-card">
        <h2 class="aura-section-title">{{ __('Colors') }}</h2>
        <p class="mb-4 aura-meta">{{ __('Primary palette, grays and status colors.') }}</p>

        @foreach (['primary' => __('Primary'), 'gray' => __('Gray')] as $kind => $label)
            <p class="mb-2 aura-control-label">{{ $label }}</p>
            <div class="grid grid-cols-6 gap-1.5 mb-5 sm:grid-cols-12">
                @foreach ($shades as $shade)
                    <div class="text-center">
                        <div class="w-full h-8 ring-1 ring-inset ring-black/10 aura-radius-small dark:ring-aura-edge" style="background-color: rgb(var(--{{ $kind }}-{{ $shade }}))"></div>
                        <span class="aura-meta text-2xs">{{ $shade }}</span>
                    </div>
                @endforeach
            </div>
        @endforeach

        <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-4">
            @foreach (['success' => __('Success'), 'warning' => __('Warning'), 'danger' => __('Danger'), 'primary' => __('Primary')] as $color => $label)
                <div class="flex gap-2.5 items-center px-3 py-2 aura-radius-control aura-outline">
                    <span class="rounded-full ring-1 ring-inset size-4 ring-black/10" style="background-color: rgb(var(--aura-color-{{ $color }}))"></span>
                    <span class="text-xs font-medium text-gray-800 dark:text-gray-200">{{ $label }}</span>
                </div>
            @endforeach
        </div>
    </section>

    <section class="aura-card">
        <h2 class="mb-2 aura-section-title">{{ __('Typography') }}</h2>
        <dl class="divide-y divide-aura-hairline">
            @foreach ([
                __('Page title') => '<span class="aura-page-title">'.e(__('Dashboard')).'<span class="aura-page-count">42</span></span>',
                __('Section title') => '<span class="aura-section-title">'.e(__('Projects by status')).'</span>',
                __('Body') => '<span class="aura-body">'.e(__('Aura reads colors, radii, borders and spacing from the theme.')).'</span>',
                __('Meta') => '<span class="aura-meta">'.e(__('Updated 4 minutes ago')).'</span>',
                __('Code') => '<code class="aura-code">php artisan aura:publish</code>',
            ] as $label => $sample)
                <div class="flex flex-col gap-1 py-3 sm:flex-row sm:items-baseline sm:gap-4">
                    <dt class="w-36 shrink-0 aura-meta">{{ $label }}</dt>
                    <dd class="min-w-0">{!! $sample !!}</dd>
                </div>
            @endforeach
        </dl>
    </section>

    <section class="aura-card">
        <h2 class="mb-4 aura-section-title">{{ __('Buttons') }}</h2>
        <div class="flex flex-wrap gap-2 items-center">
            <x-aura::button>{{ __('Primary') }}</x-aura::button>
            <x-aura::button.border>{{ __('Secondary') }}</x-aura::button.border>
            <x-aura::button.light>{{ __('Light') }}</x-aura::button.light>
            <x-aura::button.transparent>{{ __('Transparent') }}</x-aura::button.transparent>
            <x-aura::button.danger-light>{{ __('Danger') }}</x-aura::button.danger-light>
            <x-aura::button :disabled="true">{{ __('Disabled') }}</x-aura::button>
        </div>
        <div class="flex flex-wrap gap-2 items-center mt-4">
            @foreach (['xs', 'sm', 'base', 'lg'] as $size)
                <x-aura::button.border :size="$size">{{ __('Size :size', ['size' => $size]) }}</x-aura::button.border>
            @endforeach
        </div>
    </section>

    <section class="aura-card">
        <h2 class="mb-4 aura-section-title">{{ __('Messages') }}</h2>
        <div class="flex flex-col gap-2">
            <p class="aura-alert aura-alert-success aura-radius-control">{{ __('The project was saved.') }}</p>
            <p class="aura-alert aura-alert-warning aura-radius-control">{{ __('Two invoices are due this week.') }}</p>
            <p class="aura-alert aura-alert-danger aura-radius-control">{{ __('The import stopped at row 14.') }}</p>
        </div>
    </section>
</div>
