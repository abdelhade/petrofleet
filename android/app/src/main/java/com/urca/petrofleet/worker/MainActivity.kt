package com.urca.petrofleet.worker

import android.Manifest
import android.content.Intent
import android.content.pm.PackageManager
import android.location.Location
import android.os.Bundle
import android.text.Editable
import android.text.TextWatcher
import android.view.View
import android.widget.AdapterView
import android.widget.ArrayAdapter
import android.widget.Button
import android.widget.EditText
import android.widget.LinearLayout
import android.widget.Spinner
import android.widget.TextView
import androidx.activity.result.contract.ActivityResultContracts
import androidx.appcompat.app.AlertDialog
import androidx.appcompat.app.AppCompatActivity
import androidx.appcompat.app.AppCompatDelegate
import androidx.core.content.ContextCompat
import com.journeyapps.barcodescanner.ScanContract
import com.journeyapps.barcodescanner.ScanOptions
import org.json.JSONArray
import org.json.JSONObject
import android.os.Handler
import android.os.Looper
import java.util.Locale

/**
 * MainActivity — واجهة عامل المحطة.
 *
 * المسؤوليات الوحيدة لهذا الملف:
 *   1. ربط Views من XML
 *   2. إعداد Listeners وتوصيلها بالـ Managers
 *   3. تهيئة الـ Managers وحقن التبعيات
 *   4. إدارة دورة حياة Activity (onResume / onPause)
 *
 * كل المنطق الفعلي موزَّع على:
 *   - [GpsManager]     — GPS وطزاجة الموقع
 *   - [NfcReader]      — قراءة بطاقات NFC
 *   - [ShiftManager]   — إدارة الشيفت وجهاز POS
 *   - [FuelingFlow]    — دورة التحقق والتأكيد والإيصال
 *   - [InvoiceManager] — بناء PDF الفاتورة
 */
class MainActivity : AppCompatActivity() {

    // -------------------------------------------------------------------------
    // Dependencies
    // -------------------------------------------------------------------------
    private lateinit var session: SessionStore
    private lateinit var api: ApiClient
    private lateinit var gps: GpsManager
    private lateinit var nfc: NfcReader
    private lateinit var shift: ShiftManager
    private lateinit var fueling: FuelingFlow
    private lateinit var invoice: InvoiceManager

    // -------------------------------------------------------------------------
    // State
    // -------------------------------------------------------------------------
    private var currentUser: JSONObject? = null
    private var gpsLocation: Location? = null
    private var locationPermissionRequested = false

    private val quickNfcUids    = mutableListOf<String>()
    private val quickQrPayloads = mutableListOf<String>()
    private val searchHandler   = Handler(Looper.getMainLooper())
    private var searchRunnable: Runnable? = null

    // حالة تصوير العداد: الملف المؤقت + الـ callback ينتظر النتيجة
    private var pendingMeterPhotoFile: java.io.File? = null
    private var pendingMeterPhotoCallback: ((java.io.File?) -> Unit)? = null

    // -------------------------------------------------------------------------
    // Views
    // -------------------------------------------------------------------------
    private lateinit var tvStationName: TextView
    private lateinit var tvWorkerName: TextView
    private lateinit var tvShiftPill: TextView
    private lateinit var tvAlert: TextView
    private lateinit var tvGpsCoords: TextView
    private lateinit var tvGeoBadge: TextView

    private lateinit var sectionPos: LinearLayout
    private lateinit var sectionHistory: LinearLayout
    private lateinit var layoutHistoryList: LinearLayout
    private lateinit var btnTabPos: Button
    private lateinit var btnTabHistory: Button

    private lateinit var cardShiftStart: LinearLayout
    private lateinit var cardShiftActive: LinearLayout
    private lateinit var tvActiveDevice: TextView
    private lateinit var tvShiftStats: TextView
    private lateinit var tvShiftOpeningMeter: TextView
    private lateinit var spinnerDevices: Spinner
    private lateinit var etOpeningCash: EditText
    private lateinit var etOpeningMeter: EditText

