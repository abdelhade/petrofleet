package com.urca.petrofleet.worker

import android.Manifest
import android.content.Context
import android.location.Location
import android.location.LocationListener
import android.location.LocationManager
import android.os.Build
import android.os.Bundle
import android.os.CancellationSignal
import android.os.Handler
import android.os.Looper
import androidx.core.content.ContextCompat
import android.content.pm.PackageManager

/**
 * GpsManager
 *
 * يتولى كل ما يتعلق بـ GPS:
 *   - طلب موقع حديث بالتسلسل عبر providers متعددة
 *   - التحقق من طزاجة الموقع (أقل من 120 ثانية)
 *   - Timeout تلقائي 10 ثوانٍ لكل provider
 */
class GpsManager(private val context: Context) {

    companion object {
        /** الموقع مقبول إذا كان عمره بين -5 ثوانٍ و120 ثانية */
        fun isFresh(location: Location): Boolean {
            val age = System.currentTimeMillis() - location.time
            return age in -5_000..120_000
        }
    }

    /**
     * يطلب موقعاً حديثاً ويُرجعه عبر [onResult].
     * يُرجع null إذا تعذّر الحصول على الموقع أو لم تُمنح الصلاحية.
     */
    fun requestFresh(onResult: (Location?) -> Unit) {
        val fine = ContextCompat.checkSelfPermission(context, Manifest.permission.ACCESS_FINE_LOCATION) ==
                PackageManager.PERMISSION_GRANTED
        val coarse = ContextCompat.checkSelfPermission(context, Manifest.permission.ACCESS_COARSE_LOCATION) ==
                PackageManager.PERMISSION_GRANTED

        if (!fine && !coarse) {
            onResult(null)
            return
        }

        val locationManager = context.getSystemService(Context.LOCATION_SERVICE) as? LocationManager
        if (locationManager == null) {
            onResult(null)
            return
        }

        val providers = buildList {
            if (fine && locationManager.isProviderEnabled(LocationManager.GPS_PROVIDER))
                add(LocationManager.GPS_PROVIDER)
            if (locationManager.isProviderEnabled(LocationManager.NETWORK_PROVIDER))
                add(LocationManager.NETWORK_PROVIDER)
        }

        if (providers.isEmpty()) {
            onResult(null)
            return
        }

        tryProvider(locationManager, providers, 0, onResult)
    }

    // -------------------------------------------------------------------------

    private fun tryProvider(
        manager: LocationManager,
        providers: List<String>,
        index: Int,
        onResult: (Location?) -> Unit
    ) {
        if (index >= providers.size) {
            onResult(null)
            return
        }

        val provider = providers[index]
        val next = { tryProvider(manager, providers, index + 1, onResult) }

        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.R) {
            tryProviderApi30(manager, provider, next, onResult)
        } else {
            tryProviderLegacy(manager, provider, next, onResult)
        }
    }

    private fun tryProviderApi30(
        manager: LocationManager,
        provider: String,
        fallback: () -> Unit,
        onResult: (Location?) -> Unit
    ) {
        var done = false
        val handler = Handler(Looper.getMainLooper())
        val signal = CancellationSignal()

        val timeout = Runnable {
            if (!done) { done = true; signal.cancel(); fallback() }
        }
        handler.postDelayed(timeout, 10_000)

        try {
            manager.getCurrentLocation(provider, signal, context.mainExecutor) { loc ->
                if (done) return@getCurrentLocation
                done = true
                handler.removeCallbacks(timeout)
                val fresh = loc?.takeIf { isFresh(it) }
                if (fresh != null) onResult(fresh) else fallback()
            }
        } catch (_: SecurityException) {
            done = true
            handler.removeCallbacks(timeout)
            signal.cancel()
            fallback()
        }
    }

    private fun tryProviderLegacy(
        manager: LocationManager,
        provider: String,
        fallback: () -> Unit,
        onResult: (Location?) -> Unit
    ) {
        var done = false
        val handler = Handler(Looper.getMainLooper())
        lateinit var timeoutRunnable: Runnable

        val listener = object : LocationListener {
            override fun onLocationChanged(location: Location) {
                if (done) return
                done = true
                handler.removeCallbacks(timeoutRunnable)
                manager.removeUpdates(this)
                val fresh = location.takeIf { isFresh(it) }
                if (fresh != null) onResult(fresh) else fallback()
            }

            @Deprecated("Deprecated in Android")
            override fun onStatusChanged(provider: String?, status: Int, extras: Bundle?) = Unit
            override fun onProviderEnabled(provider: String) = Unit
            override fun onProviderDisabled(provider: String) = Unit
        }

        timeoutRunnable = Runnable {
            if (!done) {
                done = true
                manager.removeUpdates(listener)
                fallback()
            }
        }

        try {
            manager.requestSingleUpdate(provider, listener, Looper.getMainLooper())
            handler.postDelayed(timeoutRunnable, 10_000)
        } catch (_: SecurityException) {
            done = true
            handler.removeCallbacks(timeoutRunnable)
            manager.removeUpdates(listener)
            fallback()
        }
    }
}
