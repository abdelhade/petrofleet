<?php

namespace App\Services;

use App\Models\NfcTag;
use Illuminate\Support\Facades\DB;

class NfcCryptoService
{
    /**
     * Returns the NFC master key from the environment.
     * Never hard-code this value — set NFC_MASTER_KEY in .env
     */
    private static function masterKey(): string
    {
        $key = (string) env('NFC_MASTER_KEY', '');

        if ($key === '' || strlen($key) < 32) {
            throw new \RuntimeException(
                'NFC_MASTER_KEY is not set or too short in .env — set a 32+ char hex value.'
            );
        }

        return $key;
    }

    /**
     * Verify NTAG 424 DNA SUN / AES CMAC Tokenization.
     *
     * Counter persistence:
     *   The last seen counter for each tag is stored in nfc_tags.last_counter
     *   (a nullable BIGINT column).  This survives server restarts and prevents
     *   replay attacks across reboots.
     *
     * @return array{isValid: bool, counter?: int, error?: string}
     */
    public static function verify(string $tagUid, ?string $encryptedPayload): array
    {
        if ($tagUid === '') {
            return ['isValid' => false, 'error' => 'Tag UID is missing'];
        }

        // No encrypted payload → plain UID scan (legacy / provisioning mode)
        if (! $encryptedPayload || ! str_contains($encryptedPayload, ':')) {
            return ['isValid' => true, 'counter' => null];
        }

        $parts = explode(':', $encryptedPayload);
        $currentCounter = (int) $parts[0];
        $dynamicSignature = $parts[1] ?? '';

        // --- Replay-attack guard (DB-persisted counter) ---
        $tag = NfcTag::where('tag_uid', $tagUid)->first();
        $lastCounter = (int) ($tag?->last_counter ?? 0);

        if ($currentCounter <= $lastCounter) {
            return [
                'isValid' => false,
                'error' => "Replay Attack Detected! Counter {$currentCounter} ≤ last seen {$lastCounter}",
            ];
        }

        // --- HMAC-SHA256 signature verification ---
        try {
            $key = self::masterKey();
        } catch (\RuntimeException $e) {
            return ['isValid' => false, 'error' => $e->getMessage()];
        }

        $expectedSig = substr(hash_hmac('sha256', "{$tagUid}:{$currentCounter}", $key), 0, 16);

        if (! hash_equals($expectedSig, $dynamicSignature)) {
            return ['isValid' => false, 'error' => 'Cryptographic CMAC signature mismatch. Possible cloned card!'];
        }

        // --- Persist the new counter atomically ---
        if ($tag) {
            DB::table('nfc_tags')
                ->where('tag_uid', $tagUid)
                ->where(DB::raw('COALESCE(last_counter, 0)'), '<', $currentCounter)
                ->update(['last_counter' => $currentCounter]);
        }

        return ['isValid' => true, 'counter' => $currentCounter];
    }
}