    private lateinit var stepIdentify: LinearLayout
    private lateinit var stepFuel: LinearLayout
    private lateinit var btnModeNfc: Button
    private lateinit var btnModeQr: Button
    private lateinit var btnModeManual: Button
    private lateinit var panelNfc: LinearLayout
    private lateinit var panelQr: LinearLayout
    private lateinit var panelManual: LinearLayout

    private lateinit var tvNfcHardwareStatus: TextView
    private lateinit var etNfcUid: EditText
    private lateinit var spinnerQuickNfc: Spinner
    private lateinit var etQrPayload: EditText
    private lateinit var spinnerQuickQr: Spinner
    private lateinit var etManualPlate: EditText
    private lateinit var layoutManualResults: LinearLayout

    private lateinit var tvResPlate: TextView
    private lateinit var tvResCompany: TextView
    private lateinit var tvResMethod: TextView
    private lateinit var tvResFuelMeta: TextView
    private lateinit var tvTotalCalc: TextView
    private lateinit var etLiters: EditText
    private lateinit var spinnerDrivers: Spinner
    private lateinit var etDriverPin: EditText
    private lateinit var btnConfirmFueling: Button

    // -------------------------------------------------------------------------
    // Activity results
    // -------------------------------------------------------------------------
    private val qrLauncher = registerForActivityResult(ScanContract()) { result ->
        val contents = result.contents?.trim() ?: return@registerForActivityResult
        if (contents.isNotEmpty()) {
            etQrPayload.setText(contents)
            fueling.verify(JSONObject().put("method", "qr").put("qr_payload", contents))
        }
    }

    private val cameraPermLauncher = registerForActivityResult(
        ActivityResultContracts.RequestPermission()
    ) { granted ->
        if (granted) launchQrScanner()
        else showAlert("يلزم منح صلاحية الكاميرا لمسح رمز QR")
    }

    // Launcher لالتقاط صورة العداد بعد نجاح التموين
    private val meterPhotoLauncher = registerForActivityResult(
        ActivityResultContracts.TakePicture()
    ) { saved ->
        val cb   = pendingMeterPhotoCallback
        val file = pendingMeterPhotoFile
        pendingMeterPhotoCallback = null
        pendingMeterPhotoFile     = null
        // saved=true: الصورة مُلتقطة وحُفظت في الملف المؤقت
        cb?.invoke(if (saved && file != null && file.exists()) file else null)
    }

    // Launcher لطلب إذن الكاميرا قبل التصوير
    private val meterPhotoPermLauncher = registerForActivityResult(
        ActivityResultContracts.RequestPermission()
    ) { granted ->
        if (granted) {
            // أعد المحاولة بعد منح الإذن
            launchMeterCamera()
        } else {
            val cb = pendingMeterPhotoCallback
            pendingMeterPhotoCallback = null
            pendingMeterPhotoFile     = null
            cb?.invoke(null) // تابع بدون صورة
        }
    }

    private val locationPermLauncher = registerForActivityResult(
        ActivityResultContracts.RequestMultiplePermissions()
    ) { grants ->
        if (grants.values.any { it }) gps.requestFresh { loc -> updateGpsDisplay(loc) }
        else locationPermissionRequested = false
    }

    // -------------------------------------------------------------------------
    // Lifecycle
    // -------------------------------------------------------------------------

    override fun onCreate(savedInstanceState: Bundle?) {
        AppCompatDelegate.setDefaultNightMode(AppCompatDelegate.MODE_NIGHT_NO)
        super.onCreate(savedInstanceState)

        session = SessionStore(this)
        if (session.token.isNullOrBlank()) { redirectToLogin(); return }

        if (!AppKind.allowsWorkerScreen || !AppKind.allowed(session.userJson)) {
            session.clearAuth(); redirectToLogin(); return
        }
        if (AppKind.hasAnyRole(session.userJson, "driver")) {
            startActivity(Intent(this, DriverActivity::class.java)); finish(); return
        }

        setContentView(R.layout.activity_main)
        api     = ApiClient(session)
        invoice = InvoiceManager(this)
        gps     = GpsManager(this)
        nfc     = NfcReader(android.nfc.NfcAdapter.getDefaultAdapter(this)) { uid ->
            runOnUiThread {
                fueling.switchMode("nfc")
                etNfcUid.setText(uid)
                fueling.verify(JSONObject().put("method", "nfc").put("tag_uid", uid))
            }
        }

        bindViews()
        initManagers()
        setupListeners()
        tvNfcHardwareStatus.text = nfc.statusMessage()
        loadInitialData()
    }

