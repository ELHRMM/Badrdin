package com.badralden.app.ui.components

import android.os.Build
import android.provider.Settings
import android.view.HapticFeedbackConstants
import android.view.View
import androidx.compose.animation.AnimatedContent
import androidx.compose.animation.SizeTransform
import androidx.compose.animation.core.Animatable
import androidx.compose.animation.core.CubicBezierEasing
import androidx.compose.animation.core.LinearEasing
import androidx.compose.animation.core.RepeatMode
import androidx.compose.animation.core.animateFloat
import androidx.compose.animation.core.animateFloatAsState
import androidx.compose.animation.core.infiniteRepeatable
import androidx.compose.animation.core.rememberInfiniteTransition
import androidx.compose.animation.core.spring
import androidx.compose.animation.core.tween
import androidx.compose.animation.fadeIn
import androidx.compose.animation.fadeOut
import androidx.compose.animation.slideInVertically
import androidx.compose.animation.slideOutVertically
import androidx.compose.animation.togetherWith
import androidx.compose.foundation.Canvas
import androidx.compose.foundation.interaction.InteractionSource
import androidx.compose.foundation.interaction.collectIsPressedAsState
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.aspectRatio
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.saveable.rememberSaveable
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.composed
import androidx.compose.ui.draw.clip
import androidx.compose.ui.draw.drawBehind
import androidx.compose.ui.geometry.Offset
import androidx.compose.ui.graphics.Brush
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.graphics.Path
import androidx.compose.ui.graphics.PathMeasure
import androidx.compose.ui.graphics.StrokeCap
import androidx.compose.ui.graphics.StrokeJoin
import androidx.compose.ui.graphics.drawscope.Stroke
import androidx.compose.ui.graphics.graphicsLayer
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.platform.LocalView
import androidx.compose.ui.semantics.contentDescription
import androidx.compose.ui.semantics.semantics
import androidx.compose.ui.text.TextStyle
import androidx.compose.ui.unit.Dp
import androidx.compose.ui.unit.dp
import com.badralden.app.ui.screens.Load
import com.badralden.app.ui.theme.Badr
import kotlinx.coroutines.delay
import kotlin.math.cos
import kotlin.math.sin

/** إيقاع الحركة في التطبيق كله: بداية سريعة ونهاية هادية. */
object Motion {
    val Emphasized = CubicBezierEasing(0.2f, 0f, 0f, 1f)
    val Exit = CubicBezierEasing(0.3f, 0f, 0.8f, 0.15f)
    const val SHORT = 180
    const val MEDIUM = 320
}

/** لو العميل قافل الحركة من إعدادات الموبايل، بنقفل الحركات المستمرة (اللمعة والنبض). */
@Composable
fun motionOff(): Boolean {
    val ctx = LocalContext.current
    return remember {
        runCatching { Settings.Global.getFloat(ctx.contentResolver, Settings.Global.ANIMATOR_DURATION_SCALE, 1f) == 0f }
            .getOrDefault(false)
    }
}

/** اهتزازة تأكيد خفيفة. */
fun View.confirmTick() {
    performHapticFeedback(if (Build.VERSION.SDK_INT >= 30) HapticFeedbackConstants.CONFIRM else HapticFeedbackConstants.KEYBOARD_TAP)
}

/** العنصر يصغر سنة وانت ضاغط عليه، ويرجع بنطّة خفيفة. */
fun Modifier.pressScale(source: InteractionSource, to: Float = 0.96f): Modifier = composed {
    val pressed by source.collectIsPressedAsState()
    val s by animateFloatAsState(
        if (pressed) to else 1f,
        spring(dampingRatio = 0.55f, stiffness = 700f),
        label = "press",
    )
    graphicsLayer { scaleX = s; scaleY = s }
}

/** دخول ناعم لأول مرة (طلوع + ظهور)، متتابع حسب الترتيب. مش بيتكرر لما ترجع للعنصر. */
fun Modifier.enter(index: Int = 0): Modifier = composed {
    var shown by rememberSaveable { mutableStateOf(false) }
    val a = remember { Animatable(if (shown) 1f else 0f) }
    LaunchedEffect(Unit) {
        if (!shown) {
            delay(index.coerceIn(0, 8) * 45L)
            a.animateTo(1f, tween(420, easing = Motion.Emphasized))
            shown = true
        }
    }
    graphicsLayer {
        alpha = a.value
        translationY = (1f - a.value) * 24.dp.toPx()
    }
}

