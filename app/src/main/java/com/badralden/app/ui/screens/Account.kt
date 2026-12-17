package com.badralden.app.ui.screens

import androidx.compose.material3.Switch
import androidx.compose.material3.SwitchDefaults
import com.badralden.app.ui.components.notificationsLive
import com.badralden.app.ui.components.rememberEnableNotifications
import androidx.compose.foundation.LocalIndication
import androidx.compose.foundation.interaction.MutableInteractionSource
import androidx.compose.foundation.lazy.itemsIndexed
import androidx.compose.material3.ExperimentalMaterial3Api
import androidx.compose.material3.pulltorefresh.PullToRefreshBox
import androidx.compose.material3.pulltorefresh.PullToRefreshDefaults
import androidx.compose.material3.pulltorefresh.rememberPullToRefreshState
import androidx.compose.ui.graphics.graphicsLayer
import com.badralden.app.ui.components.LoadSwitch
import com.badralden.app.ui.components.enter
import com.badralden.app.ui.components.pressScale
import com.badralden.app.ui.components.progressTo
import android.Manifest
import androidx.activity.compose.rememberLauncherForActivityResult
import androidx.activity.result.contract.ActivityResultContracts
import androidx.compose.foundation.background
import androidx.compose.foundation.border
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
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
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.layout.statusBarsPadding
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.verticalScroll
import androidx.compose.material3.AlertDialog
import androidx.compose.material3.Checkbox
import androidx.compose.material3.CheckboxDefaults
import androidx.compose.material3.HorizontalDivider
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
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
import com.badralden.app.BuildConfig
import com.badralden.app.data.ApiError
import com.badralden.app.data.CartItem
import com.badralden.app.data.Order
import com.badralden.app.ui.LocalApp
import com.badralden.app.ui.components.Empty
import com.badralden.app.ui.components.ErrorBox
import com.badralden.app.ui.components.Field
import com.badralden.app.ui.components.GhostButton
import com.badralden.app.ui.components.Loading
import com.badralden.app.ui.components.MainButton
import com.badralden.app.ui.components.Notice
import com.badralden.app.ui.components.Panel
import com.badralden.app.ui.components.TopBar
import com.badralden.app.ui.theme.Badr
import com.badralden.app.ui.theme.Display
import com.badralden.app.util.arDate
import com.badralden.app.util.currentLocation
import com.badralden.app.util.dial
import com.badralden.app.util.hasLocationPermission
import com.badralden.app.util.money
import com.badralden.app.util.openUrl
import com.badralden.app.util.whatsapp
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.launch

/* ---------------- حسابي ---------------- */

