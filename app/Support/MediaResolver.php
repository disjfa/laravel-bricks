<?php

namespace App\Support;

use Spatie\MediaLibrary\MediaCollections\Models\Media;

class MediaResolver
{
    public static function url(mixed $value): ?string
    {
        if (blank($value)) {
            return null;
        }

        if (is_numeric($value)) {
            $media = Media::query()->find((int) $value);

            return $media?->getUrl();
        }

        if (is_string($value)) {
            return $value;
        }

        return null;
    }
}
