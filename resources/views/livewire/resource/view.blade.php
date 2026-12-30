<div wire:key="resource-view-{{ $model->id }}">
    @section('title', __('View :resource', ['resource' => __($model->singularName())]))

    @php
        // A record with nothing beside its values (no related lists, relation cards or rail) takes its form's
        // frame, so view and edit read as one page: breadcrumb, header and values share the form's readable,
        // left-aligned column, tabbed records included (Edit ends where Save ends on the form); tabs and
        // panels look as on the form.
        $formFrame = $recordLayout->hasPanels() ? null : \Aura\Base\RecordLayout\RecordViewSections::formFrame($this->viewFields, $model);
        // A record with a narrow "Properties" panel takes the record template (header facts, main column,
        // Properties rail); view-header and default-main read the same flag.
        $recordTemplate = ! $inModal && $formFrame === null && ! $recordLayout->hasPanels()
            && \Aura\Base\RecordLayout\RecordViewSections::template($this->viewFields, $model);
    @endphp

    <div @class(['max-w-3xl' => $formFrame !== null && ! ($formFrame['rail'] ?? false) && ! $inModal, 'aura-record-template' => $recordTemplate]) data-form-body data-aura-resource="{{ $model->getSlug() }}" data-aura-page="view" @if ($recordTemplate) data-record-template @endif>

    @if(!$inModal)
    <x-aura::breadcrumbs>
        <x-aura::breadcrumbs.li :href="route('aura.dashboard')" title="" icon="dashboard" />
        @if(Route::has('aura.' . $model->getSlug() . '.index'))
            <x-aura::breadcrumbs.li :href="route('aura.' . $model->getSlug() . '.index')" :title="$model->pluralName()" />
        @else
            <x-aura::breadcrumbs.li :title="$model->pluralName()" />
        @endif
        <x-aura::breadcrumbs.li :title="$model->title()" />
    </x-aura::breadcrumbs>
    @endif

    @include($model->viewHeaderView())

    @if ($recordLayout->hasPanels())
        @include('aura::livewire.resource.record-layout.layout')
    @else
        @include('aura::livewire.resource.record-layout.default-main')
    @endif
    </div>

</div>
