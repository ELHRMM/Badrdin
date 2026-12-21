package com.badralden.app.ui.screens

import androidx.compose.animation.animateContentSize
import androidx.compose.material3.Switch
import androidx.compose.material3.SwitchDefaults
import com.badralden.app.data.GiftInput
import com.badralden.app.ui.components.Motion
import com.badralden.app.ui.components.NotifOffer
import androidx.compose.animation.animateColorAsState
import androidx.compose.animation.core.tween
import com.badralden.app.ui.components.ListSkeleton
import com.badralden.app.ui.components.LoadSwitch
import com.badralden.app.ui.components.SuccessCheck
import com.badralden.app.ui.components.enter
import android.Manifest
import androidx.activity.compose.rememberLauncherForActivityResult
import androidx.activity.result.contract.ActivityResultContracts
import androidx.compose.foundation.background
import androidx.compose.foundation.border
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.Arrangement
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
import androidx.compose.foundation.layout.statusBarsPadding
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.verticalScroll
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Text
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
import androidx.compose.ui.platform.testTag
import androidx.compose.ui.text.input.ImeAction
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.text.style.TextAlign
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import com.badralden.app.data.ApiError
import com.badralden.app.data.QuoteData
import com.badralden.app.data.Store
import com.badralden.app.ui.LocalApp
import com.badralden.app.ui.components.ErrorBox
import com.badralden.app.ui.components.Field
import com.badralden.app.ui.components.GhostButton
import com.badralden.app.ui.components.Loading
import com.badralden.app.ui.components.MainButton
import com.badralden.app.ui.components.Notice
import com.badralden.app.ui.components.Panel
import com.badralden.app.ui.components.SumRow
import com.badralden.app.ui.components.TopBar
import com.badralden.app.ui.theme.Badr
import com.badralden.app.util.currentLocation
import com.badralden.app.util.hasLocationPermission
import com.badralden.app.util.money
import com.badralden.app.util.normalizePhone
import kotlinx.coroutines.delay
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.launch

