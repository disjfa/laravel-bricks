<?php

namespace App\MediaSteps;

use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\Conversions\Manipulations;

/**
 * Fills the exact size and cuts off what sticks out, like a 1980 × 800 header from a photo.
 */
class CropStep extends BaseMediaStep
{
    public function key(): string
    {
        return 'crop';
    }

    public function label(): string
    {
        return __('Crop to size');
    }

    public function icon(): string
    {
        return 'scissors';
    }

    public function order(): int
    {
        return 10;
    }

    public function settings(): array
    {
        return [
            $this->dimension('width', __('Width'))->required()->default(1980),
            $this->dimension('height', __('Height'))->required()->default(800),
        ];
    }

    public function manipulations(array $settings): Manipulations
    {
        $manipulations = new Manipulations;
        $manipulations->fit(Fit::Crop, (int) $settings['width'], (int) $settings['height']);

        return $manipulations;
    }

    public function summary(array $settings): string
    {
        return $this->dimensionsSummary($settings);
    }
}
