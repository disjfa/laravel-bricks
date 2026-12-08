<?php

namespace App\Fields;

use Closure;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * An image, picked from the page media or typed in as a URL.
 */
class Image extends Field
{
    /**
     * Site-relative paths (like media library files) or http(s) URLs.
     */
    protected const string Pattern = 'regex:/^(\/|https?:\/\/)\S+$/i';

    protected ?string $placeholder = 'https:// or /storage/...';

    protected bool $storesMediaId = false;

    public function mediaId(bool $storesMediaId = true): static
    {
        $this->storesMediaId = $storesMediaId;
        $this->placeholder = null;

        return $this;
    }

    public function storesMediaId(): bool
    {
        return $this->storesMediaId;
    }

    protected function typeRules(): array
    {
        if ($this->storesMediaId) {
            return [function (string $attribute, mixed $value, Closure $fail): void {
                if (is_int($value) || (is_string($value) && ctype_digit($value))) {
                    if (! Media::query()->whereKey((int) $value)->exists()) {
                        $fail(__('The selected image could not be found.'));
                    }

                    return;
                }

                if (is_string($value) && preg_match('/^(\/|https?:\/\/)\S+$/i', $value)) {
                    return;
                }

                $fail(__('The selected image is invalid.'));
            }];
        }

        return ['string', 'max:2048', self::Pattern];
    }

    public function view(): string
    {
        return 'fields.image';
    }
}