@Composable
fun AccountScreen(
    openAuth: (String) -> Unit,
    openOrders: () -> Unit,
    openProfile: () -> Unit,
    openPassword: () -> Unit,
    openDelete: () -> Unit,
    openTrack: () -> Unit,
    openBranches: () -> Unit,
    openSubs: () -> Unit,
    say: (String) -> Unit,
) {
    val app = LocalApp.current
    val ctx = LocalContext.current
    val scope = rememberCoroutineScope()
    val loggedIn by app.loggedIn.collectAsState()
    val me by app.me.collectAsState()
    val config by app.config.collectAsState()
    var askLogout by remember { mutableStateOf(false) }

    LaunchedEffect(loggedIn) { if (loggedIn) app.refreshMe() }

    Column(Modifier.fillMaxSize().verticalScroll(rememberScrollState()).statusBarsPadding().padding(16.dp).testTag("account")) {
        Text("حسابي", style = MaterialTheme.typography.headlineSmall, modifier = Modifier.padding(horizontal = 4.dp))
        Spacer(Modifier.height(14.dp))
        val m = me
        if (!loggedIn) {
            Panel {
                Text("أهلاً بيك في بدر الدين", style = MaterialTheme.typography.titleLarge)
                Spacer(Modifier.height(6.dp))
                Text("اعمل حساب علشان طلباتك تتحفظ، وبياناتك تتملى لوحدها، وتجمع أختام كارت الولاء وتاخد هدايا.", style = MaterialTheme.typography.bodyMedium, color = Badr.InkSoft)
                Spacer(Modifier.height(16.dp))
                MainButton("إنشاء حساب", { openAuth("register") }, tag = "open-register")
                Spacer(Modifier.height(10.dp))
                GhostButton("عندي حساب — دخول", { openAuth("login") }, modifier = Modifier.fillMaxWidth(), tag = "open-login")
            }
        } else if (m == null) {
            Loading()
        } else {
            Text("أهلاً ${m.name.ifBlank { "بيك" }} 👋", style = MaterialTheme.typography.titleLarge, modifier = Modifier.padding(horizontal = 4.dp).testTag("hello"))
            Text(m.phone, style = MaterialTheme.typography.bodySmall, color = Badr.InkSoft, modifier = Modifier.padding(horizontal = 4.dp))
            Spacer(Modifier.height(14.dp))
            if (m.loyalty.on) LoyaltyCard(m.loyalty.stamps, m.loyalty.rewards, m.loyalty.needed)
            val g = config?.growth
            if (g?.refOn == true && !m.refCode.isNullOrBlank()) {
                Spacer(Modifier.height(14.dp))
                ReferCard(m.refCode, g.refReward, m.loyalty.on)
            }
        }

        Spacer(Modifier.height(16.dp))
        Panel {
            if (loggedIn) {
                MenuRow("🧾", "طلباتي", openOrders, "m-orders")
                if (config?.growth?.subOn == true) MenuRow("🔁", "اشتراكاتي", openSubs, "m-subs")
                MenuRow("👤", "بياناتي ومكاني", openProfile, "m-profile")
                MenuRow("🔑", "كلمة المرور", openPassword, "m-password")
            }
            NotifRow()
            MenuRow("📦", "تابع طلب", openTrack, "m-track")
            MenuRow("📍", "فرعينا", openBranches, "m-branches")
            config?.support?.whatsapp?.let { wa -> MenuRow("💬", "كلّمنا واتساب", { whatsapp(ctx, wa) }, "m-wa") }
            MenuRow("🔒", "سياسة الخصوصية", { openUrl(ctx, config?.links?.privacy ?: "https://badralden.com/privacy") }, "m-privacy")
            MenuRow("📄", "الشروط والأحكام", { openUrl(ctx, config?.links?.terms ?: "https://badralden.com/terms") }, "m-terms", last = !loggedIn)
            if (loggedIn) MenuRow("🚪", "خروج", { askLogout = true }, "m-logout", last = true)
        }
        if (loggedIn) {
            Spacer(Modifier.height(16.dp))
            Text(
                "مسح الحساب",
                color = Badr.Ember, style = MaterialTheme.typography.labelLarge,
                modifier = Modifier.clip(RoundedCornerShape(10.dp)).clickable(onClick = openDelete).padding(10.dp).testTag("m-delete"),
            )
        }
        Spacer(Modifier.height(18.dp))
        Text("نسخة ${BuildConfig.VERSION_NAME}", style = MaterialTheme.typography.labelSmall, color = Badr.InkSoft, modifier = Modifier.fillMaxWidth(), textAlign = TextAlign.Center)
    }

    if (askLogout) {
        AlertDialog(
            onDismissRequest = { askLogout = false },
            title = { Text("تخرج من حسابك؟") },
            text = { Text("السلة هتفضل زي ما هي.") },
            confirmButton = {
                TextButton(onClick = {
                    askLogout = false
                    scope.launch(Dispatchers.Main) { app.logout(); say("خرجت من حسابك.") }
                }, modifier = Modifier.testTag("confirm-logout")) { Text("خروج", color = Badr.Ember) }
            },
            dismissButton = { TextButton(onClick = { askLogout = false }) { Text("لأ") } },
            containerColor = Badr.Paper,
        )
    }
}

@OptIn(ExperimentalLayoutApi::class)
@Composable
private fun LoyaltyCard(stamps: Int, rewards: Int, needed: Int) {
    Column(
        Modifier.enter(1).fillMaxWidth().clip(RoundedCornerShape(22.dp)).background(Badr.Ink).padding(18.dp).testTag("loyalty"),
    ) {
        Row(verticalAlignment = Alignment.CenterVertically) {
            Text("كارت الولاء", style = MaterialTheme.typography.titleLarge, color = Badr.Shell, modifier = Modifier.weight(1f))
            if (rewards > 0) Text("عندك $rewards ${if (rewards == 1) "هدية" else "هدايا"} 🎁", style = MaterialTheme.typography.labelLarge, color = Badr.Flame)
        }
        Spacer(Modifier.height(14.dp))
        FlowRow(horizontalArrangement = Arrangement.spacedBy(10.dp), verticalArrangement = Arrangement.spacedBy(10.dp)) {
            repeat(needed) { i ->
                val on = i < stamps
                // الأختام بتتختم واحد ورا التاني
                val k = if (on) progressTo(1f, delayMs = 250 + i * 110, durationMs = 300) else 1f
                Box(
                    Modifier.size(46.dp).graphicsLayer { val z = 0.6f + 0.4f * k; scaleX = z; scaleY = z; alpha = 0.3f + 0.7f * k; rotationZ = (1f - k) * -25f }
                        .clip(CircleShape).background(if (on) Badr.Flame.copy(alpha = 0.18f) else Badr.Shell.copy(alpha = 0.06f))
                        .border(1.5.dp, if (on) Badr.Flame else Badr.Shell.copy(alpha = 0.2f), CircleShape),
                    contentAlignment = Alignment.Center,
                ) { if (on) Text("🌰", fontSize = 20.sp) }
            }
        }
        Spacer(Modifier.height(12.dp))
        val left = (needed - stamps).coerceAtLeast(0)
        Text(
            when {
                rewards > 0 -> "قول للكاشير أو اكتبها في ملاحظات الطلب وهتاخدها."
                left <= 1 -> "طلب واحد كمان والهدية تبقى لك."
                else -> "فاضلك $left طلبات وتاخد هدية. الختم بيتحط لما الطلب يوصلك."
            },
            style = MaterialTheme.typography.bodyMedium, color = Badr.Shell2,
        )
    }
}

