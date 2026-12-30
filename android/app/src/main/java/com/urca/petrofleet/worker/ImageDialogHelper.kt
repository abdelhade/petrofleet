package com.urca.petrofleet.worker

import android.content.Context
import android.content.Intent
import android.graphics.BitmapFactory
import android.net.Uri
import android.os.Handler
import android.os.Looper
import android.view.Gravity
import android.view.ViewGroup
import android.widget.ImageView
import android.widget.LinearLayout
import android.widget.ProgressBar
import android.widget.TextView
import androidx.appcompat.app.AlertDialog
import java.net.HttpURLConnection
import java.net.URL
import java.util.concurrent.Executors

object ImageDialogHelper {
    private val executor = Executors.newCachedThreadPool()
    private val mainHandler = Handler(Looper.getMainLooper())

    fun showOdometerImageDialog(context: Context, imageUrl: String) {
        val resolvedUrl = resolveImageUrl(context, imageUrl)
        val density = context.resources.displayMetrics.density
        val sizePx = (240 * density).toInt()
        val padPx = (16 * density).toInt()

        val container = LinearLayout(context).apply {
            orientation = LinearLayout.VERTICAL
            gravity = Gravity.CENTER
            setPadding(padPx, padPx, padPx, padPx)
        }

        val progress = ProgressBar(context)
        val statusText = TextView(context).apply {
            text = "جاري تحميل صورة العداد..."
            textSize = 12f
            gravity = Gravity.CENTER
            setPadding(0, (8 * density).toInt(), 0, 0)
        }
        val imageView = ImageView(context).apply {
            layoutParams = LinearLayout.LayoutParams(sizePx, sizePx)
            scaleType = ImageView.ScaleType.CENTER_CROP
            visibility = ImageView.GONE
        }

        container.addView(progress)
        container.addView(statusText)
        container.addView(imageView)

        val dialog = AlertDialog.Builder(context)
            .setTitle("صورة العداد")
            .setView(container)
            .setPositiveButton("إغلاق", null)
            .setNeutralButton("فتح في المتصفح") { _, _ ->
                runCatching {
                    context.startActivity(Intent(Intent.ACTION_VIEW, Uri.parse(resolvedUrl)))
                }
            }
            .create()

        dialog.show()

        executor.execute {
            var conn: HttpURLConnection? = null
            val bitmap = try {
                conn = (URL(resolvedUrl).openConnection() as HttpURLConnection).apply {
                    connectTimeout = 10000
                    readTimeout = 15000
                }
                conn.inputStream.use { BitmapFactory.decodeStream(it) }
            } catch (_: Exception) {
                null
            } finally {
                conn?.disconnect()
            }

            mainHandler.post {
                if (!dialog.isShowing) return@post
                progress.visibility = ViewGroup.GONE
                if (bitmap != null) {
                    statusText.visibility = ViewGroup.GONE
                    imageView.setImageBitmap(bitmap)
                    imageView.visibility = ViewGroup.VISIBLE
                } else {
                    statusText.text = "تعذر تحميل الصورة. يمكنك فتحها في المتصفح."
                }
            }
        }
    }

    private fun resolveImageUrl(context: Context, rawUrl: String): String {
        val trimmed = rawUrl.trim()
        if (trimmed.isEmpty()) return trimmed

        val base = SessionStore(context).serverUrl.trimEnd('/')
        if (trimmed.startsWith("/")) {
            return "$base$trimmed"
        }

        val parsed = runCatching { Uri.parse(trimmed) }.getOrNull() ?: return trimmed
        val scheme = parsed.scheme?.lowercase()
        if (scheme == null) {
            return "$base/${trimmed.trimStart('/')}"
        }

        val host = parsed.host?.lowercase()
        if (host == "localhost" || host == "127.0.0.1" || host == "0.0.0.0") {
            val path = parsed.encodedPath.orEmpty()
            val query = parsed.encodedQuery?.let { "?$it" }.orEmpty()
            val fragment = parsed.encodedFragment?.let { "#$it" }.orEmpty()
            return "$base$path$query$fragment"
        }

        return trimmed
    }
}
