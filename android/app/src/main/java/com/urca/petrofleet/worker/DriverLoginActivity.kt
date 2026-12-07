package com.urca.petrofleet.worker

import android.content.Intent
import android.os.Bundle
import android.view.View
import android.widget.Button
import android.widget.EditText
import android.widget.TextView
import androidx.appcompat.app.AppCompatActivity
import androidx.appcompat.app.AppCompatDelegate
import org.json.JSONObject

class DriverLoginActivity : AppCompatActivity() {

    private lateinit var session: SessionStore
    private lateinit var api: ApiClient
    private lateinit var driverId: EditText
    private lateinit var pin: EditText
    private lateinit var alert: TextView
    private lateinit var submit: Button

    override fun onCreate(savedInstanceState: Bundle?) {
        AppCompatDelegate.setDefaultNightMode(AppCompatDelegate.MODE_NIGHT_NO)
        super.onCreate(savedInstanceState)

        session = SessionStore(this)
        if (session.userJson?.optString("role") == "driver" && !session.token.isNullOrBlank()) {
            openDriverApp()
            return
        }

        setContentView(R.layout.activity_driver_login)
        api = ApiClient(session)
        driverId = findViewById(R.id.etDriverId)
        pin = findViewById(R.id.etDriverPin)
        alert = findViewById(R.id.tvDriverLoginAlert)
        submit = findViewById(R.id.btnDriverSubmit)

        findViewById<Button>(R.id.btnBackToStaffLogin).setOnClickListener { finish() }
        submit.setOnClickListener { submitLogin() }
    }

    private fun submitLogin() {
        alert.visibility = View.GONE
        val id = driverId.text.toString().trim()
        val code = pin.text.toString()
        if (id.isEmpty() || code.isEmpty()) {
            showError("أدخل رقم السائق وكود PIN")
            return
        }

        submit.isEnabled = false
        submit.text = "جاري الدخول..."
        val payload = JSONObject()
            .put("driver_id", id.toIntOrNull() ?: id)
            .put("pin", code)

        api.post("/driver/login", payload) { result ->
            submit.isEnabled = true
            submit.text = "دخول"
            if (!result.isSuccess) {
                showError(result.message)
                return@post
            }

            val token = result.body.optString("token")
            val user = result.body.optJSONObject("user")
            if (token.isBlank() || user?.optString("role") != "driver") {
                showError("بيانات استجابة تسجيل الدخول غير مكتملة")
                return@post
            }

            session.token = token
            session.userJson = user
            openDriverApp()
        }
    }

    private fun showError(message: String) {
        alert.text = message
        alert.visibility = View.VISIBLE
    }

    private fun openDriverApp() {
        startActivity(Intent(this, DriverActivity::class.java))
        finish()
    }
}
