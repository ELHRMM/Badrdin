package com.badralden.app.ui.components

import android.Manifest
import android.app.Activity
import android.content.Context
import android.content.ContextWrapper
import android.content.Intent
import android.content.pm.PackageManager
import android.os.Build
import android.provider.Settings
import androidx.activity.compose.rememberLauncherForActivityResult
import androidx.activity.result.contract.ActivityResultContracts
import androidx.compose.animation.AnimatedVisibility
import androidx.compose.animation.expandVertically
import androidx.compose.animation.fadeIn
import androidx.compose.animation.fadeOut
import androidx.compose.animation.shrinkVertically
import androidx.compose.foundation.background
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.rememberUpdatedState
import androidx.compose.runtime.saveable.rememberSaveable
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.platform.testTag
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import androidx.core.app.ActivityCompat
import androidx.core.content.ContextCompat
import com.badralden.app.push.Push
import com.badralden.app.ui.LocalApp
import com.badralden.app.ui.theme.Badr

private fun Context.activity(): Activity? {
    var c: Context? = this
    while (c is ContextWrapper) {
        if (c is Activity) return c
        c = c.baseContext
    }
    return null
}

/** فتح إعدادات إشعارات التطبيق في الموبايل (لو العميل رفض قبل كده). */
fun openNotifSettings(ctx: Context) {
    val i = if (Build.VERSION.SDK_INT >= 26) {
        Intent(Settings.ACTION_APP_NOTIFICATION_SETTINGS).putExtra(Settings.EXTRA_APP_PACKAGE, ctx.packageName)
    } else {
        Intent(Settings.ACTION_APPLICATION_DETAILS_SETTINGS).setData(android.net.Uri.fromParts("package", ctx.packageName, null))
    }
    runCatching { ctx.startActivity(i.addFlags(Intent.FLAG_ACTIVITY_NEW_TASK)) }
}

/**
 * بيرجّع دالة: «فعّل الإشعارات». بتشغّلها في التطبيق وبتطلب إذن أندرويد لو محتاج.
 * النتيجة: true لو الإشعارات هتظهر فعلاً.
 * لو العميل رفض قبل كده بشكل نهائي، بنفتحله الإعدادات.
 */
@Composable
fun rememberEnableNotifications(onResult: (Boolean) -> Unit): () -> Unit {
    val app = LocalApp.current
    val ctx = LocalContext.current
    val result by rememberUpdatedState(onResult)
    val launcher = rememberLauncherForActivityResult(ActivityResultContracts.RequestPermission()) { ok ->
        if (!ok) {
            val act = ctx.activity()
            val canAskAgain = act != null && ActivityCompat.shouldShowRequestPermissionRationale(act, Manifest.permission.POST_NOTIFICATIONS)
            if (!canAskAgain) openNotifSettings(ctx)
        }
        result(ok && Push.permitted(ctx))
    }
    return remember(launcher) {
        {
            app.setPushOn(true)
            when {
                Push.permitted(ctx) -> result(true)
                Build.VERSION.SDK_INT >= 33 &&
                    ContextCompat.checkSelfPermission(ctx, Manifest.permission.POST_NOTIFICATIONS) != PackageManager.PERMISSION_GRANTED ->
                    launcher.launch(Manifest.permission.POST_NOTIFICATIONS)
                else -> { openNotifSettings(ctx); result(false) }
            }
        }
    }
}

/** الإشعارات شغالة فعلاً على الموبايل ده (مفعّلة في التطبيق + مسموحة من أندرويد). */
@Composable
fun notificationsLive(): Boolean {
    val app = LocalApp.current
    val ctx = LocalContext.current
    val on by app.pushOn.collectAsState()
    return on && Push.permitted(ctx)
}

/** كارت بعد الطلب: «تحب نبلغك أول بأول؟» — بيظهر بس لو الإشعارات مش شغالة. */
@Composable
fun NotifOffer(title: String, text: String, modifier: Modifier = Modifier) {
    val app = LocalApp.current
    val available by app.pushAvailable.collectAsState()
    val live = notificationsLive()
    var hidden by rememberSaveable { mutableStateOf(false) }
    var done by remember { mutableStateOf(false) }
    val enable = rememberEnableNotifications { ok -> if (ok) done = true else hidden = true }
    AnimatedVisibility(
        available && !hidden && (!live || done),
        enter = fadeIn() + expandVertically(),
        exit = fadeOut() + shrinkVertically(),
        modifier = modifier,
    ) {
        Column(
            Modifier.fillMaxWidth().clip(RoundedCornerShape(18.dp)).background(Badr.Shell2).padding(16.dp).testTag("notif-offer"),
        ) {
            if (done) {
                Row(verticalAlignment = Alignment.CenterVertically) {
                    Text("🔔", fontSize = 20.sp)
                    Spacer(Modifier.width(10.dp))
                    Text("تمام، هنبلغك أول بأول.", style = MaterialTheme.typography.titleSmall, color = Badr.Ink)
                }
            } else {
                Row(verticalAlignment = Alignment.CenterVertically) {
                    Text("🔔", fontSize = 20.sp)
                    Spacer(Modifier.width(10.dp))
                    Text(title, style = MaterialTheme.typography.titleSmall, color = Badr.Ink)
                }
                Spacer(Modifier.height(4.dp))
                Text(text, style = MaterialTheme.typography.bodyMedium, color = Badr.InkSoft)
                Spacer(Modifier.height(12.dp))
                Row(horizontalArrangement = Arrangement.spacedBy(10.dp)) {
                    MainButton("فعّل الإشعارات", enable, modifier = Modifier.weight(1f), tag = "notif-enable")
                    GhostButton("مش دلوقتي", { hidden = true }, tag = "notif-later")
                }
            }
        }
    }
}
