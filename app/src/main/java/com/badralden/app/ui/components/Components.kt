package com.badralden.app.ui.components

import androidx.compose.animation.AnimatedContent
import androidx.compose.animation.SizeTransform
import androidx.compose.animation.animateColorAsState
import androidx.compose.animation.core.spring
import androidx.compose.animation.core.tween
import androidx.compose.animation.fadeIn
import androidx.compose.animation.fadeOut
import androidx.compose.animation.scaleIn
import androidx.compose.animation.scaleOut
import androidx.compose.animation.slideInVertically
import androidx.compose.animation.slideOutVertically
import androidx.compose.animation.togetherWith
import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.LocalIndication
import androidx.compose.foundation.interaction.MutableInteractionSource
import androidx.compose.material.icons.filled.Check
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.platform.LocalView
import kotlinx.coroutines.delay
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
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.filled.ArrowBack
import androidx.compose.material.icons.filled.Add
import androidx.compose.material.icons.filled.Refresh
import androidx.compose.material3.Button
import androidx.compose.material3.ButtonDefaults
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedButton
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.OutlinedTextFieldDefaults
import androidx.compose.material3.Surface
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.draw.drawBehind
import androidx.compose.ui.geometry.Offset
import androidx.compose.ui.graphics.Brush
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.layout.ContentScale
import androidx.compose.ui.platform.testTag
import androidx.compose.ui.semantics.contentDescription
import androidx.compose.ui.semantics.semantics
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.ImeAction
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.text.input.PasswordVisualTransformation
import androidx.compose.ui.text.input.VisualTransformation
import androidx.compose.ui.text.style.TextAlign
import androidx.compose.ui.text.style.TextOverflow
import androidx.compose.ui.unit.Dp
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import coil.compose.SubcomposeAsyncImage
import com.badralden.app.data.ApiError
import com.badralden.app.data.Product
import com.badralden.app.ui.theme.Badr
import com.badralden.app.ui.theme.Display
import com.badralden.app.util.money

/** صورة المنتج، ولو مفيش صورة: ميدالية فيها أول كلمة من الاسم — زي الموقع. */
@Composable
fun ProductArt(image: String?, mark: String, modifier: Modifier = Modifier, medal: Dp = 96.dp, dim: Boolean = false) {
    Box(
        modifier
            .clip(RoundedCornerShape(topStart = 18.dp, topEnd = 18.dp, bottomStart = 6.dp, bottomEnd = 6.dp))
            .background(Badr.Paper)
            .border(1.dp, Badr.Line, RoundedCornerShape(topStart = 18.dp, topEnd = 18.dp, bottomStart = 6.dp, bottomEnd = 6.dp))
            .drawBehind {
                drawRect(
                    Brush.horizontalGradient(listOf(Color.Transparent, Badr.Brass.copy(alpha = 0.55f), Color.Transparent)),
                    topLeft = Offset(size.width * 0.06f, size.height - 3.dp.toPx()),
                    size = androidx.compose.ui.geometry.Size(size.width * 0.88f, 3.dp.toPx()),
                )
            },
        contentAlignment = Alignment.Center,
    ) {
        val alpha = if (dim) 0.5f else 1f
        if (image != null) {
            SubcomposeAsyncImage(
                model = image,
                contentDescription = null,
                contentScale = ContentScale.Fit,
                modifier = Modifier.fillMaxSize().padding(10.dp),
                alpha = alpha,
                loading = { Box(Modifier.fillMaxSize(), contentAlignment = Alignment.Center) { Medal(mark, medal, alpha) } },
                error = { Box(Modifier.fillMaxSize(), contentAlignment = Alignment.Center) { Medal(mark, medal, alpha) } },
            )
        } else {
            Medal(mark, medal, alpha)
        }
    }
}

@Composable
private fun Medal(mark: String, size: Dp, alpha: Float) {
    Box(
        Modifier
            .size(size)
            .clip(CircleShape)
            .background(Badr.Shell2.copy(alpha = alpha))
            .border(1.dp, Badr.Line, CircleShape)
            .padding(8.dp),
        contentAlignment = Alignment.Center,
    ) {
        Text(
            mark,
            fontFamily = Display,
            fontWeight = FontWeight.ExtraBold,
            fontSize = (size.value / 5.2f).sp,
            lineHeight = (size.value / 4.4f).sp,
            color = Badr.Ember.copy(alpha = alpha),
            textAlign = TextAlign.Center,
            maxLines = 2,
        )
    }
}

/** شارة الخصم على المنتج. */
@Composable
fun SaleBadge(percent: Int, modifier: Modifier = Modifier) {
    Text(
        "خصم $percent٪",
        style = MaterialTheme.typography.labelMedium, color = androidx.compose.ui.graphics.Color.White,
        modifier = modifier.clip(RoundedCornerShape(50)).background(Badr.Ember).padding(horizontal = 10.dp, vertical = 3.dp),
    )
}

