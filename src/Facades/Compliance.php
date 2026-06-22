<?php

namespace Mohammed94\ComplianceExport\Facades;

use Illuminate\Support\Facades\Facade;
use Mohammed94\ComplianceExport\ComplianceReport;
use Mohammed94\ComplianceExport\PendingReport;

/**
 * @method static PendingReport for(string $subject, string $regulation = 'gdpr')
 * @method static bool verify(ComplianceReport $report)
 *
 * @see \Mohammed94\ComplianceExport\ComplianceExporter
 */
class Compliance extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'compliance-export';
    }
}
