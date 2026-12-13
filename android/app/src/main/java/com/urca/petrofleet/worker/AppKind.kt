package com.urca.petrofleet.worker

import org.json.JSONArray
import org.json.JSONObject

object AppKind {
    val kind: String
        get() = BuildConfig.APP_KIND

    val isWorker: Boolean
        get() = kind == "worker"

    val isManager: Boolean
        get() = kind == "manager"

    val isCompany: Boolean
        get() = kind == "company"

    fun allowed(user: JSONObject?): Boolean {
        if (user == null) return false
        return when (kind) {
            "worker" -> hasAnyRole(user, "worker", "attendant", "driver")
            "manager" -> hasAnyRole(user, "station_admin", "super_admin")
            "company" -> hasAnyRole(user, "company_admin")
            else -> false
        }
    }

    fun destination(user: JSONObject?): Class<*> = when {
        isManager -> ManagerActivity::class.java
        isCompany -> CompanyAdminActivity::class.java
        user?.optString("role") == "driver" || hasAnyRole(user, "driver") -> DriverActivity::class.java
        else -> MainActivity::class.java
    }

    fun rejectionMessage(): String = when (kind) {
        "worker" -> "هذا الحساب لا يخص تطبيق العامل. استخدم تطبيق المدير أو تطبيق مدير الشركة."
        "manager" -> "هذا الحساب لا يخص تطبيق المدير. استخدم تطبيق العامل أو تطبيق مدير الشركة."
        else -> "هذا الحساب لا يخص تطبيق مدير الشركة. استخدم تطبيق العامل أو تطبيق المدير."
    }

    fun hasAnyRole(user: JSONObject?, vararg roles: String): Boolean {
        if (user == null) return false
        val role = user.optString("role")
        if (roles.any { it == role }) return true
        val assigned = user.optJSONArray("roles") ?: JSONArray()
        return (0 until assigned.length()).any { index ->
            roles.any { it == assigned.optString(index) }
        }
    }
}
