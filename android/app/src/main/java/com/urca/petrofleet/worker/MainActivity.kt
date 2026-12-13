package com.urca.petrofleet.worker

import android.Manifest
import android.content.ClipData
import android.content.Intent
import android.content.pm.PackageManager
import android.graphics.Canvas
import android.graphics.Color
import android.graphics.Paint
import android.graphics.Typeface
import android.graphics.pdf.PdfDocument
import android.location.Location
import android.location.LocationListener
import android.location.LocationManager
import android.nfc.NdefMessage
import android.nfc.NfcAdapter
import android.nfc.Tag
import android.nfc.tech.Ndef
import android.os.Bundle
import android.os.Build
import android.os.CancellationSignal
import android.os.Handler
import android.os.Looper
import android.text.Editable
import android.text.InputType
import android.text.Layout
import android.text.StaticLayout
import android.text.TextDirectionHeuristics
import android.text.TextPaint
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
import androidx.core.content.FileProvider
import com.journeyapps.barcodescanner.ScanContract
import com.journeyapps.barcodescanner.ScanOptions
import org.json.JSONArray
import org.json.JSONObject
import java.io.File
import java.io.FileOutputStream
import java.io.IOException
import java.nio.charset.Charset
import java.util.Locale

class MainActivity : AppCompatActivity(), NfcAdapter.ReaderCallback {

    private lateinit var session: SessionStore
    private lateinit var api: ApiClient
    private var nfcAdapter: NfcAdapter? = null

    private var currentUser: JSONObject? = null
    private var activeShift: JSONObject? = null
    private var activeDeviceCode: String? = null
    private var verifiedVehicle: JSONObject? = null
    private var currentMode: String = "nfc"
    private var gpsLat: Double? = null
    private var gpsLng: Double? = null
    private var gpsCapturedAt: Long? = null
    private var locationPermissionRequested = false

    private val deviceCodes = mutableListOf<String>()
    private val quickNfcUids = mutableListOf<String>()
    private val quickQrPayloads = mutableListOf<String>()
    private val driverIds = mutableListOf<Int>()

    private val searchHandler = Handler(Looper.getMainLooper())
    private var searchRunnable: Runnable? = null

    private lateinit var tvStationName: TextView
    private lateinit var tvWorkerName: TextView
    private lateinit var tvShiftPill: TextView
    private lateinit var tvAlert: TextView

    private lateinit var sectionPos: LinearLayout
    private lateinit var sectionHistory: LinearLayout
    private lateinit var cardShiftStart: LinearLayout
    private lateinit var cardShiftActive: LinearLayout
    private lateinit var tvActiveDevice: TextView
    private lateinit var tvShiftStats: TextView
    private lateinit var spinnerDevices: Spinner
    private lateinit var etOpeningCash: EditText

    private lateinit var tvGpsCoords: TextView
    private lateinit var tvGeoBadge: TextView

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

    private lateinit var layoutHistoryList: LinearLayout
    private lateinit var btnTabPos: Button
    private lateinit var btnTabHistory: Button

    private val qrLauncher = registerForActivityResult(ScanContract()) { result ->
        val contents = result.contents?.trim()
        if (!contents.isNullOrEmpty()) {
            etQrPayload.setText(contents)
            verifyVehicle(JSONObject().put("method", "qr").put("qr_payload", contents))
        }
    }

    private val cameraPermLauncher = registerForActivityResult(
        ActivityResultContracts.RequestPermission()
    ) { granted ->
        if (granted) {
            launchQrScanner()
        } else {
            showAlert("يلزم منح صلاحية الكاميرا لمسح رمز QR")
        }
    }

    private val locationPermLauncher = registerForActivityResult(
        ActivityResultContracts.RequestMultiplePermissions()
    ) { grants ->
        if (grants.values.any { it }) {
            refreshLocation()
        } else {
            locationPermissionRequested = false
            updateGpsDisplay(null)
        }
    }

    override fun onCreate(savedInstanceState: Bundle?) {
        AppCompatDelegate.setDefaultNightMode(AppCompatDelegate.MODE_NIGHT_NO)
        super.onCreate(savedInstanceState)

        session = SessionStore(this)
        if (session.token.isNullOrBlank()) {
            redirectToLogin()
            return
        }

        if (!AppKind.isWorker || !AppKind.allowed(session.userJson)) {
            session.clearAuth()
            redirectToLogin()
            return
        }

        if (session.userJson?.optString("role") == "driver" || AppKind.hasAnyRole(session.userJson, "driver")) {
            startActivity(Intent(this, DriverActivity::class.java))
            finish()
            return
        }

        setContentView(R.layout.activity_main)
        api = ApiClient(session)
        nfcAdapter = NfcAdapter.getDefaultAdapter(this)

        bindViews()
        setupListeners()
        updateNfcStatusBanner()
        loadInitialData()
    }

    private fun isCompanyAdmin(user: JSONObject?): Boolean {
        if (user == null) return false
        if (user.optString("role") == "company_admin") return true

        val roles = user.optJSONArray("roles") ?: return false
        return (0 until roles.length()).any { roles.optString(it) == "company_admin" }
    }

    private fun hasPermission(user: JSONObject, permission: String): Boolean {
        val permissions = user.optJSONArray("permissions") ?: return false
        return (0 until permissions.length()).any { permissions.optString(it) == permission }
    }

    override fun onResume() {
        super.onResume()
        enableNfcReader()
    }

    override fun onPause() {
        super.onPause()
        disableNfcReader()
    }

