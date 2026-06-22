<?php

namespace Mohammed94\ComplianceExport\Redaction\Strategies;

use Mohammed94\ComplianceExport\Contracts\RedactionStrategy;

/**
 * Keeps the first character of the local part and the full domain:
 * "john.doe@example.com" => "j***@example.com".
 */
class EmailStrategy implements RedactionStrategy
{
    public function apply(mixed $value): mixed
    {
        $value = (string) $value;
        $at = strpos($value, '@');

        if ($at === false || $at === 0) {
            return str_repeat('*', min(max(mb_strlen($value), 1), 12));
        }

        return $value[0].'***@'.substr($value, $at + 1);
    }
}
