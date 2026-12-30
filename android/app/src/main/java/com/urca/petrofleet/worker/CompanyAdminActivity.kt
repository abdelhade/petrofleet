package com.urca.petrofleet.worker

import android.content.Intent
import android.graphics.Typeface
import android.net.Uri
import android.os.Bundle
import android.text.InputType
import android.view.Gravity
import android.view.View
import android.widget.ArrayAdapter
import android.widget.Button
import android.widget.EditText
import android.widget.LinearLayout
import android.widget.ScrollView
import android.widget.Spinner
import android.widget.TextView
import android.widget.Toast
import androidx.activity.result.contract.ActivityResultContracts
import androidx.appcompat.app.AlertDialog
import androidx.appcompat.app.AppCompatActivity
import androidx.appcompat.app.AppCompatDelegate
import androidx.core.content.ContextCompat
import org.json.JSONArray
import org.json.JSONObject
import java.util.Locale

class CompanyAdminActivity : AppCompatActivity() {

    private enum class Section(val title: String, val hint: String, val path: String, val permissions: Array<String>) {
        HOME("نظرة عامة", "ملخص أسطول الشركة واستهلاك الوقود", "/company/dashboard", arrayOf("company.manage", "dashboard.view")),
        VEHICLES("المركبات", "مركبات الشركة واستهلاكها الشهري", "/company/vehicles", arrayOf("vehicle.manage", "vehicles.view")),
        DRIVERS("السائقون", "السائقون وحالة حساباتهم", "/company/drivers", arrayOf("driver.manage", "drivers.view")),
        TRANSACTIONS("العمليات", "أحدث عمليات التموين المسجلة", "/company/transactions?limit=100", arrayOf("transaction.view", "transactions.view")),
        STATEMENT("كشف الحساب", "الحركات المالية والرصيد التراكمي", "/company/statement", arrayOf("ledger.view", "reports.view")),
        REPORTS("التقارير", "ملخص الاستهلاك حسب المركبة", "/company/reports", arrayOf("report.view", "reports.view"))
    }

    private lateinit var session: SessionStore
    private lateinit var api: ApiClient
    private lateinit var tvCompanyName: TextView
    private lateinit var tvAdminName: TextView
    private lateinit var tvSectionTitle: TextView
    private lateinit var tvSectionHint: TextView
    private lateinit var tvAlert: TextView
    private lateinit var content: LinearLayout
    private var selectedSection = Section.HOME
    private var permissions = emptySet<String>()
    private var requestVersion = 0
    private var reportTable: ReportTable? = null
    private var pendingExport: ByteArray? = null

    private val exportReportLauncher = registerForActivityResult(
        ActivityResultContracts.StartActivityForResult()
    ) { result ->
        val bytes = pendingExport
        pendingExport = null
        if (result.resultCode != RESULT_OK || bytes == null) return@registerForActivityResult
        val uri = result.data?.data
        if (uri == null) {
            showError("لم يتم اختيار مكان لحفظ الملف")
            return@registerForActivityResult
        }
        try {
            val output = contentResolver.openOutputStream(uri)
                ?: throw java.io.IOException("تعذر فتح الملف للكتابة")
            output.use { it.write(bytes) }
            Toast.makeText(this, "تم حفظ التقرير بنجاح", Toast.LENGTH_SHORT).show()
        } catch (error: Exception) {
            showError("تعذر حفظ التقرير: ${error.localizedMessage ?: "خطأ في الملف"}")
        }
    }
    private var statementType: String = "all"
    private var statementFrom: String = ""
    private var statementTo: String = ""
    private var txSearchQuery: String = ""

    override fun onCreate(savedInstanceState: Bundle?) {
        AppCompatDelegate.setDefaultNightMode(AppCompatDelegate.MODE_NIGHT_NO)
        super.onCreate(savedInstanceState)

        session = SessionStore(this)
        if (session.token.isNullOrBlank() || !AppKind.allowsCompanyScreen || !AppKind.allowed(session.userJson)) {
            session.clearAuth()
            redirectToLogin()
            return
        }

        setContentView(R.layout.activity_company_admin)
        api = ApiClient(session)
        tvCompanyName = findViewById(R.id.tvAdminCompanyName)
        tvAdminName = findViewById(R.id.tvAdminName)
        tvSectionTitle = findViewById(R.id.tvAdminSectionTitle)
        tvSectionHint = findViewById(R.id.tvAdminSectionHint)
        tvAlert = findViewById(R.id.tvAdminAlert)
        content = findViewById(R.id.layoutAdminContent)

        val user = session.userJson
        tvCompanyName.text = user?.optString("company_name").orEmpty().ifBlank { "إدارة الشركة" }
        tvAdminName.text = user?.optString("full_name").orEmpty().ifBlank {
            user?.optString("username").orEmpty().ifBlank { "مسؤول الشركة" }
        }

        findViewById<Button>(R.id.btnAdminHome).setOnClickListener { showSection(Section.HOME) }
        findViewById<Button>(R.id.btnAdminVehicles).setOnClickListener { showSection(Section.VEHICLES) }
        findViewById<Button>(R.id.btnAdminDrivers).setOnClickListener { showSection(Section.DRIVERS) }
        findViewById<Button>(R.id.btnAdminTransactions).setOnClickListener { showSection(Section.TRANSACTIONS) }
        findViewById<Button>(R.id.btnAdminStatement).setOnClickListener { showSection(Section.STATEMENT) }
        findViewById<Button>(R.id.btnAdminReports).setOnClickListener { showSection(Section.REPORTS) }
        findViewById<Button>(R.id.btnAdminRefresh).setOnClickListener { loadSection() }
        findViewById<Button>(R.id.btnAdminAdd).setOnClickListener { addCurrentItem() }
        findViewById<Button>(R.id.btnAdminLogout).setOnClickListener { logout() }
        findViewById<Button>(R.id.btnAdminExportExcel).setOnClickListener { exportReport(excel = true) }
        findViewById<Button>(R.id.btnAdminExportPdf).setOnClickListener { exportReport(excel = false) }

        loadPermissions()
    }

