<?php

namespace App\MediaSteps;

use App\Fields\Select;
use Spatie\Image\Enums\Orientation;
use Spatie\MediaLibrary\Conversions\Manipulations;

class RotateStep extends BaseMediaStep
{
    public function key(): string
    {
        return 'rotate';
    }

    public function label(): string
    {
        return __('Rotate');
    }

    public function icon(): string
    {
        return 'arrow-path';
    }

    public function order(): int
    {
        return 40;
    }

    public function settings(): array
    {
        return [
            Select::make('angle')
                ->label(__('Angle'))
                ->required()
                ->segmented()
                ->options([
                    Orientation::Rotate90->value => '90°',
                    Orientation::Rotate180->value => '180°',
                    Orientation::Rotate270->value => '270°',
                ]),
        ];
    }

    public function manipulations(array $settings): Manipulations
    {
        $manipulations = new Manipulations;
        $manipulations->orientation(Orientation::from((int) $settings['angle']));

        return $manipulations;
    }

    public function summary(array $settings): string
    {
        return $settings['angle'].'°';
    }
}
