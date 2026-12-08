<?php

namespace App\MediaSteps;

use App\Fields\Select;
use Spatie\Image\Enums\FlipDirection;
use Spatie\MediaLibrary\Conversions\Manipulations;

class FlipStep extends BaseMediaStep
{
    public function key(): string
    {
        return 'flip';
    }

    public function label(): string
    {
        return __('Flip');
    }

    public function icon(): string
    {
        return 'arrows-right-left';
    }

    public function order(): int
    {
        return 50;
    }

    public function settings(): array
    {
        return [
            Select::make('direction')
                ->label(__('Direction'))
                ->required()
                ->segmented()
                ->options([
                    FlipDirection::Horizontal->value => __('Horizontal'),
                    FlipDirection::Vertical->value => __('Vertical'),
                    FlipDirection::Both->value => __('Both'),
                ]),
        ];
    }

    public function manipulations(array $settings): Manipulations
    {
        $manipulations = new Manipulations;
        $manipulations->flip(FlipDirection::from($settings['direction']));

        return $manipulations;
    }

    public function summary(array $settings): string
    {
        $labels = [
            FlipDirection::Horizontal->value => __('Horizontal'),
            FlipDirection::Vertical->value => __('Vertical'),
            FlipDirection::Both->value => __('Both'),
        ];

        $direction = is_string($settings['direction'] ?? null) ? $settings['direction'] : '';

        return $labels[$direction] ?? '';
    }
}
