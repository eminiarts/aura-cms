@props(['key' => null])

@if(optional($this->columns)[$key])
    <td {{ $attributes->merge(['class' => 'px-4 aura-table-cell text-sm text-gray-600 dark:text-gray-300']) }}>
        {{ $slot }}
    </td>
@endif
