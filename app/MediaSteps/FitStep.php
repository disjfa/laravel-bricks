<?php

namespace App\MediaSteps;

use App\Fields\Color;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\Conversions\Manipulations;

/**
 * Fits the whole image within the exact size and fills the rest with a color, so nothing is cut off.
 */
class FitStep extends BaseMediaStep
{
    public function key(): string
    {
        return 'fit';
    }

    public function label(): string
    {
        return __('Fit on a background');
    }

    public function icon(): string
    {
        return 'stop';
    }

    public function order(): int
    {
        return 30;
    }

    public function settings(): array
    {
        return [
            $this->dimension('width', __('Width'))->required()->default(1200),
            $this->dimension('height', __('Height'))->required()->default(1200),
            Color::make('background')
                ->label(__('Background color'))
                ->required()
                ->placeholder('#ffffff'),
        ];
    }

    public function manipulations(array $settings): Manipulations
    {
        $manipulations = new Manipulations;
        $manipulations->fit(Fit::Fill, (int) $settings['width'], (int) $settings['height'], false, $settings['background']);

        return $manipulations;
    }

    public function summary(array $settings): string
    {
        return $this->dimensionsSummary($settings).' · '.$settings['background'];
    }
}