    private fun loadPermissions() {
        content.removeAllViews()
        addMessage("جاري التحقق من صلاحيات الحساب...")
        api.get("/auth/me") { result ->
            if (!result.isSuccess) {
                if (result.httpCode == 401) {
                    session.clearAuth()
                    redirectToLogin()
                } else {
                    showError(result.message)
                }
                return@get
            }

            val user = result.body.optJSONObject("user")
            if (user == null || (!hasRole(user, "company_admin") && !(AppKind.isAll && AppKind.hasAnyPermission(user, "company.manage")))) {
                showError("هذا الحساب غير مصرح له بواجهة مسؤول الشركة")
                content.removeAllViews()
                addMessage("سجّل الدخول بحساب Company Admin للمتابعة.")
                return@get
            }

            session.userJson = user
            tvCompanyName.text = user.optString("company_name").ifBlank { "إدارة الشركة" }
            tvAdminName.text = user.optString("full_name").ifBlank {
                user.optString("username").ifBlank { "مسؤول الشركة" }
            }
            permissions = permissionNames(user)
            if (!AppKind.hasAnyPermission(permissions, "company.manage", "dashboard.view", "companies.view")) {
                showError("هذا الحساب لا يملك صلاحية إدارة الشركة")
                content.removeAllViews()
                addMessage("راجع مسؤول النظام لمنح صلاحية إدارة الشركة.")
                updateNavigation()
                return@get
            }

            val availableSections = Section.values().filter { AppKind.hasAnyPermission(permissions, *it.permissions) }
            if (availableSections.isEmpty()) {
                showError("لا توجد صلاحيات مفعّلة لهذا الحساب")
                content.removeAllViews()
                addMessage("راجع مسؤول النظام لمنح الصلاحيات المطلوبة.")
                updateNavigation()
                return@get
            }

            updateNavigation()
            showSection(availableSections.first())
        }
    }

    private fun showSection(section: Section) {
        if (!AppKind.hasAnyPermission(permissions, *section.permissions)) {
            showError("ليست لديك صلاحية لعرض هذا القسم")
            return
        }
        selectedSection = section
        reportTable = null
        updateExportActions()
        tvSectionTitle.text = section.title
        tvSectionHint.text = section.hint
        tvAlert.visibility = View.GONE
        updateNavigation()
        loadSection()
    }

    private fun updateNavigation() {
        val buttons = mapOf(
            Section.HOME to R.id.btnAdminHome,
            Section.VEHICLES to R.id.btnAdminVehicles,
            Section.DRIVERS to R.id.btnAdminDrivers,
            Section.TRANSACTIONS to R.id.btnAdminTransactions,
            Section.STATEMENT to R.id.btnAdminStatement,
            Section.REPORTS to R.id.btnAdminReports
        )
        buttons.forEach { (section, buttonId) ->
            val button = findViewById<Button>(buttonId)
            val selected = section == selectedSection
            button.visibility = if (AppKind.hasAnyPermission(permissions, *section.permissions)) View.VISIBLE else View.GONE
            button.setBackgroundResource(if (selected) R.color.pf_cobalt_soft else R.color.pf_white)
            button.setTextColor(
                ContextCompat.getColor(
                    this,
                    if (selected) R.color.pf_cobalt else R.color.pf_text_secondary
                )
            )
        }
        findViewById<Button>(R.id.btnAdminAdd).visibility = when (selectedSection) {
            Section.VEHICLES -> if (AppKind.hasAnyPermission(permissions, "vehicle.manage", "vehicles.create")) View.VISIBLE else View.GONE
            Section.DRIVERS -> if (AppKind.hasAnyPermission(permissions, "driver.manage", "drivers.create")) View.VISIBLE else View.GONE
            else -> View.GONE
        }
    }

    private fun addCurrentItem() {
        when (selectedSection) {
            Section.VEHICLES -> if (AppKind.hasAnyPermission(permissions, "vehicle.manage", "vehicles.create")) loadFuelTypesForVehicleForm()
            Section.DRIVERS -> if (AppKind.hasAnyPermission(permissions, "driver.manage", "drivers.create")) showDriverForm()
            else -> showError("الإضافة غير متاحة في هذا القسم")
        }
    }

    private fun loadFuelTypesForVehicleForm() {
        api.get("/company/fuel-types") { result ->
            if (!result.isSuccess) {
                showError(result.message)
                return@get
            }

            val fuelTypes = result.body.optJSONArray("data") ?: JSONArray()
            if (fuelTypes.length() == 0) {
                showError("لا توجد أنواع وقود متاحة لإضافة مركبة")
                return@get
            }

            showVehicleForm(fuelTypes)
        }
    }

