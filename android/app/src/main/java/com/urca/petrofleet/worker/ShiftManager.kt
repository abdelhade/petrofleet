package com.urca.petrofleet.worker

import android.content.Context
import android.text.Editable
import android.text.InputType
import android.text.TextWatcher
import android.view.View
import android.widget.ArrayAdapter
import android.widget.EditText
import android.widget.LinearLayout
import android.widget.Spinner
import android.widget.TextView
import androidx.appcompat.app.AlertDialog
import androidx.core.content.ContextCompat
import org.json.JSONArray
import org.json.JSONObject
import java.io.File
import java.util.Locale

/**
 * ShiftManager
 *
 * يتولى كل منطق الشيفت في واجهة العامل:
 *   - تحميل الأجهزة والشيفت النشط
 *   - بدء الشيفت مع قراءة وصورة عداد البداية
 *   - إغلاق الشيفت مع قراءة وصورة عداد النهاية + النقدية المستلمة + حساب اللترات تلقائياً
 *   - تحديث ملخص الشيفت (عدد العمليات / اللترات / الإيرادات)
 */
class ShiftManager(
    private val context: Context,
    private val api: ApiClient,
    private val ui: ShiftUi,
    private val onShiftChanged: () -> Unit
) {

    /** حالة الشيفت الحالية */
    var activeShift: JSONObject? = null
        private set

    var activeDeviceCode: String? = null
        private set

    private val deviceCodes = mutableListOf<String>()

    // -------------------------------------------------------------------------
    // Load
    // -------------------------------------------------------------------------

    fun loadShiftAndDevices() {
        api.get("/station/devices") { res ->
            val arr = res.body.optJSONArray("data") ?: JSONArray()
            deviceCodes.clear()
            val labels = mutableListOf<String>()
            for (i in 0 until arr.length()) {
                val item = arr.optJSONObject(i) ?: continue
                if (item.optString("status") == "active") {
                    val code = item.optString("device_code")
                    deviceCodes.add(code)
                    labels.add("${item.optString("name")} ($code)")
                }
            }
            if (labels.isEmpty()) labels.add("لا توجد أجهزة نشطة")
            ui.spinnerDevices.adapter = ArrayAdapter(
                context, android.R.layout.simple_spinner_dropdown_item, labels
            )
        }

        api.get("/worker/shift") { res ->
            val shift = if (res.isSuccess) res.body.optJSONObject("data") else null
            activeShift = shift

            if (shift != null && shift.optInt("id", 0) > 0) {
                activeDeviceCode = shift.optJSONObject("device")?.optString("device_code")
                applyActiveShiftUi()
                refreshSummary()
            } else {
                activeDeviceCode = null
                applyNoShiftUi()
            }
        }
    }

    fun refreshSummary() {
        api.get("/worker/shift/summary") { res ->
            if (!res.isSuccess) return@get
            val data = res.body.optJSONObject("data") ?: return@get
            val tx     = data.optInt("transactions", 0)
            val liters = data.optDouble("liters", 0.0)
            val sales  = data.optDouble("sales", 0.0)
            ui.tvShiftStats.text = String.format(
                Locale.US, "%d عملية • %.1f لتر • %.2f ج.م", tx, liters, sales
            )
        }
    }

    // -------------------------------------------------------------------------
    // Start
    // -------------------------------------------------------------------------

    fun startShift() {
        val index = ui.spinnerDevices.selectedItemPosition
        val code  = deviceCodes.getOrNull(index)
        if (code.isNullOrBlank()) {
            ui.onError("لا يوجد جهاز POS معتمد للبدء")
            return
        }

        val openingMeterStr = ui.etOpeningMeter.text.toString().trim()
        val openingMeter = openingMeterStr.toDoubleOrNull()
        if (openingMeter == null || openingMeter < 0.0) {
            ui.onError("يرجى إدخال قراءة العداد عند بداية الشيفت")
            return
        }

        val cash = ui.etOpeningCash.text.toString().toDoubleOrNull() ?: 0.0

        ui.requestMeterPhoto(
            "📷 صوّر عداد بداية الشيفت",
            "التقط صورة واضحة لشاشة العداد قبل بدء الشيفت.\n\nسيتم مطابقتها تلقائياً مع نهاية الشيفت السابق، وإرسال إشعار للمدير في حال وجود أي خلاف."
        ) { photoFile ->
            if (photoFile == null || !photoFile.exists()) {
                ui.onError("يلزم تصوير عداد بداية الشيفت لبدء العمل")
                return@requestMeterPhoto
            }

            val fields = mapOf(
                "device_code"           to code,
                "opening_cash"          to String.format(Locale.US, "%.2f", cash),
                "opening_meter_reading" to String.format(Locale.US, "%.2f", openingMeter)
            )

            api.postMultipart("/worker/shift/start", fields, "opening_meter_image", photoFile) { res ->
                if (!res.isSuccess) {
                    ui.onError(res.message)
                    return@postMultipart
                }
                ui.etOpeningMeter.setText("")
                val discrepancy = res.body.optBoolean("discrepancy_detected", false)
                if (discrepancy) {
                    ui.onError(res.body.optString("message", "تم بدء الشيفت مع إرسال تنبيه للمدير بسبب فرق في العداد"))
                } else {
                    ui.onSuccess(res.body.optString("message", "تم بدء الشيفت بنجاح"))
                }
                loadShiftAndDevices()
                onShiftChanged()
            }
        }
    }

    // -------------------------------------------------------------------------
    // End
    // -------------------------------------------------------------------------

    fun promptEndShift() {
        val openingMeter = activeShift?.takeIf { !it.isNull("opening_meter_reading") }
            ?.optDouble("opening_meter_reading")

        val container = LinearLayout(context).apply {
            orientation = LinearLayout.VERTICAL
            setPadding(48, 24, 48, 12)
        }

        val tvOpening = TextView(context).apply {
            text = if (openingMeter != null) {
                String.format(Locale.US, "قراءة بداية الشيفت: %.2f", openingMeter)
            } else {
                "قراءة بداية الشيفت: غير مسجلة"
            }
            textSize = 13f
            setTextColor(ContextCompat.getColor(context, R.color.pf_charcoal))
            setPadding(0, 0, 0, 16)
        }

        val etClosingMeter = EditText(context).apply {
            inputType = InputType.TYPE_CLASS_NUMBER or InputType.TYPE_NUMBER_FLAG_DECIMAL
            hint = "قراءة العداد النهائية *"
            setBackgroundResource(R.drawable.bg_input)
            setPadding(28, 24, 28, 24)
        }

        val tvDiff = TextView(context).apply {
            text = ""
            textSize = 12.5f
            setTextColor(ContextCompat.getColor(context, R.color.pf_cobalt))
            setPadding(0, 10, 0, 14)
            visibility = View.GONE
        }

        val etClosingCash = EditText(context).apply {
            inputType = InputType.TYPE_CLASS_NUMBER or InputType.TYPE_NUMBER_FLAG_DECIMAL
            setText("0")
            hint = "النقدية المستلمة عند الإغلاق (ج.م)"
            setBackgroundResource(R.drawable.bg_input)
            setPadding(28, 24, 28, 24)
        }

        val tvCashLabel = TextView(context).apply {
            text = "النقدية المستلمة عند الإغلاق (ج.م):"
            textSize = 12f
            setTextColor(ContextCompat.getColor(context, R.color.pf_text_secondary))
            setPadding(0, 16, 0, 6)
        }

        if (openingMeter != null) {
            etClosingMeter.addTextChangedListener(object : TextWatcher {
                override fun beforeTextChanged(s: CharSequence?, start: Int, count: Int, after: Int) {}
                override fun onTextChanged(s: CharSequence?, start: Int, before: Int, count: Int) {}
                override fun afterTextChanged(s: Editable?) {
                    val closeVal = s?.toString()?.trim()?.toDoubleOrNull()
                    if (closeVal == null) {
                        tvDiff.visibility = View.GONE
                        return
                    }
                    val diff = closeVal - openingMeter
                    tvDiff.visibility = View.VISIBLE
                    if (diff < 0) {
                        tvDiff.setTextColor(ContextCompat.getColor(context, R.color.pf_red))
                        tvDiff.text = String.format(Locale.US, "قراءة غير صالحة (%.2f لتر)", diff)
                    } else {
                        tvDiff.setTextColor(ContextCompat.getColor(context, R.color.pf_cobalt))
                        tvDiff.text = String.format(Locale.US, "لترات العداد (تلقائي): %.2f لتر", diff)
                    }
                }
            })
        }

        container.addView(tvOpening)
        container.addView(etClosingMeter)
        container.addView(tvDiff)
        container.addView(tvCashLabel)
        container.addView(etClosingCash)

        AlertDialog.Builder(context)
            .setTitle("إغلاق الشيفت وتسليم العداد")
            .setView(container)
            .setPositiveButton("تصوير العداد والإغلاق") { _, _ ->
                val closingMeter = etClosingMeter.text.toString().trim().toDoubleOrNull()
                if (closingMeter == null || closingMeter < 0.0) {
                    ui.onError("يرجى إدخال قراءة العداد النهائية")
                    return@setPositiveButton
                }
                if (openingMeter != null && closingMeter < openingMeter) {
                    ui.onError(String.format(Locale.US, "قراءة النهاية لا يمكن أن تكون أقل من البداية (%.2f)", openingMeter))
                    return@setPositiveButton
                }
                val cash = etClosingCash.text.toString().toDoubleOrNull() ?: 0.0

                ui.requestMeterPhoto(
                    "📷 صوّر عداد نهاية الشيفت",
                    "التقط صورة واضحة لشاشة العداد النهائية لتسليم الشيفت."
                ) { photoFile ->
                    if (photoFile == null || !photoFile.exists()) {
                        ui.onError("يلزم تصوير العداد النهائي لإغلاق الشيفت")
                        return@requestMeterPhoto
                    }

                    val fields = mapOf(
                        "closing_cash"          to String.format(Locale.US, "%.2f", cash),
                        "closing_meter_reading" to String.format(Locale.US, "%.2f", closingMeter)
                    )

                    api.postMultipart("/worker/shift/end", fields, "closing_meter_image", photoFile) { res ->
                        if (!res.isSuccess) {
                            ui.onError(res.message)
                            return@postMultipart
                        }
                        val litersMsg = if (openingMeter != null) {
                            String.format(Locale.US, " — لترات العداد: %.2f لتر", closingMeter - openingMeter)
                        } else ""
                        activeShift = null
                        activeDeviceCode = null
                        ui.onSuccess("تم إغلاق الشيفت بنجاح$litersMsg")
                        loadShiftAndDevices()
                        onShiftChanged()
                    }
                }
            }
            .setNegativeButton("إلغاء", null)
            .show()
    }

    // -------------------------------------------------------------------------
    // UI helpers
    // -------------------------------------------------------------------------

    private fun applyActiveShiftUi() {
        ui.cardShiftStart.visibility  = View.GONE
        ui.cardShiftActive.visibility = View.VISIBLE
        ui.tvActiveDevice.text = "الشيفت النشط • جهاز ${activeDeviceCode ?: "-"}"
        val openMeter = activeShift?.takeIf { !it.isNull("opening_meter_reading") }
            ?.optDouble("opening_meter_reading")
        ui.tvShiftOpeningMeter.text = if (openMeter != null) {
            String.format(Locale.US, "عداد البداية: %.2f", openMeter)
        } else {
            "عداد البداية: غير مسجل"
        }
        ui.tvShiftPill.text = "شيفت نشط"
        ui.tvShiftPill.setBackgroundResource(R.drawable.bg_pill_emerald)
        ui.tvShiftPill.setTextColor(ContextCompat.getColor(context, R.color.pf_emerald))
    }

    private fun applyNoShiftUi() {
        ui.cardShiftActive.visibility = View.GONE
        ui.cardShiftStart.visibility  = View.VISIBLE
        ui.tvShiftPill.text = "بدون شيفت"
        ui.tvShiftPill.setBackgroundResource(R.drawable.bg_pill_amber)
        ui.tvShiftPill.setTextColor(ContextCompat.getColor(context, R.color.pf_amber))
    }
}

/**
 * ShiftUi — حزمة عناصر الواجهة التي يحتاجها ShiftManager.
 * تُنشأ في MainActivity وتُمرَّر للـ Manager.
 */
data class ShiftUi(
    val spinnerDevices: Spinner,
    val etOpeningCash: EditText,
    val etOpeningMeter: EditText,
    val cardShiftStart: View,
    val cardShiftActive: View,
    val tvActiveDevice: TextView,
    val tvShiftPill: TextView,
    val tvShiftStats: TextView,
    val tvShiftOpeningMeter: TextView,
    val onError: (String) -> Unit,
    val onSuccess: (String) -> Unit,
    val requestMeterPhoto: (title: String, message: String, callback: (File?) -> Unit) -> Unit
)
