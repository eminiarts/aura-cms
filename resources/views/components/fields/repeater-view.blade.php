@php
    $rows = data_get($this->model->fields, $field['slug']);
    if (($field['get'] ?? null) instanceof \Closure) {
        $rows = $field['get']($this->model, $field, $rows);
    }
@endphp

<x-aura::fields.wrapper :field="$field">
    <div class="divide-y divide-gray-100 dark:divide-gray-700">
        @forelse ($rows ?? [] as $row)
            <dl class="flex flex-wrap gap-x-5 gap-y-2 py-3">
                @foreach ($field['fields'] ?? [] as $child)
                    @continue($child['field'] instanceof \Aura\Base\Fields\Hidden || $child['field'] instanceof \Aura\Base\Fields\Password)
                    @checkCondition($this->model, $child, $form)
                        @php
                            $raw = data_get($row, $child['slug']);
                            $value = $raw === null ? null : $this->model->displayFieldValue($child['slug'], $raw);
                        @endphp
                        <div class="min-w-0" style="flex: {{ max(1, (float) data_get($child, 'style.width', 100)) }} 1 7rem">
                            <dt class="text-xs text-gray-500 dark:text-gray-400">{{ __($child['name']) }}</dt>
                            <dd class="mt-1 break-words">
                                @if (blank($value))
                                    <span class="text-gray-400 dark:text-gray-500">–</span>
                                @elseif (is_array($value))
                                    {{ collect($value)->filter(fn ($item) => is_scalar($item))->implode(', ') }}
                                @else
                                    {!! $value !!}
                                @endif
                            </dd>
                        </div>
                    @endcheckCondition
                @endforeach
            </dl>
        @empty
            <span class="text-gray-400 dark:text-gray-500">–</span>
        @endforelse
    </div>
</x-aura::fields.wrapper>
