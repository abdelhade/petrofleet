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
    private lateinit var etMfaCode: EditText
    private lateinit var layoutMfa: LinearLayout
    private lateinit var tvAlert: TextView
    private lateinit var btnLogin: Button

    override fun onCreate(savedInstanceState: Bundle?) {
        AppCompatDelegate.setDefaultNightMode(AppCompatDelegate.MODE_NIGHT_NO)
        super.onCreate(savedInstanceState)

        session = SessionStore(this)
        if (!session.token.isNullOrBlank()) {
            openMain()
            return
        }

        setContentView(R.layout.activity_login)
        api = ApiClient(session)

        etServerUrl = findViewById(R.id.etServerUrl)
        etUsername = findViewById(R.id.etUsername)
        etPassword = findViewById(R.id.etPassword)
        etMfaCode = findViewById(R.id.etMfaCode)
        layoutMfa = findViewById(R.id.layoutMfa)
        tvAlert = findViewById(R.id.tvLoginAlert)
        btnLogin = findViewById(R.id.btnLogin)

        etServerUrl.setText(session.serverUrl)

        btnLogin.setOnClickListener { submitLogin() }
        findViewById<Button>(R.id.btnDemoFill).setOnClickListener {
            etUsername.setText("worker")
            etPassword.setText("worker123")
        }
        findViewById<Button>(R.id.btnDemoCompanyFill).setOnClickListener {
            etUsername.setText("alnoor_admin")
            etPassword.setText("password123")
        }
        findViewById<Button>(R.id.btnDriverLogin).setOnClickListener {
            startActivity(Intent(this, DriverLoginActivity::class.java))
        }
    }

    private fun submitLogin() {
        tvAlert.visibility = View.GONE
        val serverUrl = etServerUrl.text.toString().trim()
        val username = etUsername.text.toString().trim()
        val password = etPassword.text.toString()
        val mfaCode = etMfaCode.text.toString().trim()

        if (serverUrl.isEmpty() || username.isEmpty() || password.isEmpty()) {
            showAlert("يرجى إدخال رابط الخادم واسم المستخدم وكلمة المرور")
            return
        }

        session.serverUrl = serverUrl
        btnLogin.isEnabled = false
        btnLogin.text = "جاري الدخول..."

        val payload = JSONObject().apply {
            put("username", username)
            put("password", password)
            if (mfaCode.isNotEmpty()) put("mfa_code", mfaCode)
        }

        api.post("/auth/login", payload) { res ->
            btnLogin.isEnabled = true
            btnLogin.text = "دخول"

            if (!res.isSuccess) {
                if (res.errorCode == "MFA_REQUIRED") {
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

            session.token = token
            session.userJson = user
            openMain()
        }
    }

    private fun showAlert(message: String) {
        tvAlert.text = message
        tvAlert.visibility = View.VISIBLE
    }

    private fun openMain() {
        val destination = if (session.userJson?.optString("role") == "driver") {
            DriverActivity::class.java
        } else {
            MainActivity::class.java
        }
        startActivity(Intent(this, destination))
        finish()
    }
}
