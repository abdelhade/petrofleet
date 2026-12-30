package com.urca.petrofleet.worker

import android.content.Context
import android.security.keystore.KeyGenParameterSpec
import android.security.keystore.KeyProperties
import android.util.Base64
import org.json.JSONObject
import java.security.KeyStore
import java.util.UUID
import javax.crypto.Cipher
import javax.crypto.KeyGenerator
import javax.crypto.SecretKey
import javax.crypto.spec.GCMParameterSpec

class SessionStore(context: Context) {
    private val prefs = context.getSharedPreferences("petrofleet_worker_prefs", Context.MODE_PRIVATE)

    var serverUrl: String
        get() = prefs.getString("server_url", DEFAULT_SERVER_URL) ?: DEFAULT_SERVER_URL
        set(value) {
            val normalized = value.trim().trimEnd('/')
            prefs.edit().putString("server_url", normalized.ifEmpty { DEFAULT_SERVER_URL }).apply()
        }

    var token: String?
        get() {
            val encrypted = prefs.getString(KEY_TOKEN_ENC, null)
            if (!encrypted.isNullOrBlank()) {
                return decrypt(encrypted)
            }
            // Migrate any legacy plaintext token transparently
            val legacy = prefs.getString(KEY_TOKEN_LEGACY, null)
            if (!legacy.isNullOrBlank()) {
                token = legacy
                return legacy
            }
            return null
        }
        set(value) {
            val editor = prefs.edit().remove(KEY_TOKEN_LEGACY)
            if (value.isNullOrBlank()) {
                editor.remove(KEY_TOKEN_ENC)
            } else {
                val enc = encrypt(value)
                if (enc != null) {
                    editor.putString(KEY_TOKEN_ENC, enc)
                } else {
                    editor.putString(KEY_TOKEN_LEGACY, value)
                }
            }
            editor.apply()
        }

    var userJson: JSONObject?
        get() {
            val raw = prefs.getString("user_json", null) ?: return null
            return runCatching { JSONObject(raw) }.getOrNull()
        }
        set(value) {
            prefs.edit().putString("user_json", value?.toString()).apply()
        }

    fun fuelingIdempotencyKey(fingerprint: String): String = synchronized(prefs) {
        val savedFingerprint = prefs.getString("pending_fueling_fingerprint", null)
        val savedKey = prefs.getString("pending_fueling_key", null)
        if (savedFingerprint == fingerprint && !savedKey.isNullOrBlank()) {
            return@synchronized savedKey
        }

        val key = "and-${UUID.randomUUID()}"
        prefs.edit()
            .putString("pending_fueling_fingerprint", fingerprint)
            .putString("pending_fueling_key", key)
            .apply()
        key
    }

    fun clearPendingFueling() {
        prefs.edit()
            .remove("pending_fueling_fingerprint")
            .remove("pending_fueling_key")
            .apply()
    }

    fun clearAuth() {
        prefs.edit()
            .remove(KEY_TOKEN_ENC)
            .remove(KEY_TOKEN_LEGACY)
            .remove("user_json")
            .apply()
    }

    private fun getOrCreateKey(): SecretKey {
        val keyStore = KeyStore.getInstance(ANDROID_KEYSTORE).apply { load(null) }
        keyStore.getKey(KEY_ALIAS, null)?.let { return it as SecretKey }

        val keyGenerator = KeyGenerator.getInstance(KeyProperties.KEY_ALGORITHM_AES, ANDROID_KEYSTORE)
        val spec = KeyGenParameterSpec.Builder(
            KEY_ALIAS,
            KeyProperties.PURPOSE_ENCRYPT or KeyProperties.PURPOSE_DECRYPT
        )
            .setBlockModes(KeyProperties.BLOCK_MODE_GCM)
            .setEncryptionPaddings(KeyProperties.ENCRYPTION_PADDING_NONE)
            .setKeySize(256)
            .build()
        keyGenerator.init(spec)
        return keyGenerator.generateKey()
    }

    private fun encrypt(plainText: String): String? = runCatching {
        val cipher = Cipher.getInstance(TRANSFORMATION)
        cipher.init(Cipher.ENCRYPT_MODE, getOrCreateKey())
        val iv = cipher.iv
        val encrypted = cipher.doFinal(plainText.toByteArray(Charsets.UTF_8))
        val ivB64 = Base64.encodeToString(iv, Base64.NO_WRAP)
        val dataB64 = Base64.encodeToString(encrypted, Base64.NO_WRAP)
        "$ivB64:$dataB64"
    }.getOrNull()

    private fun decrypt(payload: String): String? = runCatching {
        val parts = payload.split(":")
        if (parts.size != 2) return null
        val iv = Base64.decode(parts[0], Base64.NO_WRAP)
        val data = Base64.decode(parts[1], Base64.NO_WRAP)
        val cipher = Cipher.getInstance(TRANSFORMATION)
        cipher.init(Cipher.DECRYPT_MODE, getOrCreateKey(), GCMParameterSpec(128, iv))
        String(cipher.doFinal(data), Charsets.UTF_8)
    }.getOrNull()

    private companion object {
        const val ANDROID_KEYSTORE = "AndroidKeyStore"
        const val KEY_ALIAS = "petrofleet_session_token_key"
        const val TRANSFORMATION = "AES/GCM/NoPadding"
        const val KEY_TOKEN_ENC = "token_enc"
        const val KEY_TOKEN_LEGACY = "token"
        const val DEFAULT_SERVER_URL = "https://petro.erplok.com"
    }
}
