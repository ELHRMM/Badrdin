package com.badralden.app.ui.screens

import androidx.compose.foundation.layout.fillMaxHeight
import androidx.compose.ui.graphics.graphicsLayer
import androidx.compose.ui.graphics.lerp
import com.badralden.app.ui.components.ListSkeleton
import com.badralden.app.ui.components.PulseRing
import com.badralden.app.ui.components.progressTo
import androidx.compose.foundation.background
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.imePadding
import androidx.compose.foundation.layout.navigationBarsPadding
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.Check
import androidx.compose.material3.Icon
import androidx.compose.material3.LinearProgressIndicator
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableLongStateOf
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.rememberCoroutineScope
import androidx.compose.runtime.saveable.rememberSaveable
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.platform.testTag
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import com.badralden.app.data.ApiError
import com.badralden.app.data.Order
import com.badralden.app.data.PhoneOrder
import com.badralden.app.ui.components.enter
import androidx.compose.runtime.collectAsState
import com.badralden.app.ui.LocalApp
import com.badralden.app.ui.components.ErrorBox
import com.badralden.app.ui.components.Field
import com.badralden.app.ui.components.MainButton
import com.badralden.app.ui.components.Notice
import com.badralden.app.ui.components.Panel
import com.badralden.app.ui.components.SumRow
import com.badralden.app.ui.components.TopBar
import com.badralden.app.ui.theme.Badr
import com.badralden.app.util.arDate
import com.badralden.app.util.etaText
import com.badralden.app.util.money
import kotlinx.coroutines.delay
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.launch

/** متابعة الطلب — بتتحدّث لوحدها كل ١٥ ثانية. */
@Composable
fun TrackScreen(token: String, onBack: () -> Unit, onApiError: (Throwable) -> Boolean) {
    val app = LocalApp.current
    var order by remember { mutableStateOf<Order?>(null) }
    var error by remember { mutableStateOf<Throwable?>(null) }
    var tick by remember { mutableStateOf(0) }

    LaunchedEffect(token, tick) {
        while (true) {
            try {
                order = app.api.track(token).order
                error = null
            } catch (e: Exception) {
                if (e is kotlinx.coroutines.CancellationException) throw e
                if (onApiError(e)) return@LaunchedEffect
                if (order == null) error = e
            }
            val o = order
            if (o != null && (o.status == "done" || o.status == "cancelled")) break
            delay(15_000)
        }
    }

    Column(Modifier.fillMaxSize()) {
        TopBar("متابعة الطلب", onBack)
        val o = order
        when {
            o != null -> OrderTimeline(o)
            error != null -> ErrorBox(error!!, { tick++ })
            else -> ListSkeleton()
        }
    }
}

private val flowSteps = listOf("new" to "استلمنا الطلب", "preparing" to "بنجهّزه", "shipping" to "خرج للتوصيل", "done" to "اتسلّم")
private val pickupSteps = listOf("new" to "استلمنا الطلب", "preparing" to "بنجهّزه", "ready" to "جاهز في الفرع", "done" to "اتسلّم")

@Composable
fun OrderTimeline(o: Order, extra: @Composable () -> Unit = {}) {
    var left by remember(o.etaSeconds, o.status) { mutableLongStateOf(o.etaSeconds ?: -1) }
    LaunchedEffect(o.etaSeconds, o.status) {
        while (o.status == "shipping" && left > 0) { delay(1000); left-- }
    }
    Column(Modifier.fillMaxSize().verticalScroll(rememberScrollState()).navigationBarsPadding().padding(16.dp)) {
        Panel {
            Text("طلب ${o.ref}", style = MaterialTheme.typography.titleLarge, modifier = Modifier.testTag("track-ref"))
            Text("فرع ${o.branchName} — ${arDate(o.createdAt)}", style = MaterialTheme.typography.bodySmall, color = Badr.InkSoft)
            Spacer(Modifier.height(14.dp))
            StatusSteps(o.status, o.fulfilment, o.etaSeconds, left)
        }
        Spacer(Modifier.height(12.dp))
        Panel {
            Text("الأصناف", style = MaterialTheme.typography.titleSmall)
            Spacer(Modifier.height(6.dp))
            o.items.forEach { i ->
                Row(Modifier.fillMaxWidth().padding(vertical = 3.dp)) {
                    Text("${i.name} — ${i.label}${i.grind?.let { " ($it)" } ?: ""}", style = MaterialTheme.typography.bodyMedium, modifier = Modifier.weight(1f))
                    Text(money(i.amount), style = MaterialTheme.typography.bodyMedium)
                }
            }
            Spacer(Modifier.height(8.dp))
            SumRow("المجموع", money(o.subtotal))
            if (o.discount > 0) SumRow("الخصم", "− ${money(o.discount)}", color = Badr.Olive)
            SumRow("التوصيل", if (o.fulfilment == "pickup") "من الفرع" else if (o.delivery == 0) "مجاني" else money(o.delivery))
            SumRow("الإجمالي", money(o.total), strong = true)
            if (!o.address.isNullOrBlank()) {
                Spacer(Modifier.height(6.dp))
                Text("العنوان: ${o.address}", style = MaterialTheme.typography.bodySmall, color = Badr.InkSoft)
            }
        }
        Spacer(Modifier.height(12.dp))
        extra()
        Spacer(Modifier.height(20.dp))
    }
}