    private fun showVehicleForm(fuelTypes: JSONArray) {
        val form = createFormContainer()
        val plateInput = addFormInput(form, "رقم اللوحة", InputType.TYPE_CLASS_TEXT)
        val modelInput = addFormInput(form, "الموديل", InputType.TYPE_CLASS_TEXT)
        val fuelLabels = (0 until fuelTypes.length()).map { index ->
            val fuel = fuelTypes.optJSONObject(index) ?: JSONObject()
            "${fuel.optString("name")} — ${formatCurrency(fuel.optDouble("price_per_liter"))}/لتر"
        }
        val fuelSpinner = Spinner(this).apply {
            adapter = ArrayAdapter(
                this@CompanyAdminActivity,
                android.R.layout.simple_spinner_dropdown_item,
                fuelLabels
            )
            background = ContextCompat.getDrawable(this@CompanyAdminActivity, R.drawable.bg_input)
            setPadding(dp(10), 0, dp(10), 0)
        }
        form.addView(fuelSpinner, formFieldLayout())
        val formError = formErrorView(form)
        val dialog = createFormDialog("إضافة مركبة", form)
        dialog.setOnShowListener {
            val saveButton = dialog.getButton(AlertDialog.BUTTON_POSITIVE)
            saveButton.setOnClickListener {
                val plate = plateInput.text.toString().trim()
                val model = modelInput.text.toString().trim()
                if (plate.isEmpty() || model.isEmpty()) {
                    showFormError(formError, "أدخل رقم اللوحة والموديل")
                    return@setOnClickListener
                }

                val fuelType = fuelTypes.optJSONObject(fuelSpinner.selectedItemPosition)
                if (fuelType == null) {
                    showFormError(formError, "اختر نوع الوقود")
                    return@setOnClickListener
                }

                val payload = JSONObject()
                    .put("plate_number", plate)
                    .put("model", model)
                    .put("fuel_type_id", fuelType.optInt("id"))
                submitForm(
                    dialog,
                    saveButton,
                    formError,
                    "/company/vehicles",
                    payload,
                    "تمت إضافة المركبة بنجاح"
                )
            }
        }
        dialog.show()
    }

    private fun showDriverForm() {
        val form = createFormContainer()
        val nameInput = addFormInput(form, "اسم السائق", InputType.TYPE_CLASS_TEXT)
        val phoneInput = addFormInput(form, "رقم الهاتف (اختياري)", InputType.TYPE_CLASS_PHONE)
        val nationalIdInput = addFormInput(form, "الرقم القومي (اختياري)", InputType.TYPE_CLASS_TEXT)
        val pinInput = addFormInput(
            form,
            "كود PIN (من 4 إلى 6 أرقام)",
            InputType.TYPE_CLASS_NUMBER or InputType.TYPE_NUMBER_VARIATION_PASSWORD
        ).apply {
            filters = arrayOf(android.text.InputFilter.LengthFilter(6))
        }
        val formError = formErrorView(form)
        val dialog = createFormDialog("إضافة سائق", form)
        dialog.setOnShowListener {
            val saveButton = dialog.getButton(AlertDialog.BUTTON_POSITIVE)
            saveButton.setOnClickListener {
                val name = nameInput.text.toString().trim()
                val pin = pinInput.text.toString()
                if (name.isEmpty()) {
                    showFormError(formError, "أدخل اسم السائق")
                    return@setOnClickListener
                }
                if (!pin.matches(Regex("^\\d{4,6}$"))) {
                    showFormError(formError, "كود PIN يجب أن يتكون من 4 إلى 6 أرقام")
                    return@setOnClickListener
                }

                val payload = JSONObject()
                    .put("name", name)
                    .put("pin", pin)
                    .put("phone", phoneInput.text.toString().trim())
                    .put("national_id", nationalIdInput.text.toString().trim())
                submitForm(
                    dialog,
                    saveButton,
                    formError,
                    "/company/drivers",
                    payload,
                    "تمت إضافة السائق بنجاح"
                )
            }
        }
        dialog.show()
    }

    private fun submitForm(
        dialog: AlertDialog,
        saveButton: Button,
        formError: TextView,
        path: String,
        payload: JSONObject,
        successMessage: String
    ) {
        saveButton.isEnabled = false
        saveButton.text = "جاري الحفظ..."
        api.post(path, payload) { result ->
            if (result.isSuccess) {
                dialog.dismiss()
                Toast.makeText(this, successMessage, Toast.LENGTH_SHORT).show()
                loadSection()
                return@post
            }

            saveButton.isEnabled = true
            saveButton.text = "حفظ"
            showFormError(formError, result.message)
        }
    }

    private fun createFormDialog(title: String, form: LinearLayout): AlertDialog {
        val scrollView = ScrollView(this).apply {
            isFillViewport = true
            addView(form)
        }
        return AlertDialog.Builder(this)
            .setTitle(title)
            .setView(scrollView)
            .setPositiveButton("حفظ", null)
            .setNegativeButton("إلغاء", null)
            .create()
    }

    private fun createFormContainer(): LinearLayout =
        LinearLayout(this).apply {
            orientation = LinearLayout.VERTICAL
            setPadding(dp(20), dp(12), dp(20), dp(8))
        }

    private fun addFormInput(form: LinearLayout, hint: String, inputType: Int): EditText =
        EditText(this).apply {
            this.hint = hint
            this.inputType = inputType
            textSize = 14f
            setTextColor(ContextCompat.getColor(this@CompanyAdminActivity, R.color.pf_charcoal))
            background = ContextCompat.getDrawable(this@CompanyAdminActivity, R.drawable.bg_input)
            setPadding(dp(12), 0, dp(12), 0)
            form.addView(this, formFieldLayout())
        }

    private fun formFieldLayout(): LinearLayout.LayoutParams =
        LinearLayout.LayoutParams(-1, dp(50)).apply {
            bottomMargin = dp(10)
        }