@Composable
fun CheckoutScreen(
    onBack: () -> Unit,
    pickedPlace: String,
    openMap: (String, String) -> Unit,
    openOtp: (String) -> Unit,
    onPlaced: (String) -> Unit,
    openLogin: () -> Unit,
    say: (String) -> Unit,
    onApiError: (Throwable) -> Boolean,
) {
    val app = LocalApp.current
    val ctx = LocalContext.current
    val scope = rememberCoroutineScope()
    val cart by app.cart.collectAsState()
    val branch by app.branch.collectAsState()
    val coupon by app.coupon.collectAsState()
    val config by app.config.collectAsState()
    val me by app.me.collectAsState()
    val codeOn = config?.orderCode != false
    val loggedIn by app.loggedIn.collectAsState()

    var name by rememberSaveable { mutableStateOf("") }
    var phone by rememberSaveable { mutableStateOf("") }
    var email by rememberSaveable { mutableStateOf("") }
    var address by rememberSaveable { mutableStateOf("") }
    var note by rememberSaveable { mutableStateOf("") }
    var pickup by rememberSaveable { mutableStateOf(false) }
    var lat by rememberSaveable { mutableStateOf<Double?>(null) }
    var lng by rememberSaveable { mutableStateOf<Double?>(null) }
    var prefilled by rememberSaveable { mutableStateOf(false) }
    var locating by remember { mutableStateOf(false) }
    var placeMsg by remember { mutableStateOf<String?>(null) }
    var errors by remember { mutableStateOf<Map<String, String>>(emptyMap()) }
    var busy by remember { mutableStateOf(false) }
    var quote by remember { mutableStateOf<QuoteData?>(null) }
    var quoteErr by remember { mutableStateOf<Throwable?>(null) }
    var tick by remember { mutableIntStateOf(0) }
    var gift by rememberSaveable { mutableStateOf(false) }
    var giftName by rememberSaveable { mutableStateOf("") }
    var giftPhone by rememberSaveable { mutableStateOf("") }
    var giftMsg by rememberSaveable { mutableStateOf("") }
    val giftOn = config?.growth?.giftOn == true

    // البيانات بتتملى لوحدها: من الحساب لو داخل، وإلا من آخر طلب على الجهاز ده
    LaunchedEffect(me) {
        if (prefilled) return@LaunchedEffect
        val c = app.store.contact()
        val m = me
        name = m?.name?.takeIf { it.isNotBlank() } ?: c.name
        phone = m?.phone ?: c.phone
        email = m?.email ?: c.email
        address = m?.address ?: c.address
        if (m?.lat != null && m.lng != null) { lat = m.lat; lng = m.lng; placeMsg = "هنستخدم مكانك المحفوظ في حسابك." }
        prefilled = true
    }

    // المكان اللي اتختار من الخريطة
    LaunchedEffect(pickedPlace) {
        val parts = pickedPlace.split(",")
        if (parts.size == 2) {
            lat = parts[0].toDoubleOrNull(); lng = parts[1].toDoubleOrNull()
            if (lat != null) placeMsg = "تمام، خدنا لوكيشنك. هنوصلك تحت بيتك من غير ما نتصل ونزعجك."
        }
    }

    val fulfilment = if (pickup) "pickup" else "delivery"
    LaunchedEffect(cart, branch, coupon, fulfilment, lat, lng, tick, gift) {
        if (cart.isEmpty()) return@LaunchedEffect
        delay(150)
        try {
            quote = app.api.quote(branch, cart, coupon, fulfilment, lat, lng, gift = gift && giftOn && !pickup)
            quoteErr = null
        } catch (e: Exception) {
            if (e is kotlinx.coroutines.CancellationException) throw e
            if (!onApiError(e)) quoteErr = e
        }
    }

    suspend fun locateNow() {
        locating = true
        val loc = currentLocation(ctx)
        locating = false
        if (loc != null) {
            lat = loc.latitude
            lng = loc.longitude
            placeMsg = "تمام، خدنا لوكيشنك. هنوصلك تحت بيتك من غير ما نتصل ونزعجك."
        } else {
            placeMsg = "مقدرناش نوصل لمكانك. شغّل الـGPS، أو اختار مكانك على الخريطة."
        }
    }

    val permission = rememberLauncherForActivityResult(ActivityResultContracts.RequestMultiplePermissions()) { granted ->
        if (granted.values.any { it }) {
            scope.launch(Dispatchers.Main) { locateNow() }
        } else {
            placeMsg = "من غير إذن المكان، اختار مكانك على الخريطة أو اكتب العنوان بالتفصيل."
        }
    }

    fun locate() {
        if (hasLocationPermission(ctx)) {
            scope.launch(Dispatchers.Main) { locateNow() }
        } else {
            permission.launch(arrayOf(Manifest.permission.ACCESS_FINE_LOCATION, Manifest.permission.ACCESS_COARSE_LOCATION))
        }
    }

    fun submit() {
        val e = mutableMapOf<String, String>()
        if (name.trim().length < 3) e["name"] = "اكتب اسمك كامل."
        if (normalizePhone(phone) == null) e["phone"] = "رقم موبايل مصري صحيح، مثال 01012345678."
        if (!pickup && address.trim().length < 10) e["address"] = "اكتب العنوان بالتفصيل: المنطقة والشارع ورقم العمارة."
        if (config?.emailRequired == true && !android.util.Patterns.EMAIL_ADDRESS.matcher(email.trim()).matches()) e["email"] = "اكتب إيميل صحيح علشان نبعتلك كود التأكيد."
        val sendGift = gift && giftOn
        if (sendGift) {
            if (pickup) e["fulfilment"] = "الهدية بتتوصّل للعنوان، اختار «توصيل»."
            if (giftName.trim().length < 2) e["gift_name"] = "اكتب اسم اللي هتوصله الهدية."
            if (normalizePhone(giftPhone) == null) e["gift_phone"] = "رقم موبايل المستلم، علشان المندوب يكلّمه."
        }
        errors = e
        if (e.isNotEmpty()) { say("راجع البيانات اللي باللون الأحمر."); return }
        busy = true
        scope.launch(Dispatchers.Main) {
            try {
                val r = app.api.checkoutStart(
                    branch, cart, coupon, name.trim(), phone.trim(), email.trim(), fulfilment, address.trim(), note.trim(),
                    if (pickup) null else lat, if (pickup) null else lng,
                    gift = if (sendGift) GiftInput(giftName.trim(), giftPhone.trim(), giftMsg.trim()) else null,
                )
                app.store.setContact(Store.Contact(name.trim(), phone.trim(), email.trim(), address.trim()))
                if (!r.verify) {
                    // التأكيد بالكود مقفول: الطلب يتسجّل على طول
                    val order = app.api.checkoutVerify(r.checkoutId, "", app.pushTokenForUse()).order
                    app.clearCart()
                    app.refreshMe()
                    onPlaced(order.token)
                    return@launch
                }
                Session.sentTo = r.sentTo; Session.channel = r.channel; Session.resendAfter = r.resendAfter
                openOtp(r.checkoutId)
            } catch (ex: ApiError) {
                if (onApiError(ex)) return@launch
                errors = ex.fields
                if (ex.issues.isNotEmpty()) app.applyIssues(ex.issues)
                say(ex.message)
            } finally {
                busy = false
            }
        }
    }

    Column(Modifier.fillMaxSize()) {
        TopBar("إتمام الطلب", onBack)
        Column(Modifier.fillMaxSize().verticalScroll(rememberScrollState()).imePadding().navigationBarsPadding().padding(horizontal = 16.dp)) {
            if (!loggedIn) {
                Row(
                    Modifier.fillMaxWidth().clip(RoundedCornerShape(14.dp)).background(Badr.Shell2).clickable(onClick = openLogin).padding(14.dp),
                    verticalAlignment = Alignment.CenterVertically,
                ) {
                    Text("عندك حساب؟ ادخل وبياناتك هتتملى لوحدها وتاخد أختام الولاء.", style = MaterialTheme.typography.bodyMedium, modifier = Modifier.weight(1f))
                    Text("دخول", style = MaterialTheme.typography.labelLarge, color = Badr.FlameDeep)
                }
                Spacer(Modifier.height(14.dp))
            }

            Row(Modifier.fillMaxWidth().clip(RoundedCornerShape(14.dp)).background(Badr.Shell2).padding(4.dp)) {
                listOf(false to "توصيل لحد البيت", true to "هستلم من الفرع").forEach { (isPickup, label) ->
                    val on = pickup == isPickup
                    val fg by animateColorAsState(if (on) Badr.Paper else Badr.Ink, tween(240), label = "modeFg")
                    val bg by animateColorAsState(if (on) Badr.Ink else Badr.Shell2, tween(240), label = "modeBg")
                    Text(
                        label, textAlign = TextAlign.Center, style = MaterialTheme.typography.labelLarge,
                        color = fg,
                        modifier = Modifier.weight(1f).clip(RoundedCornerShape(11.dp)).background(bg)
                            .clickable { pickup = isPickup }.padding(vertical = 11.dp).testTag(if (isPickup) "mode-pickup" else "mode-delivery"),
                    )
                }
            }
            Spacer(Modifier.height(16.dp))

            Field(name, { name = it }, "اسمك", error = errors["name"], maxLength = 60, tag = "f-name")
            Field(phone, { phone = it }, "رقم الموبايل", error = errors["phone"], keyboard = KeyboardType.Phone, maxLength = 20, tag = "f-phone", hint = if (codeOn) "هيوصلك عليه كود تأكيد الطلب." else "علشان الفرع يكلّمك لو احتاج.")
            Field(email, { email = it }, if (config?.emailRequired == true) "الإيميل (هيوصلك عليه الكود)" else "الإيميل — اختياري", error = errors["email"], keyboard = KeyboardType.Email, maxLength = 80, tag = "f-email")

            if (pickup) {
                val b = app.branchInfo()
                Panel {
                    Text("هتستلم من فرع ${b?.name.orEmpty()}", style = MaterialTheme.typography.titleMedium)
                    Spacer(Modifier.height(4.dp))
                    Text(b?.area.orEmpty(), style = MaterialTheme.typography.bodyMedium, color = Badr.InkSoft)
                }
                Spacer(Modifier.height(12.dp))
            } else {
                Field(address, { address = it }, "العنوان بالتفصيل", error = errors["address"], lines = 3, maxLength = 300, tag = "f-address", hint = "المنطقة والشارع ورقم العمارة والدور.")
                Panel {
                    Text("مكانك على الخريطة", style = MaterialTheme.typography.titleSmall)
                    Spacer(Modifier.height(4.dp))
                    Text(placeMsg ?: "بيخلّي سعر التوصيل ووقته مظبوطين، والمندوب يوصلك على طول.", style = MaterialTheme.typography.bodySmall,
                        color = if (lat != null) Badr.Olive else Badr.InkSoft, modifier = Modifier.testTag("place-msg"))
                    Spacer(Modifier.height(10.dp))
                    Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                        GhostButton(if (locating) "بندوّر…" else "📍 خد مكاني الحالي", { locate() }, enabled = !locating, tag = "locate")
                        if (config?.tiles == true) {
                            GhostButton("🗺 على الخريطة", {
                                val b = app.branchInfo()
                                openMap((lat ?: b?.lat ?: 30.0305).toString(), (lng ?: b?.lng ?: 31.488).toString())
                            }, tag = "open-map")
                        }
                    }
                }
                Spacer(Modifier.height(12.dp))
            }

            if (giftOn) {
                GiftBox(
                    on = gift, onToggle = { gift = it; if (it) pickup = false },
                    name = giftName, onName = { giftName = it },
                    phone = giftPhone, onPhone = { giftPhone = it },
                    message = giftMsg, onMessage = { giftMsg = it },
                    wrapFee = config?.growth?.giftWrapFee ?: 0,
                    errors = errors,
                )
                Spacer(Modifier.height(12.dp))
            }

            Field(note, { note = it }, "ملاحظات — اختياري", lines = 2, maxLength = 300, ime = ImeAction.Done, tag = "f-note", hint = "عندك هدية في كارت الولاء؟ اكتبها هنا.")

            when {
                quote != null -> Summary(quote!!, pickup)
                quoteErr != null -> ErrorBox(quoteErr!!, { tick++ })
                else -> Loading()
            }
            Spacer(Modifier.height(14.dp))
            val q = quote
            val paused = q?.ordersPaused == true || config?.ordersPaused == true
            if (paused) { Notice("الفرع قافل دلوقتي. بناخد الطلبات ${config?.hours?.text.orEmpty()}."); Spacer(Modifier.height(10.dp)) }
            MainButton(
                if (codeOn) "ابعتلي كود التأكيد" else "أكّد الطلب",
                { submit() },
                enabled = q != null && q.lines.isNotEmpty() && q.totals.meetsMin && !paused,
                busy = busy,
                tag = "send-code",
            )
            Text(
                if (codeOn) "الدفع كاش عند الاستلام. هنبعتلك كود على ${if (config?.emailRequired == true) "الإيميل" else "الموبايل"} تأكّد بيه الطلب."
                else "الدفع كاش عند الاستلام.",
                style = MaterialTheme.typography.bodySmall, color = Badr.InkSoft, textAlign = TextAlign.Center,
                modifier = Modifier.fillMaxWidth().padding(vertical = 10.dp),
            )
            Spacer(Modifier.height(24.dp))
        }
    }
}

