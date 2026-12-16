package com.badralden.app.ui.screens

import androidx.compose.animation.animateColorAsState
import androidx.compose.animation.core.Animatable
import androidx.compose.animation.core.spring
import androidx.compose.animation.core.tween
import androidx.compose.ui.graphics.graphicsLayer
import androidx.compose.ui.platform.LocalView
import androidx.compose.foundation.LocalIndication
import androidx.compose.foundation.background
import androidx.compose.foundation.interaction.MutableInteractionSource
import androidx.compose.foundation.border
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.text.BasicTextField
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableIntStateOf
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.alpha
import androidx.compose.ui.draw.clip
import androidx.compose.ui.focus.FocusRequester
import androidx.compose.ui.focus.focusRequester
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.platform.LocalLayoutDirection
import androidx.compose.ui.platform.testTag
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.text.style.TextAlign
import androidx.compose.ui.unit.LayoutDirection
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import androidx.compose.runtime.CompositionLocalProvider
import com.badralden.app.ui.components.pressScale
import com.badralden.app.ui.theme.Badr
import com.badralden.app.ui.theme.Display

/** حالة تحميل بيانات شاشة. */
sealed interface Load<out T> {
    data object Loading : Load<Nothing>
    data class Ok<T>(val data: T) : Load<T>
    data class Err(val error: Throwable) : Load<Nothing>
}

class Loader<T>(val state: Load<T>, val reload: () -> Unit, val refresh: () -> Unit, val refreshing: Boolean)

/**
 * بيجيب البيانات ويعيد المحاولة لما المفاتيح تتغير أو لما نطلب.
 * لو السيرفر قال «قفلنا» بنسيب الشاشة الأساسية تتعامل.
 * refresh (السحب لتحت) بيسيب البيانات القديمة ظاهرة لحد ما الجديدة توصل.
 */
@Composable
fun <T> rememberLoader(vararg keys: Any?, onApiError: (Throwable) -> Boolean = { false }, fetch: suspend () -> T): Loader<T> {
    var state by remember(*keys) { mutableStateOf<Load<T>>(Load.Loading) }
    var tick by remember { mutableIntStateOf(0) }
    var soft by remember { mutableStateOf(false) }
    var refreshing by remember { mutableStateOf(false) }
    LaunchedEffect(tick, *keys) {
        val keep = soft && state is Load.Ok
        soft = false
        if (!keep) state = Load.Loading
        refreshing = keep
        try {
            val r: Load<T> = try {
                Load.Ok(fetch())
            } catch (e: Exception) {
                if (e is kotlinx.coroutines.CancellationException) throw e
                onApiError(e)
                Load.Err(e)
            }
            if (!(keep && r is Load.Err)) state = r
        } finally {
            refreshing = false
        }
    }
    return Loader(state, reload = { tick++ }, refresh = { soft = true; tick++ }, refreshing = refreshing)
}

/** بيانات بتتنقل بين شاشة الطلب وشاشة الكود. */
object Session {
    var sentTo: String = ""
    var channel: String = ""
    var resendAfter: Int = 30
}