/** مراحل الطلب + الوقت الفاضل لو خرج للتوصيل. */
@Composable
fun StatusSteps(status: String, fulfilment: String, etaSeconds: Long?, left: Long) {
    if (status == "cancelled") {
        Notice("الطلب ده اتلغى. لو فيه حاجة غلط كلّمنا على الفرع.")
        return
    }
    val steps = if (fulfilment == "pickup") pickupSteps else flowSteps
    val order = steps.map { it.first }
    val current = order.indexOf(status).let { if (it < 0 && status == "ready") 1 else it }.coerceAtLeast(0)
    steps.forEachIndexed { i, (_, label) ->
        Step(i, label, done = i <= current, now = i == current && status != "done", last = i == steps.lastIndex, fill = i < current)
    }
    if (status == "shipping" && left >= 0) {
        Spacer(Modifier.height(12.dp))
        Text("هيوصلك خلال ${etaText(left)}", style = MaterialTheme.typography.titleMedium, color = Badr.FlameDeep, modifier = Modifier.testTag("eta"))
        val total = (etaSeconds ?: 0).coerceAtLeast(60)
        Spacer(Modifier.height(6.dp))
        LinearProgressIndicator(
            progress = { (1f - left.toFloat() / total).coerceIn(0f, 1f) },
            color = Badr.Flame, trackColor = Badr.Shell2,
            modifier = Modifier.fillMaxWidth().height(6.dp).clip(CircleShape),
        )
    }
}

/**
 * مرحلة في خط التتبع: الدواير بتنوّر واحدة ورا التانية، والخط بينهم بيتملي،
 * والمرحلة الحالية حواليها نبضة.
 */
@Composable
private fun Step(i: Int, label: String, done: Boolean, now: Boolean, last: Boolean, fill: Boolean) {
    val lit = progressTo(if (done) 1f else 0f, delayMs = i * 260, durationMs = 360)
    val line = progressTo(if (fill) 1f else 0f, delayMs = i * 260 + 200, durationMs = 380)
    Row {
        Column(horizontalAlignment = Alignment.CenterHorizontally) {
            Box(Modifier.size(28.dp), contentAlignment = Alignment.Center) {
                if (now && lit > 0.99f) PulseRing(Badr.Flame, Modifier.size(28.dp))
                Box(
                    Modifier.size(28.dp).graphicsLayer { val k = 0.85f + 0.15f * lit; scaleX = k; scaleY = k }
                        .clip(CircleShape).background(lerp(Badr.Shell2, Badr.Flame, lit)),
                    contentAlignment = Alignment.Center,
                ) {
                    if (done) Icon(Icons.Filled.Check, contentDescription = null, tint = Badr.Paper, modifier = Modifier.size(16.dp).graphicsLayer { alpha = lit; scaleX = lit; scaleY = lit })
                    else Text("${i + 1}", color = Badr.InkSoft, fontSize = 13.sp)
                }
            }
            if (!last) {
                Box(Modifier.padding(vertical = 3.dp).width(3.dp).height(22.dp).clip(CircleShape).background(Badr.Shell2)) {
                    Box(Modifier.fillMaxWidth().fillMaxHeight(line).background(Badr.Flame))
                }
            }
        }
        Spacer(Modifier.width(12.dp))
        Text(
            label,
            style = if (now) MaterialTheme.typography.titleMedium else MaterialTheme.typography.bodyLarge,
            color = if (done) Badr.Ink else Badr.InkSoft,
            modifier = Modifier.padding(top = 3.dp),
        )
    }
}

