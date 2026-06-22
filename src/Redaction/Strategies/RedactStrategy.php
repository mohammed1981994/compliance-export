<?php

namespace Mohammed94\ComplianceExport\Redaction\Strategies;

use Mohammed94\ComplianceExport\Contracts\RedactionStrategy;

/**
 * Fully removes the value, replacing it with a [REDACTED] marker. Use for
 * secrets that must never appear in an export (passwords, tokens, keys).
 */
class RedactStrategy implements RedactionStrategy
{
    public function apply(mixed $value): mixed
    {
        return '[REDACTED]';
    }
}
