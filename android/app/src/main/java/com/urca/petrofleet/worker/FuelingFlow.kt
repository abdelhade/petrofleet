package com.urca.petrofleet.worker

import android.content.Context
import android.view.View
import android.widget.AdapterView
import android.widget.ArrayAdapter
import android.widget.Button
import android.widget.EditText
import android.widget.LinearLayout
import android.widget.Spinner
import android.widget.TextView
import androidx.appcompat.app.AlertDialog
import androidx.core.content.ContextCompat
import org.json.JSONArray
import org.json.JSONObject
import java.util.Locale

/**
 * FuelingFlow
 *
 * يتولى دورة التموين الكاملة:
 *   - الخطوة 1: التحقق من المركبة (verify-vehicle API)
 *   - الخطوة 2: إدخال الكمية واختيار السائق وإدخال PIN
 *   - الخطوة 3: تأكيد التموين (confirm API)
 *   - عرض إيصال النجاح
 *   - إعادة الضبط للخطوة الأولى
 */
class FuelingFlow(
    private val context: Context,
    private val api: ApiClient,
    private val session: SessionStore,
    private val gps: GpsManager,
    private val invoice: InvoiceManager,
    private val ui: FuelingUi,
    private val getCurrentUser: () -> JSONObject?,
    private val getActiveDeviceCode: () -> String?,
    private val onSuccess: () -> Unit   // يُستدعى بعد كل تموين ناجح (لتحديث ملخص الشيفت)
) {

    var verifiedVehicle: JSONObject? = null
        private set

    var currentMode: String = "nfc"

    private val driverIds = mutableListOf<Int>()

    // -------------------------------------------------------------------------
    // Mode switching
    // -------------------------------------------------------------------------

    fun switchMode(mode: String) {
        currentMode = mode
        ui.hideAlert()

        val activeBg = R.drawable.bg_btn_cobalt
        val white    = ContextCompat.getColor(context, R.color.pf_white)
        val dark     = ContextCompat.getColor(context, R.color.pf_charcoal)

        fun style(btn: Button, panel: LinearLayout, active: Boolean) {
            btn.setBackgroundResource(if (active) activeBg else android.R.color.transparent)
            btn.setTextColor(if (active) white else dark)
            panel.visibility = if (active) View.VISIBLE else View.GONE
        }
        style(ui.btnModeNfc,    ui.panelNfc,    mode == "nfc")
        style(ui.btnModeQr,     ui.panelQr,     mode == "qr")
        style(ui.btnModeManual, ui.panelManual, mode == "manual")
    }

    // -------------------------------------------------------------------------
    // Verify vehicle
    // -------------------------------------------------------------------------

    fun verify(basePayload: JSONObject) {
        ui.hideAlert()
        setGeoBadge(pending = true)

        gps.requestFresh { location ->
            if (location == null) {
                setGeoBadge(pending = false, within = false)
                ui.showAlert("يلزم الحصول على موقع GPS حديث قبل التحقق من السيارة")
                return@requestFresh
            }

            val payload = JSONObject(basePayload.toString()).apply {
                getActiveDeviceCode()?.let { put("device_code", it) }
                put("gps_lat",         location.latitude)
                put("gps_lng",         location.longitude)
                put("gps_captured_at", location.time)
            }

            api.post("/fueling/verify-vehicle", payload) { res ->
                if (!res.isSuccess) {
                    setGeoBadge(pending = false, within = false)
                    ui.showAlert(res.message)
                    return@post
                }
                val data = res.body.optJSONObject("data") ?: return@post
                verifiedVehicle = data
                renderFuelStep(data)
            }
        }
    }

    // -------------------------------------------------------------------------
    // Confirm fueling
    // -------------------------------------------------------------------------

    fun confirm() {
        val data = verifiedVehicle ?: return
        ui.hideAlert()

        val liters     = ui.etLiters.text.toString().toDoubleOrNull() ?: 0.0
        val maxAllowed = data.optDouble("max_allowed_liters", 0.0)
        val driverId   = driverIds.getOrNull(ui.spinnerDrivers.selectedItemPosition)
        val pin        = ui.etDriverPin.text.toString().trim()

        if (liters < 0.5)             { ui.showAlert("يرجى إدخال كمية لترات صحيحة (0.5 لتر على الأقل)"); return }
        if (liters > maxAllowed)       { ui.showAlert("الكمية تتجاوز الحد المتاح ($maxAllowed لتر)"); return }
        if (driverId == null)          { ui.showAlert("لا يوجد سائق محدد لهذه المركبة"); return }
        if (pin.length < 4)            { ui.showAlert("يرجى إدخال كود PIN السائق (4 إلى 6 أرقام)"); return }

        ui.requestMeterPhoto { photoFile ->
            if (photoFile == null || !photoFile.exists()) {
                ui.showAlert("يلزم تصوير شاشة العداد لتأكيد العملية")
                return@requestMeterPhoto
            }

            ui.btnConfirmFueling.isEnabled = false
            ui.btnConfirmFueling.text      = "جاري اعتماد العملية..."

            gps.requestFresh { location ->
                if (location == null) {
                    ui.btnConfirmFueling.isEnabled = true
                    ui.btnConfirmFueling.text      = "تأكيد التموين وخصم الرصيد"
                    ui.showAlert("يلزم تحديث GPS داخل المحطة قبل تأكيد التموين")
                    return@requestFresh
                }

                val vehicleId  = data.optJSONObject("vehicle")?.optInt("id") ?: 0
                val fuelTypeId = data.optJSONObject("fuel_type")?.optInt("id") ?: 0
                val method     = data.optString("verification_method", currentMode)

                val fingerprint = listOf(
                    getCurrentUser()?.optInt("id", 0) ?: 0,
                    vehicleId, fuelTypeId,
                    String.format(Locale.US, "%.2f", liters),
                    driverId, method
                ).joinToString("|")

                val fields = mapOf(
                    "idempotency_key"     to session.fuelingIdempotencyKey(fingerprint),
                    "vehicle_id"          to vehicleId.toString(),
                    "fuel_type_id"        to fuelTypeId.toString(),
                    "liters"              to liters.toString(),
                    "driver_id"           to driverId.toString(),
                    "driver_pin"          to pin,
                    "verification_method" to method,
                    "gps_lat"             to location.latitude.toString(),
                    "gps_lng"             to location.longitude.toString(),
                    "gps_captured_at"     to location.time.toString(),
                    "device_id"           to (getActiveDeviceCode() ?: "ANDROID-WORKER-APP")
                )

                api.postMultipart("/fueling/confirm", fields, "odometer_image", photoFile) { res ->
                    ui.btnConfirmFueling.isEnabled = true
                    ui.btnConfirmFueling.text      = "تأكيد التموين وخصم الرصيد"

                    if (!res.isSuccess) {
                        ui.etDriverPin.setText("")
                        ui.showAlert(res.message)
                        return@postMultipart
                    }

                    session.clearPendingFueling()
                    setGeoBadge(pending = false, within = true)
                    val tx = res.body.optJSONObject("transaction") ?: JSONObject()
                    onSuccess()
                    showReceiptDialog(tx, resetAfter = true, meterPhoto = photoFile)
                }
            }
        }
    }

    // -------------------------------------------------------------------------
    // Preset liters
    // -------------------------------------------------------------------------

    fun setPreset(liters: Double) {
        val max    = verifiedVehicle?.optDouble("max_allowed_liters", 0.0) ?: 0.0
        val clamped = liters.coerceAtMost(max)
        ui.etLiters.setText(String.format(Locale.US, "%.1f", clamped))
        updateTotalPreview()
    }

    fun updateTotalPreview() {
        val data   = verifiedVehicle ?: return
        val liters = ui.etLiters.text.toString().toDoubleOrNull() ?: 0.0
        val price  = data.optJSONObject("fuel_type")?.optDouble("price_per_liter", 0.0) ?: 0.0
        ui.tvTotalCalc.text = String.format(Locale.US, "%.2f ج.م", liters * price)
    }

    // -------------------------------------------------------------------------
    // Reset
    // -------------------------------------------------------------------------

    fun reset() {
        verifiedVehicle = null
        ui.etLiters.setText("")
        ui.etDriverPin.setText("")
        ui.stepFuel.visibility     = View.GONE
        ui.stepIdentify.visibility = View.VISIBLE
    }

    // -------------------------------------------------------------------------
    // Receipt dialog
    // -------------------------------------------------------------------------

    fun showReceiptDialog(tx: JSONObject, resetAfter: Boolean, meterPhoto: java.io.File? = null) {
        val text = buildString {
            appendLine("PETROFLEET - إيصال تموين")
            appendLine("المحطة: ${tx.optString("station_name")}")
            appendLine("الكود: ${tx.optString("transaction_code")}")
            appendLine("طريقة التحقق: ${invoice.methodLabel(tx.optString("verification_method", "nfc"))}")
            appendLine("الشركة: ${tx.optString("company_name")}")
            appendLine("اللوحة: ${tx.optString("plate_number")}")
            appendLine("السائق: ${tx.optString("driver_name")}")
            appendLine("الوقود: ${tx.optString("fuel_name")}")
            appendLine(String.format(Locale.US, "الكمية: %.1f لتر",    tx.optDouble("liters", 0.0)))
            appendLine(String.format(Locale.US, "الإجمالي: %.2f ج.م",  tx.optDouble("total_amount", 0.0)))
            if (meterPhoto != null) appendLine("📷 صورة العداد: مُلتقطة ✓")
        }

        AlertDialog.Builder(context)
            .setTitle("تمت العملية بنجاح ✓")
            .setMessage(text)
            .setPositiveButton("عملية جديدة")     { _, _ -> if (resetAfter) reset() }
            .setNeutralButton("مشاركة الفاتورة PDF") { _, _ ->
                if (resetAfter) reset()
                val intent = invoice.shareIntent(tx) { err -> ui.showAlert(err) }
                intent?.let { context.startActivity(android.content.Intent.createChooser(it, "مشاركة الفاتورة")) }
            }
            .apply {
                // زر مشاركة صورة العداد (يظهر فقط إذا كانت الصورة موجودة)
                if (meterPhoto != null && meterPhoto.exists()) {
                    setNegativeButton("مشاركة صورة العداد") { _, _ ->
                        if (resetAfter) reset()
                        shareMeterPhoto(meterPhoto, tx.optString("transaction_code"))
                    }
                }
            }
            .setCancelable(false)
            .show()
    }

    private fun shareMeterPhoto(photo: java.io.File, txCode: String) {
        try {
            val uri = androidx.core.content.FileProvider.getUriForFile(
                context, "${context.packageName}.fileprovider", photo
            )
            val intent = android.content.Intent(android.content.Intent.ACTION_SEND).apply {
                type = "image/jpeg"
                putExtra(android.content.Intent.EXTRA_STREAM, uri)
                putExtra(android.content.Intent.EXTRA_SUBJECT, "صورة عداد الوقود — $txCode")
                android.content.ClipData.newUri(context.contentResolver, "صورة العداد", uri).also { clipData = it }
                addFlags(android.content.Intent.FLAG_GRANT_READ_URI_PERMISSION)
            }
            context.startActivity(android.content.Intent.createChooser(intent, "مشاركة صورة العداد"))
        } catch (e: Exception) {
            ui.showAlert("تعذر مشاركة صورة العداد: ${e.localizedMessage ?: "خطأ"}")
        }
    }

    // -------------------------------------------------------------------------
    // Private helpers
    // -------------------------------------------------------------------------

    private fun renderFuelStep(data: JSONObject) {
        val vehicle  = data.optJSONObject("vehicle") ?: JSONObject()
        val company  = data.optJSONObject("company") ?: JSONObject()
        val fuelType = data.optJSONObject("fuel_type") ?: JSONObject()
        val geo      = data.optJSONObject("geofence") ?: JSONObject()

        ui.tvResPlate.text   = vehicle.optString("plate_number", "-")
        ui.tvResCompany.text = company.optString("name", "-")
        ui.tvResMethod.text  = invoice.methodLabel(data.optString("verification_method", currentMode))

        val price     = fuelType.optDouble("price_per_liter", 0.0)
        val maxLiters = data.optDouble("max_allowed_liters", 0.0)
        val remDaily  = vehicle.optDouble("remaining_daily", 0.0)
        ui.tvResFuelMeta.text = String.format(
            Locale.US,
            "الوقود: %s (%.2f ج.م/لتر) • الحد المتاح: %.1f لتر • المتبقي اليوم: %.1f لتر",
            fuelType.optString("name", "-"), price, maxLiters, remDaily
        )

        val within = geo.optBoolean("is_within_geofence", true)
        setGeoBadge(pending = false, within = within)

        driverIds.clear()
        val driverNames = mutableListOf<String>()
        val drivers = data.optJSONArray("eligible_drivers") ?: JSONArray()
        for (i in 0 until drivers.length()) {
            val d = drivers.optJSONObject(i) ?: continue
            driverIds.add(d.optInt("id"))
            driverNames.add(d.optString("name"))
        }
        if (driverNames.isEmpty()) driverNames.add("لا يوجد سائق مصرح له")
        ui.spinnerDrivers.adapter = ArrayAdapter(
            context, android.R.layout.simple_spinner_dropdown_item, driverNames
        )

        ui.etLiters.setText("")
        ui.etDriverPin.setText("")
        ui.tvTotalCalc.text = "0.00 ج.م"

        ui.stepIdentify.visibility = View.GONE
        ui.stepFuel.visibility     = View.VISIBLE
    }

    private fun setGeoBadge(pending: Boolean = false, within: Boolean = true) {
        when {
            pending -> {
                ui.tvGeoBadge.text = "جارٍ التحقق"
                ui.tvGeoBadge.setBackgroundResource(R.drawable.bg_pill_amber)
                ui.tvGeoBadge.setTextColor(ContextCompat.getColor(context, R.color.pf_amber))
            }
            within -> {
                ui.tvGeoBadge.text = "داخل النطاق ✓"
                ui.tvGeoBadge.setBackgroundResource(R.drawable.bg_pill_emerald)
                ui.tvGeoBadge.setTextColor(ContextCompat.getColor(context, R.color.pf_emerald))
            }
            else -> {
                ui.tvGeoBadge.text = "لم يتم التحقق"
                ui.tvGeoBadge.setBackgroundResource(R.drawable.bg_pill_amber)
                ui.tvGeoBadge.setTextColor(ContextCompat.getColor(context, R.color.pf_amber))
            }
        }
    }
}

/**
 * FuelingUi — حزمة عناصر الواجهة التي يحتاجها FuelingFlow.
 */
data class FuelingUi(
    val stepIdentify: LinearLayout,
    val stepFuel: LinearLayout,
    val btnModeNfc: Button,
    val btnModeQr: Button,
    val btnModeManual: Button,
    val panelNfc: LinearLayout,
    val panelQr: LinearLayout,
    val panelManual: LinearLayout,
    val tvResPlate: TextView,
    val tvResCompany: TextView,
    val tvResMethod: TextView,
    val tvResFuelMeta: TextView,
    val tvTotalCalc: TextView,
    val etLiters: EditText,
    val spinnerDrivers: Spinner,
    val etDriverPin: EditText,
    val btnConfirmFueling: Button,
    val tvGeoBadge: TextView,
    val showAlert: (String) -> Unit,
    val hideAlert: () -> Unit,
    // يُستدعى بعد نجاح التموين؛ يفتح الكاميرا للتصوير ثم يستدعي callback بملف الصورة (أو null لو رُفض)
    val requestMeterPhoto: (callback: (java.io.File?) -> Unit) -> Unit
)
