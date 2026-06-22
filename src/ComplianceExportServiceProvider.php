<?php

namespace Mohammed94\ComplianceExport;

use Illuminate\Support\ServiceProvider;
use Mohammed94\ComplianceExport\Commands\ExportCommand;
use Mohammed94\ComplianceExport\Redaction\RedactionEngine;
use Mohammed94\ComplianceExport\Signing\Signer;

class ComplianceExportServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/compliance-export.php', 'compliance-export');

        $this->app->singleton(RedactionEngine::class, fn () => new RedactionEngine(
            (array) config('compliance-export.redaction.rules', [])
        ));

        $this->app->singleton(Signer::class, fn () => new Signer(
            (string) (config('compliance-export.signing.key') ?: config('app.key') ?: 'insecure-dev-key')
        ));

        $this->app->singleton('compliance-export', fn ($app) => new ComplianceExporter(
            $app->make(RedactionEngine::class),
            $app->make(Signer::class),
        ));

        $this->app->alias('compliance-export', ComplianceExporter::class);
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/compliance-export.php' => config_path('compliance-export.php'),
            ], 'compliance-export-config');

            $this->commands([ExportCommand::class]);
        }
    }
}
