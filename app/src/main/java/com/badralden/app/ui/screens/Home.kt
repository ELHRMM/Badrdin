package com.badralden.app.ui.screens

import androidx.compose.animation.animateColorAsState
import androidx.compose.animation.core.animateDpAsState
import androidx.compose.animation.core.spring
import androidx.compose.animation.core.tween
import androidx.compose.foundation.LocalIndication
import androidx.compose.foundation.interaction.MutableInteractionSource
import androidx.compose.material3.ExperimentalMaterial3Api
import androidx.compose.material3.pulltorefresh.PullToRefreshBox
import androidx.compose.material3.pulltorefresh.PullToRefreshDefaults
import androidx.compose.material3.pulltorefresh.rememberPullToRefreshState
import androidx.compose.runtime.remember
import com.badralden.app.ui.components.HomeSkeleton
import com.badralden.app.ui.components.enter
import com.badralden.app.ui.components.pressScale
import androidx.compose.foundation.Image
import androidx.compose.foundation.background
import androidx.compose.foundation.border
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.PaddingValues
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.aspectRatio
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
import androidx.compose.foundation.pager.HorizontalPager
import androidx.compose.foundation.pager.rememberPagerState
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
import androidx.compose.animation.core.animateFloatAsState
import androidx.compose.runtime.mutableStateMapOf
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.Brush
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.layout.ContentScale
import androidx.compose.ui.platform.testTag
import androidx.compose.ui.res.painterResource
import androidx.compose.ui.text.style.TextOverflow
import androidx.compose.ui.unit.dp
import coil.compose.AsyncImage
import com.badralden.app.R
import com.badralden.app.data.Banner
import com.badralden.app.data.Product
import com.badralden.app.ui.LocalApp
import com.badralden.app.ui.components.ErrorBox
import com.badralden.app.ui.components.ProductCard
import com.badralden.app.ui.components.SectionHeader
import com.badralden.app.ui.theme.Badr
import kotlinx.coroutines.delay

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun HomeScreen(
    openProduct: (String) -> Unit,
    openCategory: (String) -> Unit,
    openTrack: () -> Unit,
    openBranches: () -> Unit,
    say: (String) -> Unit,
    onApiError: (Throwable) -> Boolean,
) {
    val app = LocalApp.current
    val branch by app.branch.collectAsState()
    val config by app.config.collectAsState()
    val load = rememberLoader(branch, onApiError = onApiError) { app.api.home(branch) }

    val quickAdd: (Product) -> Unit = { p ->
        app.addToCart(p, p.defaultQty, config?.grindOptions?.firstOrNull()?.code)
        say("اتضاف ${p.name} (${p.weights.firstOrNull { it.qty == p.defaultQty }?.label ?: ""}) للسلة")
    }

    val ptr = rememberPullToRefreshState()
    PullToRefreshBox(
        isRefreshing = load.refreshing,
        onRefresh = load.refresh,
        state = ptr,
        modifier = Modifier.fillMaxSize(),
        indicator = {
            PullToRefreshDefaults.Indicator(
                state = ptr, isRefreshing = load.refreshing,
                containerColor = Badr.Paper, color = Badr.Flame,
                modifier = Modifier.align(Alignment.TopCenter).statusBarsPadding(),
            )
        },
    ) {
    LazyColumn(Modifier.fillMaxSize().testTag("home"), contentPadding = PaddingValues(bottom = 24.dp)) {
        item { HomeHeader(branch, config?.branches?.map { it.id to it.name } ?: emptyList(), onBranch = { app.setBranch(it) }) }

        when (val s = load.state) {
            Load.Loading -> item { HomeSkeleton() }
            is Load.Err -> item { ErrorBox(s.error, load.reload) }
            is Load.Ok -> {
                val home = s.data
                item {
                    val open = config?.open ?: home.open
                    Box(Modifier.enter(0)) { StatusStrip(open, config?.hours?.text.orEmpty(), app.branchInfo()?.short.orEmpty()) }
                }
                if (home.banners.isNotEmpty()) {
                    item { Box(Modifier.enter(1)) { Banners(home.banners, onTap = { b -> if (b.target.type == "category") openCategory(b.target.slug) else if (b.target.slug.isNotBlank()) openProduct(b.target.slug) }) } }
                }
                if (home.best.isNotEmpty()) {
                    item { Column(Modifier.enter(2)) { Spacer(Modifier.height(22.dp)); SectionHeader("الأكتر طلبًا") } }
                    item {
                        LazyRow(modifier = Modifier.enter(3), contentPadding = PaddingValues(horizontal = 20.dp), horizontalArrangement = Arrangement.spacedBy(14.dp)) {
                            items(home.best, key = { it.id }) { p ->
                                ProductCard(p, onOpen = { openProduct(p.slug) }, onQuickAdd = { quickAdd(p) }, modifier = Modifier.width(158.dp))
                            }
                        }
                    }
                }
                home.shelves.forEachIndexed { si, shelf ->
                    item(key = "shelf-${shelf.category.slug}") { Column(Modifier.enter(4 + si)) {
                        Spacer(Modifier.height(26.dp))
                        SectionHeader(shelf.category.name, action = if (shelf.total > shelf.items.size) "عرض الكل (${shelf.total})" else "عرض الكل", onAction = { openCategory(shelf.category.slug) })
                        Spacer(Modifier.height(6.dp))
                        Row(Modifier.fillMaxWidth().padding(horizontal = 16.dp), horizontalArrangement = Arrangement.spacedBy(10.dp)) {
                            shelf.items.take(3).forEach { p ->
                                ProductCard(p, onOpen = { openProduct(p.slug) }, onQuickAdd = { quickAdd(p) }, modifier = Modifier.weight(1f), compact = true)
                            }
                            repeat(3 - shelf.items.take(3).size) { Spacer(Modifier.weight(1f)) }
                        }
                    } }
                }
                item {
                    Row(Modifier.enter(6).fillMaxWidth().padding(start = 16.dp, end = 16.dp, top = 28.dp), horizontalArrangement = Arrangement.spacedBy(10.dp)) {
                        QuickTile("📦", "تابع طلبك", Modifier.weight(1f), openTrack)
                        QuickTile("📍", "فرعينا", Modifier.weight(1f), openBranches)
                    }
                }
            }
        }
    }
    }
}

