package com.badralden.app

import android.graphics.Bitmap
import androidx.compose.ui.geometry.Offset
import androidx.compose.ui.graphics.asAndroidBitmap
import androidx.compose.ui.semantics.SemanticsProperties
import androidx.compose.ui.semantics.getOrNull
import androidx.compose.ui.test.ExperimentalTestApi
import androidx.compose.ui.test.SemanticsMatcher
import androidx.compose.ui.test.SemanticsNodeInteraction
import androidx.compose.ui.test.captureToImage
import androidx.compose.ui.test.junit4.createAndroidComposeRule
import androidx.compose.ui.test.onAllNodesWithTag
import androidx.compose.ui.test.onFirst
import androidx.compose.ui.test.onRoot
import androidx.compose.ui.test.performTextReplacement
import androidx.compose.ui.test.performTouchInput
import androidx.compose.ui.test.performSemanticsAction
import androidx.compose.ui.test.printToString
import androidx.compose.ui.semantics.SemanticsActions
import androidx.test.ext.junit.runners.AndroidJUnit4
import androidx.test.platform.app.InstrumentationRegistry
import androidx.test.uiautomator.By
import androidx.test.uiautomator.UiDevice
import androidx.test.uiautomator.Until
import org.json.JSONObject
import org.junit.Rule
import org.junit.Test
import org.junit.runner.RunWith
import java.io.File
import java.io.FileOutputStream
import java.net.HttpURLConnection
import java.net.URL

/**
 * «تصوير» جولة في التطبيق كادر بكادر بساعة الحركة نفسها (٣٠ كادر في الثانية بالظبط)،
 * علشان الفيديو يطلع ناعم زي الموبايل الحقيقي مهما كان جهاز الاختبار بطيء.
 * مش اختبار صحة — ده في FlowTest.
 */
@OptIn(ExperimentalTestApi::class)
@RunWith(AndroidJUnit4::class)
class FilmTest {

    @get:Rule
    val rule = createAndroidComposeRule<MainActivity>()

    private val dir: File by lazy {
        File(InstrumentationRegistry.getInstrumentation().targetContext.getExternalFilesDir(null), "film").apply {
            deleteRecursively(); mkdirs()
        }
    }
    private var n = 0
    private val step = 33L

    private fun frame() {
        val full = rule.onRoot().captureToImage().asAndroidBitmap()
        val small = Bitmap.createScaledBitmap(full, 720, full.height * 720 / full.width, true)
        FileOutputStream(File(dir, "f%05d.jpg".format(n++))).use { small.compress(Bitmap.CompressFormat.JPEG, 88, it) }
        if (small !== full) small.recycle()
    }

    private fun film(ms: Long) {
        repeat((ms / step).toInt().coerceAtLeast(1)) {
            rule.mainClock.advanceTimeBy(step)
            frame()
        }
    }

    private fun count(tag: String) = rule.onAllNodesWithTag(tag, useUnmergedTree = true).fetchSemanticsNodes().size

    private fun prefix(p: String) = SemanticsMatcher("tag starts with $p") {
        it.config.getOrNull(SemanticsProperties.TestTag)?.startsWith(p) == true
    }

    /** بنصوّر لحد ما العنصر يظهر لوحده (من غير نسخة تانية بتختفي في انتقال). */
    private fun until(tag: String, maxMs: Long = 25_000) {
        var t = 0L
        while (count(tag) != 1) {
            film(step); t += step
            check(t < maxMs) { "مش ظاهر: $tag" }
        }
    }

    private fun node(tag: String): SemanticsNodeInteraction {
        until(tag)
        return rule.onAllNodesWithTag(tag, useUnmergedTree = true).onFirst()
    }

    /** ضغطة صباع حقيقية: نزول، ثبات لحظة (علشان تبان الضغطة)، رفع. */
    private fun press(x: SemanticsNodeInteraction, hold: Long = 140, after: Long = 700) {
        x.performTouchInput { down(center) }
        film(hold)
        x.performTouchInput { up() }
        film(after)
    }

    private fun press(tag: String, hold: Long = 140, after: Long = 700) = press(node(tag), hold, after)

    /** ضغطة لازم توصّل لشاشة تانية؛ لو الضغطة اتبلعت (مثلاً وقفت سحبة) بنضغط تاني. */
    private fun go(tag: String, next: String) {
        press(tag, after = 200)
        var t = 0L
        while (count(next) == 0 && t < 3000) { film(step); t += step }
        if (count(next) == 0 && count(tag) == 1) {
            rule.onAllNodesWithTag(tag, useUnmergedTree = true).onFirst().performSemanticsAction(SemanticsActions.OnClick)
        }
    }

    /** سحبة بالصباع على الشاشة (موجب = لتحت). */
    private fun drag(dy: Float, steps: Int = 18, after: Long = 1300) {
        val root = rule.onRoot()
        root.performTouchInput { down(Offset(width * 0.5f, if (dy < 0) height * 0.7f else height * 0.3f)) }
        repeat(steps) {
            root.performTouchInput { moveBy(Offset(0f, dy / steps)) }
            film(step)
        }
        root.performTouchInput { up() }
        film(after)
    }

