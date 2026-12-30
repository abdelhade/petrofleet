package com.urca.petrofleet.worker

import android.content.Intent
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

class DriverActivity : AppCompatActivity() {

    private enum class Section(val title: String, val hint: String) {
        HOME("الرئيسية", "ملخص المركبات وعمليات التموين"),
        VEHICLES("مركباتي", "المركبات المسندة إلى حسابك"),
        HISTORY("سجل التموين", "عمليات التموين المسجلة باسمك")
    }

    private lateinit var session: SessionStore
    private lateinit var api: ApiClient
    private lateinit var driverName: TextView
    private lateinit var companyName: TextView
    private lateinit var sectionTitle: TextView
    private lateinit var sectionHint: TextView
    private lateinit var alert: TextView
    private lateinit var content: LinearLayout
    private lateinit var refreshButton: Button
    private var selectedSection = Section.HOME
    private var dashboard: JSONObject? = null
    private var historyPage = 1
    private var historyLastPage = 1
    private var loadingMoreTransactions = false

    override fun onCreate(savedInstanceState: Bundle?) {
        AppCompatDelegate.setDefaultNightMode(AppCompatDelegate.MODE_NIGHT_NO)
        super.onCreate(savedInstanceState)

        session = SessionStore(this)
        if (session.token.isNullOrBlank() ||
            !AppKind.allowsDriverScreen ||
            !(session.userJson?.optString("role") == "driver" || AppKind.hasAnyRole(session.userJson, "driver"))
        ) {
            session.clearAuth()
            redirectToLogin()
            return
        }

        setContentView(R.layout.activity_driver)
        api = ApiClient(session)
        driverName = findViewById(R.id.tvDriverName)
        companyName = findViewById(R.id.tvDriverCompany)
        sectionTitle = findViewById(R.id.tvDriverSectionTitle)
        sectionHint = findViewById(R.id.tvDriverSectionHint)
        alert = findViewById(R.id.tvDriverAlert)
        content = findViewById(R.id.layoutDriverContent)
        refreshButton = findViewById(R.id.btnDriverRefresh)

        val user = session.userJson
        driverName.text = user?.optString("name").orEmpty().ifBlank { "السائق" }
        companyName.text = user?.optString("company_name").orEmpty().ifBlank { "بوابة السائق" }

        findViewById<Button>(R.id.btnDriverHome).setOnClickListener { showSection(Section.HOME) }
        findViewById<Button>(R.id.btnDriverVehicles).setOnClickListener { showSection(Section.VEHICLES) }
        findViewById<Button>(R.id.btnDriverHistory).setOnClickListener { showSection(Section.HISTORY) }
        refreshButton.setOnClickListener { loadDashboard() }
        findViewById<Button>(R.id.btnDriverLogout).setOnClickListener { logout() }

        renderLoading()
        loadDashboard()
    }

    private fun loadDashboard() {
        refreshButton.isEnabled = false
        api.get("/driver/dashboard") { result ->
            refreshButton.isEnabled = true
            if (!result.isSuccess) {
                if (result.httpCode == 401) {
                    session.clearAuth()
                    redirectToLogin()
                    return@get
                }
                showError(result.message)
                if (dashboard == null) renderError(result.message)
                return@get
            }

            dashboard = result.body.optJSONObject("data")
            if (dashboard == null) {
                showError("بيانات لوحة السائق غير مكتملة")
                renderError("تعذر قراءة بيانات لوحة السائق")
                return@get
            }

            val pagination = dashboard?.optJSONObject("transactions_pagination")
            historyPage = pagination?.optInt("current_page", 1) ?: 1
            historyLastPage = pagination?.optInt("last_page", 1) ?: 1
            alert.visibility = View.GONE
            val driver = dashboard?.optJSONObject("driver")
            driver?.let {
                driverName.text = it.optString("name").ifBlank { "السائق" }
                companyName.text = it.optString("company_name").ifBlank { "بوابة السائق" }
                session.userJson = it
            }
            renderSection()
        }
    }

    private fun showSection(section: Section) {
        selectedSection = section
        sectionTitle.text = section.title
        sectionHint.text = section.hint
        updateNavigation()
        renderSection()
    }

