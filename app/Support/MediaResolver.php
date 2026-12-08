<?php

namespace App\Support;

use Spatie\MediaLibrary\MediaCollections\Models\Media;

class MediaResolver
{
    public static function url(mixed $value, string $conversion = 'header'): ?string
    {
        if (blank($value)) {
            return null;
        }

        if (is_numeric($value)) {
            $media = Media::query()->find((int) $value);

            if (! $media) {
                return null;
            }

            if ($conversion === 'full') {
                return $media->getUrl();
            }

            if (! in_array($conversion, $media->getMediaConversionNames(), true)) {
                return $media->getUrl();
            }

            if (! $media->hasGeneratedConversion($conversion)) {
                return $media->getUrl();
            }

            return $media->getUrl($conversion);
        }

        if (is_string($value)) {
            return $value;
        }

        return null;
    }
}
