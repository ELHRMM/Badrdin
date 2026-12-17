package com.badralden.app.ui.screens

import android.content.ClipData
import android.content.ClipboardManager
import android.content.Context
import android.content.Intent
import androidx.compose.animation.AnimatedVisibility
import androidx.compose.foundation.background
import androidx.compose.foundation.border
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.ExperimentalLayoutApi
import androidx.compose.foundation.layout.FlowRow
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.imePadding
import androidx.compose.foundation.layout.navigationBarsPadding
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.verticalScroll
import androidx.compose.material3.AlertDialog
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableIntStateOf
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.rememberCoroutineScope
import androidx.compose.runtime.saveable.rememberSaveable
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.platform.LocalView
import androidx.compose.ui.platform.testTag
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.style.TextAlign
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import com.badralden.app.data.ApiError
import com.badralden.app.data.Product
import com.badralden.app.data.Sub
import com.badralden.app.ui.LocalApp
import com.badralden.app.ui.components.Empty
import com.badralden.app.ui.components.ErrorBox
import com.badralden.app.ui.components.Field
import com.badralden.app.ui.components.GhostButton
import com.badralden.app.ui.components.ListSkeleton
import com.badralden.app.ui.components.LoadSwitch
import com.badralden.app.ui.components.MainButton
import com.badralden.app.ui.components.Panel
import com.badralden.app.ui.components.ProductSkeleton
import com.badralden.app.ui.components.RollingText
import com.badralden.app.ui.components.SumRow
import com.badralden.app.ui.components.TopBar
import com.badralden.app.ui.components.confirmTick
import com.badralden.app.ui.components.enter
import com.badralden.app.ui.theme.Badr
import com.badralden.app.util.money
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.launch

/* ================= اشترك ويوصلك لوحده ================= */

@OptIn(ExperimentalLayoutApi::class)
@Composable
fun SubscribeScreen(
    slug: String,
    onBack: () -> Unit,
    openAuth: () -> Unit,
    onDone: () -> Unit,
    say: (String) -> Unit,
    onApiError: (Throwable) -> Boolean,
) {
    val app = LocalApp.current
    val branch by app.branch.collectAsState()
    val loggedIn by app.loggedIn.collectAsState()
    val load = rememberLoader(slug, branch, onApiError = onApiError) { app.api.product(branch, slug).product }

    Column(Modifier.fillMaxSize()) {
        TopBar("اشترك ويوصلك لوحده", onBack)
        if (!loggedIn) {
            Empty("🔁", "ادخل حسابك الأول", "الاشتراك بيتربط بحسابك علشان نعرف نوصلك كل مرة ونفكّرك قبلها.") {
                MainButton("دخول أو حساب جديد", openAuth, Modifier.width(240.dp), tag = "sub-login")
            }
            return
        }
        LoadSwitch(load.state, Modifier.fillMaxSize(), loading = { ProductSkeleton() }, error = { ErrorBox(it, load.reload) }) { p ->
            SubscribeForm(p, onDone, say, onApiError)
        }
    }
}

