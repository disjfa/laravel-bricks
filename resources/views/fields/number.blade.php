{{-- Receives $field, $path (the wire:model path) and $value. A slider sends its value when it is let go, not while dragging. --}}
@if ($field->isSlider())
    <flux:field x-data="{ value: {{ Js::from($value ?? $field->getDefault()) }} }">
        <div class="flex items-center justify-between gap-2">
            <flux:label>{{ $field->getLabel() }}</flux:label>
            <flux:text size="sm" class="tabular-nums" x-text="value + {{ Js::from($field->getSuffix() ?? '') }}">{{ $value }}{{ $field->getSuffix() }}</flux:text>
        </div>

        <input
            type="range"
            wire:model.live.change.number="{{ $path }}"
            x-on:input="value = $event.target.value"
            min="{{ $field->getMin() }}"
            max="{{ $field->getMax() }}"
            class="w-full accent-(--color-accent)"
        >

        @if ($field->getHelp())
            <flux:description>{{ $field->getHelp() }}</flux:description>
        @endif

        <flux:error :name="$path" />
    </flux:field>
@else
    <flux:input
        type="number"
        wire:model.live.debounce.400ms.number="{{ $path }}"
        :label="$field->getLabel()"
        :placeholder="$field->getPlaceholder()"
        :description:trailing="$field->getHelp()"
        :min="$field->getMin()"
        :max="$field->getMax()"
    >
        @if ($field->getSuffix())
            <x-slot name="iconTrailing">
                <flux:text size="sm">{{ $field->getSuffix() }}</flux:text>
            </x-slot>
        @endif
    </flux:input>
@endif
