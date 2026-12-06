<?php

namespace App\MediaSteps;

use App\Fields\Field;
use App\Registry\RegisteredType;
use Illuminate\Validation\Validator;
use Spatie\MediaLibrary\Conversions\Manipulations;

/**
 * One kind of step in an image workflow, like cropping or turning an image grey. Every class in
 * app/MediaSteps that implements this interface is discovered automatically, see BrickServiceProvider.
 */
interface MediaStepType extends RegisteredType
{
    /**
     * The settings an editor fills in, like the width and height to crop to.
     *
     * @return array<int, Field>
     */
    public function settings(): array;

    /**
     * @return array<string, mixed>
     */
    public function defaults(): array;

    /**
     * @param  array<string, mixed>  $settings
     */
    public function validator(array $settings): Validator;

    /**
     * The image edits of the step, in the vocabulary of the media library conversions. Each step gets its own
     * Manipulations: it holds every method once, so two crops in one workflow would otherwise merge.
     *
     * @param  array<string, mixed>  $settings  validated settings
     */
    public function manipulations(array $settings): Manipulations;

    /**
     * A short description of the settings for lists, like "1980 × 800".
     *
     * @param  array<string, mixed>  $settings
     */
    public function summary(array $settings): string;
}