@OptIn(ExperimentalLayoutApi::class)
@Composable
private fun SubscribeForm(p: Product, onDone: () -> Unit, say: (String) -> Unit, onApiError: (Throwable) -> Boolean) {
    val app = LocalApp.current
    val view = LocalView.current
    val scope = rememberCoroutineScope()
    val config by app.config.collectAsState()
    val me by app.me.collectAsState()
    val branch by app.branch.collectAsState()
    val growth = config?.growth
    val intervals = growth?.subIntervals.orEmpty()
    val discount = growth?.subDiscount ?: 0
    val grinds = config?.grindOptions.orEmpty()

    var grams by rememberSaveable { mutableIntStateOf(p.weights.firstOrNull { it.qty == 1000 }?.qty ?: p.defaultQty) }
    var grind by rememberSaveable { mutableStateOf(grinds.firstOrNull()?.code) }
    var every by rememberSaveable { mutableIntStateOf(intervals.firstOrNull { it.days == 21 }?.days ?: intervals.firstOrNull()?.days ?: 21) }
    var start by rememberSaveable { mutableIntStateOf(1) }
    var pickup by rememberSaveable { mutableStateOf(false) }
    var address by rememberSaveable { mutableStateOf("") }
    var busy by remember { mutableStateOf(false) }
    var addressErr by remember { mutableStateOf<String?>(null) }
    LaunchedEffect(me) { if (address.isBlank()) address = me?.address.orEmpty() }

    val chosen = p.weights.firstOrNull { it.qty == grams }
    val price = chosen?.price ?: 0
    val after = price - price * discount / 100

    Column(
        Modifier.fillMaxSize().verticalScroll(rememberScrollState()).imePadding().navigationBarsPadding().padding(16.dp),
    ) {
        Text(p.name, style = MaterialTheme.typography.headlineSmall, modifier = Modifier.enter(0))
        Text(
            "اختار مرة واحدة والطلب بيتعمل لوحده. هيوصلك إشعار قبل كل طلب بيوم، وتقدر توقف أو تأجّل في أي وقت.",
            style = MaterialTheme.typography.bodyMedium, color = Badr.InkSoft, modifier = Modifier.enter(1),
        )
        if (discount > 0) {
            Spacer(Modifier.height(10.dp))
            Text(
                "وفّر $discount٪ على كل طلب اشتراك",
                style = MaterialTheme.typography.titleSmall, color = Badr.Olive,
                modifier = Modifier.clip(RoundedCornerShape(10.dp)).background(Badr.Olive.copy(alpha = 0.1f)).padding(horizontal = 10.dp, vertical = 6.dp),
            )
        }
        Spacer(Modifier.height(18.dp))

        Label("الوزن")
        FlowRow(horizontalArrangement = Arrangement.spacedBy(8.dp), verticalArrangement = Arrangement.spacedBy(8.dp)) {
            p.weights.forEach { w -> Pill(w.label, grams == w.qty, { grams = w.qty }, sub = money(w.price), tag = "sw-${w.qty}") }
        }
        if (p.grind && grinds.isNotEmpty()) {
            Spacer(Modifier.height(16.dp))
            Label("الطحن")
            FlowRow(horizontalArrangement = Arrangement.spacedBy(8.dp), verticalArrangement = Arrangement.spacedBy(8.dp)) {
                grinds.forEach { g -> Pill(g.label, grind == g.code, { grind = g.code }, tag = "sg-${g.code}") }
            }
        }
        Spacer(Modifier.height(16.dp))
        Label("يوصلك")
        FlowRow(horizontalArrangement = Arrangement.spacedBy(8.dp), verticalArrangement = Arrangement.spacedBy(8.dp)) {
            intervals.forEach { i -> Pill(i.label, every == i.days, { every = i.days }, tag = "se-${i.days}") }
        }
        Spacer(Modifier.height(16.dp))
        Label("أول طلب")
        FlowRow(horizontalArrangement = Arrangement.spacedBy(8.dp), verticalArrangement = Arrangement.spacedBy(8.dp)) {
            listOf(1 to "بكرة", 3 to "بعد ٣ أيام", 7 to "بعد أسبوع", 14 to "بعد أسبوعين").forEach { (d, l) ->
                Pill(l, start == d, { start = d }, tag = "ss-$d")
            }
        }
        Spacer(Modifier.height(16.dp))
        Label("الاستلام")
        FlowRow(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
            Pill("توصيل", !pickup, { pickup = false }, tag = "sf-delivery")
            Pill("من فرع ${app.branchInfo()?.name.orEmpty()}", pickup, { pickup = true }, tag = "sf-pickup")
        }
        AnimatedVisibility(!pickup) {
            Column {
                Spacer(Modifier.height(12.dp))
                Field(address, { address = it; addressErr = null }, "عنوان التوصيل", error = addressErr, lines = 2, maxLength = 300, tag = "s-address", hint = "المنطقة والشارع ورقم العمارة والدور.")
            }
        }

        Spacer(Modifier.height(16.dp))
        Panel {
            SumRow("كل طلب", money(price))
            if (discount > 0) SumRow("خصم الاشتراك", "− ${money(price - after)}", color = Badr.Olive)
            Row(Modifier.fillMaxWidth(), verticalAlignment = Alignment.CenterVertically) {
                Text("هتدفع كل مرة", style = MaterialTheme.typography.titleSmall, modifier = Modifier.weight(1f))
                RollingText(money(after), MaterialTheme.typography.titleMedium, Badr.FlameDeep)
            }
            Text("+ التوصيل حسب مكانك. الدفع كاش وانت بتستلم.", style = MaterialTheme.typography.bodySmall, color = Badr.InkSoft)
        }
        Spacer(Modifier.height(16.dp))
        MainButton(
            "اشترك",
            {
                if (!pickup && address.trim().length < 10) {
                    addressErr = "اكتب العنوان بالتفصيل."
                    return@MainButton
                }
                busy = true
                scope.launch(Dispatchers.Main) {
                    try {
                        val r = app.api.subCreate(p.id, grams, if (p.grind) grind else null, every, if (pickup) "pickup" else "delivery", branch, start, address.trim())
                        view.confirmTick()
                        say(r.message ?: "اشتراكك اتعمل.")
                        app.refreshMe()
                        onDone()
                    } catch (e: ApiError) {
                        if (!onApiError(e)) say(e.message)
                    } finally {
                        busy = false
                    }
                }
            },
            enabled = chosen?.available == true,
            busy = busy,
            tag = "sub-create",
        )
        Spacer(Modifier.height(24.dp))
    }
}

