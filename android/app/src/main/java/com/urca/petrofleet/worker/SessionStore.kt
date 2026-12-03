package com.urca.petrofleet.worker

import android.content.Context
import org.json.JSONObject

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

    fun clearAuth() {
        prefs.edit().remove("token").remove("user_json").apply()
    }
}