    private fun formErrorView(form: LinearLayout): TextView =
        makeText("", 12, R.color.pf_red, true).apply {
            visibility = View.GONE
            form.addView(this, LinearLayout.LayoutParams(-1, -2))
        }

    private fun showFormError(errorView: TextView, message: String) {
        errorView.text = message
        errorView.visibility = View.VISIBLE
    }

    private fun loadSection() {
        val section = selectedSection
        if (!AppKind.hasAnyPermission(permissions, *section.permissions)) {
            showError("ليست لديك صلاحية لعرض هذا القسم")
            return
        }
        reportTable = null
        updateExportActions()
        val version = ++requestVersion
        content.removeAllViews()
        addMessage("جاري تحميل البيانات...")
        val requestPath = if (section == Section.STATEMENT) {
            val params = mutableListOf("type=${Uri.encode(statementType)}", "per_page=50")
            if (statementFrom.isNotBlank()) params += "from=${Uri.encode(statementFrom)}"
            if (statementTo.isNotBlank()) params += "to=${Uri.encode(statementTo)}"
            "${section.path}?${params.joinToString("&")}"
        } else {
            section.path
        }
        api.get(requestPath) { result ->
            if (version != requestVersion || section != selectedSection) return@get
            content.removeAllViews()
            if (!result.isSuccess) {
                showError(result.message)
                addMessage("تعذر تحميل البيانات. حاول التحديث مرة أخرى.")
                return@get
            }

            tvAlert.visibility = View.GONE
            val data = result.body.optJSONObject("data") ?: JSONObject()
            when (section) {
                Section.HOME -> renderDashboard(data)
                Section.VEHICLES -> renderVehicles(result.body.optJSONArray("data") ?: JSONArray())
                Section.DRIVERS -> renderDrivers(result.body.optJSONArray("data") ?: JSONArray())
                Section.TRANSACTIONS -> renderTransactions(result.body.optJSONArray("data") ?: JSONArray())
                Section.STATEMENT -> renderStatement(data)
                Section.REPORTS -> {
                    reportTable = createReportTable(data)
                    updateExportActions()
                    renderReports(data)
                }
            }
        }
    }

    private fun createReportTable(data: JSONObject): ReportTable {
        val summary = data.optJSONObject("summary") ?: JSONObject()
        val rows = data.optJSONArray("by_vehicle") ?: JSONArray()
        val tableRows = (0 until rows.length()).mapNotNull { index ->
            val entry = rows.optJSONObject(index) ?: return@mapNotNull null
            val vehicle = entry.optJSONObject("vehicle") ?: JSONObject()
            listOf(
                vehicle.optString("plate_number").ifBlank { "مركبة" },
                entry.optInt("tx_count").toString(),
                formatLiters(entry.optDouble("liters")),
                formatCurrency(entry.optDouble("sales"))
            )
        }
        return ReportTable(
            title = "تقرير الشركة - ${tvCompanyName.text}",
            summary = listOf(
                "إجمالي العمليات" to summary.optInt("transactions").toString(),
                "إجمالي الاستهلاك" to formatLiters(summary.optDouble("liters")),
                "إجمالي التكلفة" to formatCurrency(summary.optDouble("sales"))
            ),
            headers = listOf("المركبة", "العمليات", "الكمية", "التكلفة"),
            rows = tableRows
        )
    }

    private fun updateExportActions() {
        findViewById<LinearLayout>(R.id.layoutAdminReportExports).visibility =
            if (selectedSection == Section.REPORTS && reportTable != null) View.VISIBLE else View.GONE
    }

    private fun exportReport(excel: Boolean) {
        val table = reportTable ?: return showError("حمّل التقرير قبل تصديره")
        val bytes = try {
            if (excel) ReportExport.toXlsx(table) else ReportExport.toPdf(table)
        } catch (error: Exception) {
            showError("تعذر تجهيز التقرير: ${error.localizedMessage ?: "خطأ غير معروف"}")
            return
        }
        pendingExport = bytes
        val extension = if (excel) "xlsx" else "pdf"
        val intent = Intent(Intent.ACTION_CREATE_DOCUMENT).apply {
            addCategory(Intent.CATEGORY_OPENABLE)
            type = if (excel) {
                "application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"
            } else {
                "application/pdf"
            }
            putExtra(Intent.EXTRA_TITLE, "petrofleet-company-report.$extension")
        }
        try {
            exportReportLauncher.launch(intent)
        } catch (error: Exception) {
            pendingExport = null
            showError("تعذر فتح نافذة حفظ الملف: ${error.localizedMessage ?: "غير متاحة"}")
        }
    }

    private fun renderDashboard(data: JSONObject) {
        val company = data.optJSONObject("company") ?: JSONObject()
        val fleet = data.optJSONObject("fleet") ?: JSONObject()
        val usage = data.optJSONObject("monthUsage") ?: JSONObject()

        addCard {
            addCardTitle(company.optString("name").ifBlank { tvCompanyName.text.toString() })
            addCardLine("نوع الفوترة: ${billingLabel(company.optString("billing_type"))}")
            addCardLine("الرصيد الحالي: ${formatCurrency(company.optDouble("balance", 0.0))}")
        }
        addStatsRow(
            "المركبات",
            fleet.optInt("total_vehicles").toString(),
            "السائقون",
            fleet.optInt("total_drivers").toString()
        )
        addStatsRow(
            "استهلاك الشهر",
            String.format(Locale.US, "%.1f لتر", usage.optDouble("total_liters_month")),
            "تكلفة الشهر",
            formatCurrency(usage.optDouble("total_cost_month"))
        )
        addStatsRow(
            "عمليات الشهر",
            usage.optInt("total_transactions_month").toString(),
            "بطاقات NFC النشطة",
            fleet.optInt("active_nfc_tags").toString()
        )
        addCard {
            addCardTitle("الوصول السريع")
            addCardLine("استخدم شريط التنقل لعرض المركبات والسائقين وسجل العمليات والتقارير.")
        }
    }

