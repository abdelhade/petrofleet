package com.urca.petrofleet.worker

import android.content.ClipData
import android.content.Context
import android.content.Intent
import android.graphics.Canvas
import android.graphics.Color
import android.graphics.Paint
import android.graphics.Typeface
import android.graphics.pdf.PdfDocument
import android.text.Layout
import android.text.StaticLayout
import android.text.TextDirectionHeuristics
import android.text.TextPaint
import androidx.core.content.FileProvider
import org.json.JSONObject
import java.io.File
import java.io.FileOutputStream
import java.io.IOException
import java.util.Locale

/**
 * InvoiceManager
 *
 * يتولى إنشاء فاتورة PDF ومشاركتها:
 *   - [buildPdf]   : ينشئ ملف PDF في cache ويُرجع File
 *   - [shareIntent]: يُنشئ Intent لمشاركة الفاتورة
 */
class InvoiceManager(private val context: Context) {

    // -------------------------------------------------------------------------
    // Public API
    // -------------------------------------------------------------------------

    /**
     * يبني PDF ويُرجع Intent جاهزاً للمشاركة.
     * يُرجع null ويستدعي [onError] إذا فشل الإنشاء.
     */
    fun shareIntent(tx: JSONObject, onError: (String) -> Unit): Intent? {
        val file = try {
            buildPdf(tx)
        } catch (e: IOException) {
            onError("تعذر إنشاء ملف الفاتورة: ${e.localizedMessage ?: "خطأ في التخزين"}")
            return null
        }

        val uri = try {
            FileProvider.getUriForFile(context, "${context.packageName}.fileprovider", file)
        } catch (e: IllegalArgumentException) {
            onError("تعذر تجهيز الفاتورة للمشاركة")
            return null
        }

        return Intent(Intent.ACTION_SEND).apply {
            type = "application/pdf"
            putExtra(Intent.EXTRA_STREAM, uri)
            putExtra(Intent.EXTRA_SUBJECT, "فاتورة تموين ${tx.optString("transaction_code")}")
            clipData = ClipData.newUri(context.contentResolver, "فاتورة PetroFleet", uri)
            addFlags(Intent.FLAG_GRANT_READ_URI_PERMISSION)
        }
    }

    // -------------------------------------------------------------------------
    // PDF builder
    // -------------------------------------------------------------------------

    @Throws(IOException::class)
    fun buildPdf(tx: JSONObject): File {
        val dir = File(context.cacheDir, "invoices")
        if (!dir.isDirectory && !dir.mkdirs()) throw IOException("تعذر إنشاء مجلد الفواتير")

        val code    = tx.optString("transaction_code").ifBlank { "transaction" }
        val safeName = code.replace(Regex("[^A-Za-z0-9_-]"), "_")
        val file    = File(dir, "invoice-$safeName.pdf")

        val doc = PdfDocument()
        try {
            val W = 595; val H = 842; val M = 44
            val page = doc.startPage(PdfDocument.PageInfo.Builder(W, H, 1).create())
            val c = page.canvas
            c.drawColor(Color.WHITE)

            // Header
            c.drawText("PETROFLEET", W / 2f, 62f, brandPaint())
            var y = drawText(c, "فاتورة تموين", M, 80, W - M * 2, 22f,
                Color.rgb(17, 24, 39), bold = true, align = Layout.Alignment.ALIGN_CENTER) + 80 + 14
            drawRule(c, M, y, W - M, Color.rgb(0, 71, 171), 2f)
            y += 22

            // Details
            listOf(
                "رقم الفاتورة: ${tx.optString("transaction_code", "-")}",
                "التاريخ: ${formatDate(tx.optString("created_at"))}",
                "الحالة: مدفوعة",
                "المحطة: ${tx.optString("station_name", "-")}",
                "الشركة: ${tx.optString("company_name", "-")}",
                "السيارة: ${tx.optString("plate_number", "-")} — ${tx.optString("vehicle_model", "")}",
                "السائق: ${tx.optString("driver_name", "-")}",
                "طريقة التحقق: ${methodLabel(tx.optString("verification_method", "nfc"))}"
            ).forEach { line ->
                y += drawText(c, line, M, y, W - M * 2, 14f, Color.rgb(17, 24, 39)) + 8
            }

            y += 8; drawRule(c, M, y, W - M, Color.rgb(229, 231, 235), 1f); y += 18

            // Line items
            val liters    = tx.optDouble("liters", 0.0)
            val unitPrice = tx.optDouble("unit_price", 0.0)
            val total     = tx.optDouble("total_amount", 0.0)
            listOf(
                "الصنف: ${tx.optString("fuel_name", "-")}",
                String.format(Locale.US, "الكمية: %.1f لتر", liters),
                String.format(Locale.US, "سعر اللتر: %.2f ج.م", unitPrice)
            ).forEach { line ->
                y += drawText(c, line, M, y, W - M * 2, 15f, Color.rgb(17, 24, 39)) + 8
            }

            y += 12; drawRule(c, M, y, W - M, Color.rgb(0, 71, 171), 1.5f); y += 20
            drawText(c, String.format(Locale.US, "الإجمالي: %.2f ج.م", total),
                M, y, W - M * 2, 20f, Color.rgb(0, 71, 171), bold = true)

            // Footer
            c.drawText("فاتورة إلكترونية صادرة من PETROFLEET", W / 2f, (H - 36).toFloat(),
                Paint(Paint.ANTI_ALIAS_FLAG).apply {
                    color = Color.rgb(107, 114, 128); textSize = 10f
                    textAlign = Paint.Align.CENTER
                })

            doc.finishPage(page)
            FileOutputStream(file).use { doc.writeTo(it) }
        } finally {
            doc.close()
        }
        return file
    }

    // -------------------------------------------------------------------------
    // Drawing helpers
    // -------------------------------------------------------------------------

    private fun brandPaint() = Paint(Paint.ANTI_ALIAS_FLAG).apply {
        color = Color.rgb(0, 71, 171); textSize = 25f
        typeface = Typeface.create("sans-serif", Typeface.BOLD)
        textAlign = Paint.Align.CENTER
    }

    private fun drawText(
        canvas: Canvas, text: String, left: Int, top: Int, width: Int,
        textSize: Float, color: Int, bold: Boolean = false,
        align: Layout.Alignment = Layout.Alignment.ALIGN_OPPOSITE
    ): Int {
        val tp = TextPaint(Paint.ANTI_ALIAS_FLAG).apply {
            this.color = color; this.textSize = textSize
            typeface = Typeface.create("sans-serif", if (bold) Typeface.BOLD else Typeface.NORMAL)
        }
        val layout = StaticLayout.Builder.obtain(text, 0, text.length, tp, width)
            .setAlignment(align)
            .setTextDirection(TextDirectionHeuristics.RTL)
            .setIncludePad(false)
            .build()
        canvas.save(); canvas.translate(left.toFloat(), top.toFloat())
        layout.draw(canvas); canvas.restore()
        return layout.height
    }

    private fun drawRule(canvas: Canvas, x1: Int, y: Int, x2: Int, color: Int, stroke: Float) {
        canvas.drawLine(x1.toFloat(), y.toFloat(), x2.toFloat(), y.toFloat(),
            Paint(Paint.ANTI_ALIAS_FLAG).apply { this.color = color; strokeWidth = stroke })
    }

    private fun formatDate(v: String) = v.replace('T', ' ').take(16).ifBlank { "غير متاح" }

    fun methodLabel(method: String) = when (method) {
        "qr"     -> "QR"
        "manual" -> "يدوي"
        else     -> "NFC"
    }
}
