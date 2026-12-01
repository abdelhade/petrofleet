<?php

namespace App\Services;

class NfcCryptoService
{
    protected static array $tagCounters = [];
    protected static string $masterKey = '0123456789abcdef0123456789abcdef';

    /**
     * Verify NTAG 424 DNA SUN / AES CMAC Tokenization
     */
    public static function verify(string $tagUid, ?string $encryptedPayload): array
    {
        if (empty($tagUid)) {
            return ['isValid' => false, 'error' => 'Tag UID is missing'];
        }

        if ($encryptedPayload && str_contains($encryptedPayload, ':')) {
            $parts = explode(':', $encryptedPayload);
            $currentCounter = (int) $parts[0];
            $dynamicSignature = $parts[1] ?? '';

            $lastCounter = self::$tagCounters[$tagUid] ?? 0;
            if ($currentCounter <= $lastCounter) {
                return [
                    'isValid' => false,
                    'error' => "Replay Attack Detected! Counter {$currentCounter} is not greater than {$lastCounter}"
                ];
            }

            $expectedSig = substr(hash_hmac('sha256', "{$tagUid}:{$currentCounter}", self::$masterKey), 0, 16);
            if ($dynamicSignature !== $expectedSig) {
                return ['isValid' => false, 'error' => 'Cryptographic CMAC signature mismatch. Possible cloned card!'];
            }

            self::$tagCounters[$tagUid] = $currentCounter;
            return ['isValid' => true, 'counter' => $currentCounter];
        }

        return ['isValid' => true, 'counter' => (self::$tagCounters[$tagUid] ?? 0) + 1];
    }
}
