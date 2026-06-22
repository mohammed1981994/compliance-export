<?php

namespace Mohammed94\ComplianceExport\Tests;

use Mohammed94\ComplianceExport\ComplianceExportServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [
            ComplianceExportServiceProvider::class,
        ];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('compliance-export.signing.key', 'test-signing-key');
    }
}