@Composable
private fun Summary(q: QuoteData, pickup: Boolean) {
    val t = q.totals
    Panel {
        q.lines.forEach { l ->
            Row(Modifier.fillMaxWidth().padding(vertical = 3.dp)) {
                Text("${l.product.name} — ${l.label}${l.grindLabel?.let { " ($it)" } ?: ""}", style = MaterialTheme.typography.bodyMedium, modifier = Modifier.weight(1f))
                Text(money(l.amount), style = MaterialTheme.typography.bodyMedium)
            }
        }
        Spacer(Modifier.height(8.dp))
        SumRow("المجموع", money(t.subtotal))
        if (t.discount > 0) SumRow("الخصم", "− ${money(t.discount)}", color = Badr.Olive)
        SumRow(
            "التوصيل",
            when {
                pickup -> "ببلاش — هتستلم من الفرع"
                t.delivery == 0 -> "مجاني"
                t.deliveryEstimated -> "${money(t.delivery)} تقريبًا"
                else -> money(t.delivery) + (t.distanceKm?.let { " (${it} كم)" } ?: "")
            },
        )
        if (t.giftWrap > 0) SumRow("تغليف هدية", money(t.giftWrap))
        Spacer(Modifier.height(4.dp))
        SumRow("الإجمالي", money(t.total), strong = true)
        if (!pickup && t.deliveryEstimated) {
            Text("ابعت لوكيشنك والسعر يتحسب بالظبط.", style = MaterialTheme.typography.bodySmall, color = Badr.InkSoft)
        }
    }
}