    private fun renderVehicles(vehicles: JSONArray) {
        if (vehicles.length() == 0) {
            addMessage("لا توجد مركبات مسجلة للشركة.")
            return
        }

        for (index in 0 until vehicles.length()) {
            val vehicle = vehicles.optJSONObject(index) ?: continue
            val vehicleId = vehicle.optInt("id")
            val isActive = vehicle.optString("status", "active").lowercase(Locale.ROOT) == "active"
            addCard {
                addCardTitle(vehicle.optString("plate_number").ifBlank { "مركبة" })
                addCardLine("الموديل: ${vehicle.optString("model").ifBlank { "غير محدد" }}")
                addCardLine("الوقود: ${vehicle.optString("fuel_name").ifBlank { "غير محدد" }}")
                addCardLine("بطاقة NFC: ${vehicle.optString("tag_uid").ifBlank { "غير مرتبطة" }}")
                addCardLine("استهلاك الشهر: ${formatLiters(vehicle.optDouble("consumed_month_liters"))}")
                addCardLine("الحالة: ${statusLabel(vehicle.optString("status"))}")
                if (vehicleId > 0 && AppKind.hasAnyPermission(permissions, "vehicle.manage", "vehicles.edit")) {
                    val nextStatus = if (isActive) "suspended" else "active"
                    val btnToggle = Button(this@CompanyAdminActivity).apply {
                        text = if (isActive) "إيقاف المركبة" else "تفعيل المركبة"
                        textSize = 12f
                        setTypeface(null, Typeface.BOLD)
                        setTextColor(ContextCompat.getColor(this@CompanyAdminActivity, if (isActive) R.color.pf_red else R.color.pf_emerald))
                        setBackgroundResource(R.drawable.bg_btn_muted)
                        layoutParams = LinearLayout.LayoutParams(-1, dp(40)).apply { topMargin = dp(8) }
                        setOnClickListener {
                            toggleEntityStatus(
                                path = "/company/vehicles/$vehicleId",
                                nextStatus = nextStatus,
                                successMessage = if (isActive) "تم إيقاف المركبة" else "تم تفعيل المركبة"
                            )
                        }
                    }
                    addView(btnToggle)
                }
            }
        }
    }

    private fun renderDrivers(drivers: JSONArray) {
        if (drivers.length() == 0) {
            addMessage("لا يوجد سائقون مسجلون للشركة.")
            return
        }

        for (index in 0 until drivers.length()) {
            val driver = drivers.optJSONObject(index) ?: continue
            val driverId = driver.optInt("id")
            val isActive = driver.optString("status", "active").lowercase(Locale.ROOT) == "active"
            val locked = driver.optBoolean("is_locked")
            addCard {
                addCardTitle(driver.optString("name").ifBlank { "سائق" })
                addCardLine("رقم دخول السائق: $driverId")
                addCardLine("الهاتف: ${driver.optString("phone").ifBlank { "غير مسجل" }}")
                addCardLine("عدد الرحلات: ${driver.optInt("total_trips")}")
                addCardLine("الحالة: ${if (locked) "مقفل مؤقتًا" else statusLabel(driver.optString("status"))}")
                if (locked) addCardLine("انتهاء القفل: ${formatDate(driver.optString("locked_until"))}")
                if (driverId > 0 && AppKind.hasAnyPermission(permissions, "driver.manage", "drivers.edit")) {
                    val actionRow = LinearLayout(this@CompanyAdminActivity).apply {
                        orientation = LinearLayout.HORIZONTAL
                        layoutDirection = View.LAYOUT_DIRECTION_RTL
                        layoutParams = LinearLayout.LayoutParams(-1, -2).apply { topMargin = dp(8) }
                    }
                    val btnResetPin = Button(this@CompanyAdminActivity).apply {
                        text = "إعادة تعيين PIN"
                        textSize = 11f
                        setTypeface(null, Typeface.BOLD)
                        setTextColor(ContextCompat.getColor(this@CompanyAdminActivity, R.color.pf_cobalt))
                        setBackgroundResource(R.drawable.bg_btn_muted)
                        layoutParams = LinearLayout.LayoutParams(0, dp(38), 1f).apply { marginEnd = dp(6) }
                        setOnClickListener { showResetDriverPinDialog(driverId, driver.optString("name")) }
                    }
                    val nextStatus = if (isActive) "suspended" else "active"
                    val btnToggle = Button(this@CompanyAdminActivity).apply {
                        text = if (isActive) "إيقاف" else "تفعيل"
                        textSize = 11f
                        setTypeface(null, Typeface.BOLD)
                        setTextColor(ContextCompat.getColor(this@CompanyAdminActivity, if (isActive) R.color.pf_red else R.color.pf_emerald))
                        setBackgroundResource(R.drawable.bg_btn_muted)
                        layoutParams = LinearLayout.LayoutParams(0, dp(38), 1f)
                        setOnClickListener {
                            toggleEntityStatus(
                                path = "/company/drivers/$driverId",
                                nextStatus = nextStatus,
                                successMessage = if (isActive) "تم إيقاف السائق" else "تم تفعيل السائق"
                            )
                        }
                    }
                    actionRow.addView(btnResetPin)
                    actionRow.addView(btnToggle)
                    addView(actionRow)
                }
            }
        }
    }

