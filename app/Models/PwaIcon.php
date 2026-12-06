<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Image\Enums\AlignPosition;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * @property int $id
 * @property string $background_color
 */
class PwaIcon extends Model implements HasMedia
{
    use InteractsWithMedia;

    protected $fillable = ['background_color'];

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('icon')->singleFile();
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $background = $this->background_color ?: '#ffffff';

        foreach ([48, 72, 96, 128, 144, 152, 192, 256, 384, 512] as $size) {
            $this->addMediaConversion("icon-{$size}")
                ->nonQueued()
                ->fit(Fit::Crop, $size, $size)
                ->format('png');
        }

        foreach ([16, 32] as $size) {
            $this->addMediaConversion("favicon-{$size}")
                ->nonQueued()
                ->fit(Fit::Crop, $size, $size)
                ->format('png');
        }

        foreach ([192, 512] as $size) {
            $innerSize = (int) round($size * 0.8);

            $this->addMediaConversion("maskable-{$size}")
                ->nonQueued()
                ->fit(Fit::Crop, $innerSize, $innerSize)
                ->resizeCanvas($size, $size, AlignPosition::Center, false, $background)
                ->format('png');
        }

        foreach ([180, 167, 152, 120] as $size) {
            $this->addMediaConversion("apple-touch-icon-{$size}")
                ->nonQueued()
                ->fit(Fit::Crop, $size, $size)
                ->background($background)
                ->format('png');
        }
    }
}