@Composable
private fun Label(text: String) {
    Text(text, style = MaterialTheme.typography.titleSmall, modifier = Modifier.padding(bottom = 8.dp))
}

/* ================= اشتراكاتي ================= */

@OptIn(ExperimentalLayoutApi::class)
@Composable
fun SubsScreen(onBack: () -> Unit, openShop: () -> Unit, say: (String) -> Unit, onApiError: (Throwable) -> Boolean) {
    val app = LocalApp.current
    val scope = rememberCoroutineScope()
    var subs by remember { mutableStateOf<List<Sub>?>(null) }
    var err by remember { mutableStateOf<Throwable?>(null) }
    var tick by remember { mutableIntStateOf(0) }
    var busyId by remember { mutableStateOf<Int?>(null) }
    var askCancel by remember { mutableStateOf<Sub?>(null) }
    val config by app.config.collectAsState()
    val intervals = config?.growth?.subIntervals.orEmpty()

    LaunchedEffect(tick) {
        try {
            subs = app.api.subs().subs
            err = null
        } catch (e: Exception) {
            if (e is kotlinx.coroutines.CancellationException) throw e
            if (!onApiError(e)) err = e
        }
    }

    fun act(s: Sub, action: String, days: Int = 0) {
        busyId = s.id
        scope.launch(Dispatchers.Main) {
            try {
                val r = app.api.subUpdate(s.id, action, days)
                subs = r.subs
                r.message?.let(say)
            } catch (e: ApiError) {
                if (!onApiError(e)) say(e.message)
            } finally {
                busyId = null
            }
        }
    }

    Column(Modifier.fillMaxSize()) {
        TopBar("اشتراكاتي", onBack)
        val list = subs
        when {
            err != null && list == null -> ErrorBox(err!!, { tick++ })
            list == null -> ListSkeleton(2)
            list.isEmpty() -> Empty("🔁", "مفيش اشتراكات", "افتح أي بن واختار «اشترك ويوصلك لوحده»، والطلب هيتعمل كل فترة من غير ما تفتكر.") {
                MainButton("اختار البن", openShop, Modifier.width(220.dp))
            }
            else -> Column(
                Modifier.fillMaxSize().verticalScroll(rememberScrollState()).navigationBarsPadding().padding(16.dp).testTag("subs"),
                verticalArrangement = Arrangement.spacedBy(12.dp),
            ) {
                list.forEachIndexed { i, s ->
                    val active = s.status == "active"
                    Column(
                        Modifier.enter(i).fillMaxWidth().clip(RoundedCornerShape(18.dp)).background(Badr.Paper)
                            .border(1.dp, Badr.Line, RoundedCornerShape(18.dp)).padding(16.dp).testTag("sub-${s.id}"),
                    ) {
                        Text(s.label, style = MaterialTheme.typography.titleMedium, color = if (active) Badr.Ink else Badr.InkSoft)
                        Spacer(Modifier.height(4.dp))
                        Text(
                            "${s.everyLabel} — ${if (s.fulfilment == "pickup") "استلام من فرع ${s.branchName}" else "توصيل"}",
                            style = MaterialTheme.typography.bodySmall, color = Badr.InkSoft,
                        )
                        Spacer(Modifier.height(6.dp))
                        Text(
                            if (active) "الطلب الجاي: ${s.nextText}" else "⏸ متوقف",
                            style = MaterialTheme.typography.labelLarge, color = if (active) Badr.Olive else Badr.Ember,
                        )
                        Spacer(Modifier.height(12.dp))
                        FlowRow(horizontalArrangement = Arrangement.spacedBy(8.dp), verticalArrangement = Arrangement.spacedBy(8.dp)) {
                            intervals.forEach { iv ->
                                Pill(iv.label, s.everyDays == iv.days, { if (s.everyDays != iv.days) act(s, "every", iv.days) }, enabled = busyId == null, tag = "sub-${s.id}-e${iv.days}")
                            }
                        }
                        Spacer(Modifier.height(12.dp))
                        Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                            if (active) {
                                GhostButton("أجّل الجاي", { act(s, "skip") }, enabled = busyId == null, tag = "sub-${s.id}-skip")
                                GhostButton("وقّف", { act(s, "pause") }, enabled = busyId == null, tag = "sub-${s.id}-pause")
                            } else {
                                GhostButton("رجّعه", { act(s, "resume") }, enabled = busyId == null, tag = "sub-${s.id}-resume")
                            }
                            TextButton({ askCancel = s }, enabled = busyId == null) { Text("الغي", color = Badr.Ember) }
                        }
                    }
                }
                Text(
                    "الطلب بيتعمل الساعة ٩ الصبح يوم معاده. الدفع كاش وانت بتستلم.",
                    style = MaterialTheme.typography.bodySmall, color = Badr.InkSoft, textAlign = TextAlign.Center,
                    modifier = Modifier.fillMaxWidth().padding(top = 4.dp, bottom = 16.dp),
                )
            }
        }
    }

    askCancel?.let { s ->
        AlertDialog(
            onDismissRequest = { askCancel = null },
            title = { Text("تلغي الاشتراك؟") },
            text = { Text("«${s.label}» مش هيتعمل تاني. تقدر توقفه بدل ما تلغيه.") },
            confirmButton = { TextButton({ askCancel = null; act(s, "cancel") }) { Text("الغي", color = Badr.Ember) } },
            dismissButton = { TextButton({ askCancel = null }) { Text("رجوع") } },
        )
    }
}

