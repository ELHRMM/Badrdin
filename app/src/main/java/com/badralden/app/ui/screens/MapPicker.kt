package com.badralden.app.ui.screens

import android.Manifest
import androidx.activity.compose.rememberLauncherForActivityResult
import androidx.activity.result.contract.ActivityResultContracts
import androidx.compose.foundation.background
import androidx.compose.foundation.border
import androidx.compose.foundation.clickable
import androidx.compose.foundation.gestures.detectDragGestures
import androidx.compose.foundation.gestures.detectTapGestures
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.BoxWithConstraints
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.absoluteOffset
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.navigationBarsPadding
import androidx.compose.foundation.layout.offset
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.LocationOn
import androidx.compose.material3.Icon
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.CompositionLocalProvider
import androidx.compose.runtime.getValue
import androidx.compose.runtime.key
import androidx.compose.runtime.mutableDoubleStateOf
import androidx.compose.runtime.mutableIntStateOf
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.rememberCoroutineScope
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.draw.clipToBounds
import androidx.compose.ui.input.pointer.pointerInput
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.platform.LocalDensity
import androidx.compose.ui.platform.LocalLayoutDirection
import androidx.compose.ui.platform.testTag
import androidx.compose.ui.unit.IntOffset
import androidx.compose.ui.unit.LayoutDirection
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import coil.compose.AsyncImage
import com.badralden.app.ui.LocalApp
import com.badralden.app.ui.components.MainButton
import com.badralden.app.ui.components.Notice
import com.badralden.app.ui.components.TopBar
import com.badralden.app.ui.theme.Badr
import com.badralden.app.util.currentLocation
import com.badralden.app.util.hasLocationPermission
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.launch
import kotlin.math.PI
import kotlin.math.atan
import kotlin.math.cos
import kotlin.math.exp
import kotlin.math.floor
import kotlin.math.ln
import kotlin.math.pow
import kotlin.math.roundToInt
import kotlin.math.tan

private const val TILE = 256.0

private fun lonToX(lon: Double, z: Int) = (lon + 180.0) / 360.0 * 2.0.pow(z) * TILE
private fun latToY(lat: Double, z: Int): Double {
    val r = lat * PI / 180.0
    return (1 - ln(tan(r) + 1 / cos(r)) / PI) / 2 * 2.0.pow(z) * TILE
}
private fun xToLon(x: Double, z: Int) = x / (2.0.pow(z) * TILE) * 360.0 - 180.0
private fun yToLat(y: Double, z: Int): Double {
    val n = PI - 2 * PI * y / (2.0.pow(z) * TILE)
    return 180.0 / PI * atan(0.5 * (exp(n) - exp(-n)))
}

