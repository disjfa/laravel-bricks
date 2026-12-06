<?php

use App\Actions\Media\ApplyMediaSteps;
use App\Jobs\CreateMediaFromWorkflow;
use App\MediaSteps\MediaStepRegistry;
use App\MediaSteps\MediaStepType;
use App\Models\MediaWorkflow;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

new #[Layout('layouts::admin')] class extends Component
{
    public MediaWorkflow $workflow;

    public string $name = '';

    /**
     * The steps being edited, in the order they run. The key only tells the cards apart while editing.
     *
     * @var array<int, array{key: string, type: string, settings: array<string, mixed>}>
     */
    public array $steps = [];

    /**
     * The image the preview starts from and "Create image" runs on.
     */
    #[Url(as: 'media')]
    public ?int $sourceMediaId = null;

    public function mount(MediaWorkflow $workflow): void
    {
        $this->authorize('update', $workflow);

        $this->workflow = $workflow;
        $this->name = $workflow->name;

        $this->steps = collect($workflow->knownSteps())
            ->map(fn (array $step) => ['key' => (string) Str::uuid(), ...$step])
            ->all();

        if ($this->sourceMedia() === null) {
            $this->sourceMediaId = $this->images()->first()?->id;
        }
    }

    public function addStep(string $type, ?int $index = null): void
    {
        $stepType = $this->stepType($type);

        $index ??= count($this->steps);

        array_splice($this->steps, $index, 0, [[
            'key' => (string) Str::uuid(),
            'type' => $stepType->key(),
            'settings' => $stepType->defaults(),
        ]]);
    }

    public function duplicateStep(string $key): void
    {
        $index = $this->indexOf($key);

        array_splice($this->steps, $index + 1, 0, [[...$this->steps[$index], 'key' => (string) Str::uuid()]]);
    }

    public function removeStep(string $key): void
    {
        array_splice($this->steps, $this->indexOf($key), 1);

        $this->resetValidation();
    }

    public function moveStep(string $key, int $direction): void
    {
        $this->sortStep($key, $this->indexOf($key) + $direction);
    }

    /**
     * Handler for wire:sort.
     */
    public function sortStep(string $key, int $position): void
    {
        $index = $this->indexOf($key);
        $position = max(0, min($position, count($this->steps) - 1));

        $step = array_splice($this->steps, $index, 1);
        array_splice($this->steps, $position, 0, $step);

        $this->resetValidation();
    }

    public function save(): void
    {
        $this->authorize('update', $this->workflow);

        $this->validate(['name' => ['required', 'string', 'max:255']]);

        $this->workflow->update([
            'name' => $this->name,
            'steps' => app(ApplyMediaSteps::class)->validate($this->stepsWithoutKeys()),
        ]);

        Flux::toast(variant: 'success', text: __('Workflow saved.'));
    }

    /**
     * Runs the steps as they are in the editor, saved or not, on the chosen image.
     */
    public function createImage(): void
    {
        $this->authorize('update', $this->workflow);

        $source = $this->sourceMedia();

        if ($source === null) {
            throw ValidationException::withMessages(['sourceMediaId' => __('Choose an image first.')]);
        }

        $steps = app(ApplyMediaSteps::class)->validate($this->stepsWithoutKeys());

        if ($steps === []) {
            throw ValidationException::withMessages(['steps' => __('Add a step first.')]);
        }

        CreateMediaFromWorkflow::dispatch($source, $steps, $this->workflow->resultName($source), $this->workflow);

        Flux::toast(variant: 'success', text: __('The new image is being made. It shows up in the media library next to the original.'));
    }

    /**
     * The images a workflow can start from, newest first.
     *
     * @return Collection<int, Media>
     */
    #[Computed]
    public function images(): Collection
    {
        return Media::query()
            ->whereIn('mime_type', ApplyMediaSteps::SupportedMimeTypes)
            ->latest('id')
            ->limit(200)
            ->get();
    }

    #[Computed]
    public function sourceMedia(): ?Media
    {
        if ($this->sourceMediaId === null) {
            return null;
        }

        return Media::query()
            ->whereIn('mime_type', ApplyMediaSteps::SupportedMimeTypes)
            ->find($this->sourceMediaId);
    }

    /**
     * The result of the steps on the chosen image. Cached by image and steps, so a render that changes
     * neither (like opening the add menu) does not process the image again.
     *
     * @return array{data_uri?: string, width?: int, height?: int, format?: string, error?: string}|null
     */
    #[Computed]
    public function preview(): ?array
    {
        $source = $this->sourceMedia();

        if ($source === null) {
            return null;
        }

        $applyMediaSteps = app(ApplyMediaSteps::class);

        try {
            $steps = $applyMediaSteps->validate($this->stepsWithoutKeys());
        } catch (ValidationException) {
            return ['error' => __('Some steps have settings that are not valid. Fix them to update the preview.')];
        }

        $cacheKey = 'media-workflow-preview:'.md5((string) json_encode([$source->id, $source->updated_at, $steps]));

        try {
            return Cache::remember($cacheKey, now()->addMinutes(10), fn () => $applyMediaSteps->preview($source, $steps));
        } catch (Throwable $exception) {
            report($exception);

            return ['error' => __('This image could not be processed.')];
        }
    }

    /**
     * The step types for the add menu.
     *
     * @return array<string, MediaStepType>
     */
    #[Computed]
    public function stepTypes(): array
    {
        return app(MediaStepRegistry::class)->available();
    }

    public function stepType(string $key): MediaStepType
    {
        $stepType = app(MediaStepRegistry::class)->find($key);

        abort_if($stepType === null, 404);

        return $stepType;
    }

    /**
     * @return array<int, array{type: string, settings: array<string, mixed>}>
     */
    protected function stepsWithoutKeys(): array
    {
        /** @var array<int, array{type: string, settings: array<string, mixed>}> $steps */
        $steps = array_map(fn (array $step) => Arr::except($step, 'key'), $this->steps);

        return $steps;
    }

    protected function indexOf(string $key): int
    {
        $index = collect($this->steps)->search(fn (array $step) => $step['key'] === $key);

        abort_if($index === false, 404);

        return $index;
    }

    public function render(): View
    {
        return $this->view()->title(__('Edit :name', ['name' => $this->workflow->name]));
    }
};