/** «ابعته هدية»: اسم ورقم المستلم ورسالة للكارت. */
@Composable
private fun GiftBox(
    on: Boolean, onToggle: (Boolean) -> Unit,
    name: String, onName: (String) -> Unit,
    phone: String, onPhone: (String) -> Unit,
    message: String, onMessage: (String) -> Unit,
    wrapFee: Int,
    errors: Map<String, String>,
) {
    Column(
        Modifier.fillMaxWidth().clip(RoundedCornerShape(16.dp))
            .border(1.dp, if (on) Badr.Brass else Badr.LineStrong, RoundedCornerShape(16.dp))
            .background(if (on) Badr.Shell2 else Badr.Paper)
            .animateContentSize(tween(Motion.MEDIUM, easing = Motion.Emphasized))
            .padding(14.dp),
    ) {
        Row(verticalAlignment = Alignment.CenterVertically, modifier = Modifier.fillMaxWidth().clickable { onToggle(!on) }.testTag("gift-toggle")) {
            Text("🎁", fontSize = 20.sp)
            Spacer(Modifier.width(10.dp))
            Column(Modifier.weight(1f)) {
                Text("ابعته هدية لحد بتحبه", style = MaterialTheme.typography.titleSmall)
                Text(
                    if (wrapFee > 0) "تغليف هدية ${money(wrapFee)}" else "تغليف هدية ببلاش",
                    style = MaterialTheme.typography.bodySmall, color = Badr.InkSoft,
                )
            }
            Switch(
                checked = on, onCheckedChange = onToggle,
                colors = SwitchDefaults.colors(checkedTrackColor = Badr.Flame, checkedThumbColor = Badr.Paper),
            )
        }
        if (on) {
            Spacer(Modifier.height(10.dp))
            Text(
                "هنوصّلها على العنوان اللي فوق من غير أي أسعار جوه العلبة، وهنكلمك تحوّل المبلغ (InstaPay أو محفظة) قبل ما نبعتها علشان المستلم مايدفعش حاجة.",
                style = MaterialTheme.typography.bodySmall, color = Badr.InkSoft,
            )
            Spacer(Modifier.height(10.dp))
            Field(name, onName, "اسم المستلم", error = errors["gift_name"], maxLength = 60, tag = "gift-name")
            Field(phone, onPhone, "موبايل المستلم", error = errors["gift_phone"], keyboard = KeyboardType.Phone, maxLength = 20, tag = "gift-phone", hint = "علشان المندوب يكلّمه.")
            Field(message, onMessage, "رسالة على الكارت — اختياري", lines = 2, maxLength = 200, tag = "gift-message")
            errors["fulfilment"]?.let { Text(it, color = Badr.Ember, style = MaterialTheme.typography.bodySmall) }
        }
    }
}