/** بطاقة منتج على الرف. */
@Composable
fun ProductCard(p: Product, onOpen: () -> Unit, onQuickAdd: (() -> Unit)?, modifier: Modifier = Modifier, compact: Boolean = false) {
    val source = remember { MutableInteractionSource() }
    Column(
        modifier
            .pressScale(source, 0.97f)
            .clip(RoundedCornerShape(18.dp))
            .clickable(interactionSource = source, indication = LocalIndication.current, onClick = onOpen)
            .testTag("product-${p.slug}"),
    ) {
        Box {
            ProductArt(p.image, p.mark, Modifier.fillMaxWidth().aspectRatio(if (compact) 0.95f else 1.1f), medal = if (compact) 70.dp else 92.dp, dim = !p.inStock)
            if (p.salePercent > 0) SaleBadge(p.salePercent, Modifier.align(Alignment.TopStart).padding(8.dp))
        }
        Spacer(Modifier.height(8.dp))
        Text(
            p.name,
            style = if (compact) MaterialTheme.typography.titleSmall else MaterialTheme.typography.titleMedium,
            maxLines = 2,
            overflow = TextOverflow.Ellipsis,
            modifier = Modifier.padding(horizontal = 4.dp),
        )
        Row(Modifier.fillMaxWidth().padding(horizontal = 4.dp), verticalAlignment = Alignment.CenterVertically) {
            Column(Modifier.weight(1f)) {
                if (p.inStock) {
                    Text(money(p.price), style = MaterialTheme.typography.labelLarge, color = if (p.priceBefore != null) Badr.Ember else Badr.Ink)
                    if (p.priceBefore != null) {
                        Text(money(p.priceBefore), style = MaterialTheme.typography.labelSmall.copy(textDecoration = androidx.compose.ui.text.style.TextDecoration.LineThrough), color = Badr.InkSoft, modifier = Modifier.testTag("was-${p.slug}"))
                    }
                    Text(p.unitLabel, style = MaterialTheme.typography.labelSmall, color = Badr.InkSoft)
                } else {
                    Text("خلص من الفرع", style = MaterialTheme.typography.labelMedium, color = Badr.Ember)
                }
            }
            if (onQuickAdd != null && p.inStock) {
                QuickAdd(p.name, p.slug, compact, onQuickAdd)
            }
        }
    }
}

/** زرار «+» السريع: بيتحوّل لعلامة صح لحظة، مع اهتزازة خفيفة. */
@Composable
private fun QuickAdd(name: String, slug: String, compact: Boolean, onAdd: () -> Unit) {
    val view = LocalView.current
    val source = remember { MutableInteractionSource() }
    var added by remember { mutableStateOf(false) }
    LaunchedEffect(added) { if (added) { delay(1300); added = false } }
    val bg by animateColorAsState(if (added) Badr.Olive else Badr.Flame, tween(220), label = "qa")
    Box(
        Modifier
            .pressScale(source, 0.86f)
            .size(if (compact) 32.dp else 36.dp)
            .clip(CircleShape)
            .background(bg)
            .clickable(interactionSource = source, indication = LocalIndication.current) {
                view.confirmTick(); added = true; onAdd()
            }
            .semantics { contentDescription = "أضف $name للسلة" }
            .testTag("quick-add-$slug"),
        contentAlignment = Alignment.Center,
    ) {
        AnimatedContent(
            added,
            transitionSpec = { (scaleIn(spring(dampingRatio = 0.5f, stiffness = 600f), initialScale = 0.4f) + fadeIn(tween(120))) togetherWith (scaleOut(tween(120), targetScale = 0.4f) + fadeOut(tween(100))) },
            label = "qaIcon",
        ) { on -> Icon(if (on) Icons.Filled.Check else Icons.Filled.Add, null, Modifier.size(20.dp), tint = Color.White) }
    }
}

@Composable
fun SectionHeader(title: String, action: String? = null, onAction: (() -> Unit)? = null, modifier: Modifier = Modifier) {
    Row(modifier.fillMaxWidth().padding(horizontal = 20.dp), verticalAlignment = Alignment.CenterVertically) {
        Text(title, style = MaterialTheme.typography.titleLarge, modifier = Modifier.weight(1f))
        if (action != null && onAction != null) {
            Text(
                action,
                style = MaterialTheme.typography.labelLarge,
                color = Badr.FlameDeep,
                modifier = Modifier.clip(RoundedCornerShape(10.dp)).clickable(onClick = onAction).padding(8.dp),
            )
        }
    }
}