    private fun bindViews() {
        tvStationName = findViewById(R.id.tvStationName)
        tvWorkerName = findViewById(R.id.tvWorkerName)
        tvShiftPill = findViewById(R.id.tvShiftPill)
        tvAlert = findViewById(R.id.tvAlert)

        sectionPos = findViewById(R.id.sectionPos)
        sectionHistory = findViewById(R.id.sectionHistory)
        cardShiftStart = findViewById(R.id.cardShiftStart)
        cardShiftActive = findViewById(R.id.cardShiftActive)
        tvActiveDevice = findViewById(R.id.tvActiveDevice)
        tvShiftStats = findViewById(R.id.tvShiftStats)
        spinnerDevices = findViewById(R.id.spinnerDevices)
        etOpeningCash = findViewById(R.id.etOpeningCash)

        tvGpsCoords = findViewById(R.id.tvGpsCoords)
        tvGeoBadge = findViewById(R.id.tvGeoBadge)

        stepIdentify = findViewById(R.id.stepIdentify)
        stepFuel = findViewById(R.id.stepFuel)
        btnModeNfc = findViewById(R.id.btnModeNfc)
        btnModeQr = findViewById(R.id.btnModeQr)
        btnModeManual = findViewById(R.id.btnModeManual)
        panelNfc = findViewById(R.id.panelNfc)
        panelQr = findViewById(R.id.panelQr)
        panelManual = findViewById(R.id.panelManual)

        tvNfcHardwareStatus = findViewById(R.id.tvNfcHardwareStatus)
        etNfcUid = findViewById(R.id.etNfcUid)
        spinnerQuickNfc = findViewById(R.id.spinnerQuickNfc)
        etQrPayload = findViewById(R.id.etQrPayload)
        spinnerQuickQr = findViewById(R.id.spinnerQuickQr)
        etManualPlate = findViewById(R.id.etManualPlate)
        layoutManualResults = findViewById(R.id.layoutManualResults)

        tvResPlate = findViewById(R.id.tvResPlate)
        tvResCompany = findViewById(R.id.tvResCompany)
        tvResMethod = findViewById(R.id.tvResMethod)
        tvResFuelMeta = findViewById(R.id.tvResFuelMeta)
        tvTotalCalc = findViewById(R.id.tvTotalCalc)
        etLiters = findViewById(R.id.etLiters)
        spinnerDrivers = findViewById(R.id.spinnerDrivers)
        etDriverPin = findViewById(R.id.etDriverPin)
        btnConfirmFueling = findViewById(R.id.btnConfirmFueling)

        layoutHistoryList = findViewById(R.id.layoutHistoryList)
        btnTabPos = findViewById(R.id.btnTabPos)
        btnTabHistory = findViewById(R.id.btnTabHistory)
    }

    private fun setupListeners() {
        findViewById<Button>(R.id.btnLogout).setOnClickListener { logout() }
        findViewById<Button>(R.id.btnStartShift).setOnClickListener { startShift() }
        findViewById<Button>(R.id.btnEndShift).setOnClickListener { promptEndShift() }

        btnModeNfc.setOnClickListener { switchIdentifyMode("nfc") }
        btnModeQr.setOnClickListener { switchIdentifyMode("qr") }
        btnModeManual.setOnClickListener { switchIdentifyMode("manual") }

        findViewById<Button>(R.id.btnVerifyNfc).setOnClickListener {
            val uid = etNfcUid.text.toString().trim()
            if (uid.isEmpty()) {
                showAlert("يرجى تمرير بطاقة NFC أو إدخال الكود")
                return@setOnClickListener
            }
            verifyVehicle(JSONObject().put("method", "nfc").put("tag_uid", uid))
        }

        findViewById<Button>(R.id.btnScanQrCamera).setOnClickListener { openQrScannerWithPermission() }
        findViewById<Button>(R.id.btnVerifyQr).setOnClickListener {
            val qr = etQrPayload.text.toString().trim()
            if (qr.isEmpty()) {
                showAlert("يرجى مسح رمز QR أو إدخال الكود")
                return@setOnClickListener
            }
            verifyVehicle(JSONObject().put("method", "qr").put("qr_payload", qr))
        }

        findViewById<Button>(R.id.btnVerifyManual).setOnClickListener {
            val plate = etManualPlate.text.toString().trim()
            if (plate.isEmpty()) {
                showAlert("يرجى إدخال رقم لوحة السيارة")
                return@setOnClickListener
            }
            verifyVehicle(JSONObject().put("method", "manual").put("plate_number", plate))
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
            override fun onItemSelected(parent: AdapterView<*>?, view: View?, pos: Int, id: Long) {
                val uid = quickNfcUids.getOrNull(pos).orEmpty()
                if (uid.isNotEmpty()) etNfcUid.setText(uid)
            }
            override fun onNothingSelected(parent: AdapterView<*>?) {}
        }

        spinnerQuickQr.onItemSelectedListener = object : AdapterView.OnItemSelectedListener {
            override fun onItemSelected(parent: AdapterView<*>?, view: View?, pos: Int, id: Long) {
                val payload = quickQrPayloads.getOrNull(pos).orEmpty()
                if (payload.isNotEmpty()) etQrPayload.setText(payload)
            }
            override fun onNothingSelected(parent: AdapterView<*>?) {}
        }

        findViewById<Button>(R.id.btnChangeVehicle).setOnClickListener { resetIdentifyStep() }
        findViewById<Button>(R.id.btnPreset20).setOnClickListener { setPresetLiters(20.0) }
        findViewById<Button>(R.id.btnPreset40).setOnClickListener { setPresetLiters(40.0) }
        findViewById<Button>(R.id.btnPreset60).setOnClickListener { setPresetLiters(60.0) }
        findViewById<Button>(R.id.btnPresetMax).setOnClickListener {
            val max = verifiedVehicle?.optDouble("max_allowed_liters", 0.0) ?: 0.0
            setPresetLiters(max)
        }

        etLiters.addTextChangedListener(object : TextWatcher {
            override fun beforeTextChanged(s: CharSequence?, start: Int, count: Int, after: Int) {}
            override fun onTextChanged(s: CharSequence?, start: Int, before: Int, count: Int) {}
            override fun afterTextChanged(s: Editable?) { updateTotalPreview() }
        })

        btnConfirmFueling.setOnClickListener { confirmFueling() }

        btnTabPos.setOnClickListener { switchBottomTab(history = false) }
        btnTabHistory.setOnClickListener { switchBottomTab(history = true) }
        findViewById<Button>(R.id.btnRefreshHistory).setOnClickListener { loadHistory() }
    }

