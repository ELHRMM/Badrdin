package com.badralden.app

import android.os.SystemClock
import androidx.compose.ui.semantics.SemanticsActions
import androidx.compose.ui.semantics.SemanticsProperties
import androidx.compose.ui.semantics.getOrNull
import androidx.compose.ui.test.ExperimentalTestApi
import androidx.compose.ui.test.SemanticsMatcher
import androidx.compose.ui.test.hasTestTag
import androidx.compose.ui.test.junit4.createAndroidComposeRule
import androidx.compose.ui.test.onAllNodesWithTag
import androidx.compose.ui.test.onFirst
import androidx.compose.ui.test.onNodeWithTag
import androidx.compose.ui.test.onRoot
import androidx.compose.ui.test.printToString
import androidx.compose.ui.test.performClick
import androidx.compose.ui.test.performScrollTo
import androidx.compose.ui.test.performSemanticsAction
import androidx.compose.ui.test.performScrollToNode
import androidx.compose.ui.test.performTextInput
import androidx.compose.ui.test.performTextReplacement
import androidx.test.ext.junit.runners.AndroidJUnit4
import androidx.test.platform.app.InstrumentationRegistry
import androidx.test.uiautomator.UiDevice
import org.json.JSONObject
import org.junit.FixMethodOrder
import org.junit.Rule
import org.junit.Test
import org.junit.runner.RunWith
import org.junit.runners.MethodSorters
import java.io.File
import java.net.HttpURLConnection
import java.net.URL

/**
 * رحلة عميل كاملة على السيرفر التجريبي: تصفح ← منتج ← سلة ← طلب ← كود ← تتبع ← حساب ← مسح الحساب.
 * بتاخد صورة شاشة في كل خطوة.
 */
@OptIn(ExperimentalTestApi::class)
@RunWith(AndroidJUnit4::class)
@FixMethodOrder(MethodSorters.NAME_ASCENDING)
class FlowTest {

    @get:Rule
    val rule = createAndroidComposeRule<MainActivity>()

    private val device = UiDevice.getInstance(InstrumentationRegistry.getInstrumentation())
    private val shots: File by lazy {
        File(InstrumentationRegistry.getInstrumentation().targetContext.getExternalFilesDir(null), "shots").apply { mkdirs() }
    }

    private fun waitTag(tag: String, ms: Long = 20_000) {
        rule.waitUntil(ms) { rule.onAllNodesWithTag(tag, useUnmergedTree = true).fetchSemanticsNodes().isNotEmpty() }
    }

    private fun waitGone(tag: String, ms: Long = 20_000) {
        rule.waitUntil(ms) { rule.onAllNodesWithTag(tag, useUnmergedTree = true).fetchSemanticsNodes().isEmpty() }
    }

    private fun tagPrefix(prefix: String) = SemanticsMatcher("tag starts with $prefix") {
        it.config.getOrNull(SemanticsProperties.TestTag)?.startsWith(prefix) == true
    }

    private fun shot(name: String) {
        rule.waitForIdle()
        SystemClock.sleep(900)        // الصور والخطوط تخلص رسم
        device.takeScreenshot(File(shots, "$name.png"))
    }

    /** بينفّذ ضغطة الزرار نفسه — حتى لو رسالة مؤقتة (سناك بار) غطّته في اللحظة دي. */
    private fun click(tag: String) {
        waitTag(tag)
        val node = rule.onNodeWithTag(tag, useUnmergedTree = true).performScrollToSafe()
        if (node.fetchSemanticsNode().config.contains(SemanticsActions.OnClick)) {
            node.performSemanticsAction(SemanticsActions.OnClick)
        } else {
            node.performClick()
        }
        rule.waitForIdle()
    }

    private fun androidx.compose.ui.test.SemanticsNodeInteraction.performScrollToSafe() =
        try { performScrollTo() } catch (_: Throwable) { this }

    private fun type(tag: String, text: String) {
        waitTag(tag)
        val node = rule.onNodeWithTag(tag, useUnmergedTree = false)
        node.performScrollToSafe()
        node.performTextReplacement(text)
    }

