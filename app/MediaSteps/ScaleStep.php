<?php

namespace App\MediaSteps;

use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\Conversions\Manipulations;

/**
 * Makes the image smaller until it fits within the size, keeping its proportions. Never makes it larger.
 */
class ScaleStep extends BaseMediaStep
{
    public function key(): string
    {
        return 'scale';
    }

    public function label(): string
    {
        return __('Scale down');
    }

    public function icon(): string
    {
        return 'arrows-pointing-in';
    }

    public function order(): int
    {
        return 20;
    }

    public function settings(): array
    {
        return [
            $this->dimension('width', __('Max width'))->default(1200)->rules(['required_without:height']),
            $this->dimension('height', __('Max height'))->rules(['required_without:width']),
        ];
    }

    public function manipulations(array $settings): Manipulations
    {
        $manipulations = new Manipulations;
        $manipulations->fit(Fit::Max, $this->integerOrNull($settings['width']), $this->integerOrNull($settings['height']));

        return $manipulations;
    }

    public function summary(array $settings): string
    {
        return $this->dimensionsSummary($settings);
    }

    protected function integerOrNull(mixed $value): ?int
    {
        return filled($value) ? (int) $value : null;
    }
}