    private fun loadInitialData() {
        api.get("/auth/me") { res ->
            if (!res.isSuccess) {
                if (res.httpCode == 401) {
                    session.clearAuth()
                    redirectToLogin()
                } else {
                    showAlert(res.message)
                }
                return@get
            }

            val user = res.body.optJSONObject("user")
            if (user == null || !hasPermission(user, "worker.operate")) {
                AlertDialog.Builder(this)
                    .setTitle("غير مصرح")
                    .setMessage("هذا الحساب لا يملك صلاحية تشغيل واجهة العامل.")
                    .setPositiveButton("عودة لتسجيل الدخول") { _, _ ->
                        session.clearAuth()
                        redirectToLogin()
                    }
                    .setCancelable(false)
                    .show()
                return@get
            }

            currentUser = user
            session.userJson = user
            tvWorkerName.text = user?.optString("full_name", "عامل المحطة")
            val station = user?.optJSONObject("station")
            tvStationName.text = station?.optString("name", user.optString("station_name", "محطة الوقود"))

            refreshLocation()
            loadShiftAndDevices()
            searchVehicles("", populateQuickSelects = true)
        }
    }

    private fun loadShiftAndDevices() {
        api.get("/station/devices") { devRes ->
            val arr = devRes.body.optJSONArray("data") ?: JSONArray()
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
            spinnerDevices.adapter = ArrayAdapter(this, android.R.layout.simple_spinner_dropdown_item, labels)
        }

        api.get("/worker/shift") { shiftRes ->
            val shift = if (shiftRes.isSuccess) shiftRes.body.optJSONObject("data") else null
            activeShift = shift
            if (shift != null && shift.optInt("id", 0) > 0) {
                activeDeviceCode = shift.optJSONObject("device")?.optString("device_code")
                cardShiftStart.visibility = View.GONE
                cardShiftActive.visibility = View.VISIBLE
                tvActiveDevice.text = "الشيفت النشط • جهاز ${activeDeviceCode ?: "-"}"
                tvShiftPill.text = "شيفت نشط"
                tvShiftPill.setBackgroundResource(R.drawable.bg_pill_emerald)
                tvShiftPill.setTextColor(ContextCompat.getColor(this, R.color.pf_emerald))
                refreshShiftSummary()
            } else {
                activeDeviceCode = null
                cardShiftActive.visibility = View.GONE
                cardShiftStart.visibility = View.VISIBLE
                tvShiftPill.text = "بدون شيفت"
                tvShiftPill.setBackgroundResource(R.drawable.bg_pill_amber)
                tvShiftPill.setTextColor(ContextCompat.getColor(this, R.color.pf_amber))
            }
        }
    }

    private fun refreshShiftSummary() {
        api.get("/worker/shift/summary") { res ->
            if (!res.isSuccess) return@get
            val data = res.body.optJSONObject("data") ?: return@get
            val tx = data.optInt("transactions", 0)
            val liters = data.optDouble("liters", 0.0)
            val sales = data.optDouble("sales", 0.0)
            tvShiftStats.text = String.format(Locale.US, "%d عملية • %.1f لتر • %.2f ج.م", tx, liters, sales)
        }
    }

    private fun startShift() {
        hideAlert()
        val selectedIndex = spinnerDevices.selectedItemPosition
        val code = deviceCodes.getOrNull(selectedIndex)
        if (code.isNullOrBlank()) {
            showAlert("لا يوجد جهاز POS معتمد للبدء")
            return
        }
        val openingCash = etOpeningCash.text.toString().toDoubleOrNull() ?: 0.0

        val payload = JSONObject().apply {
            put("device_code", code)
            put("opening_cash", openingCash)
        }
        api.post("/worker/shift/start", payload) { res ->
            if (!res.isSuccess) {
                showAlert(res.message)
                return@post
            }
            showSuccess("تم بدء الشيفت بنجاح")
            loadShiftAndDevices()
        }
    }

    private fun promptEndShift() {
        val input = EditText(this).apply {
            inputType = InputType.TYPE_CLASS_NUMBER or InputType.TYPE_NUMBER_FLAG_DECIMAL
            setText("0")
            hint = "النقدية عند الإغلاق (ج.م)"
        }
        AlertDialog.Builder(this)
            .setTitle("إغلاق الشيفت الحالي")
            .setView(input)
            .setPositiveButton("تأكيد الإغلاق") { _, _ ->
                val cash = input.text.toString().toDoubleOrNull() ?: 0.0
                api.post("/worker/shift/end", JSONObject().put("closing_cash", cash)) { res ->
                    if (!res.isSuccess) {
                        showAlert(res.message)
                    } else {
                        resetIdentifyStep()
                        showSuccess("تم إغلاق الشيفت بنجاح")
                        loadShiftAndDevices()
                    }
                }
            }
            .setNegativeButton("إلغاء", null)
            .show()
    }

    // ----------------------------------------------------
    // HARDWARE NFC READER MODE
    // ----------------------------------------------------
    private fun updateNfcStatusBanner() {
        val adapter = nfcAdapter
        tvNfcHardwareStatus.text = when {
            adapter == null -> "هذا الجهاز لا يحتوي على شريحة NFC — استخدم QR أو الإدخال اليدوي"
            !adapter.isEnabled -> "ميزة NFC مغلقة في إعدادات الهاتف — فعّلها أو أدخل الكود يدوياً"
            else -> "قارئ NFC نشط — قرّب كارت السيارة من ظهر الهاتف الآن"
        }
    }

    private fun enableNfcReader() {
        val adapter = nfcAdapter ?: return
        if (!adapter.isEnabled) return
        val flags = NfcAdapter.FLAG_READER_NFC_A or
            NfcAdapter.FLAG_READER_NFC_B or
            NfcAdapter.FLAG_READER_NFC_F or
            NfcAdapter.FLAG_READER_NFC_V
        runCatching { adapter.enableReaderMode(this, this, flags, null) }
    }

    private fun disableNfcReader() {
        val adapter = nfcAdapter ?: return
        runCatching { adapter.disableReaderMode(this) }
    }

    override fun onTagDiscovered(tag: Tag?) {
        tag ?: return
        val extracted = extractNdefText(tag) ?: tag.id.joinToString("") { "%02X".format(it) }
        runOnUiThread {
            switchIdentifyMode("nfc")
            etNfcUid.setText(extracted)
            verifyVehicle(JSONObject().put("method", "nfc").put("tag_uid", extracted))
        }
    }

