<?php

namespace App\ValueObjects;

use InvalidArgumentException;

final readonly class Money
{
    public function __construct(public int $cents)
    {
        if ($cents < 0) {
            throw new InvalidArgumentException('Money cannot be negative.');
        }
    }

    public static function fromCents(int $cents): self
    {
        return new self($cents);
    }

    public function percentage(int $percent): self
    {
        return new self(intdiv($this->cents * $percent, 100));
    }

    public function subtract(self $other): self
    {
        return new self($this->cents - $other->cents);
    }

    public function add(self $other): self
    {
        return new self($this->cents + $other->cents);
    }

    /**
     * @return array{shares: array<int, int>, remainder: int}
     */
    public function splitEqually(int $parts): array
    {
        if ($parts <= 0) {
            return ['shares' => [], 'remainder' => $this->cents];
        }

        $base = intdiv($this->cents, $parts);
        $remainder = $this->cents % $parts;

        return [
            'shares' => array_fill(0, $parts, $base),
            'remainder' => $remainder,
        ];
    }
}