    private fun orderCode(v: String) {
        val c = URL("http://10.0.2.2:8099/?order_code=$v").openConnection() as HttpURLConnection
        try { c.inputStream.readBytes() } finally { c.disconnect() }
    }

    private fun otpFor(phone: String): String {
        repeat(15) {
            val c = URL("http://10.0.2.2:8099/otp?phone=$phone").openConnection() as HttpURLConnection
            try {
                val code = JSONObject(c.inputStream.bufferedReader().readText()).optString("code")
                if (code.length == 6) return code
            } finally {
                c.disconnect()
            }
            SystemClock.sleep(700)
        }
        error("no otp for $phone")
    }

    @Test
    fun a_fullCustomerJourney() {
        try {
            journey()
        } catch (t: Throwable) {
            // صورة + شجرة الشاشة وقت الفشل علشان نعرف السبب من غير تخمين
            runCatching { File(shots, "zz-error.txt").writeText(t.stackTraceToString()) }
            runCatching { device.takeScreenshot(File(shots, "zz-failure.png")) }
            runCatching { File(shots, "zz-tree.txt").writeText(rule.onRoot(useUnmergedTree = true).printToString(maxDepth = 60)) }
            throw t
        }
    }

    private fun journey() {
        // ١. الرئيسية
        waitTag("home", 40_000)
        waitTag("tab-home")
        rule.waitUntil(30_000) { rule.onAllNodes(tagPrefix("product-")).fetchSemanticsNodes().isNotEmpty() }
        shot("01-home")

        // ٢. الأصناف + فلتر البن
        click("tab-shop")
        waitTag("grid")
        shot("02-shop")
        click("cat-coffee")
        rule.waitUntil(20_000) { rule.onAllNodes(tagPrefix("product-coffee")).fetchSemanticsNodes().isNotEmpty() }
        shot("03-shop-coffee")

        // ٣. منتج بن بطحن
        rule.onAllNodes(tagPrefix("product-coffee")).onFirst().performClick()
        waitTag("product-name")
        click("w-500")
        click("g-espresso")
        shot("04-product-coffee")
        click("add-to-cart")
        click("back")

        // ٤. لب سوري كيلو
        click("cat-lub")
        waitTag("grid")
        rule.onNodeWithTag("grid").performScrollToNode(hasTestTag("product-lub-soury"))
        click("product-lub-soury")
        waitTag("product-name")
        click("w-1000")
        waitTag("pdp-was")   // خصم التجربة على اللب: السعر القديم متشطّب
        shot("05-product-lub")
        click("add-to-cart")
        click("back")

        // ٥. السلة
        click("tab-cart")
        waitTag("cart")
        waitTag("line-lub-soury")
        rule.waitUntil(20_000) { rule.onAllNodes(tagPrefix("line-coffee")).fetchSemanticsNodes().isNotEmpty() }
        shot("06-cart")
        click("go-checkout")

        // ٦. إتمام الطلب
        waitTag("f-name")
        type("f-name", "تجربة التطبيق")
        type("f-phone", "01012345678")
        type("f-address", "التجمع الخامس، شارع التسعين، عمارة ١٢، الدور التالت")
        type("f-note", "من غير سكر 🙂")
        shot("07-checkout")
        // الطلب هدية
        click("gift-toggle")
        type("gift-name", "منى")
        type("gift-phone", "01099990000")
        type("gift-message", "كل سنة وانتي طيبة ☕")
        shot("07b-gift")
        click("send-code")

        // ٧. الكود
        waitTag("otp-input", 30_000)
        shot("08-otp")
        rule.onNodeWithTag("otp-input").performTextInput(otpFor("01012345678"))
        waitTag("done-title", 30_000)
        shot("09-done")

        // ٨. التتبع
        click("open-track")
        waitTag("track-ref", 30_000)
        shot("10-track")
        click("back")
        click("go-home")
        waitTag("home")

        // ٨ب. طلب من غير كود (الإدارة قفلت التأكيد بالكود)
        orderCode("0")
        click("tab-shop")
        waitTag("grid")
        click("cat-lub")
        waitTag("grid")
        rule.onNodeWithTag("grid").performScrollToNode(hasTestTag("product-lub-soury"))
        waitTag("was-lub-soury")
        shot("05b-sale-tiles")
        click("product-lub-soury")
        waitTag("product-name")
        click("w-1000")
        click("add-to-cart")
        click("back")
        click("tab-cart")
        waitTag("line-lub-soury")
        click("go-checkout")
        waitTag("f-name")
        type("f-name", "طلب من غير كود")
        type("f-phone", "01012345679")
        type("f-address", "التجمع الخامس، شارع التسعين، عمارة ١٢، الدور التالت")
        click("send-code")
        waitTag("done-title", 30_000)
        shot("09b-done-nocode")
        orderCode("1")
        click("go-home")
        waitTag("home")

        // ٩. حساب جديد
        click("tab-account")
        waitTag("account")
        shot("11-account-guest")

        // ٨ب. التتبع برقم الموبايل بس
        click("m-track")
        type("t-phone", "01012345678")
        click("t-go")
        waitTag("t-order", 30_000)
        shot("10b-track-phone")
        click("back")
        waitTag("account")
        click("open-register")
        type("r-name", "عميل تجريبي")
        type("r-phone", "01198765432")
        type("r-pass", "secret123")
        type("r-confirm", "secret123")
        click("r-terms")
        click("r-go")
        waitTag("hello", 30_000)
        waitTag("loyalty")
        shot("12-account")
        waitTag("ref-code")

        // اشتراك البن
        click("tab-shop")
        waitTag("grid")
        click("cat-coffee")
        rule.waitUntil(20_000) { rule.onAllNodes(tagPrefix("product-coffee")).fetchSemanticsNodes().isNotEmpty() }
        rule.onAllNodes(tagPrefix("product-coffee")).onFirst().performSemanticsAction(SemanticsActions.OnClick)
        rule.waitForIdle()
        waitTag("product-name")
        click("open-subscribe")
        waitTag("sub-create", 30_000)
        type("s-address", "التجمع الخامس، شارع التسعين، عمارة ١٢، الدور التالت")
        shot("16-subscribe")
        click("sub-create")
        waitTag("subs", 30_000)
        shot("17-subs")
        val skip = SemanticsMatcher("sub skip") { it.config.getOrNull(SemanticsProperties.TestTag)?.let { t -> t.startsWith("sub-") && t.endsWith("-skip") } == true }
        rule.onAllNodes(skip, useUnmergedTree = true).onFirst().performSemanticsAction(SemanticsActions.OnClick)
        rule.waitForIdle()
        SystemClock.sleep(1500)
        val pause = SemanticsMatcher("sub pause") { it.config.getOrNull(SemanticsProperties.TestTag)?.let { t -> t.startsWith("sub-") && t.endsWith("-pause") } == true }
        rule.onAllNodes(pause, useUnmergedTree = true).onFirst().performSemanticsAction(SemanticsActions.OnClick)
        rule.waitForIdle()
        val resume = SemanticsMatcher("sub resume") { it.config.getOrNull(SemanticsProperties.TestTag)?.let { t -> t.startsWith("sub-") && t.endsWith("-resume") } == true }
        rule.waitUntil(20_000) { rule.onAllNodes(resume, useUnmergedTree = true).fetchSemanticsNodes().isNotEmpty() }
        shot("18-subs-paused")
        rule.onAllNodes(resume, useUnmergedTree = true).onFirst().performSemanticsAction(SemanticsActions.OnClick)
        rule.waitForIdle()
        rule.waitUntil(20_000) { rule.onAllNodes(pause, useUnmergedTree = true).fetchSemanticsNodes().isNotEmpty() }
        click("back")
        click("back")
        click("tab-account")
        waitTag("m-subs")

        // ١٠. طلباتي
        click("m-orders")
        SystemClock.sleep(1500)
        shot("13-orders")
        click("back")

        // ١١. مسح الحساب (شرط جوجل بلاي)
        click("m-delete")
        waitTag("delete-screen")
        shot("14-delete")
        type("del-pass", "secret123")
        click("del-sure")
        click("del-go")
        waitTag("home", 30_000)
        click("tab-account")
        waitTag("open-register", 30_000)
        shot("15-after-delete")
    }
}
