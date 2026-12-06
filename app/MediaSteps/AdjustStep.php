<?php

namespace App\MediaSteps;

use App\Fields\Number;
use Spatie\MediaLibrary\Conversions\Manipulations;

class AdjustStep extends BaseMediaStep
{
    public function key(): string
    {
        return 'adjust';
    }

    public function label(): string
    {
        return __('Brightness and contrast');
    }

    public function icon(): string
    {
        return 'sun';
    }

    public function order(): int
    {
        return 60;
    }

    public function settings(): array
    {
        return [
            Number::make('brightness')->label(__('Brightness'))->required()->min(-100)->max(100)->default(0)->slider()->half(),
            Number::make('contrast')->label(__('Contrast'))->required()->min(-100)->max(100)->default(0)->slider()->half(),
        ];
    }

    public function manipulations(array $settings): Manipulations
    {
        $manipulations = new Manipulations;

        if ((int) $settings['brightness'] !== 0) {
            $manipulations->brightness((int) $settings['brightness']);
        }

        if ((int) $settings['contrast'] !== 0) {
            $manipulations->contrast((float) $settings['contrast']);
        }

        return $manipulations;
    }

    public function summary(array $settings): string
    {
        return __('Brightness :brightness, contrast :contrast', ['brightness' => $settings['brightness'], 'contrast' => $settings['contrast']]);
    }
}
