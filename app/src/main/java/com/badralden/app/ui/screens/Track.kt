package com.badralden.app.ui.screens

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
import com.badralden.app.ui.LocalApp
import com.badralden.app.ui.components.ErrorBox
import com.badralden.app.ui.components.Field
import com.badralden.app.ui.components.Loading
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
            else -> Loading()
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
            if (o.status == "cancelled") {
                Notice("الطلب ده اتلغى. لو فيه حاجة غلط كلّمنا على الفرع.")
            } else {
                val steps = if (o.fulfilment == "pickup") pickupSteps else flowSteps
                val order = steps.map { it.first }
                val current = order.indexOf(o.status).let { if (it < 0 && o.status == "ready") 1 else it }.coerceAtLeast(0)
                steps.forEachIndexed { i, (_, label) ->
                    val done = i <= current
                    Row(verticalAlignment = Alignment.CenterVertically, modifier = Modifier.padding(vertical = 6.dp)) {
                        Box(
                            Modifier.size(26.dp).clip(CircleShape).background(if (done) Badr.Flame else Badr.Shell2),
                            contentAlignment = Alignment.Center,
                        ) {
                            if (done) Icon(Icons.Filled.Check, contentDescription = null, tint = Badr.Paper, modifier = Modifier.size(16.dp))
                            else Text("${i + 1}", color = Badr.InkSoft, fontSize = 13.sp)
                        }
                        Spacer(Modifier.width(12.dp))
                        Text(label, style = if (i == current) MaterialTheme.typography.titleMedium else MaterialTheme.typography.bodyLarge, color = if (done) Badr.Ink else Badr.InkSoft)
                    }
                }
                if (o.status == "shipping" && left >= 0) {
                    Spacer(Modifier.height(12.dp))
                    Text("هيوصلك خلال ${etaText(left)}", style = MaterialTheme.typography.titleMedium, color = Badr.FlameDeep, modifier = Modifier.testTag("eta"))
                    val total = (o.etaSeconds ?: 0).coerceAtLeast(60)
                    Spacer(Modifier.height(6.dp))
                    LinearProgressIndicator(
                        progress = { (1f - left.toFloat() / total).coerceIn(0f, 1f) },
                        color = Badr.Flame, trackColor = Badr.Shell2,
                        modifier = Modifier.fillMaxWidth().height(6.dp).clip(CircleShape),
                    )
                }
            }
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

/** تتبع برقم الطلب + رقم الموبايل. */
@Composable
fun TrackFindScreen(onBack: () -> Unit, openTrack: (String) -> Unit) {
    val app = LocalApp.current
    val scope = rememberCoroutineScope()
    var ref by rememberSaveable { mutableStateOf("") }
    var phone by rememberSaveable { mutableStateOf("") }
    var busy by remember { mutableStateOf(false) }
    var error by remember { mutableStateOf<String?>(null) }
    Column(Modifier.fillMaxSize()) {
        TopBar("تابع طلبك", onBack)
        Column(Modifier.fillMaxSize().imePadding().padding(16.dp)) {
            Text("اكتب رقم الطلب اللي وصلك (زي BD261216-AB12) والموبايل اللي طلبت بيه.", style = MaterialTheme.typography.bodyMedium, color = Badr.InkSoft)
            Spacer(Modifier.height(16.dp))
            Field(ref, { ref = it.uppercase() }, "رقم الطلب", maxLength = 20, tag = "t-ref")
            Field(phone, { phone = it }, "رقم الموبايل", keyboard = KeyboardType.Phone, maxLength = 20, tag = "t-phone")
            if (error != null) { Text(error!!, color = Badr.Ember, style = MaterialTheme.typography.bodyMedium); Spacer(Modifier.height(10.dp)) }
            MainButton("دوّر على الطلب", {
                busy = true; error = null
                scope.launch(Dispatchers.Main) {
                    try { openTrack(app.api.trackFind(ref.trim(), phone.trim()).token) } catch (e: ApiError) { error = e.message } finally { busy = false }
                }
            }, enabled = ref.isNotBlank() && phone.isNotBlank(), busy = busy, tag = "t-go")
        }
    }
}
