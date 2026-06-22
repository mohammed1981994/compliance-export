<?php

namespace Mohammed94\ComplianceExport;

use Mohammed94\ComplianceExport\Redaction\RedactionEngine;
use Mohammed94\ComplianceExport\Signing\Signer;

class ComplianceExporter
{
    public function __construct(
        protected RedactionEngine $redactor,
        protected Signer $signer,
    ) {
    }

    /**
     * Begin building a compliance report for a data subject.
     *
     * @param  string  $subject     the data subject, e.g. "user:123"
     * @param  string  $regulation  gdpr | soc2 | hipaa
     */
    public function for(string $subject, string $regulation = 'gdpr'): PendingReport
    {
        return new PendingReport($this, $subject, $regulation);
    }

    /**
     * Re-verify a report's hash chain and signature. Returns false if any
     * record (or the manifest) was altered after the report was sealed.
     */
    public function verify(ComplianceReport $report): bool
    {
        return $this->signer->verify(
            $report->manifest(),
            $report->records,
            $report->chainHash,
            $report->signature,
        );
    }

    public function redactor(): RedactionEngine
    {
        return $this->redactor;
    }

    public function signer(): Signer
    {
        return $this->signer;
    }
}