    private fun updateNavigation() {
        val buttons = mapOf(
            Section.HOME to R.id.btnDriverHome,
            Section.VEHICLES to R.id.btnDriverVehicles,
            Section.HISTORY to R.id.btnDriverHistory
        )
        buttons.forEach { (section, id) ->
            val button = findViewById<Button>(id)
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

    private fun renderSection() {
        sectionTitle.text = selectedSection.title
        sectionHint.text = selectedSection.hint
        updateNavigation()
        content.removeAllViews()
        val data = dashboard
        if (data == null) {
            renderLoading()
            return
        }

        when (selectedSection) {
            Section.HOME -> renderHome(data)
            Section.VEHICLES -> renderVehicles(data.optJSONArray("vehicles") ?: JSONArray())
            Section.HISTORY -> renderTransactions(data.optJSONArray("transactions") ?: JSONArray())
        }
    }

    private fun renderHome(data: JSONObject) {
        val summary = data.optJSONObject("summary") ?: JSONObject()
        val vehicles = data.optJSONArray("vehicles") ?: JSONArray()
        val transactions = data.optJSONArray("transactions") ?: JSONArray()

        addText(content, "ملخص هذا الشهر", 16, R.color.pf_charcoal, true)
        val monthCard = createCard()
        val metricRow = LinearLayout(this).apply {
            orientation = LinearLayout.HORIZONTAL
            gravity = Gravity.CENTER_VERTICAL
        }
        addMetric(
            metricRow,
            "إجمالي اللترات",
            formatNumber(summary.optDouble("month_liters")),
            "لتر",
            true
        )
        addMetric(
            metricRow,
            "قيمة التموين",
            formatNumber(summary.optDouble("month_amount")),
            "ج.م",
            false
        )
        monthCard.addView(metricRow)
        content.addView(monthCard, itemLayout(top = 8, bottom = 12))

        val totalCard = createCard()
        addText(totalCard, "إجمالي الحساب", 14, R.color.pf_charcoal, true)
        addText(
            totalCard,
            "${summary.optInt("transactions_count")} عملية • " +
                "${formatNumber(summary.optDouble("liters"))} لتر • " +
                "${formatNumber(summary.optDouble("amount"))} ج.م",
            12,
            R.color.pf_text_secondary,
            false,
            top = 8
        )
        addText(
            totalCard,
            "المركبات المسندة: ${vehicles.length()}",
            12,
            R.color.pf_cobalt,
            true,
            top = 8
        )
        content.addView(totalCard, itemLayout(bottom = 16))

        addSectionLink("مركباتي", "عرض ${vehicles.length()} مركبة") { showSection(Section.VEHICLES) }
        if (vehicles.length() == 0) {
            addEmptyState("لا توجد مركبات مسندة إلى حسابك حالياً")
        } else {
            for (index in 0 until minOf(vehicles.length(), 2)) {
                vehicles.optJSONObject(index)?.let { addVehicleCard(it) }
            }
        }

        addSectionLink("أحدث عمليات التموين", "عرض السجل الكامل") { showSection(Section.HISTORY) }
        if (transactions.length() == 0) {
            addEmptyState("لا توجد عمليات تموين مسجلة حتى الآن")
        } else {
            for (index in 0 until minOf(transactions.length(), 3)) {
                transactions.optJSONObject(index)?.let { addTransactionCard(it) }
            }
        }
    }

    private fun renderVehicles(vehicles: JSONArray) {
        if (vehicles.length() == 0) {
            addEmptyState("لا توجد مركبات نشطة مسندة إلى حسابك")
            return
        }

        for (index in 0 until vehicles.length()) {
            vehicles.optJSONObject(index)?.let { addVehicleCard(it) }
        }
    }

    private fun renderTransactions(transactions: JSONArray) {
        if (transactions.length() == 0) {
            addEmptyState("لا توجد عمليات تموين مسجلة حتى الآن")
            return
        }

        for (index in 0 until transactions.length()) {
            transactions.optJSONObject(index)?.let { addTransactionCard(it) }
        }

        if (historyPage < historyLastPage) {
            Button(this).apply {
                text = "عرض عمليات أقدم"
                textSize = 12f
                background = ContextCompat.getDrawable(this@DriverActivity, R.drawable.bg_btn_muted)
                setTextColor(ContextCompat.getColor(this@DriverActivity, R.color.pf_cobalt))
                isEnabled = !loadingMoreTransactions
                setOnClickListener { loadOlderTransactions(this) }
                content.addView(this, itemLayout(top = 12))
            }
        }
    }

    private fun loadOlderTransactions(button: Button) {
        if (loadingMoreTransactions || historyPage >= historyLastPage) return

        loadingMoreTransactions = true
        button.isEnabled = false
        button.text = "جاري التحميل..."
        val nextPage = historyPage + 1
        api.get("/driver/transactions?page=$nextPage&per_page=30") { result ->
            loadingMoreTransactions = false
            if (!result.isSuccess) {
                button.isEnabled = true
                button.text = "عرض عمليات أقدم"
                if (result.httpCode == 401) {
                    session.clearAuth()
                    redirectToLogin()
                } else {
                    showError(result.message)
                }
                return@get
            }

            val current = dashboard?.optJSONArray("transactions") ?: JSONArray()
            val older = result.body.optJSONArray("data") ?: JSONArray()
            for (index in 0 until older.length()) {
                older.optJSONObject(index)?.let { current.put(it) }
            }
            dashboard?.put("transactions", current)

            val pagination = result.body.optJSONObject("pagination")
            historyPage = pagination?.optInt("current_page", nextPage) ?: nextPage
            historyLastPage = pagination?.optInt("last_page", historyLastPage) ?: historyLastPage
            alert.visibility = View.GONE
            renderSection()
        }
    }

    private fun addVehicleCard(vehicle: JSONObject) {
        val card = createCard()
        addText(
            card,
            vehicle.optString("plate_number").ifBlank { "مركبة بدون لوحة" },
            16,
            R.color.pf_charcoal,
            true
        )
        addText(
            card,
            vehicle.optString("model").ifBlank { "الموديل غير محدد" },
            12,
            R.color.pf_text_secondary,
            false,
            top = 4
        )
        addDivider(card)
        addText(
            card,
            "نوع الوقود: ${vehicle.optString("fuel_type_name").ifBlank { "غير محدد" }}",
            12,
            R.color.pf_charcoal,
            false
        )
        val maxLiters = vehicle.optDouble("max_liters_per_tx")
        if (maxLiters > 0) {
            addText(card, "الحد الأقصى للعملية: ${formatNumber(maxLiters)} لتر", 12, R.color.pf_text_secondary, false, top = 6)
        }
        val dailyLimit = vehicle.optDouble("daily_limit_liters")
        if (dailyLimit > 0) {
            addText(card, "الحد اليومي: ${formatNumber(dailyLimit)} لتر", 12, R.color.pf_text_secondary, false, top = 4)
        }
        val monthlyLimit = vehicle.optDouble("monthly_limit_liters")
        if (monthlyLimit > 0) {
            addText(card, "الحد الشهري: ${formatNumber(monthlyLimit)} لتر", 12, R.color.pf_text_secondary, false, top = 4)
        }
        content.addView(card, itemLayout(top = 8))
    }

    private fun addTransactionCard(transaction: JSONObject) {
        val card = createCard()
        val titleRow = LinearLayout(this).apply {
            orientation = LinearLayout.HORIZONTAL
            gravity = Gravity.CENTER_VERTICAL
        }
        val code = transaction.optString("transaction_code").ifBlank { "عملية تموين" }
        addText(titleRow, code, 13, R.color.pf_charcoal, true, weight = 1f)
        val status = when (transaction.optString("status")) {
            "completed" -> "مكتملة"
            "reversed" -> "ملغاة"
            else -> transaction.optString("status").ifBlank { "غير محددة" }
        }
        addText(titleRow, status, 11, if (status == "مكتملة") R.color.pf_emerald else R.color.pf_amber, true)
        card.addView(titleRow)

        val plate = transaction.optString("plate_number").ifBlank { "المركبة غير متاحة" }
        val fuel = transaction.optString("fuel_type_name").ifBlank { "وقود" }
        addText(
            card,
            "$plate • $fuel • ${formatNumber(transaction.optDouble("liters"))} لتر",
            12,
            R.color.pf_text_secondary,
            false,
            top = 8
        )
        addText(
            card,
            "${formatNumber(transaction.optDouble("total_amount"))} ج.م • " +
                transaction.optString("station_name").ifBlank { "محطة غير محددة" },
            12,
            R.color.pf_charcoal,
            true,
            top = 6
        )
        val date = transaction.optString("created_at")
            .replace("T", " ")
            .removeSuffix("Z")
            .take(16)
        if (date.isNotBlank()) {
            addText(card, date, 11, R.color.pf_text_secondary, false, top = 6)
        }
        content.addView(card, itemLayout(top = 8))
    }

    private fun addSectionLink(title: String, action: String, onClick: () -> Unit) {
        val row = LinearLayout(this).apply {
            orientation = LinearLayout.HORIZONTAL
            gravity = Gravity.CENTER_VERTICAL
        }
        addText(row, title, 15, R.color.pf_charcoal, true, weight = 1f)
        Button(this).apply {
            text = action
            textSize = 10f
            minWidth = 0
            setPadding(dp(8), 0, dp(8), 0)
            background = ContextCompat.getDrawable(this@DriverActivity, R.drawable.bg_btn_muted)
            setTextColor(ContextCompat.getColor(this@DriverActivity, R.color.pf_cobalt))
            setOnClickListener { onClick() }
            row.addView(this, LinearLayout.LayoutParams(-2, dp(34)))
        }
        content.addView(row, itemLayout(top = 4, bottom = 4))
    }

    private fun addMetric(
        row: LinearLayout,
        label: String,
        value: String,
        unit: String,
        isFirst: Boolean
    ) {
        val metric = LinearLayout(this).apply {
            orientation = LinearLayout.VERTICAL
            setPadding(if (isFirst) 0 else dp(12), dp(4), dp(8), dp(4))
        }
        addText(metric, label, 11, R.color.pf_text_secondary, false)
        addText(metric, value, 20, R.color.pf_cobalt, true, top = 6)
        addText(metric, unit, 11, R.color.pf_text_secondary, false, top = 2)
        row.addView(metric, LinearLayout.LayoutParams(0, -2, 1f))
    }

    private fun addEmptyState(message: String) {
        val card = createCard()
        addText(card, message, 13, R.color.pf_text_secondary, false)
        content.addView(card, itemLayout(top = 8, bottom = 8))
    }

    private fun renderLoading() {
        content.removeAllViews()
        val card = createCard()
        addText(card, "جاري تحميل بيانات السائق...", 13, R.color.pf_text_secondary, false)
        content.addView(card, itemLayout(top = 8))
    }

    private fun renderError(message: String) {
        content.removeAllViews()
        val card = createCard()
        addText(card, message, 13, R.color.pf_red, true)
        Button(this).apply {
            text = "إعادة المحاولة"
            textSize = 12f
            background = ContextCompat.getDrawable(this@DriverActivity, R.drawable.bg_btn_cobalt)
            setTextColor(ContextCompat.getColor(this@DriverActivity, R.color.pf_white))
            setOnClickListener { loadDashboard() }
            card.addView(this, itemLayout(top = 12))
        }
        content.addView(card, itemLayout(top = 8))
    }

    private fun createCard(): LinearLayout =
        LinearLayout(this).apply {
            orientation = LinearLayout.VERTICAL
            background = ContextCompat.getDrawable(this@DriverActivity, R.drawable.bg_card)
            setPadding(dp(14), dp(14), dp(14), dp(14))
        }

    private fun addText(
        parent: LinearLayout,
        value: String,
        size: Int,
        color: Int,
        bold: Boolean,
        top: Int = 0,
        weight: Float = 0f
    ) {
        val view = TextView(this).apply {
            text = value
            textSize = size.toFloat()
            setTextColor(ContextCompat.getColor(this@DriverActivity, color))
            if (bold) setTypeface(typeface, android.graphics.Typeface.BOLD)
        }
        val params = if (weight > 0f) {
            LinearLayout.LayoutParams(0, -2, weight)
        } else {
            LinearLayout.LayoutParams(-1, -2)
        }
        params.topMargin = dp(top)
        parent.addView(view, params)
    }

    private fun addDivider(parent: LinearLayout) {
        View(this).apply {
            setBackgroundColor(ContextCompat.getColor(this@DriverActivity, R.color.pf_border))
            parent.addView(this, LinearLayout.LayoutParams(-1, dp(1)).apply {
                topMargin = dp(10)
                bottomMargin = dp(10)
            })
        }
    }

    private fun itemLayout(top: Int = 0, bottom: Int = 0): LinearLayout.LayoutParams =
        LinearLayout.LayoutParams(-1, -2).apply {
            topMargin = dp(top)
            bottomMargin = dp(bottom)
        }

    private fun formatNumber(value: Double): String = String.format(Locale.US, "%.1f", value)

    private fun showError(message: String) {
        alert.text = message
        alert.visibility = View.VISIBLE
    }

    private fun logout() {
        val button = findViewById<Button>(R.id.btnDriverLogout)
        button.isEnabled = false
        api.post("/driver/logout", null) { result ->
            if (!result.isSuccess && result.httpCode != 401) {
                button.isEnabled = true
                showError(result.message)
                return@post
            }
            session.clearAuth()
            redirectToLogin()
        }
    }

    private fun redirectToLogin() {
        startActivity(Intent(this, LoginActivity::class.java).apply {
            flags = Intent.FLAG_ACTIVITY_NEW_TASK or Intent.FLAG_ACTIVITY_CLEAR_TASK
        })
        finish()
    }

    private fun dp(value: Int): Int = (value * resources.displayMetrics.density).toInt()
}
