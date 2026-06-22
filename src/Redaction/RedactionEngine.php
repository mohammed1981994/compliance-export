<?php

namespace Mohammed94\ComplianceExport\Redaction;

use Mohammed94\ComplianceExport\Contracts\RedactionStrategy;
use Mohammed94\ComplianceExport\Redaction\Strategies\EmailStrategy;
use Mohammed94\ComplianceExport\Redaction\Strategies\HashStrategy;
use Mohammed94\ComplianceExport\Redaction\Strategies\MaskStrategy;
use Mohammed94\ComplianceExport\Redaction\Strategies\PartialStrategy;
use Mohammed94\ComplianceExport\Redaction\Strategies\RedactStrategy;

class RedactionEngine
{
    /** @var array<string, string> field-fragment => strategy name */
    protected array $rules;

    /** @var array<string, RedactionStrategy> */
    protected array $strategies;

    /**
     * @param  array<string, string>  $rules
     * @param  array<string, RedactionStrategy>  $strategies
     */
    public function __construct(array $rules = [], array $strategies = [])
    {
        $this->rules = array_change_key_case($rules, CASE_LOWER);
        $this->strategies = $strategies !== [] ? $strategies : self::defaultStrategies();
    }

    /** @return array<string, RedactionStrategy> */
    public static function defaultStrategies(): array
    {
        return [
            'mask'    => new MaskStrategy(),
            'email'   => new EmailStrategy(),
            'hash'    => new HashStrategy(),
            'partial' => new PartialStrategy(),
            'redact'  => new RedactStrategy(),
        ];
    }

    /**
     * @param  array<string, string>  $extra
     */
    public function withRules(array $extra): self
    {
        return new self(
            array_merge($this->rules, array_change_key_case($extra, CASE_LOWER)),
            $this->strategies,
        );
    }

    /**
     * Redact a record, recursing into nested arrays.
     *
     * @param  array<string, mixed>  $record
     * @return array<string, mixed>
     */
    public function redact(array $record): array
    {
        $out = [];

        foreach ($record as $key => $value) {
            if (is_array($value)) {
                $out[$key] = $this->redact($value);

                continue;
            }

            $strategy = $this->strategyFor((string) $key);
            $out[$key] = $strategy ? $strategy->apply($value) : $value;
        }

        return $out;
    }

    protected function strategyFor(string $key): ?RedactionStrategy
    {
        $key = strtolower($key);

        foreach ($this->rules as $fragment => $name) {
            if ($fragment !== '' && str_contains($key, $fragment)) {
                return $this->strategies[$name] ?? null;
            }
        }

        return null;
    }
}
