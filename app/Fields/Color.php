<?php

namespace App\Fields;

/**
 * A hex color like #ffffff, picked with the browser's color picker or typed.
 */
class Color extends Field
{
    protected mixed $default = '#ffffff';

    protected function typeRules(): array
    {
        return ['string', 'regex:/^#[0-9a-fA-F]{6}$/'];
    }

    public function view(): string
    {
        return 'fields.color';
    }
}
