<?php

namespace Mohammed94\ComplianceExport\Redaction\Strategies;

use Mohammed94\ComplianceExport\Contracts\RedactionStrategy;

/**
 * Replaces the value with a fixed run of asterisks (length capped so it does
 * not leak the original length for long values).
 */
class MaskStrategy implements RedactionStrategy
{
    public function apply(mixed $value): mixed
    {
        $length = mb_strlen((string) $value);

        if ($length === 0) {
            return $value;
        }

        return str_repeat('*', min($length, 12));
    }
}
