<?php

namespace Mohammed94\ComplianceExport\Redaction\Strategies;

use Mohammed94\ComplianceExport\Contracts\RedactionStrategy;

/**
 * Keeps only the last few characters: "+9647701234567" => "**********4567".
 */
class PartialStrategy implements RedactionStrategy
{
    public function __construct(protected int $visible = 4)
    {
    }

    public function apply(mixed $value): mixed
    {
        $value = (string) $value;
        $length = mb_strlen($value);

        if ($length <= $this->visible) {
            return str_repeat('*', max($length, 1));
        }

        return str_repeat('*', $length - $this->visible).mb_substr($value, -$this->visible);
    }
}
