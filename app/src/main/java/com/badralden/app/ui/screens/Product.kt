package com.badralden.app.ui.screens

import com.badralden.app.ui.components.rememberEnableNotifications
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.ExperimentalLayoutApi
import androidx.compose.foundation.layout.FlowRow
import androidx.compose.foundation.layout.PaddingValues
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.aspectRatio
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.navigationBarsPadding
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.lazy.LazyRow
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.foundation.verticalScroll
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.SnackbarDuration
import androidx.compose.material3.SnackbarResult
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.rememberCoroutineScope
import androidx.compose.runtime.saveable.rememberSaveable
import androidx.compose.runtime.setValue
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.ui.platform.LocalView
import com.badralden.app.ui.components.LoadSwitch
import com.badralden.app.ui.components.ProductSkeleton
import com.badralden.app.ui.components.confirmTick
import kotlinx.coroutines.delay
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.platform.testTag
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.unit.dp
import com.badralden.app.data.ApiError
import com.badralden.app.data.Product
import com.badralden.app.ui.LocalApp
import com.badralden.app.ui.LocalSnack
import com.badralden.app.ui.components.ErrorBox
import com.badralden.app.ui.components.Field
import com.badralden.app.ui.components.GhostButton
import com.badralden.app.ui.components.MainButton
import com.badralden.app.ui.components.Panel
import com.badralden.app.ui.components.ProductArt
import com.badralden.app.ui.components.ProductCard
import com.badralden.app.ui.components.SaleBadge
import com.badralden.app.ui.components.SectionHeader
import com.badralden.app.ui.components.TopBar
import com.badralden.app.ui.theme.Badr
import com.badralden.app.util.money
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.launch

@Composable
fun ProductScreen(
    slug: String,
    onBack: () -> Unit,
    openProduct: (String) -> Unit,
    openCart: () -> Unit,
    openSubscribe: (String) -> Unit,
    say: (String) -> Unit,
    onApiError: (Throwable) -> Boolean,
) {
    val app = LocalApp.current
    val branch by app.branch.collectAsState()
    val load = rememberLoader(slug, branch, onApiError = onApiError) { app.api.product(branch, slug) }

    Column(Modifier.fillMaxSize()) {
        TopBar((load.state as? Load.Ok)?.data?.product?.name ?: "", onBack)
        LoadSwitch(load.state, Modifier.fillMaxSize(), loading = { ProductSkeleton() }, error = { ErrorBox(it, load.reload) }) { d ->
            ProductBody(d.product, d.related, openProduct, openCart, openSubscribe, say)
        }
    }
}

@OptIn(ExperimentalLayoutApi::class)
@Composable
private fun ProductBody(p: Product, related: List<Product>, openProduct: (String) -> Unit, openCart: () -> Unit, openSubscribe: (String) -> Unit, say: (String) -> Unit) {
    val app = LocalApp.current
    val config by app.config.collectAsState()
    val snack = LocalSnack.current
    val scope = rememberCoroutineScope()
    val grinds = config?.grindOptions.orEmpty()

    var qty by rememberSaveable(p.id) { mutableStateOf(p.defaultQty) }
    var grind by rememberSaveable(p.id) { mutableStateOf(grinds.firstOrNull()?.code) }
    val chosen = p.weights.firstOrNull { it.qty == qty }
    val view = LocalView.current
    var added by remember { mutableStateOf(false) }
    LaunchedEffect(added) { if (added) { delay(1600); added = false } }

    Column(Modifier.fillMaxSize().verticalScroll(rememberScrollState()).navigationBarsPadding()) {
        ProductArt(p.image, p.mark, Modifier.fillMaxWidth().padding(horizontal = 16.dp).aspectRatio(1.25f), medal = 150.dp, dim = !p.inStock)
        Column(Modifier.padding(20.dp)) {
            if (p.category.name.isNotBlank()) Text(p.category.name, style = MaterialTheme.typography.labelMedium, color = Badr.InkSoft)
            Text(p.name, style = MaterialTheme.typography.headlineMedium, modifier = Modifier.testTag("product-name"))
            if (p.blurb.isNotBlank()) {
                Spacer(Modifier.height(6.dp))
                Text(p.blurb, style = MaterialTheme.typography.bodyLarge, color = Badr.InkSoft)
            }
            Spacer(Modifier.height(10.dp))
            if (p.salePercent > 0) { SaleBadge(p.salePercent); Spacer(Modifier.height(6.dp)) }
            Row(verticalAlignment = Alignment.Bottom) {
                Text(money(p.price), style = MaterialTheme.typography.headlineSmall, color = if (p.priceBefore != null) Badr.Ember else Badr.Ink)
                Spacer(Modifier.width(6.dp))
                Text(p.unitLabel, style = MaterialTheme.typography.bodyMedium, color = Badr.InkSoft, modifier = Modifier.padding(bottom = 3.dp))
                if (p.priceBefore != null) {
                    Spacer(Modifier.width(8.dp))
                    Text(money(p.priceBefore), style = MaterialTheme.typography.bodyMedium.copy(textDecoration = androidx.compose.ui.text.style.TextDecoration.LineThrough), color = Badr.InkSoft, modifier = Modifier.padding(bottom = 3.dp).testTag("pdp-was"))
                }
            }
            Spacer(Modifier.height(18.dp))

            if (p.inStock) {
                Panel {
                    Text(if (p.unit == "piece") "العدد" else "الوزن", style = MaterialTheme.typography.titleSmall)
                    Spacer(Modifier.height(10.dp))
                    FlowRow(horizontalArrangement = Arrangement.spacedBy(8.dp), verticalArrangement = Arrangement.spacedBy(8.dp)) {
                        p.weights.forEach { w ->
                            Pill(w.label, qty == w.qty, { qty = w.qty }, enabled = w.available, sub = money(w.price), tag = "w-${w.qty}")
                        }
                    }
                    if (p.grind && grinds.isNotEmpty()) {
                        Spacer(Modifier.height(16.dp))
                        Text("الطحن", style = MaterialTheme.typography.titleSmall)
                        Spacer(Modifier.height(10.dp))
                        FlowRow(horizontalArrangement = Arrangement.spacedBy(8.dp), verticalArrangement = Arrangement.spacedBy(8.dp)) {
                            grinds.forEach { g -> Pill(g.label, grind == g.code, { grind = g.code }, tag = "g-${g.code}") }
                        }
                    }
                    Spacer(Modifier.height(18.dp))
                    MainButton(
                        if (chosen != null) "أضف للسلة — ${money(chosen.price)}" else "أضف للسلة",
                        onClick = {
                            if (chosen == null || !chosen.available) return@MainButton
                            app.addToCart(p, qty, grind)
                            view.confirmTick()
                            added = true
                            scope.launch(Dispatchers.Main) {
                                snack.currentSnackbarData?.dismiss()
                                val r = snack.showSnackbar("اتضاف ${p.name} (${chosen.label})", actionLabel = "روح للسلة", duration = SnackbarDuration.Short)
                                if (r == SnackbarResult.ActionPerformed) openCart()
                            }
                        },
                        enabled = chosen?.available == true,
                        tag = "add-to-cart",
                        doneText = if (added) "اتضافت للسلة" else null,
                    )
                    val growth = config?.growth
                    if (growth?.subOn == true) {
                        Spacer(Modifier.height(10.dp))
                        GhostButton(
                            "🔁 اشترك ويوصلك لوحده" + if (growth.subDiscount > 0) " — وفّر ${growth.subDiscount}٪" else "",
                            { openSubscribe(p.slug) },
                            modifier = Modifier.fillMaxWidth(),
                            tag = "open-subscribe",
                        )
                    }
                }
            } else {
                StockAlert(p, say)
            }
        }

        if (related.isNotEmpty()) {
            SectionHeader("من نفس القسم")
            Spacer(Modifier.height(6.dp))
            LazyRow(contentPadding = PaddingValues(horizontal = 16.dp), horizontalArrangement = Arrangement.spacedBy(12.dp)) {
                items(related, key = { it.id }) { r ->
                    ProductCard(r, onOpen = { openProduct(r.slug) }, onQuickAdd = null, modifier = Modifier.width(150.dp), compact = true)
                }
            }
            Spacer(Modifier.height(24.dp))
        }
    }
}

