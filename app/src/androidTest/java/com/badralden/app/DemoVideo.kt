package com.badralden.app

import android.content.Intent
import android.os.SystemClock
import androidx.test.ext.junit.runners.AndroidJUnit4
import androidx.test.platform.app.InstrumentationRegistry
import androidx.test.uiautomator.By
import androidx.test.uiautomator.UiDevice
import androidx.test.uiautomator.UiObject2
import androidx.test.uiautomator.Until
import org.json.JSONObject
import org.junit.Test
import org.junit.runner.RunWith
import java.net.HttpURLConnection
import java.net.URL
import java.util.regex.Pattern

/**
 * جولة عرض بإيقاع إنسان عادي (وقت حقيقي) — علشان نسجّلها فيديو ونشوف الحركة زي ما العميل هيشوفها.
 * مش اختبار صحة؛ اختبار الصحة الكامل في FlowTest.
 */
@RunWith(AndroidJUnit4::class)
class DemoVideo {

    private val ins = InstrumentationRegistry.getInstrumentation()
    private val d = UiDevice.getInstance(ins)
    private val pkg = "com.badralden.app.staging"

    private fun find(tag: String, ms: Long = 20_000): UiObject2 =
        d.wait(Until.findObject(By.res(tag)), ms) ?: error("مش لاقي $tag")

    private fun findLike(regex: String, ms: Long = 20_000): UiObject2 =
        d.wait(Until.findObject(By.res(Pattern.compile(regex))), ms) ?: error("مش لاقي $regex")

    private fun pause(ms: Long) = SystemClock.sleep(ms)

    private fun tap(tag: String, after: Long = 1100) {
        bring(tag).click(); pause(after)
    }

    /** بيسحب الشاشة لفوق بهدوء لحد ما العنصر يبان في النص. */
    private fun bring(tag: String): UiObject2 {
        repeat(8) {
            val o = d.findObject(By.res(tag))
            if (o != null) {
                val b = o.visibleBounds
                if (b.height() > 10 && b.bottom < d.displayHeight - 260 && b.top > 150) return o
            }
            d.swipe(d.displayWidth / 2, (d.displayHeight * 0.72).toInt(), d.displayWidth / 2, (d.displayHeight * 0.38).toInt(), 45)
            pause(600)
        }
        return find(tag)
    }

    private fun type(tag: String, text: String) {
        bring(tag).text = text
        pause(500)
    }

    private fun otpFor(phone: String): String {
        repeat(20) {
            runCatching {
                val c = URL("http://10.0.2.2:8099/otp?phone=$phone").openConnection() as HttpURLConnection
                try {
                    val code = JSONObject(c.inputStream.bufferedReader().readText()).optString("code")
                    if (code.length == 6) return code
                } finally {
                    c.disconnect()
                }
            }
            pause(700)
        }
        error("مفيش كود")
    }

    @Test
    fun tour() {
        val launch = ins.context.packageManager.getLaunchIntentForPackage(pkg)!!
            .addFlags(Intent.FLAG_ACTIVITY_NEW_TASK or Intent.FLAG_ACTIVITY_CLEAR_TASK)
        ins.context.startActivity(launch)

        // الرئيسية: الدخول المتتابع، وبعدين نتفرّج تحت ونرجع
        find("home", 40_000)
        pause(2600)
        d.swipe(d.displayWidth / 2, 1500, d.displayWidth / 2, 800, 70); pause(1200)
        findLike("quick-add-.*").click(); pause(1800)
        d.swipe(d.displayWidth / 2, 800, d.displayWidth / 2, 1500, 70); pause(1000)

        // الأصناف: الهيكل اللامع ثم الكروت
        tap("tab-shop", 1800)
        tap("cat-coffee", 1800)
        findLike("product-coffee.*").click(); pause(1800)

        // المنتج: اختيار الوزن والطحن والإضافة
        val weights = d.findObjects(By.res(Pattern.compile("w-\\d+"))).map { it.resourceName }
        (weights.reversed() + weights.filter { it.endsWith("w-500") }).forEach { tag ->
            d.findObject(By.res(tag))?.let { it.click(); pause(800) }
        }
        tap("g-espresso", 900)
        tap("add-to-cart", 2200)
        d.pressBack(); pause(1300)

        // السلة
        tap("tab-cart", 2600)
        tap("go-checkout", 1500)

        // إتمام الطلب
        type("f-name", "عميل بدر الدين")
        type("f-phone", "01055554444")
        type("f-address", "التجمع الخامس، شارع التسعين، عمارة ١٢")
        tap("send-code", 2200)

        // الكود
        find("otp-input", 30_000)
        pause(900)
        val code = otpFor("01055554444")
        val box = find("otp-input")
        for (i in 1..code.length) { box.text = code.take(i); pause(260) }

        // نجاح الطلب
        find("done-title", 30_000)
        pause(3200)
        tap("open-track", 4200)
        d.pressBack(); pause(1200)
        tap("go-home", 2200)

        // حسابي
        tap("tab-account", 2200)
        tap("tab-home", 2000)
    }
}