/**
 * تتبع برقم الموبايل بس: بيظهر حالة الطلبات الشغالة على الرقم ده وبتتحدّث لوحدها.
 * السيرفر مابيرجّعش عنوان ولا أسماء ولا أصناف هنا — الحالة بس.
 */
@Composable
fun TrackFindScreen(onBack: () -> Unit, openTrack: (String) -> Unit) {
    val app = LocalApp.current
    val scope = rememberCoroutineScope()
    val me by app.me.collectAsState()
    var phone by rememberSaveable { mutableStateOf(me?.phone.orEmpty()) }
    var busy by remember { mutableStateOf(false) }
    var error by remember { mutableStateOf<String?>(null) }
    var shown by rememberSaveable { mutableStateOf("") }
    var orders by remember { mutableStateOf<List<PhoneOrder>?>(null) }

    suspend fun fetch(p: String): Boolean = try {
        orders = app.api.trackPhone(p).orders
        error = null
        true
    } catch (e: ApiError) {
        error = e.message; orders = null; false
    }

    // النتيجة بتتحدّث كل ١٥ ثانية طول ما الشاشة مفتوحة
    LaunchedEffect(shown) {
        if (shown.isBlank()) return@LaunchedEffect
        while (true) {
            delay(15_000)
            val live = orders?.any { it.status != "done" && it.status != "cancelled" } == true
            if (!live) break
            try { orders = app.api.trackPhone(shown).orders } catch (_: ApiError) { }
        }
    }

    Column(Modifier.fillMaxSize()) {
        TopBar("تابع طلبك", onBack)
        Column(Modifier.fillMaxSize().imePadding().verticalScroll(rememberScrollState()).padding(16.dp)) {
            Text("اكتب رقم الموبايل اللي طلبت بيه وهتشوف حالة طلبك على طول.", style = MaterialTheme.typography.bodyMedium, color = Badr.InkSoft)
            Spacer(Modifier.height(16.dp))
            Field(phone, { phone = it; error = null }, "رقم الموبايل", keyboard = KeyboardType.Phone, maxLength = 20, tag = "t-phone")
            if (error != null) { Text(error!!, color = Badr.Ember, style = MaterialTheme.typography.bodyMedium, modifier = Modifier.testTag("t-error")); Spacer(Modifier.height(10.dp)) }
            MainButton("دوّر على طلبي", {
                busy = true; error = null
                scope.launch(Dispatchers.Main) {
                    val p = phone.trim()
                    if (fetch(p)) shown = p
                    busy = false
                }
            }, enabled = phone.isNotBlank(), busy = busy, tag = "t-go")
            orders?.let { list ->
                Spacer(Modifier.height(18.dp))
                list.forEachIndexed { i, o ->
                    Box(Modifier.enter(i)) { PhoneOrderCard(o) }
                    Spacer(Modifier.height(12.dp))
                }
                Text("علشان خصوصيتك، العنوان وتفاصيل الطلب بتظهر بس في «طلباتي» لما تدخل حسابك، أو من الجهاز اللي طلبت منه.",
                    style = MaterialTheme.typography.bodySmall, color = Badr.InkSoft)
            }
        }
    }
}

@Composable
private fun PhoneOrderCard(o: PhoneOrder) {
    var left by remember(o.etaSeconds, o.status) { mutableLongStateOf(o.etaSeconds ?: -1) }
    LaunchedEffect(o.etaSeconds, o.status) {
        while (o.status == "shipping" && left > 0) { delay(1000); left-- }
    }
    Panel(Modifier.testTag("t-order")) {
        Text("طلب ${o.ref}", style = MaterialTheme.typography.titleLarge, modifier = Modifier.testTag("track-ref"))
        Text("فرع ${o.branchName} — ${arDate(o.createdAt)}", style = MaterialTheme.typography.bodySmall, color = Badr.InkSoft)
        Spacer(Modifier.height(14.dp))
        StatusSteps(o.status, o.fulfilment, o.etaSeconds, left)
    }
}