/** ٦ خانات للكود — بتقبل اللصق، وبتكمّل لوحدها أول ما الرقم السادس يتكتب. */
@Composable
fun OtpBoxes(value: String, onChange: (String) -> Unit, onComplete: (String) -> Unit, enabled: Boolean = true, error: Boolean = false) {
    val focus = remember { FocusRequester() }
    // الكود غلط: الخانات بتتهز يمين وشمال
    val shake = remember { Animatable(0f) }
    val view = LocalView.current
    LaunchedEffect(error) {
        if (error) {
            view.performHapticFeedback(android.view.HapticFeedbackConstants.LONG_PRESS)
            for (x in listOf(14f, -12f, 9f, -6f, 3f, 0f)) shake.animateTo(x, tween(55))
        }
    }
    LaunchedEffect(Unit) { runCatching { focus.requestFocus() } }
    CompositionLocalProvider(LocalLayoutDirection provides LayoutDirection.Ltr) {
        BasicTextField(
            value = value,
            onValueChange = { raw ->
                val map = mapOf('٠' to '0', '١' to '1', '٢' to '2', '٣' to '3', '٤' to '4', '٥' to '5', '٦' to '6', '٧' to '7', '٨' to '8', '٩' to '9')
                val digits = raw.map { map[it] ?: it }.filter { it in '0'..'9' }.joinToString("").take(6)
                onChange(digits)
                if (digits.length == 6) onComplete(digits)
            },
            enabled = enabled,
            keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.NumberPassword),
            modifier = Modifier.focusRequester(focus).testTag("otp-input"),
            decorationBox = { innerTextField ->
                Box(contentAlignment = Alignment.Center) {
                // الخانة الحقيقية موجودة بس مش ظاهرة — هي اللي بتاخد الكيبورد واللصق
                Box(Modifier.matchParentSize().alpha(0f)) { innerTextField() }
                Row(Modifier.fillMaxWidth().graphicsLayer { translationX = shake.value * density }, horizontalArrangement = Arrangement.spacedBy(8.dp, Alignment.CenterHorizontally)) {
                    repeat(6) { i ->
                        val ch = value.getOrNull(i)?.toString() ?: ""
                        val active = i == value.length
                        val edge by animateColorAsState(
                            when { error -> Badr.Ember; active -> Badr.Flame; else -> Badr.LineStrong }, tween(180), label = "otpEdge",
                        )
                        val pop = remember { Animatable(1f) }
                        LaunchedEffect(ch) { if (ch.isNotEmpty()) { pop.snapTo(1.14f); pop.animateTo(1f, spring(dampingRatio = 0.45f, stiffness = 600f)) } }
                        Box(
                            Modifier
                                .graphicsLayer { scaleX = pop.value; scaleY = pop.value }
                                .width(46.dp).height(56.dp)
                                .clip(RoundedCornerShape(12.dp))
                                .background(Badr.Paper)
                                .border(if (active || error) 2.dp else 1.dp, edge, RoundedCornerShape(12.dp)),
                            contentAlignment = Alignment.Center,
                        ) {
                            Text(ch, fontFamily = Display, fontWeight = FontWeight.ExtraBold, fontSize = 24.sp, color = Badr.Ink)
                        }
                    }
                }
                }
            },
        )
    }
}

/** شريحة اختيار (وزن، طحن، قسم). */
@Composable
fun Pill(text: String, selected: Boolean, onClick: () -> Unit, enabled: Boolean = true, sub: String? = null, tag: String? = null) {
    val bg by animateColorAsState(if (selected) Badr.Ink else Badr.Paper, tween(220), label = "pillBg")
    val fg by animateColorAsState(
        when {
            !enabled -> Badr.InkSoft.copy(alpha = 0.5f)
            selected -> Badr.Paper
            else -> Badr.Ink
        },
        tween(220), label = "pillFg",
    )
    val edge by animateColorAsState(if (selected) Badr.Ink else Badr.LineStrong, tween(220), label = "pillEdge")
    val source = remember { MutableInteractionSource() }
    androidx.compose.foundation.layout.Column(
        Modifier
            .pressScale(source, 0.94f)
            .clip(RoundedCornerShape(14.dp))
            .background(bg)
            .border(1.dp, edge, RoundedCornerShape(14.dp))
            .clickable(interactionSource = source, indication = LocalIndication.current, enabled = enabled, onClick = onClick)
            .then(if (tag != null) Modifier.testTag(tag) else Modifier)
            .padding(horizontal = 14.dp, vertical = 9.dp),
        horizontalAlignment = Alignment.CenterHorizontally,
    ) {
        Text(text, style = MaterialTheme.typography.labelLarge, color = fg, textAlign = TextAlign.Center)
        if (sub != null) Text(sub, style = MaterialTheme.typography.labelSmall, color = if (selected) Badr.Shell2 else Badr.InkSoft)
    }
}

val Transparent = Color.Transparent