/* ---------------- كود التأكيد ---------------- */

@Composable
fun OtpScreen(checkoutId: String, onBack: () -> Unit, onPlaced: (String) -> Unit, onExpired: () -> Unit, say: (String) -> Unit) {
    val app = LocalApp.current
    val scope = rememberCoroutineScope()
    var code by remember { mutableStateOf("") }
    var busy by remember { mutableStateOf(false) }
    var error by remember { mutableStateOf<String?>(null) }
    var wait by remember { mutableIntStateOf(Session.resendAfter) }
    LaunchedEffect(wait) { if (wait > 0) { delay(1000); wait-- } }

    fun verify(c: String) {
        if (busy || c.length != 6) return
        busy = true; error = null
        scope.launch(Dispatchers.Main) {
            try {
                val order = app.api.checkoutVerify(checkoutId, c, app.pushTokenForUse()).order
                app.clearCart()
                app.refreshMe()
                onPlaced(order.token)
            } catch (e: ApiError) {
                error = e.message
                code = ""
                if (e.code == "expired" || e.code == "cart_changed" || e.code == "out_of_stock" || e.code == "min_order") {
                    if (e.issues.isNotEmpty()) app.applyIssues(e.issues)
                    say(e.message); onExpired()
                }
            } finally {
                busy = false
            }
        }
    }

    Column(Modifier.fillMaxSize()) {
        TopBar("أكّد طلبك", onBack)
        Column(Modifier.fillMaxSize().imePadding().padding(24.dp), horizontalAlignment = Alignment.CenterHorizontally) {
            Box(Modifier.size(72.dp).clip(CircleShape).background(Badr.Shell2), contentAlignment = Alignment.Center) { Text("🔐", fontSize = 32.sp) }
            Spacer(Modifier.height(16.dp))
            Text("اكتب الكود اللي وصلك", style = MaterialTheme.typography.headlineSmall)
            Spacer(Modifier.height(6.dp))
            Text(
                if (Session.sentTo.isNotBlank()) "بعتناه على ${Session.sentTo}" else "بعتناه على الموبايل",
                style = MaterialTheme.typography.bodyMedium, color = Badr.InkSoft,
            )
            if (Session.channel == "log") {
                Spacer(Modifier.height(8.dp))
                Notice("وضع التجربة شغّال: الكود في سجل الرسايل بلوحة الإدارة.", tone = Badr.Brass)
            }
            Spacer(Modifier.height(24.dp))
            OtpBoxes(code, { code = it; error = null }, { verify(it) }, enabled = !busy, error = error != null)
            Spacer(Modifier.height(12.dp))
            if (error != null) Text(error!!, color = Badr.Ember, style = MaterialTheme.typography.bodyMedium, textAlign = TextAlign.Center, modifier = Modifier.testTag("otp-error"))
            Spacer(Modifier.height(16.dp))
            MainButton("أكّد الطلب", { verify(code) }, enabled = code.length == 6, busy = busy, tag = "verify")
            Spacer(Modifier.height(12.dp))
            Text(
                if (wait > 0) "تقدر تطلب كود جديد بعد $wait ثانية" else "ماوصلكش؟ ابعت كود جديد",
                style = MaterialTheme.typography.labelLarge,
                color = if (wait > 0) Badr.InkSoft else Badr.FlameDeep,
                modifier = Modifier.clip(RoundedCornerShape(10.dp)).clickable(enabled = wait == 0) {
                    scope.launch(Dispatchers.Main) {
                        try { say(app.api.checkoutResend(checkoutId).message); wait = 30 } catch (e: ApiError) { say(e.message); if (e.code == "expired") onExpired() }
                    }
                }.padding(10.dp),
            )
        }
    }
}

