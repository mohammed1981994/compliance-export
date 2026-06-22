<?php

namespace Mohammed94\ComplianceExport\Redaction\Strategies;

use Mohammed94\ComplianceExport\Contracts\RedactionStrategy;

/**
 * Replaces the value with a stable, non-reversible SHA-256 fingerprint —
 * useful when an auditor must correlate records without seeing the raw value.
 */
class HashStrategy implements RedactionStrategy
{
    public function apply(mixed $value): mixed
    {
        return 'sha256:'.substr(hash('sha256', (string) $value), 0, 16);
    }
}
