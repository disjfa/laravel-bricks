<?php

namespace App\MediaSteps;

use App\Fields\Number;
use Spatie\MediaLibrary\Conversions\Manipulations;

class SharpenStep extends BaseMediaStep
{
    public function key(): string
    {
        return 'sharpen';
    }

    public function label(): string
    {
        return __('Sharpen');
    }

    public function icon(): string
    {
        return 'viewfinder-circle';
    }

    public function order(): int
    {
        return 80;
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
        $manipulations->sharpen((float) $settings['amount']);

        return $manipulations;
    }

    public function summary(array $settings): string
    {
        return (string) $settings['amount'];
    }
}
