package com.urca.petrofleet.worker

import android.content.Intent
import android.os.Bundle
import android.view.View
import android.widget.Button
import android.widget.EditText
import android.widget.LinearLayout
import android.widget.TextView
import androidx.appcompat.app.AppCompatActivity
import androidx.appcompat.app.AppCompatDelegate
import org.json.JSONObject

class LoginActivity : AppCompatActivity() {

    private lateinit var session: SessionStore
    private lateinit var api: ApiClient

    private lateinit var etServerUrl: EditText
    private lateinit var etUsername: EditText
    private lateinit var etPassword: EditText
    private lateinit var etDriverIdentifier: EditText
    private lateinit var etDriverPin: EditText
    private lateinit var etMfaCode: EditText
    private lateinit var layoutMfa: LinearLayout
    private lateinit var layoutStaffCredentials: LinearLayout
    private lateinit var layoutDriverCredentials: LinearLayout
    private lateinit var layoutDemoButtons: LinearLayout
    private lateinit var tvAlert: TextView
    private lateinit var btnLogin: Button
    private lateinit var btnStaffMode: Button
    private lateinit var btnDriverMode: Button
    private var isDriverLogin = false

    override fun onCreate(savedInstanceState: Bundle?) {
        AppCompatDelegate.setDefaultNightMode(AppCompatDelegate.MODE_NIGHT_NO)
        super.onCreate(savedInstanceState)

        session = SessionStore(this)
        if (!session.token.isNullOrBlank()) {
            if (AppKind.allowed(session.userJson)) {
                openMain()
                return
            }
            session.clearAuth()
        }

        setContentView(R.layout.activity_login)
        api = ApiClient(session)

        etServerUrl = findViewById(R.id.etServerUrl)
        etUsername = findViewById(R.id.etUsername)
        etPassword = findViewById(R.id.etPassword)
        etDriverIdentifier = findViewById(R.id.etDriverIdentifier)
        etDriverPin = findViewById(R.id.etDriverPin)
        etMfaCode = findViewById(R.id.etMfaCode)
        layoutMfa = findViewById(R.id.layoutMfa)
        layoutStaffCredentials = findViewById(R.id.layoutStaffCredentials)
        layoutDriverCredentials = findViewById(R.id.layoutDriverCredentials)
        layoutDemoButtons = findViewById(R.id.layoutDemoButtons)
        tvAlert = findViewById(R.id.tvLoginAlert)
        btnLogin = findViewById(R.id.btnLogin)
        btnStaffMode = findViewById(R.id.btnLoginStaffMode)
        btnDriverMode = findViewById(R.id.btnLoginDriverMode)

        etServerUrl.setText(session.serverUrl)
        etUsername.hint = getString(R.string.login_username_hint)
        findViewById<TextView>(R.id.tvLoginAppLabel).text = getString(R.string.login_app_label)

        configureRoleUi()

        btnLogin.setOnClickListener { submitLogin() }
        btnStaffMode.setOnClickListener { setLoginMode(driver = false) }
        btnDriverMode.setOnClickListener { setLoginMode(driver = true) }
        findViewById<Button>(R.id.btnDemoFill).setOnClickListener { fillPrimaryDemo() }
        findViewById<Button>(R.id.btnDemoCompanyFill).setOnClickListener { fillSecondaryDemo() }
    }

    private fun configureRoleUi() {
        val layoutModes = findViewById<LinearLayout>(R.id.layoutLoginModes)
        val demoPrimary = findViewById<Button>(R.id.btnDemoFill)
        val demoSecondary = findViewById<Button>(R.id.btnDemoCompanyFill)

        if (!BuildConfig.DEBUG) {
            layoutDemoButtons.visibility = View.GONE
        }

        if (AppKind.isWorker || AppKind.isAll) {
            demoPrimary.text = "تعبئة حساب العامل التجريبي (worker)"
            demoSecondary.text = "تعبئة حساب عامل المحطة التجريبي"
            return
        }

        layoutModes.visibility = View.GONE
        layoutDriverCredentials.visibility = View.GONE
        layoutStaffCredentials.visibility = View.VISIBLE
        if (AppKind.isManager) {
            demoPrimary.text = "تعبئة حساب مدير المحطة التجريبي"
            demoSecondary.text = "تعبئة حساب مدير النظام التجريبي"
        } else {
            demoPrimary.text = "تعبئة حساب مدير الشركة التجريبي"
            demoSecondary.visibility = View.GONE
        }
    }

