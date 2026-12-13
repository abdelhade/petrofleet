package com.urca.petrofleet.worker

import android.content.Intent
import android.graphics.Typeface
import android.os.Bundle
import android.view.Gravity
import android.view.View
import android.widget.Button
import android.widget.LinearLayout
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
        TRANSACTIONS("العمليات", "أحدث عمليات التموين"),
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
            Section.REPORTS to R.id.btnManagerReports
        )
        buttons.forEach { (section, buttonId) ->
            val button = findViewById<Button>(buttonId)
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
                Section.TRANSACTIONS -> renderTransactions(listFrom(result))
                Section.REPORTS -> {
                    val data = result.body.optJSONObject("data") ?: JSONObject()
                    reportTable = createReportTable(data)
                    runOnUiThread { updateExportActions() }
                    renderReports(data)
                }
            }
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
        Section.TRANSACTIONS -> if (isSuperAdmin) "/super-admin/transactions?limit=30" else "/station/transactions?limit=30"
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
        for (index in 0 until companies.length()) {
            val company = companies.optJSONObject(index) ?: continue
            addCard {
                addCardTitle(company.optString("name").ifBlank { "شركة" })
                addCardLine("الفوترة: ${billingLabel(company.optString("billing_type"))}")
                addCardLine("الرصيد: ${formatCurrency(company.optDouble("balance"))}")
                addCardLine("المركبات: ${company.optInt("vehicle_count")}")
                addCardLine("السائقون: ${company.optInt("driver_count")}")
                addCardLine("الحالة: ${statusLabel(company.optString("status"))}")
            }
        }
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

    private fun renderTransactions(transactions: JSONArray) {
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
            val driver = transaction.optString("driver_name").ifBlank {
                transaction.optJSONObject("driver")?.optString("name").orEmpty()
            }
            val fuel = transaction.optString("fuel_type_name").ifBlank {
                transaction.optJSONObject("fuel_type")?.optString("name").orEmpty()
            }
            addCard {
                addCardTitle(transaction.optString("transaction_code").ifBlank { "عملية تموين" })
                addCardLine("التاريخ: ${formatDate(transaction.optString("created_at"))}")
                addCardLine("المركبة: ${plate.ifBlank { "غير متاح" }}")
                addCardLine("الشركة: ${company.ifBlank { "غير متاح" }}")
                addCardLine("السائق: ${driver.ifBlank { "غير متاح" }}")
                addCardLine("الوقود: ${fuel.ifBlank { "غير متاح" }}")
                addCardLine(
                    "الكمية: ${formatLiters(transaction.optDouble("liters"))} • " +
                        "الإجمالي: ${formatCurrency(transaction.optDouble("total_amount"))}"
                )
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
