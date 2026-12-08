<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <x-admin.heading icon="adjustments-horizontal">{{ __('Image workflows') }}</x-admin.heading>
            <flux:text class="mt-1">{{ __('Saved image edits, like cropping to a header. Run one on any image to add the result to the media library.') }}</flux:text>
        </div>

        @can('create', App\Models\MediaWorkflow::class)
            <flux:modal.trigger name="create-workflow">
                <flux:button variant="primary" icon="plus" data-test="new-workflow-button">{{ __('New workflow') }}</flux:button>
            </flux:modal.trigger>
        @endcan
    </div>

    <flux:table>
        <flux:table.columns>
            <flux:table.column>{{ __('Name') }}</flux:table.column>
            <flux:table.column>{{ __('Steps') }}</flux:table.column>
            <flux:table.column></flux:table.column>
        </flux:table.columns>

        <flux:table.rows>
            @forelse ($this->workflows as $workflow)
                <flux:table.row :key="$workflow->id">
                    <flux:table.cell variant="strong">
                        <a href="{{ route('admin.media-workflows.edit', $workflow) }}" wire:navigate class="hover:underline">{{ $workflow->name }}</a>
                    </flux:table.cell>

                    <flux:table.cell>
                        <div class="flex flex-wrap gap-1">
                            @forelse ($workflow->knownSteps() as $step)
                                @php($stepType = $this->stepRegistry->find($step['type']))
                                <flux:badge size="sm" :icon="$stepType->icon()">{{ collect([$stepType->label(), $stepType->summary($step['settings'])])->filter()->implode(': ') }}</flux:badge>
                            @empty
                                <flux:text size="sm">{{ __('No steps yet') }}</flux:text>
                            @endforelse
                        </div>
                    </flux:table.cell>

                    <flux:table.cell align="end">
                        <div class="flex justify-end gap-1">
                            @can('update', $workflow)
                                <flux:button size="sm" variant="ghost" icon="pencil-square" :href="route('admin.media-workflows.edit', $workflow)" wire:navigate inset="top bottom" :aria-label="__('Edit')" />
                            @endcan

                            @can('delete', $workflow)
                                <flux:modal.trigger :name="'delete-workflow-'.$workflow->id">
                                    <flux:button size="sm" variant="ghost" icon="trash" inset="top bottom" :aria-label="__('Delete')" />
                                </flux:modal.trigger>

                                <flux:modal :name="'delete-workflow-'.$workflow->id" class="max-w-md">
                                    <div class="space-y-6 text-start">
                                        <div>
                                            <flux:heading size="lg">{{ __('Delete workflow?') }}</flux:heading>
                                            <flux:text class="mt-2">{{ __('":name" will be removed. Images it made stay in the media library.', ['name' => $workflow->name]) }}</flux:text>
                                        </div>

                                        <div class="flex justify-end gap-2">
                                            <flux:modal.close>
                                                <flux:button variant="ghost">{{ __('Cancel') }}</flux:button>
                                            </flux:modal.close>

                                            <flux:button variant="danger" wire:click="deleteWorkflow({{ $workflow->id }})">{{ __('Delete') }}</flux:button>
                                        </div>
                                    </div>
                                </flux:modal>
                            @endcan
                        </div>
                    </flux:table.cell>
                </flux:table.row>
            @empty
                <flux:table.row>
                    <flux:table.cell colspan="3" class="py-8 text-center">{{ __('No workflows yet.') }}</flux:table.cell>
                </flux:table.row>
            @endforelse
        </flux:table.rows>
    </flux:table>

    <flux:modal name="create-workflow" :show="$errors->has('name')" class="max-w-lg">
        <form wire:submit="createWorkflow" class="space-y-6">
            <div>
                <flux:heading size="lg">{{ __('New workflow') }}</flux:heading>
                <flux:text class="mt-2">{{ __('Name it after what it makes, like "Header" or "Square thumbnail".') }}</flux:text>
            </div>

            <flux:input wire:model="name" :label="__('Name')" required autofocus />

            <div class="flex justify-end gap-2">
                <flux:modal.close>
                    <flux:button variant="ghost">{{ __('Cancel') }}</flux:button>
                </flux:modal.close>

                <flux:button type="submit" variant="primary">{{ __('Create workflow') }}</flux:button>
            </div>
        </form>
    </flux:modal>
</div>