    private fun fillPrimaryDemo() {
        when {
            AppKind.isManager -> {
                etUsername.setText("station_admin")
                etPassword.setText("station123")
            }
            AppKind.isCompany -> {
                etUsername.setText("alnoor_admin")
                etPassword.setText("password123")
            }
            else -> {
                etUsername.setText("worker")
                etPassword.setText("worker123")
            }
        }
    }

    private fun fillSecondaryDemo() {
        if (AppKind.isManager) {
            etUsername.setText("admin")
            etPassword.setText("admin123")
            return
        }
        etUsername.setText("attendant_tagamoa")
        etPassword.setText("station123")
    }

    private fun submitLogin() {
        tvAlert.visibility = View.GONE
        val serverUrl = etServerUrl.text.toString().trim()
        if (serverUrl.isEmpty()) {
            showAlert("يرجى إدخال رابط الخادم")
            return
        }

        val endpoint: String
        val payload: JSONObject
        if (isDriverLogin) {
            val identifier = etDriverIdentifier.text.toString().trim()
            val pin = etDriverPin.text.toString()
            if (identifier.isEmpty() || pin.isEmpty()) {
                showAlert("يرجى إدخال رقم السائق أو هاتفه المسجل وكود PIN")
                return
            }
            endpoint = "/driver/login"
            payload = JSONObject()
                .put("driver_identifier", identifier)
                .put("pin", pin)
        } else {
            val username = etUsername.text.toString().trim()
            val password = etPassword.text.toString()
            if (username.isEmpty() || password.isEmpty()) {
                showAlert("يرجى إدخال اسم المستخدم وكلمة المرور")
                return
            }
            endpoint = "/auth/login"
            payload = JSONObject().apply {
                put("username", username)
                put("password", password)
                val mfaCode = etMfaCode.text.toString().trim()
                if (mfaCode.isNotEmpty()) put("mfa_code", mfaCode)
            }
        }

        session.serverUrl = serverUrl
        btnLogin.isEnabled = false
        btnLogin.text = "جاري الدخول..."
        btnStaffMode.isEnabled = false
        btnDriverMode.isEnabled = false
        api.post(endpoint, payload) { res ->
            btnLogin.isEnabled = true
            btnLogin.text = if (isDriverLogin) "دخول السائق" else "دخول"
            btnStaffMode.isEnabled = true
            btnDriverMode.isEnabled = true

            if (!res.isSuccess) {
                if (!isDriverLogin && res.errorCode == "MFA_REQUIRED") {
                    layoutMfa.visibility = View.VISIBLE
                }
                showAlert(res.message)
                return@post
            }

            val token = res.body.optString("token", "")
            val user = res.body.optJSONObject("user")
            if (token.isEmpty() || user == null) {
                showAlert("بيانات الاستجابة غير مكتملة")
                return@post
            }

            if (!AppKind.allowed(user)) {
                showAlert(AppKind.rejectionMessage())
                return@post
            }

            session.token = token
            session.userJson = user
            openMain()
        }
    }

    private fun setLoginMode(driver: Boolean) {
        if (!AppKind.allowsDriverScreen) return
        isDriverLogin = driver
        layoutStaffCredentials.visibility = if (driver) View.GONE else View.VISIBLE
        layoutDriverCredentials.visibility = if (driver) View.VISIBLE else View.GONE
        layoutDemoButtons.visibility = if (driver || !BuildConfig.DEBUG) View.GONE else View.VISIBLE
        btnLogin.text = if (driver) "دخول السائق" else "دخول"
        btnStaffMode.setBackgroundResource(if (driver) R.drawable.bg_btn_muted else R.drawable.bg_btn_cobalt)
        btnDriverMode.setBackgroundResource(if (driver) R.drawable.bg_btn_cobalt else R.drawable.bg_btn_muted)
        btnStaffMode.setTextColor(getColor(if (driver) R.color.pf_charcoal else R.color.pf_white))
        btnDriverMode.setTextColor(getColor(if (driver) R.color.pf_white else R.color.pf_charcoal))
        tvAlert.visibility = View.GONE
    }

    private fun showAlert(message: String) {
        tvAlert.text = message
        tvAlert.visibility = View.VISIBLE
    }

    private fun openMain() {
        startActivity(Intent(this, AppKind.destination(session.userJson)))
        finish()
    }
}