/** مفتاح الإشعارات: بيظهر بس على الموبايلات اللي تقدر تستقبلها. */
@Composable
private fun NotifRow() {
    val app = LocalApp.current
    val available by app.pushAvailable.collectAsState()
    if (!available) return
    val live = notificationsLive()
    var on by remember(live) { mutableStateOf(live) }
    val enable = rememberEnableNotifications { ok -> on = ok }
    Column {
        Row(
            Modifier.fillMaxWidth().padding(vertical = 8.dp, horizontal = 4.dp).testTag("m-notif"),
            verticalAlignment = Alignment.CenterVertically,
        ) {
            Text("🔔", fontSize = 18.sp)
            Spacer(Modifier.width(12.dp))
            Column(Modifier.weight(1f)) {
                Text("الإشعارات", style = MaterialTheme.typography.bodyLarge)
                Text("حالة طلباتك، والصنف لما يرجع، والعروض", style = MaterialTheme.typography.bodySmall, color = Badr.InkSoft)
            }
            Switch(
                checked = on,
                onCheckedChange = { want -> if (want) enable() else { on = false; app.setPushOn(false) } },
                colors = SwitchDefaults.colors(checkedTrackColor = Badr.Flame, checkedThumbColor = Badr.Paper),
                modifier = Modifier.testTag("notif-switch"),
            )
        }
        HorizontalDivider(color = Badr.Line)
    }
}

@Composable
private fun MenuRow(icon: String, label: String, onClick: () -> Unit, tag: String, last: Boolean = false) {
    Column {
        Row(
            Modifier.fillMaxWidth().clip(RoundedCornerShape(10.dp)).clickable(onClick = onClick).padding(vertical = 13.dp, horizontal = 4.dp).testTag(tag),
            verticalAlignment = Alignment.CenterVertically,
        ) {
            Text(icon, fontSize = 18.sp)
            Spacer(Modifier.width(12.dp))
            Text(label, style = MaterialTheme.typography.bodyLarge, modifier = Modifier.weight(1f))
            Text("‹", style = MaterialTheme.typography.titleLarge, color = Badr.InkSoft)
        }
        if (!last) HorizontalDivider(color = Badr.Line)
    }
}

/* ---------------- دخول وتسجيل ---------------- */

