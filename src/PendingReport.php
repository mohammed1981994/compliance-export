<?php

namespace Mohammed94\ComplianceExport;

use Mohammed94\ComplianceExport\Contracts\Source;
use Mohammed94\ComplianceExport\Sources\ArraySource;

class PendingReport
{
    protected Source|array|null $source = null;

    /** @var array<string, string> */
    protected array $extraRules = [];

    public function __construct(
        protected ComplianceExporter $exporter,
        protected string $subject,
        protected string $regulation,
    ) {
    }

    /**
     * Where to read the subject's audit records from: a Source, or a raw
     * array of records (each an associative array).
     */
    public function from(Source|array $source): static
    {
        $this->source = $source;

        return $this;
    }

    /**
     * Add redaction rules just for this export, on top of the configured ones.
     *
     * @param  array<string, string>  $rules  field-fragment => strategy
     */
    public function redact(array $rules): static
    {
        $this->extraRules = array_merge($this->extraRules, $rules);

        return $this;
    }

    public function generate(): ComplianceReport
    {
        $records = $this->resolveRecords();

        $redactor = $this->extraRules === []
            ? $this->exporter->redactor()
            : $this->exporter->redactor()->withRules($this->extraRules);

        $redacted = array_map(fn (array $record) => $redactor->redact($record), $records);

        $generatedAt = now()->toIso8601String();

        $manifest = [
            'subject'      => $this->subject,
            'regulation'   => strtolower($this->regulation),
            'generated_at' => $generatedAt,
            'record_count' => count($redacted),
        ];

        $proof = $this->exporter->signer()->sign($manifest, $redacted);

        return new ComplianceReport(
            subject: $this->subject,
            regulation: strtolower($this->regulation),
            generatedAt: $generatedAt,
            records: $redacted,
            chainHash: $proof['chain_hash'],
            signature: $proof['signature'],
        );
    }

    /** @return array<int, array<string, mixed>> */
    protected function resolveRecords(): array
    {
        $source = $this->source;

        if ($source === null) {
            return [];
        }

        if (is_array($source)) {
            $source = new ArraySource($source);
        }

        return array_values($source->records($this->subject, $this->regulation));
    }
}
