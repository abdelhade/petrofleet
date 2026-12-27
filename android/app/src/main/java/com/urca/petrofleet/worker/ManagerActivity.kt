package com.urca.petrofleet.worker

import android.content.Intent
import android.graphics.Typeface
import android.net.Uri
import android.os.Bundle
import android.text.InputType
import android.view.Gravity
import android.view.View
import android.widget.AdapterView
import android.widget.ArrayAdapter
import android.widget.Button
import android.widget.EditText
import android.widget.LinearLayout
import android.widget.Spinner
import android.widget.TextView
import androidx.appcompat.app.AppCompatActivity
import androidx.appcompat.app.AppCompatDelegate
import androidx.core.content.ContextCompat
import org.json.JSONArray
import org.json.JSONObject
import java.util.Locale

class ManagerActivity : AppCompatActivity() {

    private enum class Section(val title: String, val hint: String) {
        HOME("نظرة عامة", "ملخص تشغيل اليوم"),
        PEOPLE("العاملون", "حسابات العاملين وحالتهم"),
        ASSETS("الأجهزة", "أجهزة POS المرتبطة بالمحطة"),
        TRANSACTIONS("سجل التفويلات", "أحدث عمليات التموين وصور العداد"),
        STATEMENT("كشف حساب الشركات", "الحركات المالية والرصيد التراكمي للشركات"),
        REPORTS("التقارير", "ملخص المبيعات والاستهلاك")
    }

    private lateinit var session: SessionStore
    private lateinit var api: ApiClient
    private lateinit var tvScopeName: TextView
    private lateinit var tvManagerName: TextView
    private lateinit var tvSectionTitle: TextView
    private lateinit var tvSectionHint: TextView
    private lateinit var tvAlert: TextView
    private lateinit var content: LinearLayout
    private var selectedSection = Section.HOME
    private var isSuperAdmin = false
    private var requestVersion = 0
    private var reportTable: ReportTable? = null
    private var pendingExport: ByteArray? = null
    private var txSearchQuery: String = ""
    private var companiesCache: List<Pair<Int, String>> = emptyList()
    private var selectedStatementCompanyId: Int? = null
    private var statementType: String = "all"
    private var statementFrom: String = ""
    private var statementTo: String = ""

    override fun onCreate(savedInstanceState: Bundle?) {
        AppCompatDelegate.setDefaultNightMode(AppCompatDelegate.MODE_NIGHT_NO)
        super.onCreate(savedInstanceState)

        session = SessionStore(this)
        if (session.token.isNullOrBlank() || !AppKind.allowed(session.userJson)) {
            session.clearAuth()
            redirectToLogin()
            return
        }

        setContentView(R.layout.activity_manager)
        api = ApiClient(session)
        tvScopeName = findViewById(R.id.tvManagerScopeName)
        tvManagerName = findViewById(R.id.tvManagerName)
        tvSectionTitle = findViewById(R.id.tvManagerSectionTitle)
        tvSectionHint = findViewById(R.id.tvManagerSectionHint)
        tvAlert = findViewById(R.id.tvManagerAlert)
        content = findViewById(R.id.layoutManagerContent)

        isSuperAdmin = AppKind.hasAnyRole(session.userJson, "super_admin")
        bindHeader(session.userJson)
        applyTabLabels()

        findViewById<Button>(R.id.btnManagerHome).setOnClickListener { showSection(Section.HOME) }
        findViewById<Button>(R.id.btnManagerPeople).setOnClickListener { showSection(Section.PEOPLE) }
        findViewById<Button>(R.id.btnManagerAssets).setOnClickListener { showSection(Section.ASSETS) }
        findViewById<Button>(R.id.btnManagerTransactions).setOnClickListener { showSection(Section.TRANSACTIONS) }
        findViewById<Button>(R.id.btnManagerStatement).setOnClickListener { showSection(Section.STATEMENT) }
        findViewById<Button>(R.id.btnManagerReports).setOnClickListener { showSection(Section.REPORTS) }
        findViewById<Button>(R.id.btnManagerRefresh).setOnClickListener { loadSection() }
        findViewById<Button>(R.id.btnManagerLogout).setOnClickListener { logout() }
        findViewById<Button>(R.id.btnManagerExportExcel).setOnClickListener { exportReport(excel = true) }
        findViewById<Button>(R.id.btnManagerExportPdf).setOnClickListener { exportReport(excel = false) }

        loadPermissions()
    }