@Composable
fun AuthScreen(initialTab: String, onBack: () -> Unit, onDone: () -> Unit, openForgot: () -> Unit, openClaim: (String) -> Unit, say: (String) -> Unit) {
    val app = LocalApp.current
    val ctx = LocalContext.current
    val config by app.config.collectAsState()
    val scope = rememberCoroutineScope()
    var tab by rememberSaveable { mutableStateOf(initialTab) }
    var busy by remember { mutableStateOf(false) }
    var errors by remember { mutableStateOf<Map<String, String>>(emptyMap()) }
    var top by remember { mutableStateOf<String?>(null) }

    var identifier by rememberSaveable { mutableStateOf("") }
    var password by rememberSaveable { mutableStateOf("") }
    var name by rememberSaveable { mutableStateOf("") }
    var phone by rememberSaveable { mutableStateOf("") }
    var email by rememberSaveable { mutableStateOf("") }
    var newPass by rememberSaveable { mutableStateOf("") }
    var confirm by rememberSaveable { mutableStateOf("") }
    var terms by rememberSaveable { mutableStateOf(false) }

    Column(Modifier.fillMaxSize()) {
        TopBar(if (tab == "register") "إنشاء حساب" else "تسجيل الدخول", onBack)
        Column(Modifier.fillMaxSize().verticalScroll(rememberScrollState()).imePadding().navigationBarsPadding().padding(16.dp)) {
            Row(Modifier.fillMaxWidth().clip(RoundedCornerShape(14.dp)).background(Badr.Shell2).padding(4.dp)) {
                listOf("login" to "دخول", "register" to "حساب جديد").forEach { (key, label) ->
                    val on = tab == key
                    Text(
                        label, textAlign = TextAlign.Center, style = MaterialTheme.typography.labelLarge,
                        color = if (on) Badr.Paper else Badr.Ink,
                        modifier = Modifier.weight(1f).clip(RoundedCornerShape(11.dp)).background(if (on) Badr.Ink else Badr.Shell2)
                            .clickable { tab = key; errors = emptyMap(); top = null }.padding(vertical = 11.dp).testTag("tab-auth-$key"),
                    )
                }
            }
            Spacer(Modifier.height(18.dp))
            if (top != null) { Notice(top!!); Spacer(Modifier.height(12.dp)) }

            if (tab == "login") {
                Field(identifier, { identifier = it }, "رقم الموبايل أو الإيميل", keyboard = KeyboardType.Email, maxLength = 80, tag = "l-id")
                Field(password, { password = it }, "كلمة المرور", password = true, maxLength = 100, ime = ImeAction.Done, tag = "l-pass")
                MainButton("دخول", {
                    busy = true; top = null
                    scope.launch(Dispatchers.Main) {
                        try {
                            app.signedIn(app.api.login(identifier.trim(), password))
                            say("أهلاً بيك تاني.")
                            onDone()
                        } catch (e: ApiError) { top = e.message } finally { busy = false }
                    }
                }, enabled = identifier.isNotBlank() && password.isNotBlank(), busy = busy, tag = "l-go")
                Spacer(Modifier.height(8.dp))
                Text(
                    "نسيت كلمة المرور؟", color = Badr.FlameDeep, style = MaterialTheme.typography.labelLarge,
                    modifier = Modifier.clip(RoundedCornerShape(10.dp)).clickable(onClick = openForgot).padding(10.dp).testTag("l-forgot"),
                )
            } else {
                Field(name, { name = it }, "اسمك بالكامل", error = errors["name"], maxLength = 60, tag = "r-name")
                Field(phone, { phone = it }, "رقم الموبايل", error = errors["phone"], keyboard = KeyboardType.Phone, maxLength = 20, tag = "r-phone")
                Field(email, { email = it }, "الإيميل — اختياري", error = errors["email"], keyboard = KeyboardType.Email, maxLength = 80, tag = "r-email", hint = "بيفيدك لو نسيت كلمة المرور.")
                Field(newPass, { newPass = it }, "كلمة المرور", error = errors["password"], password = true, maxLength = 100, tag = "r-pass", hint = "٦ حروف على الأقل.")
                Field(confirm, { confirm = it }, "تأكيد كلمة المرور", error = errors["confirm"], password = true, maxLength = 100, ime = ImeAction.Done, tag = "r-confirm")
                Row(verticalAlignment = Alignment.CenterVertically) {
                    Checkbox(terms, { terms = it }, colors = CheckboxDefaults.colors(checkedColor = Badr.Flame), modifier = Modifier.testTag("r-terms"))
                    Text("موافق على ", style = MaterialTheme.typography.bodyMedium)
                    Text("الشروط", color = Badr.FlameDeep, style = MaterialTheme.typography.bodyMedium, modifier = Modifier.clickable { openUrl(ctx, config?.links?.terms ?: "https://badralden.com/terms") })
                    Text(" و", style = MaterialTheme.typography.bodyMedium)
                    Text("سياسة الخصوصية", color = Badr.FlameDeep, style = MaterialTheme.typography.bodyMedium, modifier = Modifier.clickable { openUrl(ctx, config?.links?.privacy ?: "https://badralden.com/privacy") })
                }
                if (errors["terms"] != null) Text(errors["terms"]!!, color = Badr.Ember, style = MaterialTheme.typography.bodySmall)
                Spacer(Modifier.height(14.dp))
                MainButton("اعمل الحساب", {
                    busy = true; top = null; errors = emptyMap()
                    scope.launch(Dispatchers.Main) {
                        try {
                            val r = app.api.register(name.trim(), phone.trim(), email.trim(), newPass, confirm, terms)
                            if (r.claimId != null) {
                                Session.sentTo = r.sentTo.orEmpty()
                                say(r.message ?: "بعتنالك كود.")
                                openClaim(r.claimId)
                            } else {
                                app.signedIn(r)
                                say("أهلاً بيك في بدر الدين. حسابك جاهز.")
                                onDone()
                            }
                        } catch (e: ApiError) {
                            errors = e.fields; top = e.message
                        } finally { busy = false }
                    }
                }, enabled = name.isNotBlank() && phone.isNotBlank() && newPass.isNotBlank(), busy = busy, tag = "r-go")
            }
        }
    }
}

/** الرقم عليه طلبات قديمة كضيف: كود تأكيد قبل ما يتربط بالحساب. */
@Composable
fun ClaimScreen(claimId: String, onBack: () -> Unit, onDone: () -> Unit, say: (String) -> Unit) {
    val app = LocalApp.current
    val scope = rememberCoroutineScope()
    var code by remember { mutableStateOf("") }
    var busy by remember { mutableStateOf(false) }
    var error by remember { mutableStateOf<String?>(null) }
    fun go(c: String) {
        if (busy || c.length != 6) return
        busy = true; error = null
        scope.launch(Dispatchers.Main) {
            try { app.signedIn(app.api.claim(claimId, c)); say("تمام، حسابك جاهز وطلباتك القديمة ظهرت."); onDone() }
            catch (e: ApiError) { error = e.message; code = "" }
            finally { busy = false }
        }
    }
    Column(Modifier.fillMaxSize()) {
        TopBar("أكّد رقمك", onBack)
        Column(Modifier.fillMaxSize().imePadding().padding(24.dp), horizontalAlignment = Alignment.CenterHorizontally) {
            Text("الرقم ده عليه طلبات قبل كده. اكتب الكود اللي وصلك علشان نربطها بحسابك.", style = MaterialTheme.typography.bodyLarge, textAlign = TextAlign.Center, color = Badr.InkSoft)
            if (Session.sentTo.isNotBlank()) Text("بعتناه على ${Session.sentTo}", style = MaterialTheme.typography.bodySmall, color = Badr.InkSoft)
            Spacer(Modifier.height(22.dp))
            OtpBoxes(code, { code = it; error = null }, { go(it) }, enabled = !busy, error = error != null)
            Spacer(Modifier.height(12.dp))
            if (error != null) Text(error!!, color = Badr.Ember, textAlign = TextAlign.Center)
            Spacer(Modifier.height(14.dp))
            MainButton("أكّد", { go(code) }, enabled = code.length == 6, busy = busy)
        }
    }
}

