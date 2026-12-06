<?php

namespace App\MediaSteps;

use App\Fields\Number;
use App\Fields\Select;
use Spatie\MediaLibrary\Conversions\Manipulations;

/**
 * The file type and quality of the new image. Without this step it keeps the type of the original.
 */
class FormatStep extends BaseMediaStep
{
    public function key(): string
    {
        return 'format';
    }

    public function label(): string
    {
        return __('File type and quality');
    }

    public function icon(): string
    {
        return 'document-arrow-down';
    }

    public function order(): int
    {
        return 200;
    }

    public function settings(): array
    {
        return [
            Select::make('format')
                ->label(__('File type'))
                ->required()
                ->segmented()
                ->options(['webp' => 'WebP', 'jpg' => 'JPG', 'png' => 'PNG']),
            Number::make('quality')
                ->label(__('Quality'))
                ->required()
                ->min(1)
                ->max(100)
                ->default(80)
                ->suffix('%')
                ->slider()
                ->help(__('Lower makes a smaller file. PNG ignores it.')),
        ];
    }

    public function manipulations(array $settings): Manipulations
    {
        $manipulations = new Manipulations;
        $manipulations
            ->format($settings['format'])
            ->quality((int) $settings['quality']);

        return $manipulations;
    }

    public function summary(array $settings): string
    {
        return strtoupper($settings['format']).' · '.$settings['quality'].'%';
    }
}