/** خريطة بسيطة: الدبوس ثابت في النص والعميل بيحرّك الخريطة تحته — نفس فكرة الموقع. */
@Composable
fun MapPickerScreen(startLat: Double?, startLng: Double?, onBack: () -> Unit, onPicked: (Double, Double) -> Unit) {
    val app = LocalApp.current
    val ctx = LocalContext.current
    val scope = rememberCoroutineScope()
    val density = LocalDensity.current
    val tileDp = 256.dp
    val tilePx = with(density) { tileDp.toPx() }
    val k = tilePx / TILE.toFloat()          // بكسل الشاشة لكل بكسل خريطة

    var z by remember { mutableIntStateOf(16) }
    val lat0 = startLat ?: app.branchInfo()?.lat ?: 30.0305
    val lng0 = startLng ?: app.branchInfo()?.lng ?: 31.488
    var cx by remember { mutableDoubleStateOf(lonToX(lng0, 16)) }
    var cy by remember { mutableDoubleStateOf(latToY(lat0, 16)) }
    var msg by remember { mutableStateOf<String?>(null) }

    fun setZoom(nz: Int) {
        val n = nz.coerceIn(4, 18)
        if (n == z) return
        val la = yToLat(cy, z); val lo = xToLon(cx, z)
        z = n; cx = lonToX(lo, n); cy = latToY(la, n)
    }

    fun goTo(la: Double, lo: Double) { cx = lonToX(lo, z); cy = latToY(la, z) }

    suspend fun recenter() {
        val l = currentLocation(ctx)
        if (l != null) {
            goTo(l.latitude, l.longitude)
            msg = null
        } else {
            msg = "شغّل الـGPS وجرّب تاني."
        }
    }

    val permission = rememberLauncherForActivityResult(ActivityResultContracts.RequestMultiplePermissions()) { granted ->
        if (granted.values.any { it }) {
            scope.launch(Dispatchers.Main) { recenter() }
        } else {
            msg = "من غير إذن المكان، حرّك الخريطة لحد ما الدبوس يبقى على بيتك."
        }
    }

    Column(Modifier.fillMaxSize()) {
        TopBar("اختار مكانك", onBack)
        CompositionLocalProvider(LocalLayoutDirection provides LayoutDirection.Ltr) {
            BoxWithConstraints(
                Modifier.fillMaxWidth().weight(1f).clipToBounds().background(Badr.Shell2)
                    .pointerInput(z) {
                        detectDragGestures { change, drag ->
                            change.consume()
                            cx -= drag.x / k
                            cy = (cy - drag.y / k).coerceIn(0.0, 2.0.pow(z) * TILE)
                        }
                    }
                    .pointerInput(z) { detectTapGestures(onDoubleTap = { setZoom(z + 1) }) }
                    .testTag("map"),
            ) {
                val w = constraints.maxWidth.toFloat()
                val h = constraints.maxHeight.toFloat()
                val left = cx - w / 2 / k
                val top = cy - h / 2 / k
                val x0 = floor(left / TILE).toInt()
                val y0 = floor(top / TILE).toInt()
                val x1 = floor((left + w / k) / TILE).toInt()
                val y1 = floor((top + h / k) / TILE).toInt()
                val max = (1 shl z) - 1
                for (ty in y0..y1) {
                    if (ty < 0 || ty > max) continue
                    for (tx in x0..x1) {
                        val wx = ((tx % (max + 1)) + max + 1) % (max + 1)
                        key(z, tx, ty) {
                            AsyncImage(
                                model = app.api.tileUrl(z, wx, ty),
                                contentDescription = null,
                                modifier = Modifier
                                    .absoluteOffset { IntOffset(((tx * TILE - left) * k).roundToInt(), ((ty * TILE - top) * k).roundToInt()) }
                                    .size(tileDp),
                            )
                        }
                    }
                }
                // الدبوس: سنّه على نص الخريطة بالظبط
                Icon(
                    Icons.Filled.LocationOn, contentDescription = "مكانك", tint = Badr.Ember,
                    modifier = Modifier.align(Alignment.Center).offset(y = (-22).dp).size(46.dp),
                )
                Column(Modifier.align(Alignment.TopEnd).padding(12.dp), verticalArrangement = Arrangement.spacedBy(8.dp)) {
                    ZoomBtn("+") { setZoom(z + 1) }
                    ZoomBtn("−") { setZoom(z - 1) }
                    ZoomBtn("◎") {
                        if (hasLocationPermission(ctx)) {
                            scope.launch(Dispatchers.Main) { recenter() }
                        } else {
                            permission.launch(arrayOf(Manifest.permission.ACCESS_FINE_LOCATION, Manifest.permission.ACCESS_COARSE_LOCATION))
                        }
                    }
                }
            }
        }
        Column(Modifier.fillMaxWidth().background(Badr.Paper).navigationBarsPadding().padding(16.dp)) {
            Text("حرّك الخريطة لحد ما الدبوس يبقى على بيتك", style = MaterialTheme.typography.bodyMedium, color = Badr.InkSoft)
            if (msg != null) { Spacer(Modifier.height(8.dp)); Notice(msg!!) }
            Spacer(Modifier.height(12.dp))
            MainButton("المكان ده", { onPicked(yToLat(cy, z), xToLon(cx, z)) }, tag = "map-use")
        }
    }
}

@Composable
private fun ZoomBtn(label: String, onClick: () -> Unit) {
    Box(
        Modifier.size(44.dp).clip(CircleShape).background(Badr.Paper).border(1.dp, Badr.LineStrong, CircleShape).clickable(onClick = onClick),
        contentAlignment = Alignment.Center,
    ) { Text(label, fontSize = 20.sp, color = Badr.Ink) }
}