    override fun onResume() { super.onResume(); nfc.enable(this) }
    override fun onPause()  { super.onPause();  nfc.disable(this) }

    // -------------------------------------------------------------------------
    // Init
    // -------------------------------------------------------------------------

    private fun initManagers() {
        shift = ShiftManager(
            context        = this,
            api            = api,
            ui             = ShiftUi(
                spinnerDevices      = spinnerDevices,
                etOpeningCash       = etOpeningCash,
                etOpeningMeter      = etOpeningMeter,
                cardShiftStart      = cardShiftStart,
                cardShiftActive     = cardShiftActive,
                tvActiveDevice      = tvActiveDevice,
                tvShiftPill         = tvShiftPill,
                tvShiftStats        = tvShiftStats,
                tvShiftOpeningMeter = tvShiftOpeningMeter,
                onError             = ::showAlert,
                onSuccess           = ::showSuccess,
                requestMeterPhoto   = ::requestMeterPhotoWithText
            ),
            onShiftChanged = { fueling.reset() }
        )

        fueling = FuelingFlow(
            context            = this,
            api                = api,
            session            = session,
            gps                = gps,
            invoice            = invoice,
            ui                 = FuelingUi(
                stepIdentify     = stepIdentify,
                stepFuel         = stepFuel,
                btnModeNfc       = btnModeNfc,
                btnModeQr        = btnModeQr,
                btnModeManual    = btnModeManual,
                panelNfc         = panelNfc,
                panelQr          = panelQr,
                panelManual      = panelManual,
                tvResPlate       = tvResPlate,
                tvResCompany     = tvResCompany,
                tvResMethod      = tvResMethod,
                tvResFuelMeta    = tvResFuelMeta,
                tvTotalCalc      = tvTotalCalc,
                etLiters         = etLiters,
                spinnerDrivers   = spinnerDrivers,
                etDriverPin      = etDriverPin,
                btnConfirmFueling= btnConfirmFueling,
                tvGeoBadge       = tvGeoBadge,
                showAlert        = ::showAlert,
                hideAlert        = ::hideAlert,
                requestMeterPhoto= ::requestMeterPhoto
            ),
            getCurrentUser     = { currentUser },
            getActiveDeviceCode= { shift.activeDeviceCode },
            onSuccess          = { shift.refreshSummary() }
        )
    }

    // -------------------------------------------------------------------------
    // Load data
    // -------------------------------------------------------------------------

    private fun loadInitialData() {
        api.get("/auth/me") { res ->
            if (!res.isSuccess) {
                if (res.httpCode == 401) { session.clearAuth(); redirectToLogin() }
                else showAlert(res.message)
                return@get
            }

            val user = res.body.optJSONObject("user")
            if (user == null || !AppKind.hasAnyPermission(user, "worker.operate", "shifts.view", "shifts.create", "transactions.create")) {
                AlertDialog.Builder(this)
                    .setTitle("غير مصرح")
                    .setMessage("هذا الحساب لا يملك صلاحية تشغيل واجهة العامل.")
                    .setPositiveButton("عودة لتسجيل الدخول") { _, _ ->
                        session.clearAuth(); redirectToLogin()
                    }
                    .setCancelable(false).show()
                return@get
            }

            currentUser = user
            session.userJson = user
            tvWorkerName.text   = user.optString("full_name", "عامل المحطة")
            tvStationName.text  = user.optJSONObject("station")
                ?.optString("name", user.optString("station_name", "محطة الوقود"))
                ?: user.optString("station_name", "محطة الوقود")

            requestLocationPermissionIfNeeded()
            shift.loadShiftAndDevices()
            searchVehicles("", populateQuickSelects = true)
        }
    }

