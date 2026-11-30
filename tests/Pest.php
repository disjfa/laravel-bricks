<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\LaravelSettings\Settings;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/**
 * Change settings of a spatie/laravel-settings class and store them, like the admin settings page does.
 *
 * @param  class-string<Settings>  $settingsClass
 * @param  array<string, mixed>  $values
 */
function updateSettings(string $settingsClass, array $values): void
{
    $settings = app($settingsClass);

    foreach ($values as $name => $value) {
        $settings->{$name} = $value;
    }

    $settings->save();
}
