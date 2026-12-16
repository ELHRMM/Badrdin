package com.badralden.app.ui.screens

import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.PaddingValues
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.statusBarsPadding
import androidx.compose.foundation.lazy.LazyRow
import androidx.compose.foundation.lazy.grid.GridCells
import androidx.compose.foundation.lazy.grid.GridItemSpan
import androidx.compose.foundation.lazy.grid.LazyVerticalGrid
import androidx.compose.foundation.lazy.grid.items
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.Close
import androidx.compose.material.icons.filled.Search
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.OutlinedTextFieldDefaults
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.saveable.rememberSaveable
import androidx.compose.runtime.setValue
import androidx.compose.ui.Modifier
import androidx.compose.ui.platform.testTag
import androidx.compose.ui.text.input.ImeAction
import androidx.compose.ui.unit.dp
import com.badralden.app.ui.LocalApp
import com.badralden.app.ui.components.Empty
import com.badralden.app.ui.components.ErrorBox
import com.badralden.app.ui.components.GridSkeleton
import com.badralden.app.ui.components.LoadSwitch
import com.badralden.app.ui.components.enter
import androidx.compose.foundation.lazy.grid.itemsIndexed
import com.badralden.app.ui.components.ProductCard
import com.badralden.app.ui.theme.Badr
import kotlinx.coroutines.delay

@Composable
fun ShopScreen(
    initialCategory: String?,
    openProduct: (String) -> Unit,
    say: (String) -> Unit,
    onApiError: (Throwable) -> Boolean,
) {
    val app = LocalApp.current
    val branch by app.branch.collectAsState()
    val config by app.config.collectAsState()
    var cat by rememberSaveable { mutableStateOf(initialCategory) }
    var typed by rememberSaveable { mutableStateOf("") }
    var query by remember { mutableStateOf("") }

    // البحث بيستنى العميل يخلص كتابة قبل ما يسأل السيرفر
    LaunchedEffect(typed) { delay(350); query = typed.trim() }

    val cats = rememberLoader(Unit, onApiError = onApiError) { app.api.categories().categories }
    val list = rememberLoader(branch, cat, query, onApiError = onApiError) { app.api.products(branch, cat, query.ifBlank { null }).products }

    Column(Modifier.fillMaxSize()) {
        Column(Modifier.statusBarsPadding().padding(top = 12.dp)) {
            Text("كل الأصناف", style = MaterialTheme.typography.headlineSmall, modifier = Modifier.padding(horizontal = 20.dp))
            OutlinedTextField(
                value = typed,
                onValueChange = { if (it.length <= 40) typed = it },
                placeholder = { Text("دوّر على صنف… لب، كاجو، بن") },
                leadingIcon = { Icon(Icons.Filled.Search, null) },
                trailingIcon = { if (typed.isNotEmpty()) IconButton(onClick = { typed = "" }) { Icon(Icons.Filled.Close, "امسح") } },
                singleLine = true,
                keyboardOptions = KeyboardOptions(imeAction = ImeAction.Search),
                shape = RoundedCornerShape(14.dp),
                colors = OutlinedTextFieldDefaults.colors(
                    focusedBorderColor = Badr.Flame, unfocusedBorderColor = Badr.LineStrong,
                    focusedContainerColor = Badr.Paper, unfocusedContainerColor = Badr.Paper,
                ),
                modifier = Modifier.fillMaxWidth().padding(horizontal = 16.dp, vertical = 10.dp).testTag("search"),
            )
            val c = (cats.state as? Load.Ok)?.data.orEmpty()
            LazyRow(contentPadding = PaddingValues(horizontal = 16.dp), horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                item { Pill("الكل", cat == null, { cat = null }, tag = "cat-all") }
                items(c, key = { it.slug }) { k -> Pill(k.name, cat == k.slug, { cat = k.slug }, tag = "cat-${k.slug}") }
            }
        }

        LoadSwitch(list.state, Modifier.fillMaxSize(), loading = { GridSkeleton() }, error = { ErrorBox(it, list.reload) }) { data ->
            if (data.isEmpty()) {
                Empty("🔎", "مالقيناش حاجة", if (query.isNotBlank()) "جرّب كلمة تانية أو شيل البحث." else "القسم ده فاضي في الفرع ده دلوقتي.")
            } else {
                LazyVerticalGrid(
                    columns = GridCells.Adaptive(150.dp),
                    contentPadding = PaddingValues(16.dp),
                    horizontalArrangement = Arrangement.spacedBy(12.dp),
                    verticalArrangement = Arrangement.spacedBy(18.dp),
                    modifier = Modifier.fillMaxSize().testTag("grid"),
                ) {
                    item(span = { GridItemSpan(maxLineSpan) }) {
                        Text("${data.size} صنف", style = MaterialTheme.typography.labelMedium, color = Badr.InkSoft)
                    }
                    itemsIndexed(data, key = { _, it -> it.id }) { i, p ->
                        ProductCard(p, modifier = Modifier.enter(i), onOpen = { openProduct(p.slug) }, onQuickAdd = {
                            app.addToCart(p, p.defaultQty, config?.grindOptions?.firstOrNull()?.code)
                            say("اتضاف ${p.name} للسلة")
                        })
                    }
                }
            }
        }
    }
}
