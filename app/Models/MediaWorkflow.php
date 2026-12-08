<?php

namespace App\Models;

use App\MediaSteps\MediaStepRegistry;
use Database\Factories\MediaWorkflowFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Image edits saved as a list of steps (App\MediaSteps), to replay on any image in the media library.
 * Running a workflow makes a new media item, the original stays as it is.
 *
 * @property int $id
 * @property string $name
 * @property array<int, array{type: string, settings: array<string, mixed>}> $steps
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'steps'])]
class MediaWorkflow extends Model
{
    /** @use HasFactory<MediaWorkflowFactory> */
    use HasFactory;

    /**
     * The custom properties of a media item made by a workflow, linking it to its source.
     */
    public const string SourceMediaProperty = 'source_media_id';

    public const string WorkflowProperty = 'media_workflow_id';

    protected function casts(): array
    {
        return [
            'steps' => 'array',
        ];
    }

    /**
     * The name of a media item this workflow makes from the source, like "Beach - Header".
     */
    public function resultName(Media $source): string
    {
        return Str::limit("{$source->name} - {$this->name}", 250, '');
    }

    /**
     * The steps whose type still exists, with the defaults of settings added after they were saved.
     *
     * @return array<int, array{type: string, settings: array<string, mixed>}>
     */
    public function knownSteps(): array
    {
        $registry = app(MediaStepRegistry::class);

        return collect($this->steps)
            ->filter(fn (array $step) => $registry->find($step['type']) !== null)
            ->map(fn (array $step) => [
                'type' => $step['type'],
                'settings' => array_merge($registry->find($step['type'])->defaults(), $step['settings']),
            ])
            ->values()
            ->all();
    }
}
