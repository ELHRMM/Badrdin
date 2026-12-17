package com.badralden.app.ui.screens

import androidx.compose.animation.AnimatedContent
import androidx.compose.animation.animateColorAsState
import androidx.compose.animation.core.animateFloatAsState
import androidx.compose.foundation.layout.fillMaxHeight
import androidx.compose.foundation.shape.CircleShape
import com.badralden.app.ui.components.Motion
import androidx.compose.animation.core.VisibilityThreshold
import androidx.compose.animation.core.spring
import androidx.compose.animation.core.tween
import androidx.compose.ui.unit.IntOffset
import com.badralden.app.ui.components.ListSkeleton
import com.badralden.app.ui.components.RollingText
import androidx.compose.foundation.background
import androidx.compose.foundation.border
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.PaddingValues
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.layout.statusBarsPadding
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.LazyRow
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.KeyboardArrowDown
import androidx.compose.material3.DropdownMenu
import androidx.compose.material3.DropdownMenuItem
import androidx.compose.material3.Icon
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.saveable.rememberSaveable
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.draw.drawBehind
import androidx.compose.ui.platform.testTag
import androidx.compose.ui.text.style.TextOverflow
import androidx.compose.ui.unit.dp
import com.badralden.app.data.ApiError
import com.badralden.app.data.QuoteData
import com.badralden.app.data.QuoteLine
import com.badralden.app.ui.LocalApp
import com.badralden.app.ui.components.Empty
import com.badralden.app.ui.components.ErrorBox
import com.badralden.app.ui.components.Field
import com.badralden.app.ui.components.GhostButton
import com.badralden.app.ui.components.MainButton
import com.badralden.app.ui.components.Notice
import com.badralden.app.ui.components.Panel
import com.badralden.app.ui.components.ProductArt
import com.badralden.app.ui.components.ProductCard
import com.badralden.app.ui.components.SectionHeader
import com.badralden.app.ui.components.SumRow
import com.badralden.app.ui.theme.Badr
import com.badralden.app.util.money
import kotlinx.coroutines.delay

