<?php

namespace Mohammed94\ComplianceExport\Commands;

use Illuminate\Console\Command;
use Mohammed94\ComplianceExport\ComplianceExporter;
use Mohammed94\ComplianceExport\Contracts\Source;
use Mohammed94\ComplianceExport\Sources\ActivityLogSource;

class ExportCommand extends Command
{
    protected $signature = 'compliance:export
        {subject : The data subject, e.g. user:123}
        {--regulation=gdpr : gdpr|soc2|hipaa}
        {--source= : Source key from config (defaults to the configured one)}
        {--format=json : json|csv}
        {--out= : Output file path}';

    protected $description = 'Generate a signed, PII-redacted compliance report for a data subject';

    public function handle(ComplianceExporter $exporter): int
    {
        $subject = (string) $this->argument('subject');
        $regulation = (string) $this->option('regulation');
        $format = (string) $this->option('format');

        $report = $exporter->for($subject, $regulation)
            ->from($this->resolveSource($this->option('source')))
            ->generate();

        $out = $this->option('out') ?: storage_path(
            'app/compliance/'.$regulation.'-'.str_replace([':', '/', '\\', ' '], '-', $subject).'.'.$format
        );

        $report->save($out, $format);

        $this->info("Compliance report written to: {$out}");
        $this->line('Records:   '.count($report->records));
        $this->line('Signature: '.$report->signature);
        $this->line('Verified:  '.($exporter->verify($report) ? '<info>OK</info>' : '<error>FAILED</error>'));

        return self::SUCCESS;
    }

    protected function resolveSource(?string $name): Source
    {
        $name = $name ?: (string) config('compliance-export.default_source', 'activitylog');
        $sources = (array) config('compliance-export.sources', []);
        $class = $sources[$name] ?? null;

        if (is_string($class) && class_exists($class)) {
            return app($class);
        }

        return app(ActivityLogSource::class);
    }
}