    private fun renderTransactions(transactions: JSONArray) {
        addCard {
            addCardTitle("بحث في العمليات")
            val row = LinearLayout(this@CompanyAdminActivity).apply {
                orientation = LinearLayout.HORIZONTAL
                gravity = Gravity.CENTER_VERTICAL
                layoutParams = LinearLayout.LayoutParams(-1, -2).apply { topMargin = dp(6) }
            }
            val etSearch = EditText(this@CompanyAdminActivity).apply {
                hint = "ابحث بالكود أو اللوحة أو السائق أو المحطة..."
                setText(txSearchQuery)
                textSize = 13f
                setPadding(dp(10), dp(8), dp(10), dp(8))
                setBackgroundResource(R.drawable.bg_input)
                layoutParams = LinearLayout.LayoutParams(0, dp(42), 1f).apply { marginEnd = dp(8) }
            }
            val btnSearch = Button(this@CompanyAdminActivity).apply {
                text = "بحث"
                textSize = 12f
                setTypeface(null, Typeface.BOLD)
                setTextColor(ContextCompat.getColor(this@CompanyAdminActivity, R.color.pf_white))
                setBackgroundResource(R.drawable.bg_btn_cobalt)
                layoutParams = LinearLayout.LayoutParams(dp(72), dp(42))
                setOnClickListener {
                    txSearchQuery = etSearch.text.toString().trim()
                    content.removeAllViews()
                    renderTransactions(transactions)
                }
            }
            row.addView(etSearch)
            row.addView(btnSearch)
            addView(row)
        }

        val query = txSearchQuery.lowercase(Locale.ROOT)
        val filtered = (0 until transactions.length()).mapNotNull { transactions.optJSONObject(it) }.filter { tx ->
            if (query.isBlank()) true
            else listOf(
                tx.optString("transaction_code"),
                tx.optString("plate_number"),
                tx.optString("driver_name"),
                tx.optString("station_name"),
                tx.optString("fuel_type_name")
            ).any { it.lowercase(Locale.ROOT).contains(query) }
        }

        if (filtered.isEmpty()) {
            addMessage(if (query.isBlank()) "لا توجد عمليات تموين مسجلة." else "لا توجد عمليات مطابقة للبحث.")
            return
        }

        for (transaction in filtered) {
            val odometerUrl = transaction.optString("odometer_image_url").trim()
            addCard {
                addCardTitle(transaction.optString("transaction_code").ifBlank { "عملية تموين" })
                addCardLine("التاريخ: ${formatDate(transaction.optString("created_at"))}")
                addCardLine("المركبة: ${transaction.optString("plate_number").ifBlank { "غير متاح" }}")
                addCardLine("السائق: ${transaction.optString("driver_name").ifBlank { "غير متاح" }}")
                addCardLine("المحطة: ${transaction.optString("station_name").ifBlank { "غير متاح" }}")
                addCardLine("الوقود: ${transaction.optString("fuel_type_name").ifBlank { "غير متاح" }}")
                addCardLine(
                    "الكمية: ${formatLiters(transaction.optDouble("liters"))} • " +
                        "الإجمالي: ${formatCurrency(transaction.optDouble("total_amount"))}"
                )
                if (odometerUrl.isNotBlank() && odometerUrl != "null") {
                    val photoBtn = Button(this@CompanyAdminActivity).apply {
                        text = "📷 عرض صورة العداد"
                        textSize = 12f
                        setTypeface(null, Typeface.BOLD)
                        setTextColor(ContextCompat.getColor(this@CompanyAdminActivity, R.color.pf_cobalt))
                        setBackgroundResource(R.drawable.bg_btn_muted)
                        layoutParams = LinearLayout.LayoutParams(-1, dp(40)).apply { topMargin = dp(8) }
                        setOnClickListener {
                            ImageDialogHelper.showOdometerImageDialog(this@CompanyAdminActivity, odometerUrl)
                        }
                    }
                    addView(photoBtn)
                }
            }
        }
    }