/** لمعة بتعدّي على الهيكل الرمادي وقت التحميل. */
fun Modifier.shimmer(): Modifier = composed {
    val off = motionOff()
    val x = if (off) null else rememberInfiniteTransition(label = "shimmer")
        .animateFloat(-0.6f, 1.6f, infiniteRepeatable(tween(1300, easing = LinearEasing), RepeatMode.Restart), label = "x")
    drawBehind {
        drawRect(Badr.Shell2)
        val p = x?.value ?: return@drawBehind
        val w = size.width
        drawRect(
            Brush.linearGradient(
                listOf(Color.Transparent, Color.White.copy(alpha = 0.55f), Color.Transparent),
                start = Offset(w * p - w * 0.35f, 0f),
                end = Offset(w * p + w * 0.35f, size.height),
            ),
        )
    }
}

@Composable
fun Bone(modifier: Modifier, radius: Dp = 12.dp) {
    Box(modifier.clip(RoundedCornerShape(radius)).shimmer())
}

private val loadingLabel = Modifier.semantics { contentDescription = "بيحمّل" }

@Composable
fun SkeletonCard(modifier: Modifier = Modifier, compact: Boolean = false) {
    Column(modifier) {
        Bone(Modifier.fillMaxWidth().aspectRatio(if (compact) 0.95f else 1.1f), 18.dp)
        Spacer(Modifier.height(10.dp))
        Bone(Modifier.fillMaxWidth(0.8f).height(14.dp), 7.dp)
        Spacer(Modifier.height(8.dp))
        Bone(Modifier.fillMaxWidth(0.45f).height(12.dp), 6.dp)
    }
}

/** هيكل الرئيسية: بانر + رف منتجات. */
@Composable
fun HomeSkeleton() {
    Column(loadingLabel.padding(vertical = 12.dp)) {
        Bone(Modifier.padding(horizontal = 20.dp).fillMaxWidth(0.55f).height(12.dp), 6.dp)
        Spacer(Modifier.height(14.dp))
        Bone(Modifier.padding(horizontal = 16.dp).fillMaxWidth().aspectRatio(2f), 22.dp)
        Spacer(Modifier.height(26.dp))
        Bone(Modifier.padding(horizontal = 20.dp).fillMaxWidth(0.35f).height(18.dp), 8.dp)
        Spacer(Modifier.height(14.dp))
        Row(Modifier.padding(horizontal = 20.dp), horizontalArrangement = Arrangement.spacedBy(14.dp)) {
            repeat(2) { SkeletonCard(Modifier.weight(1f)) }
        }
    }
}

/** هيكل شبكة الأصناف. */
@Composable
fun GridSkeleton() {
    Column(loadingLabel.padding(16.dp), verticalArrangement = Arrangement.spacedBy(18.dp)) {
        Bone(Modifier.fillMaxWidth(0.2f).height(12.dp), 6.dp)
        repeat(2) {
            Row(horizontalArrangement = Arrangement.spacedBy(12.dp)) {
                repeat(2) { SkeletonCard(Modifier.weight(1f)) }
            }
        }
    }
}

/** هيكل صفحة المنتج. */
@Composable
fun ProductSkeleton() {
    Column(loadingLabel) {
        Bone(Modifier.padding(horizontal = 16.dp).fillMaxWidth().aspectRatio(1.25f), 18.dp)
        Column(Modifier.padding(20.dp)) {
            Bone(Modifier.fillMaxWidth(0.25f).height(12.dp), 6.dp)
            Spacer(Modifier.height(10.dp))
            Bone(Modifier.fillMaxWidth(0.65f).height(26.dp), 8.dp)
            Spacer(Modifier.height(12.dp))
            Bone(Modifier.fillMaxWidth(0.3f).height(20.dp), 8.dp)
            Spacer(Modifier.height(22.dp))
            Bone(Modifier.fillMaxWidth().height(150.dp), 20.dp)
        }
    }
}

/** هيكل قائمة كروت (طلبات، تتبع، حساب). */
@Composable
fun ListSkeleton(rows: Int = 3) {
    Column(loadingLabel.padding(16.dp), verticalArrangement = Arrangement.spacedBy(12.dp)) {
        repeat(rows) { i -> Bone(Modifier.fillMaxWidth().height(if (i == 0) 140.dp else 84.dp), 20.dp) }
    }
}

/**
 * بيبدّل بين «بيحمّل» و«خطأ» و«البيانات» بتلاشي ناعم بدل القفزة.
 * الحركة بتحصل بس لما نوع الحالة يتغير، مش مع كل تحديث للبيانات.
 */
@Composable
fun <T> LoadSwitch(
    state: Load<T>,
    modifier: Modifier = Modifier,
    loading: @Composable () -> Unit = { ListSkeleton() },
    error: @Composable (Throwable) -> Unit,
    content: @Composable (T) -> Unit,
) {
    AnimatedContent(
        targetState = state,
        modifier = modifier,
        contentKey = { it::class },
        transitionSpec = { fadeIn(tween(260, delayMillis = 40)) togetherWith fadeOut(tween(140)) },
        label = "load",
    ) { s ->
        when (s) {
            Load.Loading -> loading()
            is Load.Err -> error(s.error)
            is Load.Ok -> content(s.data)
        }
    }
}