    // -------------------------------------------------------------------------
    // GPS display
    // -------------------------------------------------------------------------

    private fun requestLocationPermissionIfNeeded() {
        val fine   = ContextCompat.checkSelfPermission(this, Manifest.permission.ACCESS_FINE_LOCATION) == PackageManager.PERMISSION_GRANTED
        val coarse = ContextCompat.checkSelfPermission(this, Manifest.permission.ACCESS_COARSE_LOCATION) == PackageManager.PERMISSION_GRANTED
        if (fine || coarse) {
            gps.requestFresh { loc -> updateGpsDisplay(loc) }
        } else if (!locationPermissionRequested) {
            locationPermissionRequested = true
            locationPermLauncher.launch(arrayOf(
                Manifest.permission.ACCESS_FINE_LOCATION,
                Manifest.permission.ACCESS_COARSE_LOCATION
            ))
        }
    }

    private fun updateGpsDisplay(location: Location?) {
        gpsLocation = location
        if (location == null || !GpsManager.isFresh(location)) {
            tvGpsCoords.text = "الموقع غير متاح؛ يلزم GPS حديث"
            tvGeoBadge.text  = "GPS مطلوب"
            tvGeoBadge.setBackgroundResource(R.drawable.bg_pill_amber)
            tvGeoBadge.setTextColor(ContextCompat.getColor(this, R.color.pf_amber))
        } else {
            tvGpsCoords.text = String.format(Locale.US, "%.5f, %.5f (موقع مباشر)",
                location.latitude, location.longitude)
            tvGeoBadge.text  = "الموقع محدث"
            tvGeoBadge.setBackgroundResource(R.drawable.bg_pill_amber)
            tvGeoBadge.setTextColor(ContextCompat.getColor(this, R.color.pf_amber))
        }
    }

    // -------------------------------------------------------------------------
    // Vehicle search
    // -------------------------------------------------------------------------

    private fun searchVehicles(query: String, populateQuickSelects: Boolean) {
        val encoded = java.net.URLEncoder.encode(query, "UTF-8")
        api.get("/fueling/vehicles/search?q=$encoded") { res ->
            if (!res.isSuccess) return@get
            val arr = res.body.optJSONArray("data") ?: JSONArray()

            if (populateQuickSelects) populateQuickSelects(arr)
            renderManualResults(arr)
        }
    }

    private fun populateQuickSelects(arr: JSONArray) {
        quickNfcUids.clear(); quickNfcUids.add("")
        quickQrPayloads.clear(); quickQrPayloads.add("")
        val nfcLabels = mutableListOf("-- اختيار بطاقة NFC --")
        val qrLabels  = mutableListOf("-- اختيار سيارة لتجربة QR --")

        for (i in 0 until arr.length()) {
            val v = arr.optJSONObject(i) ?: continue
            val plate = v.optString("plate_number"); val fuel = v.optString("fuel_type_name")
            val tagUid = v.optString("tag_uid")
            if (tagUid.isNotEmpty() && tagUid != "null") {
                quickNfcUids.add(tagUid)
                nfcLabels.add("$plate — $fuel ($tagUid)")
            }
            val qr = v.optString("qr_payload")
            if (qr.isNotEmpty()) {
                quickQrPayloads.add(qr)
                qrLabels.add("$plate — ${v.optString("company_name")}")
            }
        }
        spinnerQuickNfc.adapter = ArrayAdapter(this, android.R.layout.simple_spinner_dropdown_item, nfcLabels)
        spinnerQuickQr.adapter  = ArrayAdapter(this, android.R.layout.simple_spinner_dropdown_item, qrLabels)
    }