    private fun renderStatement(data: JSONObject) {
        addCard {
            addCardTitle("فلترة كشف الحساب")

            val types = listOf("all" to "كل الحركات", "credit" to "إيداعات فقط", "debit" to "خصومات فقط")
            val spinnerType = Spinner(this@CompanyAdminActivity).apply {
                adapter = ArrayAdapter(this@CompanyAdminActivity, android.R.layout.simple_spinner_dropdown_item, types.map { it.second })
                setSelection(types.indexOfFirst { it.first == statementType }.coerceAtLeast(0))
                setBackgroundResource(R.drawable.bg_input)
                layoutParams = LinearLayout.LayoutParams(-1, dp(44)).apply { topMargin = dp(8) }
            }
            addView(spinnerType)

            val dateRow = LinearLayout(this@CompanyAdminActivity).apply {
                orientation = LinearLayout.HORIZONTAL
                layoutParams = LinearLayout.LayoutParams(-1, -2).apply { topMargin = dp(8) }
            }
            val etFrom = EditText(this@CompanyAdminActivity).apply {
                hint = "من (YYYY-MM-DD)"
                setText(statementFrom)
                inputType = InputType.TYPE_CLASS_TEXT
                textSize = 12f
                setPadding(dp(10), dp(8), dp(10), dp(8))
                setBackgroundResource(R.drawable.bg_input)
                layoutParams = LinearLayout.LayoutParams(0, dp(42), 1f).apply { marginEnd = dp(6) }
            }
            val etTo = EditText(this@CompanyAdminActivity).apply {
                hint = "إلى (YYYY-MM-DD)"
                setText(statementTo)
                inputType = InputType.TYPE_CLASS_TEXT
                textSize = 12f
                setPadding(dp(10), dp(8), dp(10), dp(8))
                setBackgroundResource(R.drawable.bg_input)
                layoutParams = LinearLayout.LayoutParams(0, dp(42), 1f)
            }
            dateRow.addView(etFrom)
            dateRow.addView(etTo)
            addView(dateRow)

            val btnApply = Button(this@CompanyAdminActivity).apply {
                text = "تطبيق الفلتر"
                textSize = 12f
                setTypeface(null, Typeface.BOLD)
                setTextColor(ContextCompat.getColor(this@CompanyAdminActivity, R.color.pf_white))
                setBackgroundResource(R.drawable.bg_btn_cobalt)
                layoutParams = LinearLayout.LayoutParams(-1, dp(42)).apply { topMargin = dp(10) }
                setOnClickListener {
                    statementType = types.getOrNull(spinnerType.selectedItemPosition)?.first ?: "all"
                    statementFrom = etFrom.text.toString().trim()
                    statementTo = etTo.text.toString().trim()
                    loadSection()
                }
            }
            addView(btnApply)
        }

        val summary = data.optJSONObject("summary") ?: JSONObject()
        addStatsRow(
            "الرصيد الافتتاحي",
            formatCurrency(summary.optDouble("opening_balance")),
            "الرصيد الختامي",
            formatCurrency(summary.optDouble("closing_balance"))
        )
        addStatsRow(
            "إجمالي الإيداعات",
            formatCurrency(summary.optDouble("total_credits")),
            "إجمالي الخصومات",
            formatCurrency(summary.optDouble("total_debits"))
        )

        val entries = data.optJSONArray("entries") ?: JSONArray()
        if (entries.length() == 0) {
            addMessage("لا توجد حركات مالية مطابقة للفلاتر.")
            return
        }
        for (i in 0 until entries.length()) {
            val e = entries.optJSONObject(i) ?: continue
            val isCredit = e.optString("entry_type") == "credit"
            val sign = if (isCredit) "+" else "-"
            val plate = e.optString("plate_number").trim()
            val txCode = e.optString("transaction_code").trim()
            addCard {
                addCardTitle("${e.optString("entry_label")} • $sign${formatCurrency(e.optDouble("amount"))}")
                addCardLine("التاريخ: ${e.optString("created_at").ifBlank { "—" }}")
                addCardLine("المصدر: ${e.optString("source_label").ifBlank { "—" }}")
                addCardLine("الرصيد بعد: ${formatCurrency(e.optDouble("balance_after"))}")
                if (plate.isNotBlank() && plate != "null") addCardLine("المركبة: $plate")
                if (txCode.isNotBlank() && txCode != "null") addCardLine("المرجع: $txCode")
                val desc = e.optString("description").trim()
                if (desc.isNotBlank() && desc != "null") addCardLine("البيان: $desc")
            }
        }
    }

    private fun renderReports(data: JSONObject) {
        val summary = data.optJSONObject("summary") ?: JSONObject()
        addStatsRow(
            "إجمالي العمليات",
            summary.optInt("transactions").toString(),
            "إجمالي الاستهلاك",
            formatLiters(summary.optDouble("liters"))
        )
        addStatsRow("إجمالي التكلفة", formatCurrency(summary.optDouble("sales")), "", "")

        val byVehicle = data.optJSONArray("by_vehicle") ?: JSONArray()
        if (byVehicle.length() == 0) {
            addMessage("لا توجد بيانات استهلاك حسب المركبة.")
            return
        }

        addSectionLabel("الاستهلاك حسب المركبة")
        for (index in 0 until byVehicle.length()) {
            val entry = byVehicle.optJSONObject(index) ?: continue
            val vehicle = entry.optJSONObject("vehicle") ?: JSONObject()
            addCard {
                addCardTitle(vehicle.optString("plate_number").ifBlank { "مركبة" })
                addCardLine("العمليات: ${entry.optInt("tx_count")}")
                addCardLine("الكمية: ${formatLiters(entry.optDouble("liters"))}")
                addCardLine("التكلفة: ${formatCurrency(entry.optDouble("sales"))}")
            }
        }
    }

    private fun addStatsRow(firstLabel: String, firstValue: String, secondLabel: String, secondValue: String) {
        val row = LinearLayout(this).apply {
            orientation = LinearLayout.HORIZONTAL
            layoutDirection = View.LAYOUT_DIRECTION_RTL
        }
        if (firstLabel.isNotBlank()) {
            row.addView(
                statCard(firstLabel, firstValue),
                LinearLayout.LayoutParams(0, LinearLayout.LayoutParams.WRAP_CONTENT, 1f).apply {
                    marginEnd = dp(6)
                }
            )
        }
        if (secondLabel.isNotBlank()) {
            row.addView(
                statCard(secondLabel, secondValue),
                LinearLayout.LayoutParams(0, LinearLayout.LayoutParams.WRAP_CONTENT, 1f).apply {
                    marginStart = dp(6)
                }
            )
        }
        content.addView(row, LinearLayout.LayoutParams(-1, -2).apply { bottomMargin = dp(12) })
    }

