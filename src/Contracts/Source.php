<?php

namespace Mohammed94\ComplianceExport\Contracts;

interface Source
{
    /**
     * Return the audit records that belong to a data subject.
     *
     * @return array<int, array<string, mixed>>
     */
    public function records(string $subject, ?string $regulation = null): array;
}
