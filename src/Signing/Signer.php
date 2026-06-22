<?php

namespace Mohammed94\ComplianceExport\Signing;

class Signer
{
    public function __construct(protected string $key)
    {
    }

    /**
     * Seal a report: build the hash chain over the records and sign the
     * manifest + chain with HMAC-SHA256.
     *
     * @param  array<string, mixed>  $manifest
     * @param  array<int, array<string, mixed>>  $records
     * @return array{chain_hash: string, signature: string}
     */
    public function sign(array $manifest, array $records): array
    {
        $chain = $this->chainHash($records);

        $payload = $this->canonical(['manifest' => $manifest, 'chain' => $chain]);

        return [
            'chain_hash' => $chain,
            'signature'  => hash_hmac('sha256', $payload, $this->key),
        ];
    }

    /**
     * @param  array<string, mixed>  $manifest
     * @param  array<int, array<string, mixed>>  $records
     */
    public function verify(array $manifest, array $records, string $chainHash, string $signature): bool
    {
        $expected = $this->sign($manifest, $records);

        return hash_equals($expected['chain_hash'], $chainHash)
            && hash_equals($expected['signature'], $signature);
    }

    /**
     * Tamper-evident SHA-256 hash chain: each record's hash folds in the
     * previous hash, so altering, adding or removing any record changes the
     * final value.
     *
     * @param  array<int, array<string, mixed>>  $records
     */
    public function chainHash(array $records): string
    {
        $hash = hash('sha256', 'compliance-export:v1');

        foreach ($records as $record) {
            $hash = hash('sha256', $hash.$this->canonical($record));
        }

        return $hash;
    }

    protected function canonical(mixed $value): string
    {
        if (is_array($value)) {
            $value = $this->sortRecursive($value);
        }

        return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '';
    }

    /**
     * Sort associative arrays by key (recursively) so the canonical form is
     * independent of field order; preserve the order of list arrays.
     *
     * @param  array<mixed>  $array
     * @return array<mixed>
     */
    protected function sortRecursive(array $array): array
    {
        $isList = array_is_list($array);

        foreach ($array as $key => $value) {
            if (is_array($value)) {
                $array[$key] = $this->sortRecursive($value);
            }
        }

        if (! $isList) {
            ksort($array);
        }

        return $array;
    }
}
