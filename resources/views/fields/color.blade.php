{{--
    Receives $field, $path (the wire:model path) and $value. Looks like the theme colors on the settings page.
    The picker sends its color when it closes, not while dragging through colors.
--}}
<flux:field>
    <flux:label>{{ $field->getLabel() }}</flux:label>

    <div class="flex items-center gap-2">
        <input
            type="color"
            wire:model.live.change="{{ $path }}"
            class="h-10 w-12 shrink-0 cursor-pointer rounded-lg border border-zinc-200 bg-white p-1 dark:border-white/10 dark:bg-white/10"
            aria-label="{{ $field->getLabel() }}"
        >
        <flux:input wire:model.live.debounce.500ms="{{ $path }}" :placeholder="$field->getPlaceholder()" class:input="font-mono" maxlength="7" />
    </div>

    @if ($field->getHelp())
        <flux:description>{{ $field->getHelp() }}</flux:description>
    @endif

    <flux:error :name="$path" />
</flux:field>