/* ================= ادعي صاحبك ================= */

@Composable
fun ReferCard(code: String, reward: String, loyaltyOn: Boolean) {
    val ctx = LocalContext.current
    val view = LocalView.current
    val text = "جرّب بن محمصة بدر الدين 🧡 استخدم كودي $code وخد $reward على أول طلب: https://badralden.com/?ref=$code"
    Column(
        Modifier.fillMaxWidth().clip(RoundedCornerShape(20.dp)).background(Badr.Shell2).padding(16.dp).testTag("refer"),
    ) {
        Text("🤝 ادعي صاحبك", style = MaterialTheme.typography.titleMedium)
        Spacer(Modifier.height(4.dp))
        Text(
            "صاحبك ياخد $reward على أول طلب" + if (loyaltyOn) "، وانت تاخد ختم زيادة في كارت الولاء لما يستلم طلبه." else ".",
            style = MaterialTheme.typography.bodyMedium, color = Badr.InkSoft,
        )
        Spacer(Modifier.height(12.dp))
        Text(
            code,
            fontSize = 22.sp, fontWeight = FontWeight.Bold, color = Badr.Ink, letterSpacing = 3.sp,
            modifier = Modifier.clip(RoundedCornerShape(12.dp)).background(Badr.Paper)
                .border(1.dp, Badr.Brass, RoundedCornerShape(12.dp)).padding(horizontal = 16.dp, vertical = 8.dp).testTag("ref-code"),
        )
        Spacer(Modifier.height(12.dp))
        Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
            MainButton("ابعت لصاحبك", { share(ctx, text) }, modifier = Modifier.weight(1f), tag = "ref-share")
            GhostButton("انسخ", {
                copy(ctx, text)
                view.confirmTick()
            }, tag = "ref-copy")
        }
    }
}

private fun share(ctx: Context, text: String) {
    val send = Intent(Intent.ACTION_SEND).setType("text/plain").putExtra(Intent.EXTRA_TEXT, text)
    runCatching { ctx.startActivity(Intent.createChooser(send, "ابعت الكود").addFlags(Intent.FLAG_ACTIVITY_NEW_TASK)) }
}

private fun copy(ctx: Context, text: String) {
    val cm = ctx.getSystemService(ClipboardManager::class.java) ?: return
    cm.setPrimaryClip(ClipData.newPlainText("كود بدر الدين", text))
}
