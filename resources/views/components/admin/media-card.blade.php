@props(['media', 'showOwner' => false, 'workflows' => null])

{{--
    One media library file with copy URL and delete. The surrounding Livewire component handles deleteMedia(id).
    With workflows (a collection of App\Models\MediaWorkflow), images also get a menu to run one, handled by
    runWorkflow(mediaId, workflowId) and startWorkflow(mediaId) of the component.
--}}
<flux:card {{ $attributes->class('flex flex-col overflow-hidden p-0!') }}>
    <a href="{{ $media->getUrl() }}" target="_blank" class="block aspect-4/3 bg-zinc-100 dark:bg-zinc-800">
        @if ($media->hasGeneratedConversion('thumb'))
            <img src="{{ $media->getUrl('thumb') }}" alt="{{ $media->name }}" class="h-full w-full object-cover" loading="lazy">
        @elseif (str_starts_with((string) $media->mime_type, 'image/'))
            {{-- The thumbnail is still on the queue. --}}
            <img src="{{ $media->getUrl() }}" alt="{{ $media->name }}" class="h-full w-full object-cover" loading="lazy">
        @else
            <div class="flex h-full items-center justify-center">
                <flux:icon name="document" class="size-12 text-zinc-400" />
            </div>
        @endif
    </a>

    <div class="flex flex-1 flex-col gap-3 p-3">
        <div class="min-w-0">
            <flux:heading class="truncate" :title="$media->file_name">{{ $media->name }}</flux:heading>
            <flux:text size="sm">{{ $media->human_readable_size }} &middot; {{ strtoupper($media->extension) }}</flux:text>

            @if ($showOwner)
                @if ($media->model instanceof App\Models\Page)
                    <flux:link size="sm" :href="route('admin.pages.media', $media->model)" wire:navigate class="mt-1 flex items-center gap-1 text-sm">
                        <flux:icon name="document-text" variant="micro" />
                        <span class="truncate">{{ $media->model->title }}</span>
                    </flux:link>
                @elseif ($media->model instanceof App\Models\Blog)
                    <flux:link size="sm" :href="route('admin.blogs.media', $media->model)" wire:navigate class="mt-1 flex items-center gap-1 text-sm">
                        <flux:icon name="newspaper" variant="micro" />
                        <span class="truncate">{{ $media->model->title }}</span>
                    </flux:link>
                @else
                    <flux:text size="sm" class="mt-1">{{ __('Not attached to a page') }}</flux:text>
                @endif
            @endif
        </div>

        <div class="mt-auto flex items-center gap-1">
            <flux:button.group class="flex-1">
                <flux:button
                    size="sm"
                    icon="clipboard-document"
                    class="flex-1"
                    x-data
                    x-on:click="navigator.clipboard.writeText({{ Js::from($media->getUrl()) }}); $flux.toast({{ Js::from(__('URL copied.')) }})"
                >
                    {{ __('Copy URL') }}
                </flux:button>

                <flux:dropdown position="bottom" align="end">
                    <flux:button size="sm" icon="chevron-down" :aria-label="__('More URLs')" />

                    <flux:menu>
                        <flux:menu.item
                            icon="clipboard-document"
                            x-data
                            x-on:click="navigator.clipboard.writeText({{ Js::from($media->getUrl()) }}); $flux.toast({{ Js::from(__('URL copied.')) }})"
                        >
                            {{ __('Original') }}
                        </flux:menu.item>

                        @foreach ($media->getMediaConversionNames() as $conversion)
                            @if ($media->hasGeneratedConversion($conversion))
                                <flux:menu.item
                                    wire:key="media-url-{{ $media->id }}-{{ $conversion }}"
                                    data-test="media-url-conversion-{{ $media->id }}-{{ $conversion }}"
                                    icon="clipboard-document"
                                    x-data
                                    x-on:click="navigator.clipboard.writeText({{ Js::from($media->getUrl($conversion)) }}); $flux.toast({{ Js::from(__('URL copied.')) }})"
                                >
                                    {{ $conversion }}
                                </flux:menu.item>
                            @endif
                        @endforeach
                    </flux:menu>
                </flux:dropdown>
            </flux:button.group>

            @if ($workflows !== null && in_array($media->mime_type, App\Actions\Media\ApplyMediaSteps::SupportedMimeTypes, true))
                <flux:dropdown position="bottom" align="end">
                    <flux:button size="sm" variant="ghost" icon="adjustments-horizontal" :aria-label="__('Image workflows')" data-test="workflow-menu" />

                    <flux:menu>
                        @foreach ($workflows as $workflow)
                            <flux:menu.item icon="play" wire:click="runWorkflow({{ $media->id }}, {{ $workflow->id }})">{{ $workflow->name }}</flux:menu.item>
                        @endforeach

                        @if ($workflows->isNotEmpty())
                            <flux:menu.separator />
                        @endif

                        <flux:menu.item icon="plus" wire:click="startWorkflow({{ $media->id }})">{{ __('New workflow from this image') }}</flux:menu.item>
                    </flux:menu>
                </flux:dropdown>
            @endif

            <flux:button
                size="sm"
                variant="ghost"
                icon="trash"
                wire:click="deleteMedia({{ $media->id }})"
                wire:confirm="{{ __('Delete this file? Bricks that use it will show a broken image.') }}"
                :aria-label="__('Delete')"
            />
        </div>
    </div>
</flux:card>