@Composable
fun CartScreen(
    openProduct: (String) -> Unit,
    openShop: () -> Unit,
    checkout: () -> Unit,
    say: (String) -> Unit,
    onApiError: (Throwable) -> Boolean,
) {
    val app = LocalApp.current
    val cart by app.cart.collectAsState()
    val branch by app.branch.collectAsState()
    val coupon by app.coupon.collectAsState()
    val config by app.config.collectAsState()

    var quote by remember { mutableStateOf<QuoteData?>(null) }
    var error by remember { mutableStateOf<Throwable?>(null) }
    var tick by remember { mutableStateOf(0) }
    var notes by remember { mutableStateOf<List<String>>(emptyList()) }

    // كل تغيير في السلة = حسبة جديدة من السيرفر (الأسعار مابتتحسبش على الموبايل)
    LaunchedEffect(cart, coupon, branch, tick) {
        if (cart.isEmpty()) { quote = null; error = null; return@LaunchedEffect }
        delay(200)
        try {
            val q = app.api.quote(branch, cart, coupon, "delivery", null, null)
            error = null
            if (q.issues.isNotEmpty()) {
                notes = q.issues.map { it.message }
                app.applyIssues(q.issues)
            }
            if (coupon.isNotBlank() && q.totals.couponError != null) {
                say(q.totals.couponError)
                app.setCoupon("")
            }
            quote = q
        } catch (e: Exception) {
            if (e is kotlinx.coroutines.CancellationException) throw e
            if (!onApiError(e)) error = e
        }
    }

    if (cart.isEmpty()) {
        Column(Modifier.fillMaxSize().statusBarsPadding()) {
            Text("السلة", style = MaterialTheme.typography.headlineSmall, modifier = Modifier.padding(20.dp))
            Empty("🧺", "السلة فاضية", "اختار أصنافك من المحمصة وهتلاقيها هنا.", modifier = Modifier.testTag("cart-empty")) {
                MainButton("اتفرّج على الأصناف", openShop, Modifier.width(240.dp))
            }
        }
        return
    }

    val q = quote
    val paused = q?.ordersPaused == true || config?.ordersPaused == true
    Column(Modifier.fillMaxSize()) {
        LazyColumn(Modifier.fillMaxWidth().weight(1f).testTag("cart"), contentPadding = PaddingValues(bottom = 20.dp)) {
            item {
                Row(Modifier.statusBarsPadding().padding(20.dp), verticalAlignment = Alignment.CenterVertically) {
                    Text("السلة", style = MaterialTheme.typography.headlineSmall, modifier = Modifier.weight(1f))
                    Text("فرع ${app.branchInfo()?.name.orEmpty()}", style = MaterialTheme.typography.labelMedium, color = Badr.InkSoft)
                }
            }
            if (notes.isNotEmpty()) {
                item { Column(Modifier.padding(horizontal = 16.dp)) { notes.forEach { Notice(it); Spacer(Modifier.height(6.dp)) } } }
            }
            when {
                error != null && q == null -> item { ErrorBox(error!!, { tick++ }) }
                q == null -> item { ListSkeleton(2) }
                else -> {
                    val freeOver = config?.freeDeliveryOver ?: 0
                    if (freeOver > 0) {
                        item(key = "free-bar") { FreeDeliveryBar(q.totals.subtotal - q.totals.discount, freeOver) }
                    }
                    items(q.lines, key = { it.product.id }) { line ->
                        CartLine(
                            line, config?.grindOptions.orEmpty(), openProduct,
                            Modifier.animateItem(fadeInSpec = tween(260), placementSpec = spring(dampingRatio = 0.85f, stiffness = 420f, visibilityThreshold = IntOffset.VisibilityThreshold), fadeOutSpec = tween(180)),
                        )
                    }
                    if (q.with.isNotEmpty()) {
                        item { Column { Spacer(Modifier.height(18.dp)); SectionHeader("ناس كتير بتاخد معاه") } }
                        item {
                            LazyRow(contentPadding = PaddingValues(horizontal = 16.dp, vertical = 8.dp), horizontalArrangement = Arrangement.spacedBy(12.dp)) {
                                items(q.with, key = { it.id }) { p ->
                                    ProductCard(p, onOpen = { openProduct(p.slug) }, onQuickAdd = {
                                        app.addToCart(p, p.defaultQty, config?.grindOptions?.firstOrNull()?.code)
                                        say("اتضاف ${p.name}")
                                    }, modifier = Modifier.width(150.dp), compact = true)
                                }
                            }
                        }
                    }
                    item { CouponBox() }
                    item { Totals(q) }
                }
            }
        }

        // الإجمالي وزرار الطلب ثابتين تحت — مش محتاج تنزل تدوّر عليهم
        if (q != null) {
            Column(
                Modifier.fillMaxWidth().background(Badr.Paper)
                    .drawBehind { drawLine(Badr.Line, androidx.compose.ui.geometry.Offset(0f, 0f), androidx.compose.ui.geometry.Offset(size.width, 0f), 1.dp.toPx()) }
                    .padding(horizontal = 16.dp, vertical = 12.dp),
            ) {
                if (paused) {
                    Notice("الفرع قافل دلوقتي. بناخد الطلبات ${config?.hours?.text.orEmpty()}.")
                    Spacer(Modifier.height(8.dp))
                } else if (!q.totals.meetsMin) {
                    Notice("أقل طلب ${money(q.totals.minOrder)}. زوّد شوية وكمّل.", tone = Badr.FlameDeep)
                    Spacer(Modifier.height(8.dp))
                }
                Row(verticalAlignment = Alignment.CenterVertically) {
                    Column(Modifier.weight(1f)) {
                        Text("الإجمالي", style = MaterialTheme.typography.labelMedium, color = Badr.InkSoft)
                        RollingText(money(q.totals.subtotal - q.totals.discount), style = MaterialTheme.typography.titleLarge, color = Badr.FlameDeep)
                        Text("+ التوصيل", style = MaterialTheme.typography.labelSmall, color = Badr.InkSoft)
                    }
                    MainButton(
                        "كمّل الطلب", checkout,
                        modifier = Modifier.width(190.dp),
                        enabled = q.lines.isNotEmpty() && q.totals.meetsMin && !paused,
                        tag = "go-checkout",
                    )
                }
            }
        }
    }
}