/** نسيت كلمة المرور: رقم/إيميل ← كود ← كلمة مرور جديدة. */
@Composable
fun ForgotScreen(onBack: () -> Unit, onDone: () -> Unit, say: (String) -> Unit) {
    val app = LocalApp.current
    val scope = rememberCoroutineScope()
    var stage by rememberSaveable { mutableStateOf("ask") }
    var resetId by rememberSaveable { mutableStateOf("") }
    var identifier by rememberSaveable { mutableStateOf("") }
    var code by remember { mutableStateOf("") }
    var pass by rememberSaveable { mutableStateOf("") }
    var confirm by rememberSaveable { mutableStateOf("") }
    var busy by remember { mutableStateOf(false) }
    var msg by remember { mutableStateOf<String?>(null) }
    var error by remember { mutableStateOf<String?>(null) }

    fun verify(c: String) {
        if (busy || c.length != 6) return
        busy = true; error = null
        scope.launch(Dispatchers.Main) {
            try { app.api.forgotVerify(resetId, c); stage = "reset" }
            catch (e: ApiError) { error = e.message; code = ""; if (e.code == "expired") stage = "ask" }
            finally { busy = false }
        }
    }

    Column(Modifier.fillMaxSize()) {
        TopBar("نسيت كلمة المرور", onBack)
        Column(Modifier.fillMaxSize().verticalScroll(rememberScrollState()).imePadding().padding(16.dp), horizontalAlignment = Alignment.CenterHorizontally) {
            when (stage) {
                "ask" -> {
                    Text("اكتب رقم موبايلك أو الإيميل اللي على الحساب، وهنبعتلك كود.", style = MaterialTheme.typography.bodyLarge, color = Badr.InkSoft)
                    Spacer(Modifier.height(16.dp))
                    Field(identifier, { identifier = it }, "رقم الموبايل أو الإيميل", keyboard = KeyboardType.Email, maxLength = 80, ime = ImeAction.Done, tag = "fg-id")
                    if (error != null) { Text(error!!, color = Badr.Ember); Spacer(Modifier.height(8.dp)) }
                    MainButton("ابعتلي كود", {
                        busy = true; error = null
                        scope.launch(Dispatchers.Main) {
                            try { val r = app.api.forgotStart(identifier.trim()); resetId = r.resetId; msg = r.message; stage = "code" }
                            catch (e: ApiError) { error = e.message } finally { busy = false }
                        }
                    }, enabled = identifier.isNotBlank(), busy = busy, tag = "fg-go")
                }
                "code" -> {
                    if (msg != null) Text(msg!!, style = MaterialTheme.typography.bodyLarge, color = Badr.InkSoft, textAlign = TextAlign.Center)
                    Spacer(Modifier.height(20.dp))
                    OtpBoxes(code, { code = it; error = null }, { verify(it) }, enabled = !busy, error = error != null)
                    Spacer(Modifier.height(12.dp))
                    if (error != null) Text(error!!, color = Badr.Ember, textAlign = TextAlign.Center)
                    Spacer(Modifier.height(14.dp))
                    MainButton("كمّل", { verify(code) }, enabled = code.length == 6, busy = busy)
                }
                else -> {
                    Text("اكتب كلمة مرور جديدة.", style = MaterialTheme.typography.bodyLarge, color = Badr.InkSoft)
                    Spacer(Modifier.height(16.dp))
                    Field(pass, { pass = it }, "كلمة المرور الجديدة", password = true, maxLength = 100, hint = "٦ حروف على الأقل.")
                    Field(confirm, { confirm = it }, "تأكيدها", password = true, maxLength = 100, ime = ImeAction.Done)
                    if (error != null) { Text(error!!, color = Badr.Ember); Spacer(Modifier.height(8.dp)) }
                    MainButton("احفظ وادخل", {
                        busy = true; error = null
                        scope.launch(Dispatchers.Main) {
                            try { app.signedIn(app.api.forgotReset(resetId, pass, confirm)); say("غيّرنا كلمة المرور ودخلناك على حسابك."); onDone() }
                            catch (e: ApiError) { error = e.message; if (e.code == "expired") stage = "ask" } finally { busy = false }
                        }
                    }, enabled = pass.isNotBlank() && confirm.isNotBlank(), busy = busy)
                }
            }
        }
    }
}

/* ---------------- طلباتي ---------------- */

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun OrdersScreen(onBack: () -> Unit, openOrder: (String) -> Unit, openShop: () -> Unit, onApiError: (Throwable) -> Boolean) {
    val app = LocalApp.current
    val load = rememberLoader(Unit, onApiError = onApiError) { app.api.myOrders().orders }
    val ptr = rememberPullToRefreshState()
    Column(Modifier.fillMaxSize()) {
        TopBar("طلباتي", onBack)
        PullToRefreshBox(
            isRefreshing = load.refreshing, onRefresh = load.refresh, state = ptr, modifier = Modifier.fillMaxSize(),
            indicator = {
                PullToRefreshDefaults.Indicator(
                    state = ptr, isRefreshing = load.refreshing, containerColor = Badr.Paper, color = Badr.Flame,
                    modifier = Modifier.align(Alignment.TopCenter),
                )
            },
        ) {
        LoadSwitch(load.state, Modifier.fillMaxSize(), error = { ErrorBox(it, load.reload) }) { data ->
            if (data.isEmpty()) {
                Empty("🧾", "لسه ماطلبتش", "أول طلب هيظهر هنا، وتقدر تطلبه تاني بضغطة.") { MainButton("اطلب دلوقتي", openShop, Modifier.width(220.dp)) }
            } else {
                LazyColumn(Modifier.fillMaxSize().testTag("orders")) {
                    itemsIndexed(data, key = { _, it -> it.token }) { i, o -> Box(Modifier.enter(i)) { OrderRow(o) { openOrder(o.token) } } }
                }
            }
        }
        }
    }
}