    private fun extractNdefText(tag: Tag): String? {
        val ndef = Ndef.get(tag) ?: return null
        return runCatching {
            ndef.connect()
            val message: NdefMessage? = ndef.ndefMessage
            ndef.close()
            val record = message?.records?.firstOrNull() ?: return null
            val payload = record.payload
            if (payload.isEmpty()) return null
            val encoding = if ((payload[0].toInt() and 128) == 0) Charsets.UTF_8 else Charset.forName("UTF-16")
            val langLen = payload[0].toInt() and 63
            if (payload.size <= langLen + 1) return null
            String(payload, langLen + 1, payload.size - langLen - 1, encoding).trim()
        }.getOrNull()
    }

    // ----------------------------------------------------
    // QR CAMERA SCANNER (ZXing)
    // ----------------------------------------------------
    private fun openQrScannerWithPermission() {
        val granted = ContextCompat.checkSelfPermission(this, Manifest.permission.CAMERA) ==
            PackageManager.PERMISSION_GRANTED
        if (granted) {
            launchQrScanner()
        } else {
            cameraPermLauncher.launch(Manifest.permission.CAMERA)
        }
    }

    private fun launchQrScanner() {
        val options = ScanOptions().apply {
            setDesiredBarcodeFormats(ScanOptions.QR_CODE)
            setPrompt("وجّه الكاميرا نحو رمز QR الخاص بالسيارة")
            setBeepEnabled(true)
            setOrientationLocked(false)
        }
        qrLauncher.launch(options)
    }

    // ----------------------------------------------------
    // GPS & VEHICLE SEARCH
    // ----------------------------------------------------
    private fun refreshLocation() {
        requestFreshLocation {}
    }

    private fun requestFreshLocation(onResult: (Location?) -> Unit) {
        val fine = ContextCompat.checkSelfPermission(this, Manifest.permission.ACCESS_FINE_LOCATION) ==
            PackageManager.PERMISSION_GRANTED
        val coarse = ContextCompat.checkSelfPermission(this, Manifest.permission.ACCESS_COARSE_LOCATION) ==
            PackageManager.PERMISSION_GRANTED

        if (!fine && !coarse) {
            updateGpsDisplay(null)
            if (!locationPermissionRequested) {
                locationPermissionRequested = true
                locationPermLauncher.launch(
                    arrayOf(Manifest.permission.ACCESS_FINE_LOCATION, Manifest.permission.ACCESS_COARSE_LOCATION)
                )
            }
            onResult(null)
            return
        }

        val locationManager = getSystemService(LOCATION_SERVICE) as? LocationManager
        if (locationManager == null) {
            updateGpsDisplay(null)
            onResult(null)
            return
        }

        val providers = mutableListOf<String>()
        if (fine && locationManager.isProviderEnabled(LocationManager.GPS_PROVIDER)) {
            providers.add(LocationManager.GPS_PROVIDER)
        }
        if (locationManager.isProviderEnabled(LocationManager.NETWORK_PROVIDER)) {
            providers.add(LocationManager.NETWORK_PROVIDER)
        }

        if (providers.isEmpty()) {
            updateGpsDisplay(null)
            onResult(null)
            return
        }

        requestLocationFromProvider(locationManager, providers, 0, onResult)
    }

    private fun requestLocationFromProvider(
        locationManager: LocationManager,
        providers: List<String>,
        providerIndex: Int,
        onResult: (Location?) -> Unit
    ) {
        if (providerIndex >= providers.size) {
            updateGpsDisplay(null)
            onResult(null)
            return
        }

        val provider = providers[providerIndex]
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.R) {
            var completed = false
            val handler = Handler(Looper.getMainLooper())
            val cancellation = CancellationSignal()
            val timeout = Runnable {
                if (!completed) {
                    completed = true
                    cancellation.cancel()
                    requestLocationFromProvider(locationManager, providers, providerIndex + 1, onResult)
                }
            }
            handler.postDelayed(timeout, 10000)

            try {
                locationManager.getCurrentLocation(provider, cancellation, mainExecutor) { location ->
                    if (completed) return@getCurrentLocation
                    completed = true
                    handler.removeCallbacks(timeout)
                    val freshLocation = location?.takeIf(::isFreshLocation)
                    if (freshLocation != null) {
                        updateGpsDisplay(freshLocation)
                        onResult(freshLocation)
                    } else {
                        requestLocationFromProvider(locationManager, providers, providerIndex + 1, onResult)
                    }
                }
            } catch (_: SecurityException) {
                completed = true
                handler.removeCallbacks(timeout)
                cancellation.cancel()
                requestLocationFromProvider(locationManager, providers, providerIndex + 1, onResult)
            }
            return
        }

        var completed = false
        val handler = Handler(Looper.getMainLooper())
        lateinit var timeout: Runnable
        val listener = object : LocationListener {
            override fun onLocationChanged(location: Location) {
                if (completed) return
                completed = true
                handler.removeCallbacks(timeout)
                locationManager.removeUpdates(this)
                val freshLocation = location.takeIf(::isFreshLocation)
                if (freshLocation != null) {
                    updateGpsDisplay(freshLocation)
                    onResult(freshLocation)
                } else {
                    requestLocationFromProvider(locationManager, providers, providerIndex + 1, onResult)
                }
            }

            @Deprecated("Deprecated in Android")
            override fun onStatusChanged(provider: String?, status: Int, extras: Bundle?) = Unit

            override fun onProviderEnabled(provider: String) = Unit

            override fun onProviderDisabled(provider: String) = Unit
        }
        timeout = Runnable {
            if (!completed) {
                completed = true
                locationManager.removeUpdates(listener)
                requestLocationFromProvider(locationManager, providers, providerIndex + 1, onResult)
            }
        }