    private fun statCard(label: String, value: String): LinearLayout =
        LinearLayout(this).apply {
            orientation = LinearLayout.VERTICAL
            background = ContextCompat.getDrawable(this@CompanyAdminActivity, R.drawable.bg_card)
            setPadding(dp(14), dp(14), dp(14), dp(14))
            addView(makeText(label, 11, R.color.pf_text_secondary, false))
            addView(makeText(value, 18, R.color.pf_cobalt, true).apply {
                setPadding(0, dp(7), 0, 0)
            })
        }

    private fun addCard(contentBuilder: LinearLayout.() -> Unit) {
        val card = LinearLayout(this).apply {
            orientation = LinearLayout.VERTICAL
            background = ContextCompat.getDrawable(this@CompanyAdminActivity, R.drawable.bg_card)
            setPadding(dp(16), dp(14), dp(16), dp(14))
            contentBuilder()
        }
        content.addView(card, LinearLayout.LayoutParams(-1, -2).apply { bottomMargin = dp(12) })
    }

    private fun LinearLayout.addCardTitle(text: String) {
        addView(makeText(text, 15, R.color.pf_charcoal, true))
    }

    private fun LinearLayout.addCardLine(text: String) {
        addView(makeText(text, 12, R.color.pf_text_secondary, false).apply {
            setPadding(0, dp(7), 0, 0)
        })
    }

    private fun addSectionLabel(text: String) {
        content.addView(
            makeText(text, 14, R.color.pf_charcoal, true).apply {
                setPadding(0, 0, 0, dp(10))
            }
        )
    }

    private fun addMessage(text: String) {
        content.addView(
            makeText(text, 13, R.color.pf_text_secondary, false).apply {
                gravity = Gravity.CENTER
                setPadding(dp(12), dp(24), dp(12), dp(24))
            },
            LinearLayout.LayoutParams(-1, -2)
        )
    }

    private fun makeText(text: String, size: Int, color: Int, bold: Boolean): TextView =
        TextView(this).apply {
            this.text = text
            textSize = size.toFloat()
            setTextColor(ContextCompat.getColor(this@CompanyAdminActivity, color))
            gravity = Gravity.END
            if (bold) setTypeface(typeface, Typeface.BOLD)
        }

    private fun showError(message: String) {
        tvAlert.text = message
        tvAlert.visibility = View.VISIBLE
    }

    private fun hasRole(user: JSONObject, role: String): Boolean {
        if (user.optString("role") == role) return true
        val roles = user.optJSONArray("roles") ?: return false
        return (0 until roles.length()).any { roles.optString(it) == role }
    }

    private fun permissionNames(user: JSONObject): Set<String> {
        val values = user.optJSONArray("permissions") ?: return emptySet()
        return (0 until values.length()).map { values.optString(it) }.toSet()
    }

    private fun formatCurrency(value: Double): String =
        String.format(Locale.US, "%.2f ج.م", value)

    private fun formatLiters(value: Double): String =
        String.format(Locale.US, "%.1f لتر", value)

    private fun formatDate(value: String): String =
        value.replace('T', ' ').take(16).ifBlank { "غير متاح" }

    private fun statusLabel(status: String): String = when (status.lowercase(Locale.ROOT)) {
        "active" -> "نشط"
        "suspended" -> "موقوف"
        "inactive" -> "غير نشط"
        else -> status.ifBlank { "غير محدد" }
    }

    private fun toggleEntityStatus(path: String, nextStatus: String, successMessage: String) {
        api.patch(path, JSONObject().put("status", nextStatus)) { result ->
            if (!result.isSuccess) {
                showError(result.message)
                return@patch
            }
            Toast.makeText(this, successMessage, Toast.LENGTH_SHORT).show()
            loadSection()
        }
    }

    private fun showResetDriverPinDialog(driverId: Int, driverName: String) {
        val form = createFormContainer()
        val pinInput = addFormInput(
            form,
            "كود PIN الجديد (4 إلى 6 أرقام)",
            InputType.TYPE_CLASS_NUMBER or InputType.TYPE_NUMBER_VARIATION_PASSWORD
        ).apply {
            filters = arrayOf(android.text.InputFilter.LengthFilter(6))
        }
        val formError = formErrorView(form)
        val dialog = createFormDialog("إعادة تعيين PIN — ${driverName.ifBlank { "سائق #$driverId" }}", form)
        dialog.setOnShowListener {
            val saveButton = dialog.getButton(AlertDialog.BUTTON_POSITIVE)
            saveButton.setOnClickListener {
                val pin = pinInput.text.toString()
                if (!pin.matches(Regex("^\\d{4,6}$"))) {
                    showFormError(formError, "كود PIN يجب أن يتكون من 4 إلى 6 أرقام")
                    return@setOnClickListener
                }
                saveButton.isEnabled = false
                saveButton.text = "جاري الحفظ..."
                api.patch("/company/drivers/$driverId/reset-pin", JSONObject().put("pin", pin)) { result ->
                    if (result.isSuccess) {
                        dialog.dismiss()
                        Toast.makeText(this, "تم تحديث كود PIN وفك قفل السائق", Toast.LENGTH_SHORT).show()
                        loadSection()
                        return@patch
                    }
                    saveButton.isEnabled = true
                    saveButton.text = "حفظ"
                    showFormError(formError, result.message)
                }
            }
        }
        dialog.show()
    }

    private fun billingLabel(type: String): String = when (type.lowercase(Locale.ROOT)) {
        "prepaid" -> "مسبق الدفع"
        "credit", "postpaid" -> "آجل"
        else -> type.ifBlank { "غير محدد" }
    }

    private fun dp(value: Int): Int = (value * resources.displayMetrics.density).toInt()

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