@Composable
private fun OrderRow(o: Order, onClick: () -> Unit) {
    val source = remember { MutableInteractionSource() }
    Row(
        Modifier.fillMaxWidth().padding(horizontal = 16.dp, vertical = 6.dp).pressScale(source, 0.98f).clip(RoundedCornerShape(18.dp)).background(Badr.Paper)
            .border(1.dp, Badr.Line, RoundedCornerShape(18.dp)).clickable(interactionSource = source, indication = LocalIndication.current, onClick = onClick).padding(16.dp),
        verticalAlignment = Alignment.CenterVertically,
    ) {
        Column(Modifier.weight(1f)) {
            Text(o.ref, style = MaterialTheme.typography.titleMedium)
            Text("${arDate(o.createdAt)} — فرع ${o.branchName}", style = MaterialTheme.typography.bodySmall, color = Badr.InkSoft)
            Spacer(Modifier.height(6.dp))
            StatusChip(o.status, o.statusLabel)
        }
        Text(money(o.total), style = MaterialTheme.typography.titleMedium.copy(fontFamily = Display))
    }
}

@Composable
fun StatusChip(status: String, label: String) {
    val color = when (status) {
        "done" -> Badr.Olive
        "cancelled" -> Badr.Ember
        "shipping", "ready" -> Badr.FlameDeep
        else -> Badr.Brass
    }
    Text(
        label, style = MaterialTheme.typography.labelMedium, color = color,
        modifier = Modifier.clip(RoundedCornerShape(8.dp)).background(color.copy(alpha = 0.1f)).padding(horizontal = 10.dp, vertical = 3.dp),
    )
}

@Composable
fun OrderScreen(token: String, onBack: () -> Unit, openTrack: () -> Unit, openCart: () -> Unit, say: (String) -> Unit, onApiError: (Throwable) -> Boolean) {
    val app = LocalApp.current
    val config by app.config.collectAsState()
    val load = rememberLoader(token, onApiError = onApiError) { app.api.myOrder(token).order }
    Column(Modifier.fillMaxSize()) {
        TopBar("تفاصيل الطلب", onBack)
        LoadSwitch(load.state, Modifier.fillMaxSize(), error = { ErrorBox(it, load.reload) }) { od ->
            OrderTimeline(od) {
                val o = od
                Column(Modifier.fillMaxWidth()) {
                    if (o.status !in listOf("done", "cancelled")) { MainButton("تابعه لحظة بلحظة", openTrack); Spacer(Modifier.height(10.dp)) }
                    GhostButton("اطلبه تاني", {
                        if (o.branch != app.branch.value) app.setBranch(o.branch)
                        val grinds = config?.grindOptions.orEmpty()
                        o.items.filter { it.productId != null }.forEach { i ->
                            val g = grinds.firstOrNull { it.label == i.grind }?.code
                            app.addToCartRaw(CartItem(i.productId!!, i.qty, g, i.name))
                        }
                        say("حطّينا الأصناف في السلة. راجعها وكمّل.")
                        openCart()
                    }, modifier = Modifier.fillMaxWidth(), tag = "reorder")
                }
            }
        }
    }
}

/* ---------------- بياناتي ومكاني ---------------- */