    private fun renderManualResults(arr: JSONArray) {
        layoutManualResults.removeAllViews()
        if (arr.length() == 0) {
            layoutManualResults.addView(TextView(this).apply {
                text = "لا توجد مركبات مطابقة"; textSize = 12f
                setPadding(8, 16, 8, 16)
                setTextColor(ContextCompat.getColor(this@MainActivity, R.color.pf_text_secondary))
            })
            return
        }
        for (i in 0 until arr.length()) {
            val v = arr.optJSONObject(i) ?: continue
            layoutManualResults.addView(Button(this).apply {
                text = "${v.optString("plate_number")} • ${v.optString("company_name")} (${v.optString("fuel_type_name")})"
                textSize = 12f; isAllCaps = false
                setBackgroundResource(R.drawable.bg_input)
                setTextColor(ContextCompat.getColor(this@MainActivity, R.color.pf_charcoal))
                layoutParams = LinearLayout.LayoutParams(
                    LinearLayout.LayoutParams.MATCH_PARENT, LinearLayout.LayoutParams.WRAP_CONTENT
                ).apply { topMargin = 10 }
                setPadding(24, 18, 24, 18)
                setOnClickListener {
                    fueling.verify(JSONObject().put("method", "manual").put("vehicle_id", v.optInt("id")))
                }
            })
        }
    }

    // -------------------------------------------------------------------------
    // History tab
    // -------------------------------------------------------------------------

    private fun switchBottomTab(history: Boolean) {
        sectionPos.visibility     = if (history) View.GONE else View.VISIBLE
        sectionHistory.visibility = if (history) View.VISIBLE else View.GONE
        val blue  = ContextCompat.getColor(this, R.color.pf_cobalt)
        val muted = ContextCompat.getColor(this, R.color.pf_text_secondary)
        btnTabPos.setBackgroundResource(if (!history) R.color.pf_cobalt_soft else R.color.pf_white)
        btnTabPos.setTextColor(if (!history) blue else muted)
        btnTabHistory.setBackgroundResource(if (history) R.color.pf_cobalt_soft else R.color.pf_white)
        btnTabHistory.setTextColor(if (history) blue else muted)
        if (history) loadHistory()
    }

    private fun loadHistory() {
        api.get("/worker/history?limit=30") { res ->
            layoutHistoryList.removeAllViews()
            val arr = res.body.optJSONObject("data")?.optJSONArray("data") ?: JSONArray()
            if (arr.length() == 0) {
                layoutHistoryList.addView(TextView(this).apply {
                    text = "لا توجد عمليات مسجلة بعد"; textSize = 12f
                    setPadding(16, 24, 16, 24)
                    setTextColor(ContextCompat.getColor(this@MainActivity, R.color.pf_text_secondary))
                })
                return@get
            }
            for (i in 0 until arr.length()) {
                val tx     = arr.optJSONObject(i) ?: continue
                val plate  = tx.optJSONObject("vehicle")?.optString("plate_number") ?: "-"
                val fuel   = tx.optJSONObject("fuel_type")?.optString("name") ?: ""
                val method = invoice.methodLabel(tx.optString("verification_method", "nfc"))
                val amount = tx.optDouble("total_amount", 0.0)
                val liters = tx.optDouble("liters", 0.0)

                layoutHistoryList.addView(Button(this).apply {
                    text = String.format(Locale.US, "%s (%s) • %s\n%.1f لتر — %.2f ج.م",
                        plate, method, tx.optString("transaction_code"), liters, amount)
                    textSize = 12f; isAllCaps = false
                    setBackgroundResource(R.drawable.bg_card)
                    setTextColor(ContextCompat.getColor(this@MainActivity, R.color.pf_charcoal))
                    layoutParams = LinearLayout.LayoutParams(
                        LinearLayout.LayoutParams.MATCH_PARENT, LinearLayout.LayoutParams.WRAP_CONTENT
                    ).apply { bottomMargin = 14 }
                    setPadding(26, 20, 26, 20)
                    setOnClickListener {
                        fueling.showReceiptDialog(JSONObject().apply {
                            put("station_name",        tx.optJSONObject("station")?.optString("name", "") ?: "")
                            put("transaction_code",    tx.optString("transaction_code"))
                            put("verification_method", tx.optString("verification_method", "nfc"))
                            put("company_name",        "-")
                            put("plate_number",        plate)
                            put("driver_name",         tx.optJSONObject("driver")?.optString("name", "-") ?: "-")
                            put("fuel_name",           fuel)
                            put("liters",              liters)
                            put("total_amount",        amount)
                        }, resetAfter = false)
                    }
                })
            }
        }
    }

