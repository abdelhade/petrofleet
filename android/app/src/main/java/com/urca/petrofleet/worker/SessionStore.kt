package com.urca.petrofleet.worker

import android.content.Context
import org.json.JSONObject
import java.util.UUID

class SessionStore(context: Context) {
    private val prefs = context.getSharedPreferences("petrofleet_worker_prefs", Context.MODE_PRIVATE)

    var serverUrl: String
        get() = prefs.getString("server_url", "http://10.0.2.2:8000") ?: "http://10.0.2.2:8000"
        set(value) {
            val normalized = value.trim().trimEnd('/')
            prefs.edit().putString("server_url", normalized.ifEmpty { "http://10.0.2.2:8000" }).apply()
        }

    var token: String?
        get() = prefs.getString("token", null)
        set(value) {
            prefs.edit().putString("token", value).apply()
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
        prefs.edit().remove("token").remove("user_json").apply()
    }
}