@Composable
fun ProfileScreen(onBack: () -> Unit, pickedPlace: String, openMap: (String, String) -> Unit, say: (String) -> Unit) {
    val app = LocalApp.current
    val ctx = LocalContext.current
    val scope = rememberCoroutineScope()
    val me by app.me.collectAsState()
    val config by app.config.collectAsState()
    var name by rememberSaveable { mutableStateOf("") }
    var address by rememberSaveable { mutableStateOf("") }
    var email by rememberSaveable { mutableStateOf("") }
    var filled by rememberSaveable { mutableStateOf(false) }
    var busy by remember { mutableStateOf(false) }
    var errors by remember { mutableStateOf<Map<String, String>>(emptyMap()) }
    var placeMsg by remember { mutableStateOf<String?>(null) }

    LaunchedEffect(me) {
        val m = me ?: return@LaunchedEffect
        if (!filled) { name = m.name; address = m.address.orEmpty(); email = m.email.orEmpty(); filled = true }
    }

    suspend fun savePlace(lat: Double, lng: Double) {
        try { placeMsg = app.api.savePlace(lat, lng).message; app.refreshMe() } catch (e: ApiError) { placeMsg = e.message }
    }

    LaunchedEffect(pickedPlace) {
        val p = pickedPlace.split(",")
        if (p.size == 2) { val la = p[0].toDoubleOrNull(); val lo = p[1].toDoubleOrNull(); if (la != null && lo != null) savePlace(la, lo) }
    }

    suspend fun locateAndSave() {
        val l = currentLocation(ctx)
        if (l != null) {
            savePlace(l.latitude, l.longitude)
        } else {
            placeMsg = "مقدرناش نوصل لمكانك. شغّل الـGPS أو اختار على الخريطة."
        }
    }

    val permission = rememberLauncherForActivityResult(ActivityResultContracts.RequestMultiplePermissions()) { granted ->
        if (granted.values.any { it }) {
            scope.launch(Dispatchers.Main) { locateAndSave() }
        } else {
            placeMsg = "من غير إذن المكان، اختار مكانك على الخريطة."
        }
    }

    Column(Modifier.fillMaxSize()) {
        TopBar("بياناتي ومكاني", onBack)
        Column(Modifier.fillMaxSize().verticalScroll(rememberScrollState()).imePadding().navigationBarsPadding().padding(16.dp)) {
            Field(name, { name = it }, "اسمك", error = errors["name"], maxLength = 60)
            Field(address, { address = it }, "عنوانك", lines = 3, maxLength = 300, hint = "المنطقة والشارع ورقم العمارة والدور.")
            Field(email, { email = it }, "الإيميل — اختياري", error = errors["email"], keyboard = KeyboardType.Email, maxLength = 80)
            Text("الرقم ${me?.phone.orEmpty()} هو مفتاح حسابك، مابيتغيّرش من هنا.", style = MaterialTheme.typography.bodySmall, color = Badr.InkSoft)
            Spacer(Modifier.height(14.dp))
            MainButton("احفظ", {
                busy = true; errors = emptyMap()
                scope.launch(Dispatchers.Main) {
                    try { val r = app.api.updateMe(name.trim(), address.trim(), email.trim()); app.setMe(r.me); say(r.message ?: "حفظنا بياناتك.") }
                    catch (e: ApiError) { errors = e.fields; say(e.message) } finally { busy = false }
                }
            }, busy = busy)

            Spacer(Modifier.height(20.dp))
            Panel {
                Text("مكانك المحفوظ", style = MaterialTheme.typography.titleMedium)
                Spacer(Modifier.height(4.dp))
                Text(
                    placeMsg ?: if (me?.lat != null) "مكانك محفوظ عندنا، وبيتحط لوحده في طلباتك." else "لما نعرف مكانك بنحسب التوصيل صح ويتحط لوحده في طلباتك الجاية.",
                    style = MaterialTheme.typography.bodySmall, color = Badr.InkSoft,
                )
                Spacer(Modifier.height(10.dp))
                Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                    GhostButton("📍 مكاني الحالي", {
                        if (hasLocationPermission(ctx)) {
                            scope.launch(Dispatchers.Main) { locateAndSave() }
                        } else {
                            permission.launch(arrayOf(Manifest.permission.ACCESS_FINE_LOCATION, Manifest.permission.ACCESS_COARSE_LOCATION))
                        }
                    })
                    if (config?.tiles == true) {
                        GhostButton("🗺 على الخريطة", {
                            val b = app.branchInfo()
                            openMap((me?.lat ?: b?.lat ?: 30.0305).toString(), (me?.lng ?: b?.lng ?: 31.488).toString())
                        })
                    }
                }
                if (me?.lat != null) {
                    Text("امسح المكان", color = Badr.Ember, style = MaterialTheme.typography.labelLarge,
                        modifier = Modifier.padding(top = 6.dp).clip(RoundedCornerShape(10.dp)).clickable {
                            scope.launch(Dispatchers.Main) { try { placeMsg = app.api.clearPlace().message; app.refreshMe() } catch (e: ApiError) { placeMsg = e.message } }
                        }.padding(8.dp))
                }
            }
        }
    }
}

@Composable
fun PasswordScreen(onBack: () -> Unit, say: (String) -> Unit) {
    val app = LocalApp.current
    val scope = rememberCoroutineScope()
    var current by remember { mutableStateOf("") }
    var pass by remember { mutableStateOf("") }
    var confirm by remember { mutableStateOf("") }
    var busy by remember { mutableStateOf(false) }
    var errors by remember { mutableStateOf<Map<String, String>>(emptyMap()) }
    var top by remember { mutableStateOf<String?>(null) }
    Column(Modifier.fillMaxSize()) {
        TopBar("كلمة المرور", onBack)
        Column(Modifier.fillMaxSize().imePadding().padding(16.dp)) {
            if (top != null) { Notice(top!!); Spacer(Modifier.height(12.dp)) }
            Field(current, { current = it }, "كلمة المرور الحالية", error = errors["current"], password = true, maxLength = 100)
            Field(pass, { pass = it }, "الجديدة", error = errors["password"], password = true, maxLength = 100, hint = "٦ حروف على الأقل.")
            Field(confirm, { confirm = it }, "تأكيد الجديدة", password = true, maxLength = 100, ime = ImeAction.Done)
            Text("لما تغيّرها، أي جهاز تاني داخل بحسابك هيطلع.", style = MaterialTheme.typography.bodySmall, color = Badr.InkSoft)
            Spacer(Modifier.height(14.dp))
            MainButton("غيّرها", {
                busy = true; errors = emptyMap(); top = null
                scope.launch(Dispatchers.Main) {
                    try { say(app.api.changePassword(current, pass, confirm).message); onBack() }
                    catch (e: ApiError) { errors = e.fields; top = e.message } finally { busy = false }
                }
            }, enabled = current.isNotBlank() && pass.isNotBlank(), busy = busy)
        }
    }
}