@Composable
private fun CartLine(line: QuoteLine, grinds: List<com.badralden.app.data.GrindOption>, openProduct: (String) -> Unit, modifier: Modifier = Modifier) {
    val app = LocalApp.current
    val p = line.product
    Row(
        modifier.fillMaxWidth().padding(horizontal = 16.dp, vertical = 6.dp)
            .clip(RoundedCornerShape(18.dp)).background(Badr.Paper).border(1.dp, Badr.Line, RoundedCornerShape(18.dp))
            .padding(12.dp)
            .testTag("line-${p.slug}"),
        verticalAlignment = Alignment.Top,
    ) {
        ProductArt(p.image, p.mark, Modifier.size(76.dp).clickable { openProduct(p.slug) }, medal = 54.dp)
        Spacer(Modifier.width(12.dp))
        Column(Modifier.weight(1f)) {
            Row(verticalAlignment = Alignment.Top) {
                Text(p.name, style = MaterialTheme.typography.titleMedium, maxLines = 2, overflow = TextOverflow.Ellipsis, modifier = Modifier.weight(1f))
                RollingText(money(line.amount), style = MaterialTheme.typography.titleSmall, color = Badr.Ink)
            }
            Spacer(Modifier.height(8.dp))
            Row(horizontalArrangement = Arrangement.spacedBy(8.dp), verticalAlignment = Alignment.CenterVertically) {
                Picker(
                    label = line.label,
                    options = p.weights.filter { it.available || it.qty == line.qty }.map { it.qty.toString() to "${it.label} — ${money(it.price)}" },
                    onPick = { app.setQty(p.id, it.toInt()) },
                    tag = "qty-${p.slug}",
                )
                if (p.grind && grinds.isNotEmpty()) {
                    Picker(
                        label = line.grindLabel ?: "الطحن",
                        options = grinds.map { it.code to it.label },
                        onPick = { app.setGrind(p.id, it) },
                        tag = "grind-${p.slug}",
                    )
                }
            }
            Spacer(Modifier.height(4.dp))
            Text(
                "🗑 شيله",
                style = MaterialTheme.typography.labelMedium,
                color = Badr.Ember,
                modifier = Modifier.clip(RoundedCornerShape(8.dp)).clickable { app.remove(p.id) }.padding(vertical = 6.dp, horizontal = 4.dp).testTag("remove-${p.slug}"),
            )
        }
    }
}

@Composable
private fun Picker(label: String, options: List<Pair<String, String>>, onPick: (String) -> Unit, tag: String) {
    var open by remember { mutableStateOf(false) }
    Box {
        Row(
            Modifier.clip(RoundedCornerShape(12.dp)).border(1.dp, Badr.LineStrong, RoundedCornerShape(12.dp))
                .clickable { open = true }.padding(start = 12.dp, end = 6.dp, top = 6.dp, bottom = 6.dp).testTag(tag),
            verticalAlignment = Alignment.CenterVertically,
        ) {
            Text(label, style = MaterialTheme.typography.labelLarge, maxLines = 1)
            Icon(Icons.Filled.KeyboardArrowDown, null, Modifier.size(18.dp), tint = Badr.InkSoft)
        }
        DropdownMenu(open, onDismissRequest = { open = false }, containerColor = Badr.Paper) {
            options.forEach { (key, text) ->
                DropdownMenuItem(text = { Text(text) }, onClick = { open = false; onPick(key) })
            }
        }
    }
}

