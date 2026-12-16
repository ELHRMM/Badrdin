package com.badralden.app.ui.screens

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
import com.badralden.app.ui.components.Loading
import com.badralden.app.ui.components.ProductCard
import com.badralden.app.ui.components.SectionHeader
import com.badralden.app.ui.theme.Badr
import kotlinx.coroutines.delay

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

    LazyColumn(Modifier.fillMaxSize().testTag("home"), contentPadding = PaddingValues(bottom = 24.dp)) {
        item { HomeHeader(branch, config?.branches?.map { it.id to it.name } ?: emptyList(), onBranch = { app.setBranch(it) }) }

        when (val s = load.state) {
            Load.Loading -> item { Loading() }
            is Load.Err -> item { ErrorBox(s.error, load.reload) }
            is Load.Ok -> {
                val home = s.data
                item {
                    val open = config?.open ?: home.open
                    StatusStrip(open, config?.hours?.text.orEmpty(), app.branchInfo()?.short.orEmpty())
                }
                if (home.banners.isNotEmpty()) {
                    item { Banners(home.banners, onTap = { b -> if (b.target.type == "category") openCategory(b.target.slug) else if (b.target.slug.isNotBlank()) openProduct(b.target.slug) }) }
                }
                if (home.best.isNotEmpty()) {
                    item { Column { Spacer(Modifier.height(22.dp)); SectionHeader("الأكتر طلبًا") } }
                    item {
                        LazyRow(contentPadding = PaddingValues(horizontal = 20.dp), horizontalArrangement = Arrangement.spacedBy(14.dp)) {
                            items(home.best, key = { it.id }) { p ->
                                ProductCard(p, onOpen = { openProduct(p.slug) }, onQuickAdd = { quickAdd(p) }, modifier = Modifier.width(158.dp))
                            }
                        }
                    }
                }
                home.shelves.forEach { shelf ->
                    item(key = "shelf-${shelf.category.slug}") { Column {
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
                    Row(Modifier.fillMaxWidth().padding(start = 16.dp, end = 16.dp, top = 28.dp), horizontalArrangement = Arrangement.spacedBy(10.dp)) {
                        QuickTile("📦", "تابع طلبك", Modifier.weight(1f), openTrack)
                        QuickTile("📍", "فرعينا", Modifier.weight(1f), openBranches)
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
                    Text(
                        "فرع $name",
                        style = MaterialTheme.typography.labelLarge,
                        color = if (on) Badr.Ink else Badr.Shell2,
                        modifier = Modifier
                            .clip(RoundedCornerShape(11.dp))
                            .background(if (on) Badr.Shell else Color.Transparent)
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
    Row(
        Modifier.fillMaxWidth().padding(horizontal = 20.dp, vertical = 12.dp),
        verticalAlignment = Alignment.CenterVertically,
    ) {
        Box(Modifier.size(9.dp).clip(CircleShape).background(if (open) Badr.Olive else Badr.Ember))
        Spacer(Modifier.width(8.dp))
        Text(
            (if (open) "فاتحين دلوقتي" else "قافلين دلوقتي") + (if (hours.isNotBlank()) " — $hours" else ""),
            style = MaterialTheme.typography.labelMedium, color = Badr.InkSoft, maxLines = 1, overflow = TextOverflow.Ellipsis,
            modifier = Modifier.weight(1f),
        )
        if (where.isNotBlank()) Text(where, style = MaterialTheme.typography.labelSmall, color = Badr.InkSoft, maxLines = 1)
    }
}

/** البانر بيتغيّر للي بعده كل ٥ ثواني — زي الموقع. */
@Composable
private fun Banners(list: List<Banner>, onTap: (Banner) -> Unit) {
    val pager = rememberPagerState { list.size }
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
                Modifier.fillMaxWidth().aspectRatio(16f / 8f).clip(RoundedCornerShape(22.dp)).background(Badr.Shell2).clickable { onTap(b) },
            ) {
                if (b.image != null) {
                    AsyncImage(b.image, null, Modifier.fillMaxSize(), contentScale = ContentScale.Crop)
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
                    Box(
                        Modifier.padding(3.dp).size(if (i == pager.currentPage) 18.dp else 7.dp, 7.dp)
                            .clip(CircleShape).background(if (i == pager.currentPage) Badr.Flame else Badr.LineStrong),
                    )
                }
            }
        }
    }
}

@Composable
private fun QuickTile(icon: String, label: String, modifier: Modifier, onClick: () -> Unit) {
    Row(
        modifier.clip(RoundedCornerShape(18.dp)).background(Badr.Paper).border(1.dp, Badr.Line, RoundedCornerShape(18.dp))
            .clickable(onClick = onClick).padding(16.dp),
        verticalAlignment = Alignment.CenterVertically,
    ) {
        Text(icon, style = MaterialTheme.typography.titleLarge)
        Spacer(Modifier.width(10.dp))
        Text(label, style = MaterialTheme.typography.titleSmall)
    }
}
