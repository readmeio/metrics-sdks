<?php

namespace ReadMe;

class Webhooks
{
    /**
     * @throws MetricsException
     */
    public static function verify(array $body, string $signature, string $secret): array
    {
        if (!$signature) {
            throw new MetricsException('Missing Signature');
        }

        $expectedScheme = 'v0';
        $sig = array_reduce(explode(',', $signature), function ($accum, $item) use ($expectedScheme): array {
            $kv = explode('=', $item, 2);
            $value = $kv[1] ?? '';

            if ($kv[0] === 't') {
                $accum['time'] = (int) $value;
            } elseif ($kv[0] === $expectedScheme) {
                $accum['readmeSignature'] = $value;
            }

            return $accum;
        }, [
            'time' => -1,
            'readmeSignature' => '',
        ]);

        $thirtyMinutes = 30 * 60 * 1000;
        $now = (int) floor(microtime(true) * 1000.0);
        $signatureTime = (int) $sig['time'];
        if ($now - $signatureTime > $thirtyMinutes) {
            throw new MetricsException('Expired Signature');
        }

        // Verify the signature is valid
        $encoded = json_encode($body);
        if (!is_string($encoded)) {
            throw new MetricsException('Unable to encode webhook payload');
        }
        $unsigned = $sig['time'] . '.' . $encoded;
        $verifySignature = hash_hmac('sha256', $unsigned, $secret);
        if (!hash_equals($verifySignature, (string) $sig['readmeSignature'])) {
            throw new MetricsException('Invalid Signature');
        }

        return $body;
    }
}
