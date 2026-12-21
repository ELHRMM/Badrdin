package com.badralden.app.util

import android.Manifest
import android.annotation.SuppressLint
import android.content.ActivityNotFoundException
import android.content.Context
import android.content.Intent
import android.content.pm.PackageManager
import android.location.Location
import android.location.LocationManager
import android.net.Uri
import android.os.Build
import android.os.Bundle
import android.os.CancellationSignal
import android.os.Looper
import android.location.LocationListener
import androidx.core.content.ContextCompat
import androidx.core.location.LocationManagerCompat
import kotlinx.coroutines.suspendCancellableCoroutine
import kotlinx.coroutines.withTimeoutOrNull
import java.math.BigDecimal
import java.math.RoundingMode
import java.text.SimpleDateFormat
import java.util.Date
import java.util.Locale
import java.util.concurrent.Executors
import kotlin.coroutines.resume

/** القرش ← «١٨٠ جنيه» بنفس شكل الموقع (أرقام عادية ومن غير أصفار زيادة). */
fun money(piastres: Int): String {
    val pounds = BigDecimal(piastres).divide(BigDecimal(100), 2, RoundingMode.HALF_UP).stripTrailingZeros()
    return pounds.toPlainString() + " جنيه"
}

private val months = arrayOf("يناير", "فبراير", "مارس", "إبريل", "مايو", "يونيو", "يوليو", "أغسطس", "سبتمبر", "أكتوبر", "نوفمبر", "ديسمبر")

/** «١٦ ديسمبر ٢٠٢٦ — ٩:٤٠ م» بتوقيت القاهرة. */
fun arDate(seconds: Long): String {
    val cal = java.util.Calendar.getInstance(java.util.TimeZone.getTimeZone("Africa/Cairo"), Locale.US)
    cal.time = Date(seconds * 1000)
    val h = cal.get(java.util.Calendar.HOUR_OF_DAY)
    val m = cal.get(java.util.Calendar.MINUTE)
    val h12 = if (h % 12 == 0) 12 else h % 12
    val mark = if (h < 12) "ص" else "م"
    return "${cal.get(java.util.Calendar.DAY_OF_MONTH)} ${months[cal.get(java.util.Calendar.MONTH)]} ${cal.get(java.util.Calendar.YEAR)} — $h12:${m.toString().padStart(2, '0')} $mark"
}

/** «٣ أيام و٤ ساعات» للعدّاد. */
fun countdownParts(seconds: Long): List<Pair<Long, String>> {
    val s = seconds.coerceAtLeast(0)
    return listOf(
        s / 86400 to "يوم",
        (s % 86400) / 3600 to "ساعة",
        (s % 3600) / 60 to "دقيقة",
        s % 60 to "ثانية",
    )
}

fun etaText(seconds: Long): String {
    if (seconds <= 0) return "وصل عندك أهو"
    val minutes = ((seconds + 59) / 60).toInt()
    if (minutes <= 1) return "أقل من دقيقة"
    if (minutes < 60) return "$minutes دقيقة"
    val h = minutes / 60
    val r = minutes % 60
    return if (r == 0) "$h ساعة" else "$h ساعة و$r دقيقة"
}

/** توحيد رقم موبايل مصري (بيقبل أرقام عربية وصيغ دولية) — نفس منطق السيرفر. */
fun normalizePhone(raw: String): String? {
    val map = mapOf('٠' to '0', '١' to '1', '٢' to '2', '٣' to '3', '٤' to '4', '٥' to '5', '٦' to '6', '٧' to '7', '٨' to '8', '٩' to '9',
        '۰' to '0', '۱' to '1', '۲' to '2', '۳' to '3', '۴' to '4', '۵' to '5', '۶' to '6', '۷' to '7', '۸' to '8', '۹' to '9')
    var d = raw.map { map[it] ?: it }.filter { it.isDigit() && it in '0'..'9' }.joinToString("")
    if (d.startsWith("0020")) d = "0" + d.substring(4) else if (d.startsWith("20") && d.length == 12) d = "0" + d.substring(2)
    return if (Regex("^01[0125]\\d{8}$").matches(d)) d else null
}

/* ---------------- فتح تطبيقات تانية ---------------- */

fun openUrl(context: Context, url: String) {
    try {
        context.startActivity(Intent(Intent.ACTION_VIEW, Uri.parse(url)).addFlags(Intent.FLAG_ACTIVITY_NEW_TASK))
    } catch (_: ActivityNotFoundException) {
    }
}

fun dial(context: Context, phone: String) {
    try {
        context.startActivity(Intent(Intent.ACTION_DIAL, Uri.parse("tel:$phone")).addFlags(Intent.FLAG_ACTIVITY_NEW_TASK))
    } catch (_: ActivityNotFoundException) {
    }
}

fun whatsapp(context: Context, intlNumber: String) = openUrl(context, "https://wa.me/$intlNumber")

fun mapLink(lat: Double, lng: Double) = "https://www.google.com/maps/search/?api=1&query=$lat,$lng"

/* ---------------- المكان ---------------- */

fun hasLocationPermission(context: Context): Boolean =
    ContextCompat.checkSelfPermission(context, Manifest.permission.ACCESS_FINE_LOCATION) == PackageManager.PERMISSION_GRANTED ||
        ContextCompat.checkSelfPermission(context, Manifest.permission.ACCESS_COARSE_LOCATION) == PackageManager.PERMISSION_GRANTED

private val locationExecutor = Executors.newSingleThreadExecutor()

/**
 * المكان الحالي مرة واحدة (من غير تتبع في الخلفية).
 * بيجرّب GPS وبعدين الشبكة، وبيرجع آخر مكان معروف لو الاتنين اتأخروا.
 */
@SuppressLint("MissingPermission")
suspend fun currentLocation(context: Context): Location? {
    if (!hasLocationPermission(context)) return null
    val lm = context.getSystemService(Context.LOCATION_SERVICE) as? LocationManager ?: return null
    if (!LocationManagerCompat.isLocationEnabled(lm)) return null
    val providers = listOf(LocationManager.GPS_PROVIDER, LocationManager.NETWORK_PROVIDER).filter {
        runCatching { lm.isProviderEnabled(it) }.getOrDefault(false)
    }
    for (p in providers) {
        val loc = withTimeoutOrNull(12_000) { singleFix(lm, p) }
        if (loc != null) return loc
    }
    return providers.mapNotNull { runCatching { lm.getLastKnownLocation(it) }.getOrNull() }.maxByOrNull { it.time }
}

@SuppressLint("MissingPermission")
private suspend fun singleFix(lm: LocationManager, provider: String): Location? = suspendCancellableCoroutine { cont ->
    if (Build.VERSION.SDK_INT >= 30) {
        val signal = CancellationSignal()
        cont.invokeOnCancellation { signal.cancel() }
        lm.getCurrentLocation(provider, signal, locationExecutor) { l -> if (cont.isActive) cont.resume(l) }
    } else {
        val listener = object : LocationListener {
            override fun onLocationChanged(location: Location) {
                if (cont.isActive) cont.resume(location)
            }
            @Deprecated("old API")
            override fun onStatusChanged(provider: String?, status: Int, extras: Bundle?) {}
            override fun onProviderEnabled(provider: String) {}
            override fun onProviderDisabled(provider: String) {}
        }
        cont.invokeOnCancellation { lm.removeUpdates(listener) }
        @Suppress("DEPRECATION")
        lm.requestSingleUpdate(provider, listener, Looper.getMainLooper())
    }
}

fun timeLabel(seconds: Long): String = SimpleDateFormat("HH:mm", Locale.US).format(Date(seconds * 1000))
