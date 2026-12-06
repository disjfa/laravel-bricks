<?php

namespace App\Jobs;

use App\Actions\Media\ApplyMediaSteps;
use App\Models\MediaWorkflow;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Makes a new media item from an image and the steps of a workflow. Large images take a while,
 * so this runs on the queue instead of during the click in the admin.
 */
class CreateMediaFromWorkflow implements ShouldQueue
{
    use Queueable;

    /**
     * The steps are copied when queued, so saving the workflow in the meantime does not change this run.
     *
     * @param  array<int, array{type: string, settings: array<string, mixed>}>  $steps  validated steps
     */
    public function __construct(
        public Media $source,
        public array $steps,
        public string $name,
        public ?MediaWorkflow $workflow = null,
    ) {}

    public function handle(ApplyMediaSteps $applyMediaSteps): void
    {
        $applyMediaSteps->createMedia($this->source, $this->steps, $this->name, $this->workflow);
    }
}