        try {
            locationManager.requestSingleUpdate(provider, listener, Looper.getMainLooper())
            handler.postDelayed(timeout, 10000)
        } catch (_: SecurityException) {
            completed = true
            handler.removeCallbacks(timeout)
            locationManager.removeUpdates(listener)
            requestLocationFromProvider(locationManager, providers, providerIndex + 1, onResult)
        }
    }

    private fun isFreshLocation(location: Location): Boolean {
        val age = System.currentTimeMillis() - location.time
        return age in -5000..120000
    }

    private fun updateGpsDisplay(location: Location?) {
        if (location == null || !isFreshLocation(location)) {
            gpsLat = null
            gpsLng = null
            gpsCapturedAt = null
            tvGpsCoords.text = "الموقع غير متاح؛ يلزم GPS حديث"
            tvGeoBadge.text = "GPS مطلوب"
            tvGeoBadge.setBackgroundResource(R.drawable.bg_pill_amber)
            tvGeoBadge.setTextColor(ContextCompat.getColor(this, R.color.pf_amber))
            return
        }

        gpsLat = location.latitude
        gpsLng = location.longitude
        gpsCapturedAt = location.time
        tvGpsCoords.text = String.format(Locale.US, "%.5f, %.5f (موقع مباشر)", location.latitude, location.longitude)
        tvGeoBadge.text = "الموقع محدث"
        tvGeoBadge.setBackgroundResource(R.drawable.bg_pill_amber)
        tvGeoBadge.setTextColor(ContextCompat.getColor(this, R.color.pf_amber))
    }

    private fun searchVehicles(query: String, populateQuickSelects: Boolean) {
        val encoded = java.net.URLEncoder.encode(query, "UTF-8")
        api.get("/fueling/vehicles/search?q=$encoded") { res ->
            if (!res.isSuccess) return@get
            val arr = res.body.optJSONArray("data") ?: JSONArray()

            if (populateQuickSelects) {
                quickNfcUids.clear()
                quickNfcUids.add("")
                val nfcLabels = mutableListOf("-- اختيار بطاقة NFC --")

                quickQrPayloads.clear()
                quickQrPayloads.add("")
                val qrLabels = mutableListOf("-- اختيار سيارة لتجربة QR --")

                for (i in 0 until arr.length()) {
                    val v = arr.optJSONObject(i) ?: continue
                    val plate = v.optString("plate_number")
                    val fuel = v.optString("fuel_type_name")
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
                spinnerQuickQr.adapter = ArrayAdapter(this, android.R.layout.simple_spinner_dropdown_item, qrLabels)
            }

            layoutManualResults.removeAllViews()
            if (arr.length() == 0) {
                val empty = TextView(this).apply {
                    text = "لا توجد مركبات مطابقة"
                    textSize = 12f
                    setPadding(8, 16, 8, 16)
                    setTextColor(ContextCompat.getColor(this@MainActivity, R.color.pf_text_secondary))
                }
                layoutManualResults.addView(empty)
                return@get
            }

            for (i in 0 until arr.length()) {
                val v = arr.optJSONObject(i) ?: continue
                val btn = Button(this).apply {
                    text = "${v.optString("plate_number")} • ${v.optString("company_name")} (${v.optString("fuel_type_name")})"
                    textSize = 12f
                    isAllCaps = false
                    setBackgroundResource(R.drawable.bg_input)
                    setTextColor(ContextCompat.getColor(this@MainActivity, R.color.pf_charcoal))
                    val params = LinearLayout.LayoutParams(
                        LinearLayout.LayoutParams.MATCH_PARENT,
                        LinearLayout.LayoutParams.WRAP_CONTENT
                    ).apply { topMargin = 10 }
                    layoutParams = params
                    setPadding(24, 18, 24, 18)
                    setOnClickListener {
                        verifyVehicle(JSONObject().put("method", "manual").put("vehicle_id", v.optInt("id")))
                    }
                }
                layoutManualResults.addView(btn)
            }
        }
    }

    // ----------------------------------------------------
    // VERIFY & FUELING STEP
    // ----------------------------------------------------
    private fun switchIdentifyMode(mode: String) {
        currentMode = mode
        hideAlert()

        val activeBg = R.drawable.bg_btn_cobalt
        val white = ContextCompat.getColor(this, R.color.pf_white)
        val dark = ContextCompat.getColor(this, R.color.pf_charcoal)

        btnModeNfc.setBackgroundResource(if (mode == "nfc") activeBg else android.R.color.transparent)
        btnModeNfc.setTextColor(if (mode == "nfc") white else dark)
        panelNfc.visibility = if (mode == "nfc") View.VISIBLE else View.GONE

        btnModeQr.setBackgroundResource(if (mode == "qr") activeBg else android.R.color.transparent)
        btnModeQr.setTextColor(if (mode == "qr") white else dark)
        panelQr.visibility = if (mode == "qr") View.VISIBLE else View.GONE

        btnModeManual.setBackgroundResource(if (mode == "manual") activeBg else android.R.color.transparent)
        btnModeManual.setTextColor(if (mode == "manual") white else dark)
        panelManual.visibility = if (mode == "manual") View.VISIBLE else View.GONE
    }

    private fun verifyVehicle(basePayload: JSONObject) {
        hideAlert()
        tvGeoBadge.text = "جارٍ التحقق"
        tvGeoBadge.setBackgroundResource(R.drawable.bg_pill_amber)
        tvGeoBadge.setTextColor(ContextCompat.getColor(this, R.color.pf_amber))
        requestFreshLocation { location ->
            if (location == null || gpsLat == null || gpsLng == null || gpsCapturedAt == null) {
                showAlert("يلزم الحصول على موقع GPS حديث قبل التحقق من السيارة")
                return@requestFreshLocation
            }

            val payload = JSONObject(basePayload.toString()).apply {
                activeDeviceCode?.let { put("device_code", it) }
                put("gps_lat", gpsLat)
                put("gps_lng", gpsLng)
                put("gps_captured_at", gpsCapturedAt)
            }

            api.post("/fueling/verify-vehicle", payload) { res ->
                if (!res.isSuccess) {
                    tvGeoBadge.text = "لم يتم التحقق"
                    tvGeoBadge.setBackgroundResource(R.drawable.bg_pill_amber)
                    tvGeoBadge.setTextColor(ContextCompat.getColor(this, R.color.pf_amber))
                    showAlert(res.message)
                    return@post
                }

                val data = res.body.optJSONObject("data") ?: return@post
                verifiedVehicle = data
                renderFuelStep(data)
            }
        }
    }

    private fun renderFuelStep(data: JSONObject) {
        val vehicle = data.optJSONObject("vehicle") ?: JSONObject()
        val company = data.optJSONObject("company") ?: JSONObject()
        val fuelType = data.optJSONObject("fuel_type") ?: JSONObject()
        val geo = data.optJSONObject("geofence") ?: JSONObject()

        tvResPlate.text = vehicle.optString("plate_number", "-")
        tvResCompany.text = company.optString("name", "-")
        val method = data.optString("verification_method", currentMode)
        tvResMethod.text = methodLabel(method)

        val price = fuelType.optDouble("price_per_liter", 0.0)
        val maxLiters = data.optDouble("max_allowed_liters", 0.0)
        val remDaily = vehicle.optDouble("remaining_daily", 0.0)
        tvResFuelMeta.text = String.format(
            Locale.US,
            "الوقود: %s (%.2f ج.م/لتر) • الحد المتاح: %.1f لتر • المتبقي اليوم: %.1f لتر",
            fuelType.optString("name", "-"),
            price,
            maxLiters,
            remDaily
        )

        val within = geo.optBoolean("is_within_geofence", true)
        tvGeoBadge.text = if (within) "داخل النطاق ✓" else "خارج النطاق ⚠️"
        tvGeoBadge.setBackgroundResource(if (within) R.drawable.bg_pill_emerald else R.drawable.bg_pill_amber)
        tvGeoBadge.setTextColor(ContextCompat.getColor(this, if (within) R.color.pf_emerald else R.color.pf_amber))

        driverIds.clear()
        val driverNames = mutableListOf<String>()
        val drivers = data.optJSONArray("eligible_drivers") ?: JSONArray()
        for (i in 0 until drivers.length()) {
            val d = drivers.optJSONObject(i) ?: continue
            driverIds.add(d.optInt("id"))
            driverNames.add(d.optString("name"))
        }
        if (driverNames.isEmpty()) driverNames.add("لا يوجد سائق مصرح له")
        spinnerDrivers.adapter = ArrayAdapter(this, android.R.layout.simple_spinner_dropdown_item, driverNames)

        etLiters.setText("")
        etDriverPin.setText("")
        tvTotalCalc.text = "0.00 ج.م"

        stepIdentify.visibility = View.GONE
        stepFuel.visibility = View.VISIBLE
    }

    private fun resetIdentifyStep() {
        verifiedVehicle = null
        etLiters.setText("")
        etDriverPin.setText("")
        stepFuel.visibility = View.GONE
        stepIdentify.visibility = View.VISIBLE
    }

    private fun setPresetLiters(target: Double) {
        val max = verifiedVehicle?.optDouble("max_allowed_liters", 0.0) ?: 0.0
        val clamped = target.coerceAtMost(max)
        etLiters.setText(String.format(Locale.US, "%.1f", clamped))
        updateTotalPreview()
    }

    private fun updateTotalPreview() {
        val data = verifiedVehicle ?: return
        val liters = etLiters.text.toString().toDoubleOrNull() ?: 0.0
        val price = data.optJSONObject("fuel_type")?.optDouble("price_per_liter", 0.0) ?: 0.0
        tvTotalCalc.text = String.format(Locale.US, "%.2f ج.م", liters * price)
    }

    private fun confirmFueling() {
        val data = verifiedVehicle ?: return
        hideAlert()

        val liters = etLiters.text.toString().toDoubleOrNull() ?: 0.0
        val maxAllowed = data.optDouble("max_allowed_liters", 0.0)
        val driverId = driverIds.getOrNull(spinnerDrivers.selectedItemPosition)
        val pin = etDriverPin.text.toString().trim()

        if (liters < 0.5) {
            showAlert("يرجى إدخال كمية لترات صحيحة (0.5 لتر على الأقل)")
            return
        }
        if (liters > maxAllowed) {
            showAlert("الكمية تتجاوز الحد المتاح ($maxAllowed لتر)")
            return
        }
        if (driverId == null) {
            showAlert("لا يوجد سائق محدد لهذه المركبة")
            return
        }
        if (pin.length < 4) {
            showAlert("يرجى إدخال كود PIN السائق (4 إلى 6 أرقام)")
            return
        }

        btnConfirmFueling.isEnabled = false
        btnConfirmFueling.text = "جاري اعتماد العملية..."

        requestFreshLocation { location ->
            if (location == null || gpsLat == null || gpsLng == null || gpsCapturedAt == null) {
                btnConfirmFueling.isEnabled = true
                btnConfirmFueling.text = "تأكيد التموين وخصم الرصيد"
                showAlert("يلزم تحديث GPS داخل المحطة قبل تأكيد التموين")
                return@requestFreshLocation
            }

            val vehicleId = data.optJSONObject("vehicle")?.optInt("id") ?: 0
            val fuelTypeId = data.optJSONObject("fuel_type")?.optInt("id") ?: 0
            val method = data.optString("verification_method", currentMode)
            val fingerprint = listOf(
                currentUser?.optInt("id", 0) ?: 0,
                vehicleId,
                fuelTypeId,
                String.format(Locale.US, "%.2f", liters),
                driverId,
                method
            ).joinToString("|")
            val idempotencyKey = session.fuelingIdempotencyKey(fingerprint)
            val payload = JSONObject().apply {
                put("idempotency_key", idempotencyKey)
                put("vehicle_id", vehicleId)
                put("fuel_type_id", fuelTypeId)
                put("liters", liters)
                put("driver_id", driverId)
                put("driver_pin", pin)
                put("verification_method", method)
                put("gps_lat", gpsLat)
                put("gps_lng", gpsLng)
                put("gps_captured_at", gpsCapturedAt)
                put("device_id", activeDeviceCode ?: "ANDROID-WORKER-APP")
            }

            api.post("/fueling/confirm", payload) { res ->
                btnConfirmFueling.isEnabled = true
                btnConfirmFueling.text = "تأكيد التموين وخصم الرصيد"

                if (!res.isSuccess) {
                    etDriverPin.setText("")
                    showAlert(res.message)
                    return@post
                }

                session.clearPendingFueling()
                tvGeoBadge.text = "داخل النطاق ✓"
                tvGeoBadge.setBackgroundResource(R.drawable.bg_pill_emerald)
                tvGeoBadge.setTextColor(ContextCompat.getColor(this, R.color.pf_emerald))
                val tx = res.body.optJSONObject("transaction") ?: JSONObject()
                refreshShiftSummary()
                showReceiptDialog(tx, resetAfter = true)
            }
        }
    }

    private fun showReceiptDialog(tx: JSONObject, resetAfter: Boolean) {
        val text = buildString {
            appendLine("PETROFLEET - إيصال تموين")
            appendLine("المحطة: ${tx.optString("station_name", tvStationName.text.toString())}")
            appendLine("الكود: ${tx.optString("transaction_code")}")
            appendLine("طريقة التحقق: ${methodLabel(tx.optString("verification_method", "nfc"))}")
            appendLine("الشركة: ${tx.optString("company_name")}")
            appendLine("اللوحة: ${tx.optString("plate_number")}")
            appendLine("السائق: ${tx.optString("driver_name")}")
            appendLine("الوقود: ${tx.optString("fuel_name")}")
            appendLine(String.format(Locale.US, "الكمية: %.1f لتر", tx.optDouble("liters", 0.0)))
            appendLine(String.format(Locale.US, "الإجمالي: %.2f ج.م", tx.optDouble("total_amount", 0.0)))
        }

        AlertDialog.Builder(this)
            .setTitle("تمت العملية بنجاح ✓")
            .setMessage(text)
            .setPositiveButton("عملية جديدة") { _, _ -> if (resetAfter) resetIdentifyStep() }
            .setNeutralButton("مشاركة الفاتورة PDF") { _, _ ->
                if (resetAfter) resetIdentifyStep()
                shareInvoice(tx)
            }
            .setCancelable(false)
            .show()
    }

    private fun shareInvoice(tx: JSONObject) {
        val invoiceFile = try {
            createInvoicePdf(tx)
        } catch (error: IOException) {
            showAlert("تعذر إنشاء ملف الفاتورة: ${error.localizedMessage ?: "خطأ في التخزين"}")
            return
        }

        val invoiceUri = try {
            FileProvider.getUriForFile(
                this,
                "${BuildConfig.APPLICATION_ID}.fileprovider",
                invoiceFile
            )
        } catch (error: IllegalArgumentException) {
            showAlert("تعذر تجهيز الفاتورة للمشاركة")
            return
        }

        val share = Intent(Intent.ACTION_SEND).apply {
            type = "application/pdf"
            putExtra(Intent.EXTRA_STREAM, invoiceUri)
            putExtra(Intent.EXTRA_SUBJECT, "فاتورة تموين ${tx.optString("transaction_code")}")
            clipData = ClipData.newUri(contentResolver, "فاتورة PetroFleet", invoiceUri)
            addFlags(Intent.FLAG_GRANT_READ_URI_PERMISSION)
        }
        startActivity(Intent.createChooser(share, "مشاركة الفاتورة"))
    }

    @Throws(IOException::class)
    private fun createInvoicePdf(tx: JSONObject): File {
        val invoiceDirectory = File(cacheDir, "invoices")
        if (!invoiceDirectory.isDirectory && !invoiceDirectory.mkdirs()) {
            throw IOException("تعذر إنشاء مجلد الفواتير")
        }

        val invoiceCode = tx.optString("transaction_code").ifBlank { "transaction" }
        val safeInvoiceCode = invoiceCode.replace(Regex("[^A-Za-z0-9_-]"), "_")
        val invoiceFile = File(invoiceDirectory, "invoice-$safeInvoiceCode.pdf")
        val document = PdfDocument()
        try {
            val pageWidth = 595
            val pageHeight = 842
            val margin = 44
            val page = document.startPage(
                PdfDocument.PageInfo.Builder(pageWidth, pageHeight, 1).create()
            )
            val canvas = page.canvas
            canvas.drawColor(Color.WHITE)

            val brandPaint = Paint(Paint.ANTI_ALIAS_FLAG).apply {
                color = Color.rgb(0, 71, 171)
                textSize = 25f
                typeface = Typeface.create("sans-serif", Typeface.BOLD)
                textAlign = Paint.Align.CENTER
            }
            canvas.drawText("PETROFLEET", pageWidth / 2f, 62f, brandPaint)

            var y = drawInvoiceText(
                canvas,
                "فاتورة تموين",
                margin,
                80,
                pageWidth - margin * 2,
                22f,
                Color.rgb(17, 24, 39),
                bold = true,
                alignment = Layout.Alignment.ALIGN_CENTER
            )
            y += 14
            drawInvoiceRule(canvas, margin, y, pageWidth - margin, Color.rgb(0, 71, 171), 2f)
            y += 22

            val details = listOf(
                "رقم الفاتورة: ${tx.optString("transaction_code", "-")}",
                "التاريخ: ${formatInvoiceDate(tx.optString("created_at"))}",
                "الحالة: مدفوعة",
                "المحطة: ${tx.optString("station_name", "-")}",
                "الشركة: ${tx.optString("company_name", "-")}",
                "السيارة: ${tx.optString("plate_number", "-")} — ${tx.optString("vehicle_model", "")}",
                "السائق: ${tx.optString("driver_name", "-")}",
                "طريقة التحقق: ${methodLabel(tx.optString("verification_method", "nfc"))}"
            )
            details.forEach { detail ->
                y += drawInvoiceText(
                    canvas,
                    detail,
                    margin,
                    y,
                    pageWidth - margin * 2,
                    14f,
                    Color.rgb(17, 24, 39)
                ) + 8
            }

            y += 8
            drawInvoiceRule(canvas, margin, y, pageWidth - margin, Color.rgb(229, 231, 235), 1f)
            y += 18

            val liters = tx.optDouble("liters", 0.0)
            val unitPrice = tx.optDouble("unit_price", 0.0)
            val total = tx.optDouble("total_amount", 0.0)
            val fuelName = tx.optString("fuel_name", "-")
            val lineItems = listOf(
                "الصنف: $fuelName",
                String.format(Locale.US, "الكمية: %.1f لتر", liters),
                String.format(Locale.US, "سعر اللتر: %.2f ج.م", unitPrice)
            )
            lineItems.forEach { detail ->
                y += drawInvoiceText(
                    canvas,
                    detail,
                    margin,
                    y,
                    pageWidth - margin * 2,
                    15f,
                    Color.rgb(17, 24, 39)
                ) + 8
            }

            y += 12
            drawInvoiceRule(canvas, margin, y, pageWidth - margin, Color.rgb(0, 71, 171), 1.5f)
            y += 20
            drawInvoiceText(
                canvas,
                String.format(Locale.US, "الإجمالي: %.2f ج.م", total),
                margin,
                y,
                pageWidth - margin * 2,
                20f,
                Color.rgb(0, 71, 171),
                bold = true
            )

            val footerPaint = Paint(Paint.ANTI_ALIAS_FLAG).apply {
                color = Color.rgb(107, 114, 128)
                textSize = 10f
                textAlign = Paint.Align.CENTER
            }
            canvas.drawText(
                "فاتورة إلكترونية صادرة من PETROFLEET",
                pageWidth / 2f,
                (pageHeight - 36).toFloat(),
                footerPaint
            )

            document.finishPage(page)
            FileOutputStream(invoiceFile).use { output -> document.writeTo(output) }
        } finally {
            document.close()
        }

        return invoiceFile
    }

    private fun formatInvoiceDate(value: String): String =
        value.replace('T', ' ').take(16).ifBlank { "غير متاح" }

    private fun drawInvoiceText(
        canvas: Canvas,
        text: String,
        left: Int,
        top: Int,
        width: Int,
        textSize: Float,
        color: Int,
        bold: Boolean = false,
        alignment: Layout.Alignment = Layout.Alignment.ALIGN_OPPOSITE
    ): Int {
        val textPaint = TextPaint(Paint.ANTI_ALIAS_FLAG).apply {
            this.color = color
            this.textSize = textSize
            typeface = Typeface.create(
                "sans-serif",
                if (bold) Typeface.BOLD else Typeface.NORMAL
            )
        }
        val layout = StaticLayout.Builder.obtain(text, 0, text.length, textPaint, width)
            .setAlignment(alignment)
            .setTextDirection(TextDirectionHeuristics.RTL)
            .setIncludePad(false)
            .build()

        canvas.save()
        canvas.translate(left.toFloat(), top.toFloat())
        layout.draw(canvas)
        canvas.restore()
        return layout.height
    }

    private fun drawInvoiceRule(canvas: Canvas, startX: Int, y: Int, endX: Int, color: Int, strokeWidth: Float) {
        val paint = Paint(Paint.ANTI_ALIAS_FLAG).apply {
            this.color = color
            this.strokeWidth = strokeWidth
        }
        canvas.drawLine(startX.toFloat(), y.toFloat(), endX.toFloat(), y.toFloat(), paint)
    }

    // ----------------------------------------------------
    // HISTORY TAB
    // ----------------------------------------------------
    private fun switchBottomTab(history: Boolean) {
        sectionPos.visibility = if (history) View.GONE else View.VISIBLE
        sectionHistory.visibility = if (history) View.VISIBLE else View.GONE

        val blue = ContextCompat.getColor(this, R.color.pf_cobalt)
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
                val empty = TextView(this).apply {
                    text = "لا توجد عمليات مسجلة بعد"
                    textSize = 12f
                    setPadding(16, 24, 16, 24)
                    setTextColor(ContextCompat.getColor(this@MainActivity, R.color.pf_text_secondary))
                }
                layoutHistoryList.addView(empty)
                return@get
            }

            for (i in 0 until arr.length()) {
                val tx = arr.optJSONObject(i) ?: continue
                val plate = tx.optJSONObject("vehicle")?.optString("plate_number") ?: "-"
                val fuel = tx.optJSONObject("fuel_type")?.optString("name") ?: ""
                val method = methodLabel(tx.optString("verification_method", "nfc"))
                val amount = tx.optDouble("total_amount", 0.0)
                val liters = tx.optDouble("liters", 0.0)

                val card = Button(this).apply {
                    text = String.format(
                        Locale.US,
                        "%s (%s) • %s\n%.1f لتر — %.2f ج.م",
                        plate,
                        method,
                        tx.optString("transaction_code"),
                        liters,
                        amount
                    )
                    textSize = 12f
                    isAllCaps = false
                    setBackgroundResource(R.drawable.bg_card)
                    setTextColor(ContextCompat.getColor(this@MainActivity, R.color.pf_charcoal))
                    val params = LinearLayout.LayoutParams(
                        LinearLayout.LayoutParams.MATCH_PARENT,
                        LinearLayout.LayoutParams.WRAP_CONTENT
                    ).apply { bottomMargin = 14 }
                    layoutParams = params
                    setPadding(26, 20, 26, 20)
                    setOnClickListener {
                        val normalized = JSONObject().apply {
                            put("station_name", tx.optJSONObject("station")?.optString("name", ""))
                            put("transaction_code", tx.optString("transaction_code"))
                            put("verification_method", tx.optString("verification_method", "nfc"))
                            put("company_name", "-")
                            put("plate_number", plate)
                            put("driver_name", tx.optJSONObject("driver")?.optString("name", "-"))
                            put("fuel_name", fuel)
                            put("liters", liters)
                            put("total_amount", amount)
                        }
                        showReceiptDialog(normalized, resetAfter = false)
                    }
                }
                layoutHistoryList.addView(card)
            }
        }
    }

    private fun methodLabel(method: String): String = when (method) {
        "qr" -> "QR"
        "manual" -> "يدوي"
        else -> "NFC"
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

    private fun hideAlert() {
        tvAlert.visibility = View.GONE
    }

    private fun logout() {
        api.post("/auth/logout", JSONObject()) {
            session.clearAuth()
            redirectToLogin()
        }
    }

    private fun redirectToLogin() {
        startActivity(Intent(this, LoginActivity::class.java))
        finish()
    }
}