@Composable
fun TopBar(title: String, onBack: (() -> Unit)?, actions: @Composable () -> Unit = {}) {
    Row(
        Modifier.fillMaxWidth().background(Badr.Shell).statusBarsPadding().height(56.dp).padding(horizontal = 4.dp),
        verticalAlignment = Alignment.CenterVertically,
    ) {
        if (onBack != null) {
            IconButton(onClick = onBack, modifier = Modifier.testTag("back")) {
                Icon(Icons.AutoMirrored.Filled.ArrowBack, contentDescription = "رجوع")
            }
        } else {
            Spacer(Modifier.width(16.dp))
        }
        Text(title, style = MaterialTheme.typography.titleLarge, maxLines = 1, overflow = TextOverflow.Ellipsis, modifier = Modifier.weight(1f))
        actions()
    }
}

@Composable
fun MainButton(
    text: String,
    onClick: () -> Unit,
    modifier: Modifier = Modifier,
    enabled: Boolean = true,
    busy: Boolean = false,
    tag: String? = null,
    doneText: String? = null,
) {
    val source = remember { MutableInteractionSource() }
    val bg by animateColorAsState(if (doneText != null) Badr.Olive else Badr.Flame, tween(240), label = "btnBg")
    Button(
        onClick = onClick,
        enabled = enabled && !busy,
        shape = RoundedCornerShape(14.dp),
        colors = ButtonDefaults.buttonColors(containerColor = bg, contentColor = Color.White, disabledContainerColor = Badr.Shell2, disabledContentColor = Badr.InkSoft),
        contentPadding = PaddingValues(vertical = 14.dp, horizontal = 20.dp),
        interactionSource = source,
        modifier = modifier.pressScale(source, 0.97f).fillMaxWidth().then(if (tag != null) Modifier.testTag(tag) else Modifier),
    ) {
        val key = when {
            busy -> "\u0000busy"
            doneText != null -> "\u0000done$doneText"
            else -> text
        }
        AnimatedContent(
            key,
            transitionSpec = {
                (slideInVertically(tween(260, easing = Motion.Emphasized)) { it / 2 } + fadeIn(tween(200))) togetherWith
                    (slideOutVertically(tween(160)) { -it / 2 } + fadeOut(tween(120))) using SizeTransform(clip = false)
            },
            label = "btnText",
        ) { k ->
            when {
                k == "\u0000busy" -> CircularProgressIndicator(Modifier.size(20.dp), color = Color.White, strokeWidth = 2.dp)
                k.startsWith("\u0000done") -> Row(verticalAlignment = Alignment.CenterVertically) {
                    Icon(Icons.Filled.Check, null, Modifier.size(20.dp))
                    Spacer(Modifier.width(6.dp))
                    Text(k.removePrefix("\u0000done"), style = MaterialTheme.typography.labelLarge.copy(fontSize = 16.sp))
                }
                else -> Text(k, style = MaterialTheme.typography.labelLarge.copy(fontSize = 16.sp))
            }
        }
    }
}

@Composable
fun GhostButton(text: String, onClick: () -> Unit, modifier: Modifier = Modifier, enabled: Boolean = true, tag: String? = null) {
    val source = remember { MutableInteractionSource() }
    OutlinedButton(
        interactionSource = source,
        onClick = onClick,
        enabled = enabled,
        shape = RoundedCornerShape(14.dp),
        border = BorderStroke(1.dp, Badr.LineStrong),
        colors = ButtonDefaults.outlinedButtonColors(contentColor = Badr.Ink),
        contentPadding = PaddingValues(vertical = 12.dp, horizontal = 18.dp),
        modifier = modifier.pressScale(source, 0.97f).then(if (tag != null) Modifier.testTag(tag) else Modifier),
    ) {
        Text(text, style = MaterialTheme.typography.labelLarge)
    }
}

/** خانة إدخال بنفس شكل الموقع، والخطأ تحتها باللون الأحمر. */
@Composable
fun Field(
    value: String,
    onChange: (String) -> Unit,
    label: String,
    modifier: Modifier = Modifier,
    error: String? = null,
    hint: String? = null,
    keyboard: KeyboardType = KeyboardType.Text,
    password: Boolean = false,
    lines: Int = 1,
    maxLength: Int = 120,
    ime: ImeAction = ImeAction.Next,
    tag: String? = null,
    ltr: Boolean = false,
) {
    Column(modifier.fillMaxWidth().padding(bottom = 12.dp)) {
        OutlinedTextField(
            value = value,
            onValueChange = { if (it.length <= maxLength) onChange(it) },
            label = { Text(label) },
            isError = error != null,
            singleLine = lines == 1,
            minLines = lines,
            keyboardOptions = KeyboardOptions(keyboardType = keyboard, imeAction = ime),
            visualTransformation = if (password) PasswordVisualTransformation() else VisualTransformation.None,
            shape = RoundedCornerShape(12.dp),
            textStyle = MaterialTheme.typography.bodyLarge.copy(textAlign = if (ltr) TextAlign.Start else TextAlign.Start),
            colors = OutlinedTextFieldDefaults.colors(
                focusedBorderColor = Badr.Flame,
                unfocusedBorderColor = Badr.LineStrong,
                focusedLabelColor = Badr.FlameDeep,
                cursorColor = Badr.Flame,
                focusedContainerColor = Badr.Paper,
                unfocusedContainerColor = Badr.Paper,
            ),
            modifier = Modifier.fillMaxWidth().then(if (tag != null) Modifier.testTag(tag) else Modifier),
        )
        if (error != null) {
            Text(error, color = Badr.Ember, style = MaterialTheme.typography.bodySmall, modifier = Modifier.padding(top = 4.dp, start = 4.dp))
        } else if (hint != null) {
            Text(hint, color = Badr.InkSoft, style = MaterialTheme.typography.bodySmall, modifier = Modifier.padding(top = 4.dp, start = 4.dp))
        }
    }
}

