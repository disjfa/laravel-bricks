<?php

namespace App\MediaSteps;

use Spatie\MediaLibrary\Conversions\Manipulations;

class GreyscaleStep extends BaseMediaStep
{
    public function key(): string
    {
        return 'greyscale';
    }

    public function label(): string
    {
        return __('Greyscale');
    }

    public function icon(): string
    {
        return 'swatch';
    }

    public function order(): int
    {
        return 90;
    }

    public function manipulations(array $settings): Manipulations
    {
        $manipulations = new Manipulations;
        $manipulations->greyscale();

        return $manipulations;
    }
}