/** رقم/نص بيتغيّر بحركة لفّة لفوق — للأسعار والإجمالي. */
@Composable
fun RollingText(text: String, style: TextStyle, color: Color, modifier: Modifier = Modifier) {
    AnimatedContent(
        targetState = text,
        modifier = modifier,
        transitionSpec = {
            (slideInVertically(tween(280, easing = Motion.Emphasized)) { it / 2 } + fadeIn(tween(220))) togetherWith
                (slideOutVertically(tween(180, easing = Motion.Exit)) { -it / 2 } + fadeOut(tween(140))) using
                SizeTransform(clip = false)
        },
        label = "roll",
    ) { Text(it, style = style, color = color) }
}

/** قيمة بتتحرك من الصفر للهدف بعد تأخير — لخط التتبع. */
@Composable
fun progressTo(target: Float, delayMs: Int = 0, durationMs: Int = 520): Float {
    val a = remember { Animatable(0f) }
    LaunchedEffect(target) {
        delay(delayMs.toLong())
        a.animateTo(target, tween(durationMs, easing = Motion.Emphasized))
    }
    return a.value
}

/** حلقة بتنبض حوالين المرحلة الحالية. */
@Composable
fun PulseRing(color: Color, modifier: Modifier = Modifier) {
    if (motionOff()) return
    val t = rememberInfiniteTransition(label = "pulse")
    val p by t.animateFloat(0f, 1f, infiniteRepeatable(tween(1500, easing = Motion.Emphasized)), label = "p")
    Canvas(modifier) {
        val r = size.minDimension / 2
        drawCircle(color.copy(alpha = 0.45f * (1f - p)), radius = r * (1f + p * 0.75f))
    }
}

/** علامة صح بتترسم، ودايرة بتنطّ، وحبّات صغيرة بتطير حواليها — لنجاح الطلب. */
@Composable
fun SuccessCheck(diameter: Dp = 108.dp) {
    val view = LocalView.current
    val pop = remember { Animatable(0f) }
    val ring = remember { Animatable(0f) }
    val tick = remember { Animatable(0f) }
    val burst = remember { Animatable(0f) }
    LaunchedEffect(Unit) {
        view.confirmTick()
        pop.animateTo(1f, spring(dampingRatio = 0.45f, stiffness = 380f))
    }
    LaunchedEffect(Unit) { delay(90); ring.animateTo(1f, tween(520, easing = Motion.Emphasized)) }
    LaunchedEffect(Unit) { delay(380); tick.animateTo(1f, tween(380, easing = Motion.Emphasized)) }
    LaunchedEffect(Unit) { delay(420); burst.animateTo(1f, tween(760, easing = Motion.Emphasized)) }

    val dots = listOf(Badr.Flame, Badr.Brass, Badr.Olive, Badr.Ember)
    Box(Modifier.size(diameter * 1.7f).semantics { contentDescription = "تم" }, contentAlignment = Alignment.Center) {
        Canvas(Modifier.fillMaxSize()) {
            val c = center
            val r = diameter.toPx() / 2
            // حبّات بتطير لبرّه وتختفي
            val b = burst.value
            if (b > 0f && b < 1f) {
                for (k in 0 until 10) {
                    val ang = Math.toRadians(k * 36.0 - 90).toFloat()
                    val dist = r * (1.05f + 0.55f * b)
                    drawCircle(
                        dots[k % dots.size].copy(alpha = (1f - b).coerceIn(0f, 1f)),
                        radius = (if (k % 2 == 0) 5.dp else 3.5.dp).toPx() * (1f - 0.4f * b),
                        center = Offset(c.x + cos(ang) * dist, c.y + sin(ang) * dist),
                    )
                }
            }
            // الدايرة
            val s = pop.value
            drawCircle(Badr.Olive.copy(alpha = 0.13f), radius = r * s)
            drawArc(
                Badr.Olive, startAngle = -90f, sweepAngle = 360f * ring.value, useCenter = false,
                topLeft = Offset(c.x - r * 0.86f, c.y - r * 0.86f),
                size = androidx.compose.ui.geometry.Size(r * 1.72f, r * 1.72f),
                style = Stroke(width = 4.dp.toPx(), cap = StrokeCap.Round),
            )
            // علامة الصح
            val path = Path().apply {
                moveTo(c.x - r * 0.36f, c.y + r * 0.02f)
                lineTo(c.x - r * 0.1f, c.y + r * 0.28f)
                lineTo(c.x + r * 0.4f, c.y - r * 0.26f)
            }
            val pm = PathMeasure().apply { setPath(path, false) }
            val seg = Path()
            pm.getSegment(0f, pm.length * tick.value, seg, true)
            drawPath(seg, Badr.Olive, style = Stroke(width = 7.dp.toPx(), cap = StrokeCap.Round, join = StrokeJoin.Round))
        }
    }
}