@Composable
fun Loading(modifier: Modifier = Modifier) {
    Box(modifier.fillMaxWidth()) { ListSkeleton() }
}

/** رسالة خطأ واضحة وزرار «جرّب تاني». */
@Composable
fun ErrorBox(error: Throwable, onRetry: (() -> Unit)?, modifier: Modifier = Modifier) {
    val msg = (error as? ApiError)?.message ?: "حصل عطل مؤقت. جرّب تاني بعد شوية."
    Column(modifier.fillMaxWidth().padding(32.dp), horizontalAlignment = Alignment.CenterHorizontally) {
        Text(if ((error as? ApiError)?.offline == true) "📶" else "☕", fontSize = 40.sp)
        Spacer(Modifier.height(12.dp))
        Text(msg, style = MaterialTheme.typography.bodyLarge, textAlign = TextAlign.Center, color = Badr.InkSoft)
        if (onRetry != null) {
            Spacer(Modifier.height(16.dp))
            OutlinedButton(onClick = onRetry, shape = RoundedCornerShape(14.dp), modifier = Modifier.testTag("retry")) {
                Icon(Icons.Filled.Refresh, null, Modifier.size(18.dp))
                Spacer(Modifier.width(6.dp))
                Text("جرّب تاني")
            }
        }
    }
}

@Composable
fun Empty(icon: String, title: String, body: String, modifier: Modifier = Modifier, action: @Composable (() -> Unit)? = null) {
    Column(modifier.fillMaxWidth().padding(36.dp), horizontalAlignment = Alignment.CenterHorizontally) {
        Text(icon, fontSize = 48.sp)
        Spacer(Modifier.height(10.dp))
        Text(title, style = MaterialTheme.typography.titleLarge, textAlign = TextAlign.Center)
        Spacer(Modifier.height(6.dp))
        Text(body, style = MaterialTheme.typography.bodyMedium, color = Badr.InkSoft, textAlign = TextAlign.Center)
        if (action != null) {
            Spacer(Modifier.height(18.dp)); action()
        }
    }
}

/** كارت فاتح بحدود خفيفة — زي .panel في الموقع. */
@Composable
fun Panel(modifier: Modifier = Modifier, content: @Composable () -> Unit) {
    Surface(
        modifier = modifier.fillMaxWidth(),
        shape = RoundedCornerShape(20.dp),
        color = Badr.Paper,
        border = BorderStroke(1.dp, Badr.Line),
    ) {
        Column(Modifier.padding(18.dp)) { content() }
    }
}

@Composable
fun SumRow(label: String, value: String, strong: Boolean = false, color: Color = Badr.Ink) {
    Row(Modifier.fillMaxWidth().padding(vertical = 4.dp), horizontalArrangement = Arrangement.SpaceBetween) {
        Text(label, style = if (strong) MaterialTheme.typography.titleMedium else MaterialTheme.typography.bodyMedium, color = if (strong) Badr.Ink else Badr.InkSoft)
        Text(
            value,
            style = if (strong) MaterialTheme.typography.titleLarge.copy(fontFamily = Display, fontWeight = FontWeight.ExtraBold) else MaterialTheme.typography.bodyLarge,
            color = if (strong) Badr.FlameDeep else color,
        )
    }
}

/** شريط تنبيه صغير (فرع قافل، رسالة، إلخ). */
@Composable
fun Notice(text: String, modifier: Modifier = Modifier, tone: Color = Badr.Ember) {
    Text(
        text,
        style = MaterialTheme.typography.bodyMedium,
        color = tone,
        modifier = modifier
            .fillMaxWidth()
            .clip(RoundedCornerShape(12.dp))
            .background(tone.copy(alpha = 0.08f))
            .border(1.dp, tone.copy(alpha = 0.25f), RoundedCornerShape(12.dp))
            .padding(horizontal = 14.dp, vertical = 10.dp),
    )
}