    private fun bindHeader(user: JSONObject?) {
        tvManagerName.text = user?.optString("full_name").orEmpty().ifBlank {
            user?.optString("username").orEmpty().ifBlank { "المدير" }
        }
        tvScopeName.text = if (isSuperAdmin) {
            "إدارة النظام"
        } else {
            user?.optString("station_name").orEmpty().ifBlank { "إدارة المحطة" }
        }
    }

    private fun applyTabLabels() {
        findViewById<Button>(R.id.btnManagerPeople).text = if (isSuperAdmin) "الشركات" else "العاملون"
        findViewById<Button>(R.id.btnManagerAssets).text = if (isSuperAdmin) "المحطات" else "الأجهزة"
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
            if (user == null || !AppKind.allowed(user)) {
                showError(AppKind.rejectionMessage())
                content.removeAllViews()
                addMessage("سجّل الدخول بحساب المدير للمتابعة.")
                return@get
            }

            session.userJson = user
            isSuperAdmin = AppKind.hasAnyRole(user, "super_admin")
            bindHeader(user)
            applyTabLabels()
            showSection(Section.HOME)
        }
    }

    private fun showSection(section: Section) {
        selectedSection = section
        reportTable = null
        updateExportActions()
        tvSectionTitle.text = when (section) {
            Section.PEOPLE -> if (isSuperAdmin) "الشركات" else "العاملون"
            Section.ASSETS -> if (isSuperAdmin) "المحطات" else "الأجهزة"
            else -> section.title
        }
        tvSectionHint.text = when (section) {
            Section.HOME -> if (isSuperAdmin) "ملخص النظام والتشغيل اليومي" else "ملخص تشغيل المحطة اليوم"
            Section.PEOPLE -> if (isSuperAdmin) "شركات الأسطول وحالتها" else "حسابات العاملين وحالتهم"
            Section.ASSETS -> if (isSuperAdmin) "المحطات المسجلة في النظام" else "أجهزة POS المرتبطة بالمحطة"
            else -> section.hint
        }
        tvAlert.visibility = View.GONE
        updateNavigation()
        loadSection()
    }

    private fun updateNavigation() {
        val buttons = mapOf(
            Section.HOME to R.id.btnManagerHome,
            Section.PEOPLE to R.id.btnManagerPeople,
            Section.ASSETS to R.id.btnManagerAssets,
            Section.TRANSACTIONS to R.id.btnManagerTransactions,
            Section.STATEMENT to R.id.btnManagerStatement,
            Section.REPORTS to R.id.btnManagerReports
        )
        buttons.forEach { (section, buttonId) ->
            val button = findViewById<Button>(buttonId)
            if (section == Section.STATEMENT) {
                button.visibility = if (isSuperAdmin) View.VISIBLE else View.GONE
            }
            val selected = section == selectedSection
            button.setBackgroundResource(if (selected) R.color.pf_cobalt_soft else R.color.pf_white)
            button.setTextColor(
                ContextCompat.getColor(
                    this,
                    if (selected) R.color.pf_cobalt else R.color.pf_text_secondary
                )
            )
        }
    }

    private fun loadSection() {
        val section = selectedSection
        reportTable = null
        updateExportActions()
        val version = ++requestVersion
        content.removeAllViews()
        addMessage("جاري تحميل البيانات...")

        if (section == Section.STATEMENT) {
            loadAdminStatementSection(version)
            return
        }

        api.get(pathFor(section)) { result ->
            if (version != requestVersion || section != selectedSection) return@get
            content.removeAllViews()
            if (!result.isSuccess) {
                showError(result.message)
                addMessage("تعذر تحميل البيانات. حاول التحديث مرة أخرى.")
                return@get
            }

            tvAlert.visibility = View.GONE
            when (section) {
                Section.HOME -> renderHome(result.body.optJSONObject("data") ?: JSONObject())
                Section.PEOPLE -> if (isSuperAdmin) renderCompanies(listFrom(result)) else renderWorkers(listFrom(result))
                Section.ASSETS -> if (isSuperAdmin) renderStations(listFrom(result)) else renderDevices(listFrom(result))
                Section.TRANSACTIONS -> renderTransactions(listFrom(result), result.body.optJSONObject("stats"))
                Section.STATEMENT -> {}
                Section.REPORTS -> {
                    val data = result.body.optJSONObject("data") ?: JSONObject()
                    reportTable = createReportTable(data)
                    runOnUiThread { updateExportActions() }
                    renderReports(data)
                }
            }
        }
    }

    private fun loadAdminStatementSection(version: Int) {
        if (!isSuperAdmin) {
            content.removeAllViews()
            addMessage("كشف حساب الشركات متاح للمدير العام فقط.")
            return
        }
        if (companiesCache.isEmpty()) {
            api.get("/super-admin/companies") { compResult ->
                if (version != requestVersion || selectedSection != Section.STATEMENT) return@get
                if (!compResult.isSuccess) {
                    content.removeAllViews()
                    showError(compResult.message)
                    addMessage("تعذر تحميل قائمة الشركات.")
                    return@get
                }
                val arr = listFrom(compResult)
                val parsed = mutableListOf<Pair<Int, String>>()
                for (i in 0 until arr.length()) {
                    val obj = arr.optJSONObject(i) ?: continue
                    val id = obj.optInt("id")
                    val name = obj.optString("name").ifBlank { "شركة #$id" }
                    if (id > 0) parsed += (id to name)
                }
                companiesCache = parsed
                if (companiesCache.isEmpty()) {
                    content.removeAllViews()
                    addMessage("لا توجد شركات مسجلة حالياً.")
                    return@get
                }
                if (selectedStatementCompanyId == null || companiesCache.none { it.first == selectedStatementCompanyId }) {
                    selectedStatementCompanyId = companiesCache.first().first
                }
                fetchCompanyStatement(version)
            }
        } else {
            if (selectedStatementCompanyId == null) {
                selectedStatementCompanyId = companiesCache.firstOrNull()?.first
            }
            fetchCompanyStatement(version)
        }
    }

    private fun fetchCompanyStatement(version: Int) {
        val companyId = selectedStatementCompanyId ?: return
        val params = mutableListOf("type=${Uri.encode(statementType)}", "per_page=50")
        if (statementFrom.isNotBlank()) params += "from=${Uri.encode(statementFrom)}"
        if (statementTo.isNotBlank()) params += "to=${Uri.encode(statementTo)}"
        val path = "/super-admin/companies/$companyId/statement?${params.joinToString("&")}"
        api.get(path) { result ->
            if (version != requestVersion || selectedSection != Section.STATEMENT) return@get
            content.removeAllViews()
            if (!result.isSuccess) {
                showError(result.message)
                addMessage("تعذر تحميل كشف الحساب.")
                return@get
            }
            tvAlert.visibility = View.GONE
            renderAdminStatement(result.body.optJSONObject("data") ?: JSONObject())
        }
    }

    private fun createReportTable(data: JSONObject): ReportTable {
        val summary = data.optJSONObject("summary") ?: JSONObject()
        val tableRows = mutableListOf<List<String>>()
        if (isSuperAdmin) {
            appendReportRows(data.optJSONArray("by_station"), "station", "محطة", tableRows)
            appendReportRows(data.optJSONArray("by_company"), "company", "شركة", tableRows)
        } else {
            appendReportRows(data.optJSONArray("by_worker"), "attendant", "عامل", tableRows)
        }
        return ReportTable(
            title = "تقرير ${tvScopeName.text}",
            summary = listOf(
                "إجمالي العمليات" to summary.optInt("transactions").toString(),
                "إجمالي الاستهلاك" to formatLiters(summary.optDouble("liters")),
                "إجمالي المبيعات" to formatCurrency(summary.optDouble("sales"))
            ),
            headers = listOf("المحطة أو العامل", "العمليات", "الكمية", "المبيعات"),
            rows = tableRows
        )
    }

    private fun appendReportRows(
        entries: JSONArray?,
        nestedKey: String,
        labelPrefix: String,
        output: MutableList<List<String>>
    ) {
        val rows = entries ?: return
        for (index in 0 until rows.length()) {
            val entry = rows.optJSONObject(index) ?: continue
            val item = entry.optJSONObject(nestedKey) ?: JSONObject()
            val name = if (nestedKey == "attendant") {
                item.optString("full_name")
            } else {
                item.optString("name")
            }.ifBlank { labelPrefix }
            output += listOf(
                "$labelPrefix: $name",
                entry.optInt("tx_count").toString(),
                formatLiters(entry.optDouble("liters")),
                formatCurrency(entry.optDouble("sales"))
            )
        }
    }

    private fun updateExportActions() {
        findViewById<LinearLayout>(R.id.layoutManagerReportExports).visibility =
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
            putExtra(Intent.EXTRA_TITLE, "petrofleet-manager-report.$extension")
        }
        try {
            startActivityForResult(intent, REPORT_EXPORT_REQUEST)
        } catch (error: Exception) {
            pendingExport = null
            showError("تعذر فتح نافذة حفظ الملف: ${error.localizedMessage ?: "غير متاحة"}")
        }
    }

    @Deprecated("Use the document creation activity result API")
    override fun onActivityResult(requestCode: Int, resultCode: Int, data: Intent?) {
        super.onActivityResult(requestCode, resultCode, data)
        if (requestCode != REPORT_EXPORT_REQUEST) return
        val bytes = pendingExport
        pendingExport = null
        if (resultCode != RESULT_OK || bytes == null) return
        val uri = data?.data
        if (uri == null) {
            showError("لم يتم اختيار مكان لحفظ الملف")
            return
        }
        try {
            val output = contentResolver.openOutputStream(uri)
                ?: throw java.io.IOException("تعذر فتح الملف للكتابة")
            output.use { it.write(bytes) }
            android.widget.Toast.makeText(this, "تم حفظ التقرير بنجاح", android.widget.Toast.LENGTH_SHORT).show()
        } catch (error: Exception) {
            showError("تعذر حفظ التقرير: ${error.localizedMessage ?: "خطأ في الملف"}")
        }
    }

    private companion object {
        const val REPORT_EXPORT_REQUEST = 4202
    }

    private fun pathFor(section: Section): String = when (section) {
        Section.HOME -> if (isSuperAdmin) "/super-admin/dashboard" else "/station/dashboard"
        Section.PEOPLE -> if (isSuperAdmin) "/super-admin/companies" else "/station/workers"
        Section.ASSETS -> if (isSuperAdmin) "/super-admin/stations" else "/station/devices"
        Section.TRANSACTIONS -> if (isSuperAdmin) {
            val q = if (txSearchQuery.isNotBlank()) "&search=${Uri.encode(txSearchQuery)}" else ""
            "/super-admin/transactions?per_page=30$q"
        } else {
            "/station/transactions?limit=30"
        }
        Section.STATEMENT -> "/super-admin/companies/${selectedStatementCompanyId ?: 0}/statement"
        Section.REPORTS -> if (isSuperAdmin) "/super-admin/reports" else "/station/reports"
    }

    private fun listFrom(result: ApiResult): JSONArray {
        result.body.optJSONArray("data")?.let { return it }
        val data = result.body.optJSONObject("data") ?: return JSONArray()
        return data.optJSONArray("data") ?: JSONArray()
    }

    private fun renderHome(data: JSONObject) {
        if (isSuperAdmin) {
            val today = data.optJSONObject("today") ?: JSONObject()
            val companies = data.optJSONObject("companies") ?: JSONObject()
            addStatsRow(
                "شركات نشطة",
                companies.optInt("active_companies").toString(),
                "المحطات",
                data.optInt("stations").toString()
            )
            addStatsRow(
                "المركبات",
                data.optInt("vehicles").toString(),
                "عمليات اليوم",
                today.optInt("tx_count_today").toString()
            )
            addStatsRow(
                "استهلاك اليوم",
                formatLiters(today.optDouble("liters_today")),
                "مبيعات اليوم",
                formatCurrency(today.optDouble("revenue_today"))
            )
            addCard {
                addCardTitle("تنبيهات اليوم")
                addCardLine("العمليات المعلّمة: ${today.optInt("flagged_today")}")
                addCardLine("إجمالي الشركات: ${companies.optInt("total_companies")}")
            }
            return
        }

        val today = data.optJSONObject("today") ?: JSONObject()
        addStatsRow(
            "عمليات اليوم",
            today.optInt("transactions").toString(),
            "العاملون النشطون",
            data.optInt("active_workers").toString()
        )
        addStatsRow(
            "استهلاك اليوم",
            formatLiters(today.optDouble("liters")),
            "مبيعات اليوم",
            formatCurrency(today.optDouble("sales"))
        )
        addCard {
            addCardTitle(tvScopeName.text.toString())
            addCardLine("استخدم شريط التنقل لمتابعة العاملين والأجهزة والعمليات والتقارير.")
        }
    }

    private fun renderWorkers(workers: JSONArray) {
        if (workers.length() == 0) {
            addMessage("لا يوجد عاملون مسجلون.")
            return
        }
        for (index in 0 until workers.length()) {
            val worker = workers.optJSONObject(index) ?: continue
            addCard {
                addCardTitle(worker.optString("full_name").ifBlank { worker.optString("username") })
                addCardLine("اسم المستخدم: ${worker.optString("username").ifBlank { "غير متاح" }}")
                addCardLine("الدور: ${roleLabel(worker.optString("role"))}")
                addCardLine("الهاتف: ${worker.optString("phone").ifBlank { "غير مسجل" }}")
                addCardLine("الحالة: ${statusLabel(worker.optString("status"))}")
                val station = worker.optString("station_name")
                if (station.isNotBlank() && station != "null") addCardLine("المحطة: $station")
            }
        }
    }

    private fun renderCompanies(companies: JSONArray) {
        if (companies.length() == 0) {
            addMessage("لا توجد شركات مسجلة.")
            return
        }
        val cache = mutableListOf<Pair<Int, String>>()
        for (index in 0 until companies.length()) {
            val company = companies.optJSONObject(index) ?: continue
            val companyId = company.optInt("id")
            val companyName = company.optString("name").ifBlank { "شركة #$companyId" }
            if (companyId > 0) cache += (companyId to companyName)
            addCard {
                addCardTitle(companyName)
                addCardLine("الفوترة: ${billingLabel(company.optString("billing_type"))}")
                addCardLine("الرصيد: ${formatCurrency(company.optDouble("balance"))}")
                addCardLine("المركبات: ${company.optInt("vehicle_count")}")
                addCardLine("السائقون: ${company.optInt("driver_count")}")
                addCardLine("الحالة: ${statusLabel(company.optString("status"))}")
                if (companyId > 0) {
                    val btn = Button(this@ManagerActivity).apply {
                        text = "كشف حساب"
                        textSize = 12f
                        setTypeface(null, Typeface.BOLD)
                        setTextColor(ContextCompat.getColor(this@ManagerActivity, R.color.pf_white))
                        setBackgroundResource(R.drawable.bg_btn_cobalt)
                        layoutParams = LinearLayout.LayoutParams(-1, dp(40)).apply { topMargin = dp(8) }
                        setOnClickListener {
                            selectedStatementCompanyId = companyId
                            showSection(Section.STATEMENT)
                        }
                    }
                    addView(btn)
                }
            }
        }
        if (cache.isNotEmpty()) companiesCache = cache
    }

    private fun renderDevices(devices: JSONArray) {
        if (devices.length() == 0) {
            addMessage("لا توجد أجهزة POS مسجلة.")
            return
        }
        for (index in 0 until devices.length()) {
            val device = devices.optJSONObject(index) ?: continue
            addCard {
                addCardTitle(device.optString("name").ifBlank { "جهاز POS" })
                addCardLine("الكود: ${device.optString("device_code").ifBlank { "غير متاح" }}")
                addCardLine("المحطة: ${device.optString("station_name").ifBlank { tvScopeName.text.toString() }}")
                addCardLine("الحالة: ${statusLabel(device.optString("status"))}")
            }
        }
    }

    private fun renderStations(stations: JSONArray) {
        if (stations.length() == 0) {
            addMessage("لا توجد محطات مسجلة.")
            return
        }
        for (index in 0 until stations.length()) {
            val station = stations.optJSONObject(index) ?: continue
            addCard {
                addCardTitle(station.optString("name").ifBlank { "محطة" })
                addCardLine("الكود: ${station.optString("code").ifBlank { "غير متاح" }}")
                addCardLine("المدينة: ${station.optString("city").ifBlank { "غير محدد" }}")
                addCardLine("العاملون: ${station.optInt("attendants_count")}")
                addCardLine("الحالة: ${statusLabel(station.optString("status"))}")
            }
        }
    }

    private fun renderTransactions(transactions: JSONArray, stats: JSONObject? = null) {
        if (isSuperAdmin) {
            addCard {
                addCardTitle("بحث في سجل التفويلات")
                val row = LinearLayout(this@ManagerActivity).apply {
                    orientation = LinearLayout.HORIZONTAL
                    gravity = Gravity.CENTER_VERTICAL
                    layoutParams = LinearLayout.LayoutParams(-1, -2).apply { topMargin = dp(6) }
                }
                val etSearch = EditText(this@ManagerActivity).apply {
                    hint = "ابحث بالكود أو اللوحة أو الشركة..."
                    setText(txSearchQuery)
                    textSize = 13f
                    setPadding(dp(10), dp(8), dp(10), dp(8))
                    setBackgroundResource(R.drawable.bg_input)
                    layoutParams = LinearLayout.LayoutParams(0, dp(42), 1f).apply { marginEnd = dp(8) }
                }
                val btnSearch = Button(this@ManagerActivity).apply {
                    text = "بحث"
                    textSize = 12f
                    setTypeface(null, Typeface.BOLD)
                    setTextColor(ContextCompat.getColor(this@ManagerActivity, R.color.pf_white))
                    setBackgroundResource(R.drawable.bg_btn_cobalt)
                    layoutParams = LinearLayout.LayoutParams(dp(72), dp(42))
                    setOnClickListener {
                        txSearchQuery = etSearch.text.toString().trim()
                        loadSection()
                    }
                }
                row.addView(etSearch)
                row.addView(btnSearch)
                addView(row)
            }

            if (stats != null) {
                addStatsRow(
                    "عدد العمليات",
                    stats.optInt("total_count").toString(),
                    "إجمالي اللترات",
                    formatLiters(stats.optDouble("total_liters"))
                )
                addStatsRow(
                    "إجمالي المبلغ",
                    formatCurrency(stats.optDouble("total_amount")),
                    "عمليات مشبوهة",
                    stats.optInt("flagged_count").toString()
                )
            }
        }

        if (transactions.length() == 0) {
            addMessage("لا توجد عمليات تموين مسجلة.")
            return
        }
        for (index in 0 until transactions.length()) {
            val transaction = transactions.optJSONObject(index) ?: continue
            val plate = transaction.optString("plate_number").ifBlank {
                transaction.optJSONObject("vehicle")?.optString("plate_number").orEmpty()
            }
            val company = transaction.optString("company_name").ifBlank {
                transaction.optJSONObject("company")?.optString("name").orEmpty()
            }
            val station = transaction.optString("station_name").ifBlank {
                transaction.optJSONObject("station")?.optString("name").orEmpty()
            }
            val attendant = transaction.optString("attendant_name").ifBlank {
                transaction.optJSONObject("attendant")?.optString("full_name").orEmpty()
            }
            val driver = transaction.optString("driver_name").ifBlank {
                transaction.optJSONObject("driver")?.optString("name").orEmpty()
            }
            val fuel = transaction.optString("fuel_type_name").ifBlank {
                transaction.optJSONObject("fuel_type")?.optString("name").orEmpty()
            }
            val odometerUrl = transaction.optString("odometer_image_url").trim()
            val status = transaction.optString("status", "completed")
            val isFlagged = transaction.optBoolean("is_flagged", false)
            addCard {
                addCardTitle(transaction.optString("transaction_code").ifBlank { "عملية تموين" })
                addCardLine("التاريخ: ${formatDate(transaction.optString("created_at"))}")
                addCardLine("المركبة: ${plate.ifBlank { "غير متاح" }}")
                addCardLine("الشركة: ${company.ifBlank { "غير متاح" }}")
                if (station.isNotBlank()) addCardLine("المحطة: $station")
                if (attendant.isNotBlank()) addCardLine("العامل: $attendant")
                addCardLine("السائق: ${driver.ifBlank { "غير متاح" }}")
                addCardLine("الوقود: ${fuel.ifBlank { "غير متاح" }}")
                addCardLine(
                    "الكمية: ${formatLiters(transaction.optDouble("liters"))} • " +
                        "الإجمالي: ${formatCurrency(transaction.optDouble("total_amount"))}"
                )
                addCardLine("الحالة: ${if (status == "reversed") "معكوسة" else "مكتملة"}${if (isFlagged) " ⚠️ مشبوهة" else ""}")
                if (odometerUrl.isNotBlank() && odometerUrl != "null") {
                    val photoBtn = Button(this@ManagerActivity).apply {
                        text = "📷 عرض صورة العداد"
                        textSize = 12f
                        setTypeface(null, Typeface.BOLD)
                        setTextColor(ContextCompat.getColor(this@ManagerActivity, R.color.pf_cobalt))
                        setBackgroundResource(R.drawable.bg_btn_muted)
                        layoutParams = LinearLayout.LayoutParams(-1, dp(40)).apply { topMargin = dp(8) }
                        setOnClickListener {
                            ImageDialogHelper.showOdometerImageDialog(this@ManagerActivity, odometerUrl)
                        }
                    }
                    addView(photoBtn)
                }
            }
        }
    }

    private fun renderAdminStatement(data: JSONObject) {
        addCard {
            addCardTitle("فلترة كشف الحساب")

            val companyNames = companiesCache.map { it.second }
            val currentIdx = companiesCache.indexOfFirst { it.first == selectedStatementCompanyId }.coerceAtLeast(0)
            val spinnerCompany = Spinner(this@ManagerActivity).apply {
                adapter = ArrayAdapter(this@ManagerActivity, android.R.layout.simple_spinner_dropdown_item, companyNames)
                setSelection(currentIdx)
                setBackgroundResource(R.drawable.bg_input)
                layoutParams = LinearLayout.LayoutParams(-1, dp(44)).apply { topMargin = dp(8) }
            }
            addView(spinnerCompany)

            val types = listOf("all" to "كل الحركات", "credit" to "إيداعات فقط", "debit" to "خصومات فقط")
            val spinnerType = Spinner(this@ManagerActivity).apply {
                adapter = ArrayAdapter(this@ManagerActivity, android.R.layout.simple_spinner_dropdown_item, types.map { it.second })
                setSelection(types.indexOfFirst { it.first == statementType }.coerceAtLeast(0))
                setBackgroundResource(R.drawable.bg_input)
                layoutParams = LinearLayout.LayoutParams(-1, dp(44)).apply { topMargin = dp(8) }
            }
            addView(spinnerType)

            val dateRow = LinearLayout(this@ManagerActivity).apply {
                orientation = LinearLayout.HORIZONTAL
                layoutParams = LinearLayout.LayoutParams(-1, -2).apply { topMargin = dp(8) }
            }
            val etFrom = EditText(this@ManagerActivity).apply {
                hint = "من (YYYY-MM-DD)"
                setText(statementFrom)
                inputType = InputType.TYPE_CLASS_TEXT
                textSize = 12f
                setPadding(dp(10), dp(8), dp(10), dp(8))
                setBackgroundResource(R.drawable.bg_input)
                layoutParams = LinearLayout.LayoutParams(0, dp(42), 1f).apply { marginEnd = dp(6) }
            }
            val etTo = EditText(this@ManagerActivity).apply {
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

            val btnApply = Button(this@ManagerActivity).apply {
                text = "عرض كشف الحساب"
                textSize = 12f
                setTypeface(null, Typeface.BOLD)
                setTextColor(ContextCompat.getColor(this@ManagerActivity, R.color.pf_white))
                setBackgroundResource(R.drawable.bg_btn_cobalt)
                layoutParams = LinearLayout.LayoutParams(-1, dp(42)).apply { topMargin = dp(10) }
                setOnClickListener {
                    selectedStatementCompanyId = companiesCache.getOrNull(spinnerCompany.selectedItemPosition)?.first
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
        addStatsRow("إجمالي المبيعات", formatCurrency(summary.optDouble("sales")), "", "")

        if (isSuperAdmin) {
            renderNamedBreakdown("حسب المحطة", data.optJSONArray("by_station") ?: JSONArray(), "station")
            renderNamedBreakdown("حسب الشركة", data.optJSONArray("by_company") ?: JSONArray(), "company")
            return
        }

        val byWorker = data.optJSONArray("by_worker") ?: JSONArray()
        if (byWorker.length() == 0) {
            addMessage("لا توجد بيانات تشغيل حسب العامل.")
            return
        }
        addSectionLabel("المبيعات حسب العامل")
        for (index in 0 until byWorker.length()) {
            val entry = byWorker.optJSONObject(index) ?: continue
            val attendant = entry.optJSONObject("attendant") ?: JSONObject()
            addCard {
                addCardTitle(attendant.optString("full_name").ifBlank { "عامل" })
                addCardLine("العمليات: ${entry.optInt("tx_count")}")
                addCardLine("الكمية: ${formatLiters(entry.optDouble("liters"))}")
                addCardLine("المبيعات: ${formatCurrency(entry.optDouble("sales"))}")
            }
        }
    }

    private fun renderNamedBreakdown(title: String, rows: JSONArray, nestedKey: String) {
        if (rows.length() == 0) return
        addSectionLabel(title)
        for (index in 0 until rows.length()) {
            val entry = rows.optJSONObject(index) ?: continue
            val nested = entry.optJSONObject(nestedKey) ?: JSONObject()
            addCard {
                addCardTitle(nested.optString("name").ifBlank { title })
                addCardLine("العمليات: ${entry.optInt("tx_count")}")
                addCardLine("الكمية: ${formatLiters(entry.optDouble("liters"))}")
                addCardLine("المبيعات: ${formatCurrency(entry.optDouble("sales"))}")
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
            background = ContextCompat.getDrawable(this@ManagerActivity, R.drawable.bg_card)
            setPadding(dp(14), dp(14), dp(14), dp(14))
            addView(makeText(label, 11, R.color.pf_text_secondary, false))
            addView(makeText(value, 18, R.color.pf_cobalt, true).apply {
                setPadding(0, dp(7), 0, 0)
            })
        }

    private fun addCard(contentBuilder: LinearLayout.() -> Unit) {
        val card = LinearLayout(this).apply {
            orientation = LinearLayout.VERTICAL
            background = ContextCompat.getDrawable(this@ManagerActivity, R.drawable.bg_card)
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
            setTextColor(ContextCompat.getColor(this@ManagerActivity, color))
            gravity = Gravity.END
            if (bold) setTypeface(typeface, Typeface.BOLD)
        }

    private fun showError(message: String) {
        tvAlert.text = message
        tvAlert.visibility = View.VISIBLE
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

    private fun billingLabel(type: String): String = when (type.lowercase(Locale.ROOT)) {
        "prepaid" -> "مسبق الدفع"
        "credit", "postpaid" -> "آجل"
        else -> type.ifBlank { "غير محدد" }
    }

    private fun roleLabel(role: String): String = when (role) {
        "attendant" -> "عامل محطة"
        "worker" -> "عامل POS"
        "station_admin" -> "مدير محطة"
        else -> role.ifBlank { "غير محدد" }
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
