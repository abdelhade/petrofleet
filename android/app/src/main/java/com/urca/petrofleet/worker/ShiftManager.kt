package com.urca.petrofleet.worker

import android.content.Context
import android.text.InputType
import android.view.View
import android.widget.ArrayAdapter
import android.widget.EditText
import android.widget.Spinner
import android.widget.TextView
import androidx.appcompat.app.AlertDialog
import androidx.core.content.ContextCompat
import org.json.JSONArray
import org.json.JSONObject
import java.util.Locale

/**
 * ShiftManager
 *
 * يتولى كل منطق الشيفت في واجهة العامل:
 *   - تحميل الأجهزة والشيفت النشط
 *   - بدء وإغلاق الشيفت
 *   - تحديث ملخص الشيفت (عدد العمليات / اللترات / الإيرادات)
 *   - تحديث عناصر الواجهة المتعلقة بالشيفت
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
        // تحميل الأجهزة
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

        // تحميل الشيفت الحالي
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
        val cash = ui.etOpeningCash.text.toString().toDoubleOrNull() ?: 0.0
        val body = JSONObject().put("device_code", code).put("opening_cash", cash)

        api.post("/worker/shift/start", body) { res ->
            if (!res.isSuccess) { ui.onError(res.message); return@post }
            ui.onSuccess("تم بدء الشيفت بنجاح")
            loadShiftAndDevices()
            onShiftChanged()
        }
    }

    // -------------------------------------------------------------------------
    // End
    // -------------------------------------------------------------------------

    fun promptEndShift() {
        val input = EditText(context).apply {
            inputType = InputType.TYPE_CLASS_NUMBER or InputType.TYPE_NUMBER_FLAG_DECIMAL
            setText("0")
            hint = "النقدية عند الإغلاق (ج.م)"
        }
        AlertDialog.Builder(context)
            .setTitle("إغلاق الشيفت الحالي")
            .setView(input)
            .setPositiveButton("تأكيد الإغلاق") { _, _ ->
                val cash = input.text.toString().toDoubleOrNull() ?: 0.0
                api.post("/worker/shift/end", JSONObject().put("closing_cash", cash)) { res ->
                    if (!res.isSuccess) { ui.onError(res.message); return@post }
                    activeShift = null
                    activeDeviceCode = null
                    ui.onSuccess("تم إغلاق الشيفت بنجاح")
                    loadShiftAndDevices()
                    onShiftChanged()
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
    val cardShiftStart: View,
    val cardShiftActive: View,
    val tvActiveDevice: TextView,
    val tvShiftPill: TextView,
    val tvShiftStats: TextView,
    val onError: (String) -> Unit,
    val onSuccess: (String) -> Unit
)