    // -------------------------------------------------------------------------
    // QR scanner
    // -------------------------------------------------------------------------

    private fun openQrScannerWithPermission() {
        if (ContextCompat.checkSelfPermission(this, Manifest.permission.CAMERA) == PackageManager.PERMISSION_GRANTED)
            launchQrScanner()
        else
            cameraPermLauncher.launch(Manifest.permission.CAMERA)
    }

    private fun launchQrScanner() = qrLauncher.launch(ScanOptions().apply {
        setDesiredBarcodeFormats(ScanOptions.QR_CODE)
        setPrompt("وجّه الكاميرا نحو رمز QR الخاص بالسيارة")
        setBeepEnabled(true); setOrientationLocked(false)
    })

    // -------------------------------------------------------------------------
    // Meter photo capture
    // -------------------------------------------------------------------------

    /**
     * يُظهر dialog تعليمات ثم يفتح الكاميرا لالتقاط صورة شاشة العداد.
     * يستدعي [callback] بملف الصورة (أو null لو أُلغي/رُفض).
     */
    private fun requestMeterPhoto(callback: (java.io.File?) -> Unit) {
        requestMeterPhotoWithText(
            "📷 صوّر شاشة العداد",
            "التقط صورة واضحة لشاشة عداد الوقود (البنزينة) بعد انتهاء التموين.\n\nتأكد من ظهور القراءة كاملةً في الصورة.",
            callback
        )
    }

    private fun requestMeterPhotoWithText(
        title: String,
        message: String,
        callback: (java.io.File?) -> Unit
    ) {
        AlertDialog.Builder(this)
            .setTitle(title)
            .setMessage(message)
            .setPositiveButton("فتح الكاميرا") { _, _ ->
                pendingMeterPhotoCallback = callback
                if (ContextCompat.checkSelfPermission(this, Manifest.permission.CAMERA)
                    == PackageManager.PERMISSION_GRANTED
                ) {
                    launchMeterCamera()
                } else {
                    meterPhotoPermLauncher.launch(Manifest.permission.CAMERA)
                }
            }
            .setNegativeButton("إلغاء") { _, _ ->
                callback(null)
            }
            .setCancelable(false)
            .show()
    }

    private fun launchMeterCamera() {
        try {
            val dir = java.io.File(cacheDir, "meter_photos")
            if (!dir.isDirectory) dir.mkdirs()
            val photo = java.io.File(dir, "meter_${System.currentTimeMillis()}.jpg")
            pendingMeterPhotoFile = photo
            val uri = androidx.core.content.FileProvider.getUriForFile(
                this, "${packageName}.fileprovider", photo
            )
            meterPhotoLauncher.launch(uri)
        } catch (e: Exception) {
            val cb = pendingMeterPhotoCallback
            pendingMeterPhotoCallback = null
            pendingMeterPhotoFile     = null
            cb?.invoke(null)
        }
    }

    // -------------------------------------------------------------------------
    // Listeners
    // -------------------------------------------------------------------------