    /** بنسحب لتحت لحد ما الزرار يبان في النص الأعلى من الشاشة. */
    private fun reveal(tag: String) {
        val h = rule.onRoot().fetchSemanticsNode().size.height
        repeat(6) {
            // مكان العنصر الحقيقي حتى لو برّه الشاشة (boundsInRoot بيتقص على حدود الشاشة)
            val sn = node(tag).fetchSemanticsNode()
            val bottom = sn.positionInRoot.y + sn.size.height
            if (bottom < h * 0.8f && sn.positionInRoot.y > h * 0.12f) return
            drag(-h * 0.35f)
        }
    }

    private fun type(tag: String, text: String) {
        val f = node(tag)
        val perChar = if (text.length > 20) 1 else 2
        for (i in 1..text.length) {
            f.performTextReplacement(text.take(i))
            if (i % perChar == 0 || i == text.length) film(step)
        }
        film(250)
    }

    private fun otpFor(phone: String): String {
        repeat(25) {
            runCatching {
                val c = URL("http://10.0.2.2:8099/otp?phone=$phone").openConnection() as HttpURLConnection
                try {
                    val code = JSONObject(c.inputStream.bufferedReader().readText()).optString("code")
                    if (code.length == 6) return code
                } finally {
                    c.disconnect()
                }
            }
            film(300)
        }
        error("مفيش كود")
    }

    @Test
    fun tour() {
        rule.mainClock.autoAdvance = false
        try {
            scenes()
        } catch (t: Throwable) {
            // نكمّل نصوّر ثانيتين علشان نشوف الشاشة وقت المشكلة، ونسيب السبب مكتوب
            runCatching { film(2000) }
            runCatching { File(dir, "zz-error.txt").writeText(t.stackTraceToString()) }
            runCatching { File(dir, "zz-tree.txt").writeText(rule.onRoot(useUnmergedTree = true).printToString(maxDepth = 60)) }
            throw t
        }
    }

    private fun scenes() {

        // الرئيسية: الهيكل اللامع، بعدين المحتوى بيدخل متتابع
        until("tab-home", 40_000)
        while (rule.onAllNodes(prefix("product-")).fetchSemanticsNodes().isEmpty()) film(step)
        film(1800)
        drag(-700f, after = 900)
        press(rule.onAllNodes(prefix("quick-add-"), useUnmergedTree = true).onFirst(), after = 1500)
        drag(700f, after = 600)

        // الأصناف وفلتر البن
        press("tab-shop", after = 600)
        until("grid"); film(900)
        press("cat-coffee", after = 200)
        while (rule.onAllNodes(prefix("product-coffee")).fetchSemanticsNodes().size < 2) film(step)
        film(900)
        press(rule.onAllNodes(prefix("product-coffee")).onFirst(), after = 400)

        // المنتج: الوزن والطحن والإضافة
        until("product-name"); film(700)
        val weights = rule.onAllNodes(prefix("w-"), useUnmergedTree = true).fetchSemanticsNodes()
            .mapNotNull { it.config.getOrNull(SemanticsProperties.TestTag) }
        weights.reversed().take(2).forEach { press(it, after = 450) }
        if ("w-500" in weights) press("w-500", after = 450)
        if (count("g-espresso") == 1) press("g-espresso", after = 450)
        reveal("add-to-cart")
        press("add-to-cart", after = 1700)
        press("back", after = 700)

        // السلة
        press("tab-cart", after = 300)
        until("go-checkout"); film(1500)
        go("go-checkout", "f-name")

        // إتمام الطلب
        until("f-name"); film(400)
        press("mode-pickup", after = 450)
        press("mode-delivery", after = 450)
        type("f-name", "عميل بدر الدين")
        type("f-phone", "01055554444")
        reveal("f-address")
        type("f-address", "التجمع الخامس، شارع التسعين، عمارة ١٢")
        reveal("send-code")
        go("send-code", "otp-input")

        // الكود: الأرقام بتتكتب واحد واحد
        until("otp-input", 30_000); film(700)
        val code = otpFor("01055554444")
        val box = node("otp-input")
        for (i in 1..code.length) { box.performTextReplacement(code.take(i)); film(170) }

        // نجاح الطلب
        until("done-title", 30_000)
        film(2400)
        // «تحب نبلغك أول بأول؟» → فعّل → إذن أندرويد
        if (count("notif-enable") == 1) {
            val btn = node("notif-enable")
            btn.performTouchInput { down(center) }
            film(140)
            btn.performTouchInput { up() }
            // نافذة الإذن بتاعة أندرويد فوق التطبيق: مبنصوّرش وهي ظاهرة
            val d = UiDevice.getInstance(InstrumentationRegistry.getInstrumentation())
            d.wait(Until.findObject(By.res("com.android.permissioncontroller:id/permission_allow_button")), 8000)?.click()
            d.wait(Until.gone(By.res("com.android.permissioncontroller:id/permission_allow_button")), 5000)
            Thread.sleep(800)
            film(1800)
        }
        go("open-track", "track-ref")
        until("track-ref"); film(3400)
        press("back", after = 600)
        press("go-home", after = 1200)
        press("tab-account", after = 1400)
        press("tab-home", after = 1200)
    }
}