@Composable
private fun HomeHeader(branch: Int, branches: List<Pair<Int, String>>, onBranch: (Int) -> Unit) {
    Column(
        Modifier
            .fillMaxWidth()
            .background(Brush.verticalGradient(listOf(Badr.Ink, Color(0xFF3F2417))))
            .statusBarsPadding()
            .padding(start = 20.dp, end = 20.dp, top = 14.dp, bottom = 18.dp),
    ) {
        Row(verticalAlignment = Alignment.CenterVertically) {
            Box(Modifier.size(46.dp).clip(CircleShape).background(Badr.Shell), contentAlignment = Alignment.Center) {
                Image(painterResource(R.drawable.splash_logo), null, Modifier.size(58.dp))
            }
            Spacer(Modifier.width(12.dp))
            Column {
                Text("محمصة بدر الدين", style = MaterialTheme.typography.titleLarge, color = Badr.Shell)
                Text("بنحمّص كل يوم على دفعات صغيرة", style = MaterialTheme.typography.bodySmall, color = Badr.Shell2.copy(alpha = 0.75f))
            }
        }
        if (branches.size > 1) {
            Spacer(Modifier.height(14.dp))
            Row(
                Modifier.clip(RoundedCornerShape(14.dp)).background(Badr.Shell.copy(alpha = 0.08f)).padding(4.dp),
                horizontalArrangement = Arrangement.spacedBy(4.dp),
            ) {
                branches.forEach { (id, name) ->
                    val on = id == branch
                    val bg by animateColorAsState(if (on) Badr.Shell else Color.Transparent, tween(260), label = "branchBg")
                    val fg by animateColorAsState(if (on) Badr.Ink else Badr.Shell2, tween(260), label = "branchFg")
                    Text(
                        "فرع $name",
                        style = MaterialTheme.typography.labelLarge,
                        color = fg,
                        modifier = Modifier
                            .clip(RoundedCornerShape(11.dp))
                            .background(bg)
                            .clickable { onBranch(id) }
                            .testTag("branch-$id")
                            .padding(horizontal = 16.dp, vertical = 8.dp),
                    )
                }
            }
        }
    }
}

@Composable
private fun StatusStrip(open: Boolean, hours: String, where: String) {
    // الحالة في سطر والمواعيد كاملة في سطر تحتها — مفيش حاجة بتتقص على الشاشات الصغيرة
    Column(Modifier.fillMaxWidth().padding(horizontal = 20.dp, vertical = 12.dp)) {
        Row(verticalAlignment = Alignment.CenterVertically) {
            Box(Modifier.size(9.dp).clip(CircleShape).background(if (open) Badr.Olive else Badr.Ember))
            Spacer(Modifier.width(8.dp))
            Text(
                if (open) "فاتحين دلوقتي" else "قافلين دلوقتي",
                style = MaterialTheme.typography.labelLarge, color = if (open) Badr.Olive else Badr.Ember,
                modifier = Modifier.weight(1f),
            )
            if (where.isNotBlank()) Text(where, style = MaterialTheme.typography.labelSmall, color = Badr.InkSoft, maxLines = 1, overflow = TextOverflow.Ellipsis)
        }
        if (hours.isNotBlank()) {
            Text(
                "مواعيدنا $hours",
                style = MaterialTheme.typography.labelMedium, color = Badr.InkSoft,
                modifier = Modifier.padding(start = 17.dp, top = 2.dp),
            )
        }
    }
}

