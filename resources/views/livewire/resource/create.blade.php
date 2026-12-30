@php
    // Header rule shared with view and edit: the eyebrow names the resource only above a record title.
    // A new record has no title yet, so the H1 says "New deal" (sentence case, acronyms kept) and there is no eyebrow.
    $newRecordTitle = __('New :resource', ['resource' => \Aura\Base\RecordLayout\RecordFormSections::inSentence(__($model->singularName()))]);
    $indexUrl = Route::has('aura.' . $model->getSlug() . '.index') ? route('aura.' . $model->getSlug() . '.index') : null;
    // A form without a right rail (simple or tabbed) is one readable, left-aligned column (max-w-3xl):
    // breadcrumb, header and fields share it, so Cancel and Save end at the form's right edge, as on edit.
    // A simple form also loses its lone panel heading.
    $formSections = \Aura\Base\RecordLayout\RecordFormSections::arrange($this->createFields);
@endphp
<div class="">
    @section('title', $newRecordTitle)

    <div @class(['max-w-3xl' => ! $formSections['rail'] && ! $inModal]) data-form-body data-aura-resource="{{ $model->getSlug() }}" data-aura-page="create">

    @if(!$inModal)
    <x-aura::breadcrumbs>
        <x-aura::breadcrumbs.li :href="route('aura.dashboard')" title="" icon="dashboard" />
        <x-aura::breadcrumbs.li :href="$indexUrl" :title="$model->pluralName()" />
        <x-aura::breadcrumbs.li :title="$newRecordTitle" />
    </x-aura::breadcrumbs>
    @endif

    {{-- Title left, actions right, as on the record header; on phones Cancel and Save sit in the bottom form bar instead. --}}
    <div class="aura-record-block {{ $inModal ? 'mb-8' : 'mb-6 sm:mb-8'}}">
    <div class="aura-record-header">
        <div class="flex-1 min-w-0 sm:min-w-[10rem]">
            <h1 class="break-words aura-page-title line-clamp-2 sm:line-clamp-1">{{ $newRecordTitle }}</h1>
        </div>

        @if(!$inModal)
        <div class="aura-record-header-actions save-resource {{ $showSaveButton ? 'aura-record-header-actions-sm' : '' }}">
            @if($indexUrl)
            <x-aura::button.border :href="$indexUrl">
                {{ __('Cancel') }}
            </x-aura::button.border>
            @endif
            @if($showSaveButton)
            <x-aura::button wire:click="save">
                <div wire:loading wire:target="save">
                    <x-aura::icon.loading />
                </div>
                {{ __('Save') }}
            </x-aura::button>
            @endif
        </div>
        @endif
    </div>
    </div>

    @if($model::usesTitle())
    <div class="mb-4">
        <x-aura::fields.wrapper :field="['slug' => 'title']" wrapperClass="" class="-mx-4">
            <x-aura::input.text wire:model="post.title" error="post.title" placeholder="Title"></x-aura::input.text>
        </x-aura::fields.wrapper>
    </div>
    @endif

    <div class="grid grid-cols-1 gap-6 aura-edit-post-container sm:grid-cols-3">
        {{-- The same field grid as the edit form (main column, 20rem rail, 40px gap). --}}
        @include('aura::livewire.resource.form-fields')

        {{-- <div class="col-span-1">
            <div class="aura-card">
                <x-aura::button size="xl" wire:click="save">Save</x-aura::button>
            </div>
        </div> --}}
    </div>
    </div>

    @if (! $inModal && $showSaveButton)
        @include('aura::livewire.resource.form-bar', ['cancelUrl' => $indexUrl])
    @endif

    @if ($inModal)
        <div class="flex justify-end space-x-2 mt-4">
            <x-aura::dialog.close>
                <x-aura::button.transparent>
                    {{ __('Cancel') }}
                </x-aura::button.transparent>
            </x-aura::dialog.close>
            <x-aura::button wire:click="save" wire:loading.attr="disabled">
                <div wire:loading.delay wire:target="save">
                    <x-aura::icon.loading />
                </div>
                {{ __('Save') }}
            </x-aura::button>
        </div>
    @endif
</div>