@Composable
private fun CouponBox() {
    val app = LocalApp.current
    val coupon by app.coupon.collectAsState()
    var code by rememberSaveable { mutableStateOf("") }
    Column(Modifier.padding(horizontal = 16.dp, vertical = 10.dp)) {
        if (coupon.isNotBlank()) {
            Row(verticalAlignment = Alignment.CenterVertically) {
                Text("كود الخصم: $coupon", style = MaterialTheme.typography.labelLarge, color = Badr.Olive, modifier = Modifier.weight(1f))
                Text("شيله", color = Badr.Ember, style = MaterialTheme.typography.labelLarge,
                    modifier = Modifier.clip(RoundedCornerShape(8.dp)).clickable { app.setCoupon("") }.padding(8.dp))
            }
        } else {
            Row(verticalAlignment = Alignment.CenterVertically) {
                Field(code, { code = it.uppercase().filter { c -> c.isLetterOrDigit() || c == '-' || c == '_' } }, "عندك كود خصم؟", modifier = Modifier.weight(1f), maxLength = 24, tag = "coupon")
                Spacer(Modifier.width(8.dp))
                GhostButton("طبّق", { if (code.isNotBlank()) app.setCoupon(code.trim()) }, modifier = Modifier.padding(bottom = 12.dp))
            }
        }
    }
}

@Composable
private fun Totals(q: QuoteData) {
    val app = LocalApp.current
    val config by app.config.collectAsState()
    val t = q.totals
    Column(Modifier.padding(horizontal = 16.dp, vertical = 6.dp)) {
        Panel {
            SumRow("المجموع", money(t.subtotal))
            if (t.discount > 0) SumRow("الخصم${t.coupon?.let { " (${it.label})" } ?: ""}", "− ${money(t.discount)}", color = Badr.Olive)
            val range = config?.deliveryRange
            val freeOver = config?.freeDeliveryOver ?: 0
            SumRow(
                "التوصيل",
                when {
                    freeOver > 0 && t.subtotal - t.discount >= freeOver -> "مجاني"
                    range != null && range.min != range.max -> "من ${money(range.min)} لـ ${money(range.max)}"
                    range != null -> money(range.min)
                    else -> "حسب مكانك"
                },
            )
            Spacer(Modifier.height(6.dp))
            SumRow("الإجمالي من غير التوصيل", money(t.subtotal - t.discount), strong = true)
            Text("سعر التوصيل بيتحسب بالظبط من مكانك في الخطوة الجاية — أو استلم من الفرع ببلاش.", style = MaterialTheme.typography.bodySmall, color = Badr.InkSoft)
        }
    }
}


/**
 * «فاضلك كذا وتوصيلك يبقى ببلاش» — الشريط بيتملي بحركة كل ما السلة تكبر،
 * ويقلب أخضر أول ما يوصل.
 */
@Composable
private fun FreeDeliveryBar(amount: Int, freeOver: Int) {
    val reached = amount >= freeOver
    val target = (amount.toFloat() / freeOver).coerceIn(0f, 1f)
    val progress by animateFloatAsState(target, tween(700, easing = Motion.Emphasized), label = "freeBar")
    val color by animateColorAsState(if (reached) Badr.Olive else Badr.Flame, tween(300), label = "freeBarColor")
    Column(
        Modifier.padding(horizontal = 16.dp, vertical = 4.dp).fillMaxWidth()
            .clip(RoundedCornerShape(16.dp)).background(Badr.Shell2).padding(14.dp)
            .testTag("free-bar"),
    ) {
        AnimatedContent(reached, label = "freeText") { done ->
            if (done) {
                Text("🎉 التوصيل بقى ببلاش", style = MaterialTheme.typography.titleSmall, color = Badr.Olive)
            } else {
                Row(verticalAlignment = Alignment.CenterVertically) {
                    Text("فاضلك ", style = MaterialTheme.typography.bodyMedium, color = Badr.Ink)
                    RollingText(money(freeOver - amount), MaterialTheme.typography.titleSmall, Badr.FlameDeep)
                    Text(" وتوصيلك يبقى ببلاش", style = MaterialTheme.typography.bodyMedium, color = Badr.Ink)
                }
            }
        }
        Spacer(Modifier.height(8.dp))
        Box(Modifier.fillMaxWidth().height(8.dp).clip(CircleShape).background(Badr.Ink.copy(alpha = 0.1f))) {
            Box(Modifier.fillMaxWidth(progress).fillMaxHeight().clip(CircleShape).background(color))
        }
    }
}