/**
 * البانر بيتغيّر للي بعده كل ٥ ثواني — زي الموقع.
 * المقاس بياخد نسبة الصورة نفسها (عرض ÷ طول) علشان الصورة تظهر كاملة على أي شاشة من غير ما تتقص.
 */
@Composable
private fun Banners(list: List<Banner>, onTap: (Banner) -> Unit) {
    val pager = rememberPagerState { list.size }
    // نسبة كل صورة أول ما تتحمّل؛ لحد ما تتحمّل بنفترض ١٢٠٠×٤٠٠ (المقاس المقترح في لوحة الإدارة)
    val ratios = remember(list) { mutableStateMapOf<Int, Float>() }
    val target = (ratios.values.minOrNull() ?: 3f).coerceIn(1f, 4f)
    val ratio by animateFloatAsState(target, tween(280), label = "bannerRatio")
    LaunchedEffect(list.size) {
        if (list.size < 2) return@LaunchedEffect
        while (true) {
            delay(5000)
            pager.animateScrollToPage((pager.currentPage + 1) % list.size)
        }
    }
    Column {
        HorizontalPager(pager, contentPadding = PaddingValues(horizontal = 16.dp), pageSpacing = 10.dp, modifier = Modifier.testTag("banners")) { i ->
            val b = list[i]
            Box(
                Modifier.fillMaxWidth().aspectRatio(ratio).clip(RoundedCornerShape(22.dp)).background(Badr.Shell2).clickable { onTap(b) },
            ) {
                if (b.image != null) {
                    AsyncImage(
                        b.image, null, Modifier.fillMaxSize(), contentScale = ContentScale.Fit,
                        onSuccess = { st ->
                            val sz = st.painter.intrinsicSize
                            if (sz.width > 0f && sz.height > 0f && sz.width.isFinite() && sz.height.isFinite()) ratios[i] = sz.width / sz.height
                        },
                    )
                }
                if (b.title.isNotBlank() || b.subtitle.isNotBlank()) {
                    Column(
                        Modifier.fillMaxSize()
                            .background(Brush.verticalGradient(listOf(Color.Transparent, Badr.Ink.copy(alpha = 0.72f))))
                            .padding(18.dp),
                        verticalArrangement = Arrangement.Bottom,
                    ) {
                        if (b.title.isNotBlank()) Text(b.title, style = MaterialTheme.typography.titleLarge, color = Badr.Shell, maxLines = 2)
                        if (b.subtitle.isNotBlank()) Text(b.subtitle, style = MaterialTheme.typography.bodyMedium, color = Badr.Shell2, maxLines = 2)
                    }
                }
            }
        }
        if (list.size > 1) {
            Row(Modifier.fillMaxWidth().padding(top = 10.dp), horizontalArrangement = Arrangement.Center) {
                repeat(list.size) { i ->
                    val on = i == pager.currentPage
                    val w by animateDpAsState(if (on) 18.dp else 7.dp, spring(dampingRatio = 0.7f, stiffness = 500f), label = "dotW")
                    val c by animateColorAsState(if (on) Badr.Flame else Badr.LineStrong, tween(240), label = "dotC")
                    Box(Modifier.padding(3.dp).size(w, 7.dp).clip(CircleShape).background(c))
                }
            }
        }
    }
}

@Composable
private fun QuickTile(icon: String, label: String, modifier: Modifier, onClick: () -> Unit) {
    val source = remember { MutableInteractionSource() }
    Row(
        modifier.pressScale(source).clip(RoundedCornerShape(18.dp)).background(Badr.Paper).border(1.dp, Badr.Line, RoundedCornerShape(18.dp))
            .clickable(interactionSource = source, indication = LocalIndication.current, onClick = onClick).padding(16.dp),
        verticalAlignment = Alignment.CenterVertically,
    ) {
        Text(icon, style = MaterialTheme.typography.titleLarge)
        Spacer(Modifier.width(10.dp))
        Text(label, style = MaterialTheme.typography.titleSmall)
    }
}
