<?php

namespace Mohammed94\ComplianceExport\Sources;

use Mohammed94\ComplianceExport\Contracts\Source;

/**
 * Reads a user's AI/LLM call history from mohammed94/ai-ledger if it is
 * installed — so a GDPR export can include "what the AI knew/did" for a user.
 * No hard dependency — returns [] when absent.
 */
class AiLedgerSource implements Source
{
    public function records(string $subject, ?string $regulation = null): array
    {
        /** @var class-string|string $model */
        $model = 'Mohammed94\\AiLedger\\Models\\AiTrace';

        if (! class_exists($model)) {
            return [];
        }

        [, $id] = array_pad(explode(':', $subject, 2), 2, $subject);
        $userId = $id ?? $subject;

        return $model::query()->where('user_id', $userId)->get()->map(fn ($trace) => [
            'timestamp'     => (string) ($trace->created_at ?? ''),
            'provider'      => $trace->provider,
            'model'         => $trace->model,
            'input_tokens'  => $trace->input_tokens,
            'output_tokens' => $trace->output_tokens,
            'cost'          => $trace->cost,
            'tag'           => $trace->tag,
            'user_id'       => $trace->user_id,
        ])->all();
    }
}
