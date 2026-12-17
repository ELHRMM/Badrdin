package com.badralden.app.push

import android.Manifest
import android.annotation.SuppressLint
import android.app.NotificationChannel
import android.app.NotificationManager
import android.app.PendingIntent
import android.content.Context
import android.content.Intent
import android.content.pm.PackageManager
import android.os.Build
import androidx.core.app.NotificationCompat
import androidx.core.app.NotificationManagerCompat
import androidx.core.content.ContextCompat
import com.badralden.app.MainActivity
import com.badralden.app.R
import com.google.firebase.FirebaseApp
import com.google.firebase.FirebaseOptions
import com.google.firebase.messaging.FirebaseMessaging
import kotlinx.coroutines.suspendCancellableCoroutine
import kotlinx.coroutines.withTimeoutOrNull
import kotlin.coroutines.resume

/**
 * الإشعارات (Firebase Cloud Messaging).
 * بنشغّل Firebase بإيدنا بالإعدادات بتاعة مشروع badr-alden، علشان نفس الكود
 * يشتغل في نسخة الاختبار ونسخة المتجر.
 */
object Push {
    const val ORDERS = "orders"
    const val STOCK = "stock"
    const val OFFERS = "offers"

    @Volatile var ready = false
        private set

    fun init(ctx: Context) {
        channels(ctx)
        ready = runCatching {
            if (FirebaseApp.getApps(ctx).isEmpty()) {
                FirebaseApp.initializeApp(
                    ctx,
                    FirebaseOptions.Builder()
                        .setApplicationId("1:344502037421:android:8d696a838bff3468ef0f24")
                        .setApiKey("AIzaSyCkT23LM0ZtRCrzkL7GBDtbkcNYt6lQOBs")
                        .setProjectId("badr-alden")
                        .setGcmSenderId("344502037421")
                        .setStorageBucket("badr-alden.firebasestorage.app")
                        .build(),
                )
            }
            FirebaseMessaging.getInstance().isAutoInitEnabled = true
            true
        }.getOrDefault(false)
    }

    /** قنوات الإشعارات: العميل يقدر يقفل العروض ويسيب حالة الطلب مثلاً. */
    private fun channels(ctx: Context) {
        if (Build.VERSION.SDK_INT < 26) return
        val nm = ctx.getSystemService(NotificationManager::class.java) ?: return
        nm.createNotificationChannels(
            listOf(
                NotificationChannel(ORDERS, "حالة طلباتك", NotificationManager.IMPORTANCE_HIGH).apply {
                    description = "لما طلبك يتجهّز ويخرج للتوصيل ويوصل"
                },
                NotificationChannel(STOCK, "الصنف رجع", NotificationManager.IMPORTANCE_DEFAULT).apply {
                    description = "لما صنف طلبت تنبيه عليه يرجع متوفر"
                },
                NotificationChannel(OFFERS, "العروض والأخبار", NotificationManager.IMPORTANCE_DEFAULT).apply {
                    description = "عروض المحمصة وأخبارها"
                },
            ),
        )
    }

    /** أندرويد سامح للتطبيق يعرض إشعارات؟ */
    fun permitted(ctx: Context): Boolean = NotificationManagerCompat.from(ctx).areNotificationsEnabled()

    suspend fun token(): String? {
        if (!ready) return null
        return withTimeoutOrNull(15_000) {
            suspendCancellableCoroutine { c ->
                runCatching {
                    FirebaseMessaging.getInstance().token.addOnCompleteListener { t ->
                        if (c.isActive) c.resume(if (t.isSuccessful) t.result?.takeIf { it.isNotBlank() } else null)
                    }
                }.onFailure { if (c.isActive) c.resume(null) }
            }
        }
    }

    suspend fun subscribe(topic: String) = topicOp(topic, true)
    suspend fun unsubscribe(topic: String) = topicOp(topic, false)

    private suspend fun topicOp(topic: String, on: Boolean) {
        if (!ready) return
        withTimeoutOrNull(15_000) {
            suspendCancellableCoroutine { c ->
                runCatching {
                    val m = FirebaseMessaging.getInstance()
                    (if (on) m.subscribeToTopic(topic) else m.unsubscribeFromTopic(topic))
                        .addOnCompleteListener { if (c.isActive) c.resume(Unit) }
                }.onFailure { if (c.isActive) c.resume(Unit) }
            }
        }
    }

    /**
     * المكان اللي الإشعار عايز يفتحه — بنقبل أشكال معروفة بس،
     * لأن أي تطبيق تاني يقدر يفتح شاشتنا ويبعت أي نص.
     */
    fun safeOpen(raw: String?): String? {
        val s = raw?.trim() ?: return null
        return when {
            s.isEmpty() -> "home"
            s == "home" || s == "orders" || s == "subs" || s == "account" -> s
            Regex("^track/[A-Za-z0-9]{4,40}$").matches(s) -> s
            Regex("^product/[a-z0-9\\-]{1,80}$").matches(s) -> s
            Regex("^shop\\?cat=[a-z0-9\\-]{1,40}$").matches(s) -> s
            else -> null
        }
    }

    /** عرض إشعار وإحنا جوه التطبيق (برّه التطبيق أندرويد بيعرضه لوحده). */
    @SuppressLint("MissingPermission") // الإذن بيتشيّك في أول الدالة
    fun show(ctx: Context, title: String, body: String, open: String, channel: String) {
        if (Build.VERSION.SDK_INT >= 33 &&
            ContextCompat.checkSelfPermission(ctx, Manifest.permission.POST_NOTIFICATIONS) != PackageManager.PERMISSION_GRANTED
        ) return
        val ch = if (channel in setOf(ORDERS, STOCK, OFFERS)) channel else OFFERS
        val id = if (ch == ORDERS) open.hashCode() else (System.currentTimeMillis() and 0x7fffffff).toInt()
        val intent = Intent(ctx, MainActivity::class.java)
            .putExtra("open", open)
            .addFlags(Intent.FLAG_ACTIVITY_NEW_TASK or Intent.FLAG_ACTIVITY_SINGLE_TOP or Intent.FLAG_ACTIVITY_CLEAR_TOP)
        val pi = PendingIntent.getActivity(ctx, id, intent, PendingIntent.FLAG_IMMUTABLE or PendingIntent.FLAG_UPDATE_CURRENT)
        val n = NotificationCompat.Builder(ctx, ch)
            .setSmallIcon(R.drawable.ic_stat_badr)
            .setColor(0xFFED6A1E.toInt())
            .setContentTitle(title)
            .setContentText(body)
            .setStyle(NotificationCompat.BigTextStyle().bigText(body))
            .setPriority(if (ch == ORDERS) NotificationCompat.PRIORITY_HIGH else NotificationCompat.PRIORITY_DEFAULT)
            .setAutoCancel(true)
            .setContentIntent(pi)
            .build()
        runCatching { NotificationManagerCompat.from(ctx).notify(id, n) }
    }
}
