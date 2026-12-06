<?php

namespace App\MediaSteps;

use App\Fields\FieldSet;
use App\Fields\Number;
use Illuminate\Validation\Validator;

/**
 * Derives the defaults and validation of a step from its settings. A step without settings
 * (like greyscale) only implements manipulations().
 */
abstract class BaseMediaStep implements MediaStepType
{
    /**
     * The largest width or height a step may ask for, so a typo can not make an image that fills the memory.
     */
    public const int MaxDimension = 6000;

    public function order(): int
    {
        return 100;
    }

    public function isAvailable(): bool
    {
        return true;
    }

    public function settings(): array
    {
        return [];
    }

    public function defaults(): array
    {
        return FieldSet::of($this->settings())->defaults();
    }

    public function validator(array $settings): Validator
    {
        return FieldSet::of($this->settings())->validator($settings);
    }

    public function summary(array $settings): string
    {
        return '';
    }

    protected function dimension(string $name, string $label): Number
    {
        return Number::make($name)
            ->label($label)
            ->min(1)
            ->max(self::MaxDimension)
            ->suffix('px')
            ->half();
    }

    /**
     * Like "1980 × 800", or "1980 × auto" when one side is left open.
     *
     * @param  array<string, mixed>  $settings
     */
    protected function dimensionsSummary(array $settings): string
    {
        return ($settings['width'] ?: __('auto')).' × '.($settings['height'] ?: __('auto'));
    }
}