/* ---------------- تم الطلب ---------------- */

@Composable
fun DoneScreen(token: String, openTrack: () -> Unit, goHome: () -> Unit) {
    val app = LocalApp.current
    val load = rememberLoader(token) { app.api.track(token).order }
    Column(
        Modifier.fillMaxSize().statusBarsPadding().verticalScroll(rememberScrollState()).padding(24.dp),
        horizontalAlignment = Alignment.CenterHorizontally,
    ) {
        Spacer(Modifier.height(4.dp))
        SuccessCheck()
        Text("طلبك اتأكد 🧡", style = MaterialTheme.typography.headlineMedium, modifier = Modifier.enter(4).testTag("done-title"))
        Spacer(Modifier.height(6.dp))
        Text("بدأنا نجهّزه دلوقتي. تقدر تتابعه لحظة بلحظة.", style = MaterialTheme.typography.bodyLarge, color = Badr.InkSoft, textAlign = TextAlign.Center, modifier = Modifier.enter(5))
        Spacer(Modifier.height(22.dp))
        LoadSwitch(load.state, Modifier.enter(6), loading = { ListSkeleton(1) }, error = { ErrorBox(it, load.reload) }) { o ->
            Panel {
                SumRow("رقم الطلب", o.ref)
                SumRow("الفرع", o.branchName)
                SumRow("الاستلام", if (o.fulfilment == "pickup") "من الفرع" else "توصيل")
                if (o.giftWrap > 0) SumRow("تغليف هدية", money(o.giftWrap))
                SumRow("الإجمالي", money(o.total), strong = true)
                if (o.gift) {
                    Spacer(Modifier.height(8.dp))
                    Text("🎁 هديتك في الطريق. هنكلمك تحوّل المبلغ قبل ما نبعتها، علشان المستلم مايدفعش حاجة.", style = MaterialTheme.typography.bodySmall, color = Badr.InkSoft)
                }
                Text("الدفع كاش عند الاستلام.", style = MaterialTheme.typography.bodySmall, color = Badr.InkSoft)
            }
        }
        Spacer(Modifier.height(16.dp))
        NotifOffer("تحب نبلغك أول بأول؟", "هيوصلك إشعار لما طلبك يتجهّز ويخرج للتوصيل.", Modifier.enter(7))
        Spacer(Modifier.height(16.dp))
        MainButton("تابع طلبك", openTrack, modifier = Modifier.enter(7), tag = "open-track")
        Spacer(Modifier.height(10.dp))
        GhostButton("رجوع للرئيسية", goHome, modifier = Modifier.enter(8).fillMaxWidth(), tag = "go-home")
    }
}
