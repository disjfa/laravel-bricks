<?php

namespace App\MediaSteps;

use Spatie\MediaLibrary\Conversions\Manipulations;

class SepiaStep extends BaseMediaStep
{
    public function key(): string
    {
        return 'sepia';
    }

    public function label(): string
    {
        return __('Sepia');
    }

    public function icon(): string
    {
        return 'camera';
    }

    public function order(): int
    {
        return 91;
    }

    public function manipulations(array $settings): Manipulations
    {
        $manipulations = new Manipulations;
        $manipulations->sepia();

        return $manipulations;
    }
}
