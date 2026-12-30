{{-- No wrapper without actions: an empty flex item would still add a gap in the header action row. --}}
@if(count($this->actions))
<div class="flex flex-wrap gap-2">
@if(count($this->actions))
    @if($this->model::$showActionsAsButtons)
        {{-- Render actions as buttons --}}
        @foreach($this->actions as $action => $options)
            <div wire:key="action_{{$action}}">
                @if(optional($options)['confirm'] === true)
                <x-aura::confirms-action
                    wire:then="singleAction('{{ $action }}')"
                    :title="__(optional($options)['confirm-title'])"
                    :content="__(optional($options)['confirm-content'])"
                    :button="__(optional($options)['confirm-button'])"
                    :button_class="optional($options)['confirm-button-class']"
                >
                    <x-aura::button.transparent class="{{ $options['class'] ?? ''}}">
                        {!! $options['icon'] ?? '' !!}
                        @if(optional($options)['icon-view'])
                            @include($options['icon-view'])
                        @endif
                        {{ __($options['label'] ?? '') }}
                    </x-aura::button.transparent>
                </x-aura::confirms-action>
            @elseif(optional($options)['onclick'])
                <x-aura::button.transparent class="{{ $options['class'] ?? ''}}" onclick="{!! $options['onclick'] !!}">
                    {!! $options['icon'] ?? '' !!}
                    @if(optional($options)['icon-view'])
                        @include($options['icon-view'])
                    @endif
                    {{ __($options['label'] ?? '') }}
                </x-aura::button.transparent>
            @else
                <x-aura::button.transparent class="{{ $options['class'] ?? ''}}" wire:click="singleAction('{{ $action }}')">
                    {!! $options['icon'] ?? '' !!}
                    @if(optional($options)['icon-view'])
                        @include($options['icon-view'])
                    @endif
                    {{ __($options['label'] ?? '') }}
                </x-aura::button.transparent>
            @endif
            </div>
        @endforeach
    @else

        <x-aura::dropdown width="w-72">
            <x-slot name="trigger">
                {{-- $iconTriggerOnPhones (the record title row on view and edit): a 36px outline "more" button on
                     every viewport, as the list toolbars' overflow menu, named by its tooltip "Actions". Other
                     callers keep the labelled button. --}}
                @if ($iconTriggerOnPhones ?? false)
                    <x-aura::button.border size="icon" aria-label="{{ __('Actions') }}" aria-haspopup="menu"
                        x-init="tippy($el, { content: {{ \Illuminate\Support\Js::from(__('Actions')) }}, arrow: false, theme: 'aura', placement: 'bottom', offset: [0, 8] })">
                        <x-aura::icon.dots class="size-4" aria-hidden="true" />
                    </x-aura::button.border>
                @else
                <x-aura::button.transparent>
                    <x-aura::icon.dots class="mr-2 w-5 h-5" />
                    {{ __('Actions') }}
                </x-aura::button.transparent>
                @endif
            </x-slot>
            <x-slot name="content">
                <div class="px-0">
                    @foreach($this->actions as $action => $options)

                    @if(optional($options)['confirm'] === true)
                    
                    <div @click="stopPropagation($event)" key="action_{{$action}}">
                        <x-aura::confirms-action
                            wire:then="singleAction('{{ $action }}')"
                            :title="__(optional($options)['confirm-title'])"
                            :content="__(optional($options)['confirm-content'])"
                            :button="__(optional($options)['confirm-button'])"
                            :button_class="optional($options)['confirm-button-class']"
                        >
                            <div class="px-4 py-2 text-sm cursor-pointer hover:bg-gray-50 dark:hover:bg-gray-800">
                                @if(is_array($options))
                                <div class="flex flex-col {{ $options['class'] ?? ''}}">
                                    <div class="flex items-center space-x-2">
                                        <div class="shrink-0">
                                            {!! $options['icon'] ?? '' !!}
                                            @if(optional($options)['icon-view'])
                                            @include($options['icon-view'])
                                            @endif
                                        </div>
                                        <strong class="font-normal">
                                            {{ __($options['label'] ?? '') }}
                                            @if(optional($options)['description'])
                                            <span
                                                class="inline-block text-sm font-normal leading-tight text-gray-500">
                                                {{ __(($options['description'] ?? '')) }}
                                            </span>
                                            @endif
                                        </strong>
                                    </div>

                                </div>
                                @else
                                {{ $options }}
                                @endif
                            </div>
                        </x-aura::confirms-action>
                    </div>
                    @elseif(optional($options)['onclick'])
                        <div
                            class="px-4 py-2 text-sm cursor-pointer hover:bg-gray-50 dark:hover:bg-gray-800"
                        @if( $options['onclick'] )
                            onclick="{!! $options['onclick'] !!}"
                        @endif
                        >
                            @if(is_array($options))
                            <div class="flex flex-col {{ $options['class'] ?? ''}}">
                                <div class="flex items-center space-x-2">
                                    <div class="shrink-0">
                                        {!! $options['icon'] ?? '' !!}
                                        @if(optional($options)['icon-view'])
                                        @include($options['icon-view'])
                                        @endif
                                    </div>
                                    <strong class="font-normal">{{ $options['label'] ?? '' }}
                                        @if(optional($options)['description'])
                                        <span
                                            class="inline-block text-sm font-normal leading-tight text-gray-500">{{ $options['description'] ?? '' }}</span>
                                        @endif
                                    </strong>
                                </div>

                            </div>
                            @else
                            {{ $options }}
                            @endif
                        </div>
                    @else
                    <div wire:click="singleAction('{{ $action }}')" class="px-4 py-2 text-sm cursor-pointer hover:bg-gray-50 dark:hover:bg-gray-800">
                        @if(is_array($options))
                        <div class="flex flex-col {{ $options['class'] ?? ''}}">
                            <div class="flex items-center space-x-2">
                                <div class="shrink-0">
                                    {!! $options['icon'] ?? '' !!}
                                    @if(optional($options)['icon-view'])
                                    @include($options['icon-view'])
                                    @endif
                                </div>
                                <strong class="font-normal">{{ __($options['label'] ?? '') }}
                                    @if(optional($options)['description'])
                                    <span
                                        class="inline-block text-sm font-normal leading-tight text-gray-500">{{ __(($options['description'] ?? '')) }}</span>
                                    @endif
                                </strong>
                            </div>

                        </div>
                        @else
                        {{ $options }}
                        @endif
                    </div>
                    @endif
                    @endforeach
                </div>
            </x-slot>
        </x-aura::dropdown>
    @endif
@endif

</div>
@endif
