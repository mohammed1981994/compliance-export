<?php

namespace Mohammed94\ComplianceExport\Contracts;

interface RedactionStrategy
{
    /**
     * Transform a sensitive value into its redacted form.
     */
    public function apply(mixed $value): mixed;
}
