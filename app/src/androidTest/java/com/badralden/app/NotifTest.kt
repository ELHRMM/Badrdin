package com.badralden.app

import android.Manifest
import android.app.Notification
import android.app.NotificationManager
import android.content.Intent
import androidx.compose.ui.test.junit4.createEmptyComposeRule
import androidx.compose.ui.test.onAllNodesWithTag
import androidx.test.core.app.ActivityScenario
import androidx.test.ext.junit.runners.AndroidJUnit4
import androidx.test.platform.app.InstrumentationRegistry
import androidx.test.rule.GrantPermissionRule
import androidx.test.uiautomator.UiDevice
import com.badralden.app.push.Push
import org.junit.Assert.assertEquals
import org.junit.Assert.assertNotNull
import org.junit.Assert.assertNull
import org.junit.Rule
import org.junit.Test
import org.junit.runner.RunWith
import java.io.File

/** الإشعارات: الروابط المسموحة، شكل الإشعار، والفتح من إشعار على المكان الصح. */
@RunWith(AndroidJUnit4::class)
class NotifTest {

    @get:Rule
    val grant: GrantPermissionRule = GrantPermissionRule.grant(Manifest.permission.POST_NOTIFICATIONS)

    @get:Rule
    val rule = createEmptyComposeRule()

    private val ctx get() = InstrumentationRegistry.getInstrumentation().targetContext

    @Test
    fun onlyKnownPlacesOpen() {
        assertEquals("track/ABCD1234", Push.safeOpen("track/ABCD1234"))
        assertEquals("product/lub-super", Push.safeOpen("product/lub-super"))
        assertEquals("shop?cat=coffee", Push.safeOpen("shop?cat=coffee"))
        assertEquals("home", Push.safeOpen(""))
        assertNull(Push.safeOpen("track/../account"))
        assertNull(Push.safeOpen("https://evil.example"))
        assertNull(Push.safeOpen("delete"))
        assertNull(Push.safeOpen("product/Lub Super"))
        assertNull(Push.safeOpen("shop?cat=coffee&q=x"))
        assertNull(Push.safeOpen(null))
    }

    @Test
    fun showsOrderNotification() {
        val nm = ctx.getSystemService(NotificationManager::class.java)
        nm.cancelAll()
        Push.show(ctx, "طلبك خرج للتوصيل 🛵", "يوصلك خلال ٢٥ دقيقة تقريبًا.", "track/ABCD1234", Push.ORDERS)
        Thread.sleep(800)
        val n = nm.activeNotifications.firstOrNull { it.notification.channelId == Push.ORDERS }
        assertNotNull("الإشعار مظهرش", n)
        assertEquals("طلبك خرج للتوصيل 🛵", n!!.notification.extras.getString(Notification.EXTRA_TITLE))
        // صورة لشريط الإشعارات
        val d = UiDevice.getInstance(InstrumentationRegistry.getInstrumentation())
        d.openNotification()
        Thread.sleep(1500)
        val dir = File(ctx.getExternalFilesDir(null), "shots").apply { mkdirs() }
        d.takeScreenshot(File(dir, "20-notification.png"))
        d.pressBack()
        nm.cancelAll()
    }

    @Test
    fun opensProductFromNotification() {
        val i = Intent(ctx, MainActivity::class.java).putExtra("open", "product/lub-super")
        ActivityScenario.launch<MainActivity>(i).use {
            rule.waitUntil(40_000) { rule.onAllNodesWithTag("product-name").fetchSemanticsNodes().isNotEmpty() }
        }
    }

    @Test
    fun ignoresUnknownPlace() {
        val i = Intent(ctx, MainActivity::class.java).putExtra("open", "https://evil.example")
        ActivityScenario.launch<MainActivity>(i).use {
            rule.waitUntil(40_000) { rule.onAllNodesWithTag("home").fetchSemanticsNodes().isNotEmpty() }
        }
    }
}
