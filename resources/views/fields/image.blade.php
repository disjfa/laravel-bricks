{{-- Receives $field, $path, $value, $imageMedia and $mediaUrl. --}}
@php
    $storesMediaId = $field instanceof App\Fields\Image && $field->storesMediaId();
    $previewUrl = $storesMediaId ? App\Support\MediaResolver::url($value) : (is_string($value) ? $value : null);
    $selectedMedia = $storesMediaId && filled($value)
        ? collect($imageMedia)->first(fn (array $item) => is_numeric($value)
            ? $item['id'] === (int) $value
            : (is_string($value) && ($item['url'] ?? null) === $value))
        : null;
    $hasImageConversion = $selectedMedia && $imageConversionField;
@endphp

<flux:field>


    @if ($storesMediaId)
        <div class="flex w-full flex-wrap items-end gap-2 sm:flex-nowrap" data-test="media-control-row" x-data="{ uploading: false }">
            <div class="flex w-full flex-col gap-2" data-test="media-selected-image">
                <flux:label>{{ $field->getLabel() }}</flux:label>
                <div class="flex gap-2 w-full items-center" data-test="media-selected-image-preview">
                    <div class="relative flex size-10 shrink-0 items-center justify-center overflow-hidden rounded-lg border border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-800">
                        @if (filled($previewUrl))
                            <img src="{{ $previewUrl }}" alt="" class="h-full w-full object-cover" x-show="!uploading">
                        @else
                            <flux:icon name="photo" variant="micro" class="text-zinc-400" x-show="!uploading"/>
                        @endif
                        <div x-show="uploading" x-cloak class="px-1 text-center text-[10px] leading-tight text-zinc-500">{{ __('Uploading...') }}</div>
                    </div>

                    <div class="min-w-0 flex-1">
                        @if ($selectedMedia)
                            <flux:text size="sm" class="truncate">{{ $selectedMedia['name'] }}</flux:text>
                        @elseif (filled($previewUrl))
                            <flux:text size="sm" class="truncate text-zinc-500">{{ __('Image selected') }}</flux:text>
                        @elseif (filled($field->getHelp()))
                            <flux:text size="sm" class="truncate text-zinc-500">{{ $field->getHelp() }}</flux:text>
                        @else
                            <flux:text size="sm" class="truncate text-zinc-500">{{ __('No image selected') }}</flux:text>
                        @endif
                    </div>
                </div>
            </div>

            @if ($hasImageConversion)
                <div class="flex-grow gap-2 flex flex-col" data-test="media-size-control">
                    <flux:label>{{ $imageConversionField->getLabel() }}</flux:label>
                    <flux:select wire:model.live="{{ $imageConversionPath }}">
                        @foreach ($selectedMedia['conversions'] as $conversion => $label)
                            <flux:select.option :value="$conversion">{{ $label }}</flux:select.option>
                        @endforeach
                    </flux:select>
                    <flux:error :name="$imageConversionPath"/>
                </div>

            @endif

            <div class="flex shrink-0 items-end justify-end gap-1 self-end" data-test="media-control-actions">
                @include('bricks.editor.media-picker', ['field' => $path, 'storesMediaId' => true])

                <input
                    x-ref="fileInput"
                    type="file"
                    accept="image/jpeg,image/png,image/gif,image/webp,image/avif"
                    class="hidden"
                    x-on:change="
                        const file = $event.target.files[0];
                        if (! file) return;
                        uploading = true;
                        $wire.set('brickImageUploadPath', {{ Js::from($path) }})
                            .then(() => $wire.upload('brickImageUpload', file,
                                () => $wire.call('attachBrickImage').finally(() => { uploading = false; }),
                                () => { uploading = false; },
                                () => {}
                            ))
                            .catch(() => { uploading = false; });
                        $event.target.value = '';
                    "
                >

                <flux:button icon="arrow-up-tray" variant="ghost" x-bind:disabled="uploading" x-on:click="$refs.fileInput.click()" :aria-label="__('Upload image')"/>

                @if (filled($value))
                    <flux:button icon="x-mark" variant="ghost" wire:click="$set({{ Js::from($path) }}, '')" :aria-label="__('Remove image')"/>
                @endif
            </div>
        </div>
    @else
        <div class="flex gap-2">
            <flux:input wire:model.live.debounce.400ms="{{ $path }}" :placeholder="$field->getPlaceholder()"/>
            @include('bricks.editor.media-picker', ['field' => $path, 'storesMediaId' => false])

            @if (filled($value))
                <flux:button icon="x-mark" variant="ghost" wire:click="$set({{ Js::from($path) }}, '')" :aria-label="__('Remove image')"/>
            @endif
        </div>

        @if (filled($field->getHelp()))
            <flux:description>{{ $field->getHelp() }}</flux:description>
        @endif
    @endif

    <flux:error :name="$path"/>
    <flux:error name="brickImageUpload"/>

    @if (! $storesMediaId && filled($previewUrl))
        <img src="{{ $previewUrl }}" alt="" class="mt-2 max-h-40 rounded-lg object-cover">
    @endif
</flux:field>