/** الصنف خلص: نسجّل رقم العميل ونبعتله أول ما يرجع. */
@Composable
private fun StockAlert(p: Product, say: (String) -> Unit) {
    val app = LocalApp.current
    val scope = rememberCoroutineScope()
    var phone by rememberSaveable { mutableStateOf("") }
    var busy by remember { mutableStateOf(false) }
    var error by remember { mutableStateOf<String?>(null) }
    val available by app.pushAvailable.collectAsState()
    var pushBusy by remember { mutableStateOf(false) }
    val enable = rememberEnableNotifications { ok ->
        if (!ok) { say("فعّل الإشعارات من إعدادات الموبايل، أو سيب رقمك."); return@rememberEnableNotifications }
        val t = app.pushTokenForUse() ?: return@rememberEnableNotifications
        pushBusy = true
        scope.launch(Dispatchers.Main) {
            try {
                say(app.api.stockAlert(p.id, app.branch.value, "", t).message)
            } catch (e: ApiError) {
                say(e.message)
            } finally {
                pushBusy = false
            }
        }
    }
    Panel {
        Text("خلص من الفرع ده دلوقتي", style = MaterialTheme.typography.titleMedium, color = Badr.Ember)
        Spacer(Modifier.height(6.dp))
        if (available) {
            Text("أول ما يرجع يوصلك إشعار على طول.", style = MaterialTheme.typography.bodyMedium, color = Badr.InkSoft)
            Spacer(Modifier.height(12.dp))
            MainButton("🔔 ابعتلي إشعار لما يرجع", enable, busy = pushBusy, tag = "alert-push")
            Spacer(Modifier.height(14.dp))
            Text("أو سيب رقمك ونبعتلك رسالة:", style = MaterialTheme.typography.bodySmall, color = Badr.InkSoft)
        } else {
            Text("سيب رقمك وأول ما يرجع هنبعتلك رسالة.", style = MaterialTheme.typography.bodyMedium, color = Badr.InkSoft)
        }
        Spacer(Modifier.height(12.dp))
        Field(phone, { phone = it }, "رقم الموبايل", error = error, keyboard = KeyboardType.Phone, maxLength = 20)
        GhostButton("نبّهني لما يرجع", onClick = {
            busy = true; error = null
            scope.launch(Dispatchers.Main) {
                try {
                    say(app.api.stockAlert(p.id, app.branch.value, phone, app.pushTokenForUse()).message)
                } catch (e: ApiError) {
                    error = e.message
                } finally {
                    busy = false
                }
            }
        }, enabled = !busy && phone.isNotBlank(), modifier = Modifier.fillMaxWidth())
    }
}
