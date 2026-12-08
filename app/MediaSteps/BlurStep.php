<?php

namespace App\MediaSteps;

use App\Fields\Number;
use Spatie\MediaLibrary\Conversions\Manipulations;

class BlurStep extends BaseMediaStep
{
    public function key(): string
    {
        return 'blur';
    }

    public function label(): string
    {
        return __('Blur');
    }

    public function icon(): string
    {
        return 'eye-slash';
    }

    public function order(): int
    {
        return 70;
    }

    public function settings(): array
    {
        return [
            Number::make('amount')->label(__('Amount'))->required()->min(1)->max(100)->default(10)->slider(),
        ];
    }

    public function manipulations(array $settings): Manipulations
    {
        $manipulations = new Manipulations;
        $manipulations->blur((int) $settings['amount']);

        return $manipulations;
    }

    public function summary(array $settings): string
    {
        return (string) $settings['amount'];
    }
}
