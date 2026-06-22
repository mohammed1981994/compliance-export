<?php

namespace Mohammed94\ComplianceExport;

use Illuminate\Contracts\Support\Arrayable;

class ComplianceReport implements Arrayable
{
    /**
     * @param  array<int, array<string, mixed>>  $records  redacted records
     */
    public function __construct(
        public readonly string $subject,
        public readonly string $regulation,
        public readonly string $generatedAt,
        public readonly array $records,
        public readonly string $chainHash,
        public readonly string $signature,
    ) {
    }

    /** @return array<string, mixed> */
    public function manifest(): array
    {
        return [
            'subject'      => $this->subject,
            'regulation'   => $this->regulation,
            'generated_at' => $this->generatedAt,
            'record_count' => count($this->records),
        ];
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'manifest' => $this->manifest(),
            'records'  => $this->records,
            'proof'    => [
                'algorithm'  => 'hmac-sha256',
                'chain_hash' => $this->chainHash,
                'signature'  => $this->signature,
            ],
        ];
    }

    public function toJson(int $options = JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES): string
    {
        return json_encode($this->toArray(), $options) ?: '';
    }

    public function toCsv(): string
    {
        if ($this->records === []) {
            return '';
        }

        $headers = [];
        foreach ($this->records as $record) {
            foreach (array_keys($record) as $key) {
                $headers[$key] = true;
            }
        }
        $headers = array_keys($headers);

        $lines = [self::csvRow($headers)];
        foreach ($this->records as $record) {
            $lines[] = self::csvRow(array_map(
                fn ($header) => self::cell($record[$header] ?? ''),
                $headers
            ));
        }

        return implode("\n", $lines)."\n";
    }

    /**
     * Write the report to disk. Returns the path written.
     */
    public function save(string $path, string $format = 'json'): string
    {
        $directory = dirname($path);
        if (! is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        file_put_contents($path, $format === 'csv' ? $this->toCsv() : $this->toJson());

        return $path;
    }

    /**
     * Re-verify this report (resolves the exporter from the container).
     */
    public function verify(): bool
    {
        return app('compliance-export')->verify($this);
    }

    private static function cell(mixed $value): string
    {
        return is_array($value)
            ? (json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '')
            : (string) $value;
    }

    /** @param array<int, string> $fields */
    private static function csvRow(array $fields): string
    {
        return implode(',', array_map(function ($field) {
            $field = (string) $field;
            if (str_contains($field, '"') || str_contains($field, ',') || str_contains($field, "\n")) {
                $field = '"'.str_replace('"', '""', $field).'"';
            }

            return $field;
        }, $fields));
    }
}