/** مسح الحساب من جوه التطبيق — شرط جوجل بلاي. */
@Composable
fun DeleteAccountScreen(onBack: () -> Unit, onDeleted: () -> Unit, say: (String) -> Unit) {
    val app = LocalApp.current
    val ctx = LocalContext.current
    val config by app.config.collectAsState()
    val scope = rememberCoroutineScope()
    var pass by remember { mutableStateOf("") }
    var sure by remember { mutableStateOf(false) }
    var busy by remember { mutableStateOf(false) }
    var error by remember { mutableStateOf<String?>(null) }
    Column(Modifier.fillMaxSize()) {
        TopBar("مسح الحساب", onBack)
        Column(Modifier.fillMaxSize().verticalScroll(rememberScrollState()).imePadding().navigationBarsPadding().padding(16.dp).testTag("delete-screen")) {
            Panel {
                Text("إيه اللي بيتمسح؟", style = MaterialTheme.typography.titleMedium)
                Spacer(Modifier.height(6.dp))
                listOf(
                    "حسابك وكلمة المرور، وكل الأجهزة اللي داخل منها.",
                    "اسمك ورقمك وإيميلك وعنوانك ومكانك — من الحساب ومن كل طلباتك القديمة.",
                    "أختام كارت الولاء والهدايا اللي لسه ماخدتهاش.",
                    "رسايل التأكيد وتنبيهات «رجع المتاح» على رقمك.",
                ).forEach { Text("• $it", style = MaterialTheme.typography.bodyMedium, modifier = Modifier.padding(vertical = 2.dp)) }
                Spacer(Modifier.height(8.dp))
                Text("بنحتفظ بس بقيمة الفواتير والأصناف من غير أي بيانات تخصك، علشان الحسابات.", style = MaterialTheme.typography.bodySmall, color = Badr.InkSoft)
            }
            Spacer(Modifier.height(16.dp))
            Field(pass, { pass = it }, "اكتب كلمة المرور علشان نتأكد إنه انت", password = true, maxLength = 100, ime = ImeAction.Done, tag = "del-pass")
            Row(verticalAlignment = Alignment.CenterVertically) {
                Checkbox(sure, { sure = it }, colors = CheckboxDefaults.colors(checkedColor = Badr.Ember), modifier = Modifier.testTag("del-sure"))
                Text("فاهم إن المسح نهائي ومينفعش يرجع.", style = MaterialTheme.typography.bodyMedium)
            }
            if (error != null) { Spacer(Modifier.height(8.dp)); Notice(error!!) }
            Spacer(Modifier.height(14.dp))
            MainButton("امسح حسابي نهائيًا", {
                busy = true; error = null
                scope.launch(Dispatchers.Main) {
                    try {
                        val msg = app.api.deleteAccount(pass).message
                        app.forgetSession()
                        app.clearCart()
                        say(msg)
                        onDeleted()
                    } catch (e: ApiError) { error = e.message } finally { busy = false }
                }
            }, enabled = sure && pass.isNotBlank(), busy = busy, tag = "del-go")
            Spacer(Modifier.height(14.dp))
            Text(
                "تقدر كمان تمسحه من الموقع: ${config?.links?.deleteAccount ?: "badralden.com/delete-account"}",
                style = MaterialTheme.typography.bodySmall, color = Badr.InkSoft,
                modifier = Modifier.clickable { openUrl(ctx, config?.links?.deleteAccount ?: "https://badralden.com/delete-account") },
            )
        }
    }
}

/* ---------------- فرعينا ---------------- */

@Composable
fun BranchesScreen(onBack: () -> Unit) {
    val app = LocalApp.current
    val ctx = LocalContext.current
    val config by app.config.collectAsState()
    Column(Modifier.fillMaxSize()) {
        TopBar("فرعينا", onBack)
        Column(Modifier.fillMaxSize().verticalScroll(rememberScrollState()).navigationBarsPadding().padding(16.dp)) {
            config?.branches.orEmpty().forEach { b ->
                Panel {
                    Text("فرع ${b.name}", style = MaterialTheme.typography.titleLarge)
                    Spacer(Modifier.height(4.dp))
                    Text(b.area, style = MaterialTheme.typography.bodyMedium, color = Badr.InkSoft)
                    Spacer(Modifier.height(4.dp))
                    Text("مواعيدنا ${config?.hours?.text.orEmpty()}", style = MaterialTheme.typography.bodySmall, color = Badr.InkSoft)
                    Spacer(Modifier.height(12.dp))
                    Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                        if (b.map.isNotBlank()) GhostButton("🗺 الخريطة", { openUrl(ctx, b.map) })
                        config?.support?.phone?.let { ph -> GhostButton("📞 اتصل", { dial(ctx, ph) }) }
                    }
                }
                Spacer(Modifier.height(12.dp))
            }
        }
    }
}
