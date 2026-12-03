package com.urca.petrofleet.worker

import android.os.Handler
import android.os.Looper
import org.json.JSONObject
import java.io.BufferedReader
import java.io.InputStreamReader
import java.io.OutputStreamWriter
import java.net.HttpURLConnection
import java.net.URL
import java.util.concurrent.Executors

data class ApiResult(
    val httpCode: Int,
    val body: JSONObject,
    val networkError: String? = null
) {
    val isSuccess: Boolean
        get() = networkError == null && httpCode in 200..299 && body.optBoolean("success", false)

    val message: String
        get() = networkError ?: body.optString("message", "حدث خطأ غير متوقع ($httpCode)")

    val errorCode: String
        get() = body.optString("code", "")
}

class ApiClient(private val session: SessionStore) {
    private val executor = Executors.newCachedThreadPool()
    private val mainHandler = Handler(Looper.getMainLooper())

    fun get(path: String, callback: (ApiResult) -> Unit) {
        request("GET", path, null, callback)
    }

    fun post(path: String, payload: JSONObject?, callback: (ApiResult) -> Unit) {
        request("POST", path, payload, callback)
    }

    private fun request(
        method: String,
        path: String,
        payload: JSONObject?,
        callback: (ApiResult) -> Unit
    ) {
        executor.execute {
            var conn: HttpURLConnection? = null
            val result = try {
                val base = session.serverUrl.trimEnd('/')
                val url = URL("$base/api/v1$path")
                conn = (url.openConnection() as HttpURLConnection).apply {
                    requestMethod = method
                    connectTimeout = 10000
                    readTimeout = 15000
                    setRequestProperty("Accept", "application/json")
                    setRequestProperty("Content-Type", "application/json; charset=UTF-8")
                    session.token?.let { token ->
                        setRequestProperty("Authorization", "Bearer $token")
                    }
                    if (payload != null) {
                        doOutput = true
                        OutputStreamWriter(outputStream, Charsets.UTF_8).use { writer ->
                            writer.write(payload.toString())
                            writer.flush()
                        }
                    }
                }

                val code = conn.responseCode
                val stream = if (code in 200..299) conn.inputStream else conn.errorStream
                val raw = stream?.let {
                    BufferedReader(InputStreamReader(it, Charsets.UTF_8)).use { r -> r.readText() }
                } ?: "{}"

                val json = runCatching { JSONObject(raw) }.getOrElse {
                    JSONObject().put("success", false).put("message", "استجابة غير صالحة من الخادم")
                }
                ApiResult(code, json)
            } catch (e: Exception) {
                ApiResult(
                    0,
                    JSONObject().put("success", false),
                    "تعذر الاتصال بالخادم (${session.serverUrl}): ${e.localizedMessage ?: "تحقق من الشبكة"}"
                )
            } finally {
                conn?.disconnect()
            }

            mainHandler.post { callback(result) }
        }
    }
}
