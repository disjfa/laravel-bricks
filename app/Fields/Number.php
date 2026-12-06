<?php

namespace App\Fields;

class Number extends Field
{
    protected mixed $default = null;

    protected ?int $min = null;

    protected ?int $max = null;

    protected ?string $suffix = null;

    protected bool $isSlider = false;

    public function min(int $min): static
    {
        $this->min = $min;

        return $this;
    }

    public function max(int $max): static
    {
        $this->max = $max;

        return $this;
    }

    /**
     * A unit shown after the input, like "px".
     */
    public function suffix(string $suffix): static
    {
        $this->suffix = $suffix;

        return $this;
    }

    /**
     * Show a range slider instead of a number input. Needs a min and max.
     */
    public function slider(): static
    {
        $this->isSlider = true;

        return $this;
    }

    public function isSlider(): bool
    {
        return $this->isSlider && $this->min !== null && $this->max !== null;
    }

    public function getMin(): ?int
    {
        return $this->min;
    }

    public function getMax(): ?int
    {
        return $this->max;
    }

    public function getSuffix(): ?string
    {
        return $this->suffix;
    }

    protected function typeRules(): array
    {
        return array_values(array_filter([
            'integer',
            $this->min === null ? null : "min:{$this->min}",
            $this->max === null ? null : "max:{$this->max}",
        ]));
    }

    public function view(): string
    {
        return 'fields.number';
    }
}
