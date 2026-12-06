{{-- Like the form builder: the steps on the left, the live preview of the chosen image on the right. --}}
<x-admin.screen :title="$workflow->name" icon="adjustments-horizontal" :back="route('admin.media-workflows.index')" save="save" columns>
    <x-slot:actions>
        <flux:button size="sm" icon="photo" wire:click="createImage" :disabled="$this->sourceMedia === null" data-test="create-image-button">
            {{ __('Create image') }}
        </flux:button>
    </x-slot:actions>

    {{-- Steps --}}
    <x-admin.screen.column class="space-y-4">
        <flux:input wire:model="name" :label="__('Name')" required />

        <flux:error name="steps" />

        <div wire:sort="sortStep" class="space-y-2">
            @foreach ($steps as $index => $step)
                @php($type = $this->stepType($step['type']))

                {{-- The key includes the position: the inputs bind to their position (like steps.0.settings.width), so a moved step is rendered fresh with the right bindings. --}}
                <div wire:key="step-{{ $step['key'] }}-{{ $index }}" wire:sort:item="{{ $step['key'] }}" class="group/step">
                    <flux:card class="space-y-4 p-4! transition group-hover/step:ring-2 group-hover/step:ring-zinc-200 dark:group-hover/step:ring-zinc-600">
                        <div class="flex items-center gap-2">
                            <div wire:sort:handle class="cursor-n-resize text-zinc-400 hover:text-zinc-700 dark:hover:text-zinc-200" title="{{ __('Drag to reorder') }}">
                                <flux:icon name="bars-2" variant="micro" />
                            </div>

                            <flux:badge size="sm" variant="pill">{{ $index + 1 }}</flux:badge>
                            <flux:icon :name="$type->icon()" variant="micro" class="text-zinc-500" />
                            <flux:text size="sm" class="font-medium">{{ $type->label() }}</flux:text>

                            <flux:spacer />

                            <div wire:sort:ignore class="flex items-center gap-0.5 opacity-60 transition group-hover/step:opacity-100">
                                <flux:button size="xs" variant="ghost" icon="chevron-up" wire:click="moveStep('{{ $step['key'] }}', -1)" :disabled="$loop->first" :aria-label="__('Move up')" />
                                <flux:button size="xs" variant="ghost" icon="chevron-down" wire:click="moveStep('{{ $step['key'] }}', 1)" :disabled="$loop->last" :aria-label="__('Move down')" />
                                <flux:button size="xs" variant="ghost" icon="document-duplicate" wire:click="duplicateStep('{{ $step['key'] }}')" :aria-label="__('Duplicate')" />
                                <flux:button size="xs" variant="ghost" icon="trash" wire:click="removeStep('{{ $step['key'] }}')" :aria-label="__('Remove')" />
                            </div>
                        </div>

                        @if ($type->settings() !== [])
                            <div wire:sort:ignore class="grid gap-4 sm:grid-cols-2">
                                @foreach ($type->settings() as $setting)
                                    <div @class(['sm:col-span-2' => ! $setting->isHalfWidth()]) wire:key="setting-{{ $step['key'] }}-{{ $setting->name }}">
                                        @include($setting->view(), [
                                            'field' => $setting,
                                            'path' => "steps.{$index}.settings.{$setting->name}",
                                            'value' => $step['settings'][$setting->name] ?? null,
                                            'imageMedia' => [],
                                            'mediaUrl' => null,
                                        ])
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </flux:card>

                    <div wire:sort:ignore class="flex h-6 items-center justify-center opacity-0 transition group-hover/step:opacity-100 focus-within:opacity-100">
                        @include('partials.admin.media-step-inserter', ['stepTypes' => $this->stepTypes, 'position' => $index + 1, 'compact' => true])
                    </div>
                </div>
            @endforeach
        </div>

        @if ($steps === [])
            <div class="rounded-xl border-2 border-dashed border-zinc-200 px-6 py-16 text-center dark:border-zinc-700">
                <flux:icon name="adjustments-horizontal" class="mx-auto size-10 text-zinc-400" />
                <flux:heading class="mt-4">{{ __('This workflow has no steps yet') }}</flux:heading>
                <flux:text class="mt-1">{{ __('Add a step, like cropping to a size. The steps run from top to bottom.') }}</flux:text>
            </div>
        @endif

        {{-- Sticky at the bottom of the column, so adding is always one click away. -bottom-4 reaches past the padding of the column. --}}
        <div class="sticky -bottom-4 z-10 -mx-4 -mb-4 flex justify-center bg-linear-to-t from-(--site-background) from-60% to-transparent px-4 pt-8 pb-4">
            @include('partials.admin.media-step-inserter', ['stepTypes' => $this->stepTypes, 'position' => null, 'compact' => false])
        </div>
    </x-admin.screen.column>

    {{-- Live preview --}}
    <x-admin.screen.column divided class="space-y-4" data-test="workflow-preview">
        <flux:select wire:model.live="sourceMediaId" :label="__('Start from')" :placeholder="__('Choose an image...')">
            @foreach ($this->images as $image)
                <flux:select.option :value="$image->id">{{ $image->name }} ({{ strtoupper($image->extension) }})</flux:select.option>
            @endforeach
        </flux:select>

        @if ($this->sourceMedia === null)
            <div class="rounded-xl border-2 border-dashed border-zinc-200 px-6 py-16 text-center dark:border-zinc-700">
                <flux:icon name="photo" class="mx-auto size-10 text-zinc-400" />
                <flux:heading class="mt-4">{{ __('No image chosen') }}</flux:heading>
                <flux:text class="mt-1">{{ __('Upload images on the Media tab of a page or blog, then choose one here to see the steps on it.') }}</flux:text>
            </div>
        @else
            <div x-data="{ showOriginal: false }" class="space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <flux:radio.group x-model="showOriginal" variant="segmented" size="sm">
                        <flux:radio :value="false" :label="__('Result')" x-on:click="showOriginal = false" />
                        <flux:radio :value="true" :label="__('Original')" x-on:click="showOriginal = true" />
                    </flux:radio.group>

                    @if (isset($this->preview['width']))
                        <flux:text size="sm" x-show="! showOriginal" data-test="preview-size">
                            {{ $this->preview['width'] }} × {{ $this->preview['height'] }} · {{ strtoupper($this->preview['format']) }}
                        </flux:text>
                    @endif
                </div>

                <div class="relative overflow-hidden rounded-lg bg-[repeating-conic-gradient(var(--color-zinc-100)_0_25%,transparent_0_50%)] bg-size-[16px_16px] dark:bg-[repeating-conic-gradient(var(--color-zinc-800)_0_25%,transparent_0_50%)]">
                    <img x-show="showOriginal" x-cloak src="{{ $this->sourceMedia->getUrl() }}" alt="{{ $this->sourceMedia->name }}" class="mx-auto max-h-[70vh] w-auto">

                    <div x-show="! showOriginal">
                        @if (isset($this->preview['error']))
                            <flux:callout icon="exclamation-triangle" variant="warning" class="m-4">
                                <flux:callout.text>{{ $this->preview['error'] }}</flux:callout.text>
                            </flux:callout>
                        @else
                            <img src="{{ $this->preview['data_uri'] }}" alt="{{ __('Preview') }}" class="mx-auto max-h-[70vh] w-auto">
                        @endif
                    </div>

                    <div wire:loading.flex wire:target="steps, sourceMediaId, addStep, removeStep, moveStep, sortStep, duplicateStep" class="absolute inset-0 items-center justify-center bg-white/50 dark:bg-zinc-900/50">
                        <flux:icon.loading class="text-zinc-500" />
                    </div>
                </div>

                <flux:text size="sm">{{ __('Create image adds the result to the media library next to the original, which stays as it is.') }}</flux:text>
            </div>
        @endif

        <flux:error name="sourceMediaId" />
    </x-admin.screen.column>
</x-admin.screen>
