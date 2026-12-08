<?php

namespace App\Concerns;

use App\Bricks\Brickable;
use App\Models\Brick;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Str;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * The bricks and media panel of a Brickable model.
 */
trait HasBricks
{
    public static function bootHasBricks(): void
    {
        static::deleting(fn (self $model) => $model->bricks()->delete());
    }

    /**
     * @return MorphMany<Brick, $this>
     */
    public function bricks(): MorphMany
    {
        return $this->morphMany(Brick::class, 'brickable')->orderBy('position');
    }

    /**
     * The thumbnail goes over the queue: with the sync queue it is made during the upload, with a real
     * queue (database, Horizon) a worker makes it. Until then the admin shows the original image.
     */
    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('header')
            ->withResponsiveImages()
            ->fit(Fit::Crop, 1440, 480)
            ->quality(80);

        $this->addMediaConversion('square')
            ->withResponsiveImages()
            ->fit(Fit::Crop, 800, 800);

        $this->addMediaConversion('thumb')
            ->fit(Fit::Crop, 400, 300);
    }

    /**
     * Replace the bricks with the ones from a revision snapshot (App\Http\Resources\Snapshots\BrickSnapshot).
     *
     * @param  array<int, array{type: string, data: array<string, mixed>, settings: array<string, mixed>|null}>  $bricks
     */
    protected function restoreBricks(array $bricks): void
    {
        $this->bricks()->delete();

        foreach (array_values($bricks) as $position => $brick) {
            $this->bricks()->create([
                'type' => $brick['type'],
                'data' => $brick['data'],
                'settings' => $brick['settings'],
                'position' => $position,
            ]);
        }
    }

    /**
     * @return array<int, array{id: int, name: string, url: string, thumb: string, conversions: array<string, string>}>
     */
    public function imageMediaForPicker(): array
    {
        return $this->media()
            ->where('collection_name', Brickable::MediaCollection)
            ->where('mime_type', 'like', 'image/%')
            ->latest('id')
            ->get()
            ->map(fn (Media $media) => [
                'id' => $media->id,
                'name' => $media->name,
                'url' => $media->getUrl(),
                'thumb' => $media->hasGeneratedConversion('thumb') ? $media->getUrl('thumb') : $media->getUrl(),
                'conversions' => collect($media->getMediaConversionNames())
                    ->mapWithKeys(fn (string $conversion) => [
                        $conversion => match ($conversion) {
                            'header' => __('Header'),
                            'square' => __('Square'),
                            'thumb' => __('Thumbnail'),
                            default => Str::headline($conversion),
                        },
                    ])
                    ->put('full', __('Full'))
                    ->all(),
            ])
            ->all();
    }
}
