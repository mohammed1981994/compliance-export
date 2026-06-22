<?php

use Mohammed94\ComplianceExport\ComplianceReport;
use Mohammed94\ComplianceExport\Facades\Compliance;

function auditRecords(): array
{
    return [
        ['subject' => 'user:123', 'timestamp' => '2026-01-01T10:00:00+00:00', 'action' => 'login', 'email' => 'john.doe@example.com', 'phone' => '+9647701234567', 'password' => 'hunter2'],
        ['subject' => 'user:123', 'timestamp' => '2026-01-02T11:00:00+00:00', 'action' => 'update_profile', 'email' => 'john.doe@example.com', 'national_id' => '19990012345'],
        ['subject' => 'user:999', 'timestamp' => '2026-01-03T09:00:00+00:00', 'action' => 'login', 'email' => 'other@example.com'],
    ];
}

it('exports only the requested subject', function () {
    $report = Compliance::for('user:123', 'gdpr')->from(auditRecords())->generate();

    expect($report)->toBeInstanceOf(ComplianceReport::class)
        ->and($report->records)->toHaveCount(2);
});

it('redacts PII according to the configured strategies', function () {
    $report = Compliance::for('user:123')->from(auditRecords())->generate();
    $first = $report->records[0];

    expect($first['email'])->toBe('j***@example.com')
        ->and($first['password'])->toBe('[REDACTED]')
        ->and($first['phone'])->toContain('*')
        ->and($first['phone'])->toEndWith('4567')
        ->and($first['action'])->toBe('login'); // non-PII left untouched
});

it('hashes identifiers', function () {
    $report = Compliance::for('user:123')->from(auditRecords())->generate();

    expect($report->records[1]['national_id'])->toStartWith('sha256:');
});

it('produces a signature that verifies', function () {
    $report = Compliance::for('user:123')->from(auditRecords())->generate();

    expect(Compliance::verify($report))->toBeTrue()
        ->and($report->verify())->toBeTrue();
});

it('detects tampering with a record', function () {
    $report = Compliance::for('user:123')->from(auditRecords())->generate();

    $records = $report->records;
    $records[0]['action'] = 'DELETE_EVERYTHING';

    $tampered = new ComplianceReport(
        $report->subject, $report->regulation, $report->generatedAt,
        $records, $report->chainHash, $report->signature,
    );

    expect(Compliance::verify($tampered))->toBeFalse();
});

it('detects an injected record', function () {
    $report = Compliance::for('user:123')->from(auditRecords())->generate();

    $records = [...$report->records, ['subject' => 'user:123', 'action' => 'INJECTED']];

    $tampered = new ComplianceReport(
        $report->subject, $report->regulation, $report->generatedAt,
        $records, $report->chainHash, $report->signature,
    );

    expect(Compliance::verify($tampered))->toBeFalse();
});

it('renders a JSON report with manifest, records and proof', function () {
    $report = Compliance::for('user:123')->from(auditRecords())->generate();
    $json = json_decode($report->toJson(), true);

    expect($json)->toHaveKeys(['manifest', 'records', 'proof'])
        ->and($json['manifest']['record_count'])->toBe(2)
        ->and($json['proof']['algorithm'])->toBe('hmac-sha256');
});

it('renders a CSV report with a header row', function () {
    $report = Compliance::for('user:123')->from(auditRecords())->generate();
    $csv = $report->toCsv();

    expect($csv)->toContain('subject,timestamp')
        ->and($csv)->toContain('j***@example.com');
});

it('supports per-export redaction rules', function () {
    $report = Compliance::for('user:123')->redact(['action' => 'redact'])->from(auditRecords())->generate();

    expect($report->records[0]['action'])->toBe('[REDACTED]');
});