    private fun setupListeners() {
        findViewById<Button>(R.id.btnLogout).setOnClickListener { logout() }
        findViewById<Button>(R.id.btnStartShift).setOnClickListener { shift.startShift() }
        findViewById<Button>(R.id.btnEndShift).setOnClickListener   { shift.promptEndShift() }

        btnModeNfc.setOnClickListener    { fueling.switchMode("nfc") }
        btnModeQr.setOnClickListener     { fueling.switchMode("qr") }
        btnModeManual.setOnClickListener { fueling.switchMode("manual") }

        findViewById<Button>(R.id.btnVerifyNfc).setOnClickListener {
            val uid = etNfcUid.text.toString().trim()
            if (uid.isEmpty()) { showAlert("يرجى تمرير بطاقة NFC أو إدخال الكود"); return@setOnClickListener }
            fueling.verify(JSONObject().put("method", "nfc").put("tag_uid", uid))
        }

        findViewById<Button>(R.id.btnScanQrCamera).setOnClickListener { openQrScannerWithPermission() }

        findViewById<Button>(R.id.btnVerifyQr).setOnClickListener {
            val qr = etQrPayload.text.toString().trim()
            if (qr.isEmpty()) { showAlert("يرجى مسح رمز QR أو إدخال الكود"); return@setOnClickListener }
            fueling.verify(JSONObject().put("method", "qr").put("qr_payload", qr))
        }

        findViewById<Button>(R.id.btnVerifyManual).setOnClickListener {
            val plate = etManualPlate.text.toString().trim()
            if (plate.isEmpty()) { showAlert("يرجى إدخال رقم لوحة السيارة"); return@setOnClickListener }
            fueling.verify(JSONObject().put("method", "manual").put("plate_number", plate))
        }

        etManualPlate.addTextChangedListener(object : TextWatcher {
            override fun beforeTextChanged(s: CharSequence?, start: Int, count: Int, after: Int) {}
            override fun onTextChanged(s: CharSequence?, start: Int, before: Int, count: Int) {}
            override fun afterTextChanged(s: Editable?) {
                searchRunnable?.let { searchHandler.removeCallbacks(it) }
                val q = s?.toString()?.trim().orEmpty()
                searchRunnable = Runnable { searchVehicles(q, populateQuickSelects = false) }
                searchHandler.postDelayed(searchRunnable!!, 250)
            }
        })

        spinnerQuickNfc.onItemSelectedListener = object : AdapterView.OnItemSelectedListener {
            override fun onItemSelected(p: AdapterView<*>?, v: View?, pos: Int, id: Long) {
                quickNfcUids.getOrNull(pos)?.takeIf { it.isNotEmpty() }?.let { etNfcUid.setText(it) }
            }
            override fun onNothingSelected(p: AdapterView<*>?) {}
        }

        spinnerQuickQr.onItemSelectedListener = object : AdapterView.OnItemSelectedListener {
            override fun onItemSelected(p: AdapterView<*>?, v: View?, pos: Int, id: Long) {
                quickQrPayloads.getOrNull(pos)?.takeIf { it.isNotEmpty() }?.let { etQrPayload.setText(it) }
            }
            override fun onNothingSelected(p: AdapterView<*>?) {}
        }

        findViewById<Button>(R.id.btnChangeVehicle).setOnClickListener { fueling.reset() }
        findViewById<Button>(R.id.btnPreset20).setOnClickListener  { fueling.setPreset(20.0) }
        findViewById<Button>(R.id.btnPreset40).setOnClickListener  { fueling.setPreset(40.0) }
        findViewById<Button>(R.id.btnPreset60).setOnClickListener  { fueling.setPreset(60.0) }
        findViewById<Button>(R.id.btnPresetMax).setOnClickListener {
            fueling.setPreset(fueling.verifiedVehicle?.optDouble("max_allowed_liters", 0.0) ?: 0.0)
        }

        etLiters.addTextChangedListener(object : TextWatcher {
            override fun beforeTextChanged(s: CharSequence?, start: Int, count: Int, after: Int) {}
            override fun onTextChanged(s: CharSequence?, start: Int, before: Int, count: Int) {}
            override fun afterTextChanged(s: Editable?) { fueling.updateTotalPreview() }
        })

        btnConfirmFueling.setOnClickListener { fueling.confirm() }
        btnTabPos.setOnClickListener         { switchBottomTab(history = false) }
        btnTabHistory.setOnClickListener     { switchBottomTab(history = true) }
        findViewById<Button>(R.id.btnRefreshHistory).setOnClickListener { loadHistory() }
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    private fun hasPermission(user: JSONObject, permission: String): Boolean {
        val permissions = user.optJSONArray("permissions") ?: return false
        return (0 until permissions.length()).any { permissions.optString(it) == permission }
    }

    private fun showAlert(message: String) {
        tvAlert.setBackgroundResource(R.drawable.bg_pill_amber)
        tvAlert.setTextColor(ContextCompat.getColor(this, R.color.pf_red))
        tvAlert.text = message
        tvAlert.visibility = View.VISIBLE
    }

    private fun showSuccess(message: String) {
        tvAlert.setBackgroundResource(R.drawable.bg_pill_emerald)
        tvAlert.setTextColor(ContextCompat.getColor(this, R.color.pf_emerald))
        tvAlert.text = message
        tvAlert.visibility = View.VISIBLE
    }

    private fun hideAlert() { tvAlert.visibility = View.GONE }

    private fun logout() {
        api.post("/auth/logout", JSONObject()) { session.clearAuth(); redirectToLogin() }
    }

    private fun redirectToLogin() {
        startActivity(Intent(this, LoginActivity::class.java)); finish()
    }

    // -------------------------------------------------------------------------
    // bindViews
    // -------------------------------------------------------------------------

    private fun bindViews() {
        tvStationName = findViewById(R.id.tvStationName)
        tvWorkerName  = findViewById(R.id.tvWorkerName)
        tvShiftPill   = findViewById(R.id.tvShiftPill)
        tvAlert       = findViewById(R.id.tvAlert)
        tvGpsCoords   = findViewById(R.id.tvGpsCoords)
        tvGeoBadge    = findViewById(R.id.tvGeoBadge)

        sectionPos          = findViewById(R.id.sectionPos)
        sectionHistory      = findViewById(R.id.sectionHistory)
        layoutHistoryList   = findViewById(R.id.layoutHistoryList)
        btnTabPos           = findViewById(R.id.btnTabPos)
        btnTabHistory       = findViewById(R.id.btnTabHistory)

        cardShiftStart  = findViewById(R.id.cardShiftStart)
        cardShiftActive = findViewById(R.id.cardShiftActive)
        tvActiveDevice      = findViewById(R.id.tvActiveDevice)
        tvShiftStats        = findViewById(R.id.tvShiftStats)
        tvShiftOpeningMeter = findViewById(R.id.tvShiftOpeningMeter)
        spinnerDevices      = findViewById(R.id.spinnerDevices)
        etOpeningCash       = findViewById(R.id.etOpeningCash)
        etOpeningMeter      = findViewById(R.id.etOpeningMeter)

        stepIdentify    = findViewById(R.id.stepIdentify)
        stepFuel        = findViewById(R.id.stepFuel)
        btnModeNfc      = findViewById(R.id.btnModeNfc)
        btnModeQr       = findViewById(R.id.btnModeQr)
        btnModeManual   = findViewById(R.id.btnModeManual)
        panelNfc        = findViewById(R.id.panelNfc)
        panelQr         = findViewById(R.id.panelQr)
        panelManual     = findViewById(R.id.panelManual)

        tvNfcHardwareStatus = findViewById(R.id.tvNfcHardwareStatus)
        etNfcUid            = findViewById(R.id.etNfcUid)
        spinnerQuickNfc     = findViewById(R.id.spinnerQuickNfc)
        etQrPayload         = findViewById(R.id.etQrPayload)
        spinnerQuickQr      = findViewById(R.id.spinnerQuickQr)
        etManualPlate       = findViewById(R.id.etManualPlate)
        layoutManualResults = findViewById(R.id.layoutManualResults)

        tvResPlate       = findViewById(R.id.tvResPlate)
        tvResCompany     = findViewById(R.id.tvResCompany)
        tvResMethod      = findViewById(R.id.tvResMethod)
        tvResFuelMeta    = findViewById(R.id.tvResFuelMeta)
        tvTotalCalc      = findViewById(R.id.tvTotalCalc)
        etLiters         = findViewById(R.id.etLiters)
        spinnerDrivers   = findViewById(R.id.spinnerDrivers)
        etDriverPin      = findViewById(R.id.etDriverPin)
        btnConfirmFueling= findViewById(R.id.btnConfirmFueling)
    }
}
