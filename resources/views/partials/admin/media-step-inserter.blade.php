{{-- The add menu of the image workflow editor. Receives $stepTypes, $position (null adds at the end) and $compact. --}}
<flux:dropdown position="bottom" align="center">
    @if ($compact)
        <flux:button size="xs" variant="filled" icon="plus" class="rounded-full!" :aria-label="__('Insert step')" />
    @else
        <flux:button icon="plus" data-test="add-step">{{ __('Add step') }}</flux:button>
    @endif

    <flux:menu>
        @foreach ($stepTypes as $stepType)
            <flux:menu.item
                :icon="$stepType->icon()"
                wire:click="addStep('{{ $stepType->key() }}'{{ $position === null ? '' : ', '.$position }})"
            >
                {{ $stepType->label() }}
            </flux:menu.item>
        @endforeach
    </flux:menu>
</flux:dropdown>
