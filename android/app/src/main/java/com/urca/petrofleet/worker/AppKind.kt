package com.urca.petrofleet.worker

import org.json.JSONArray
import org.json.JSONObject

object AppKind {
    val kind: String
        get() = BuildConfig.APP_KIND

    val isAll: Boolean
        get() = kind == "all"

    val isWorker: Boolean
        get() = kind == "worker"

    val isManager: Boolean
        get() = kind == "manager"

    val isCompany: Boolean
        get() = kind == "company"

    val allowsWorkerScreen: Boolean
        get() = isWorker || isAll

    val allowsManagerScreen: Boolean
        get() = isManager || isAll

    val allowsCompanyScreen: Boolean
        get() = isCompany || isAll

    val allowsDriverScreen: Boolean
        get() = isWorker || isAll

    fun allowed(user: JSONObject?): Boolean {
        if (user == null) return false
        return when (kind) {
            "worker" -> hasAnyRole(user, "worker", "attendant", "driver")
            "manager" -> hasAnyRole(user, "station_admin", "super_admin")
            "company" -> hasAnyRole(user, "company_admin")
            "all" -> hasAnyRole(
                user,
                "super_admin", "station_admin", "company_admin", "worker", "attendant", "driver"
            ) || hasAnyPermission(
                user,
                "admin.manage", "station.manage", "company.manage", "worker.operate",
                "dashboard.view", "stations.view", "companies.view",
                "vehicles.view", "drivers.view", "shifts.view", "transactions.view", "transactions.create"
            )
            else -> false
        }
    }

    fun destination(user: JSONObject?): Class<*> = when {
        isManager -> ManagerActivity::class.java
        isCompany -> CompanyAdminActivity::class.java
        isAll -> when {
            hasAnyRole(user, "super_admin", "station_admin") ||
                hasAnyPermission(user, "admin.manage", "station.manage") -> ManagerActivity::class.java
            hasAnyRole(user, "company_admin") ||
                hasAnyPermission(user, "company.manage") -> CompanyAdminActivity::class.java
            user?.optString("role") == "driver" || hasAnyRole(user, "driver") -> DriverActivity::class.java
            else -> MainActivity::class.java
        }
        user?.optString("role") == "driver" || hasAnyRole(user, "driver") -> DriverActivity::class.java
        else -> MainActivity::class.java
    }

    fun rejectionMessage(): String = when (kind) {
        "worker" -> "هذا الحساب لا يخص تطبيق العامل. استخدم تطبيق المدير أو تطبيق مدير الشركة."
        "manager" -> "هذا الحساب لا يخص تطبيق المدير. استخدم تطبيق العامل أو تطبيق مدير الشركة."
        "company" -> "هذا الحساب لا يخص تطبيق مدير الشركة. استخدم تطبيق العامل أو تطبيق المدير."
        else -> "هذا الحساب غير مصرح له بالدخول إلى التطبيق."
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

    fun hasAnyPermission(permissions: Set<String>, vararg keys: String): Boolean =
        keys.any { it in permissions }

    fun hasAnyPermission(user: JSONObject?, vararg keys: String): Boolean {
        val assigned = user?.optJSONArray("permissions") ?: return false
        val set = (0 until assigned.length()).map { assigned.optString(it) }.toSet()
        return hasAnyPermission(set, *keys)
    }
}
