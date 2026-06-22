<?php

namespace Mohammed94\ComplianceExport\Sources;

use Mohammed94\ComplianceExport\Contracts\Source;

/**
 * A source backed by an in-memory array of records — handy for tests, manual
 * exports, or when you have already gathered the records yourself.
 */
class ArraySource implements Source
{
    /**
     * @param  array<int, array<string, mixed>>  $records
     */
    public function __construct(
        protected array $records,
        protected string $subjectKey = 'subject',
    ) {
    }

    public function records(string $subject, ?string $regulation = null): array
    {
        return array_values(array_filter($this->records, function ($record) use ($subject) {
            return is_array($record)
                && array_key_exists($this->subjectKey, $record)
                && (string) $record[$this->subjectKey] === $subject;
        }));
    }
}
