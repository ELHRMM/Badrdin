package com.badralden.app.ui.screens

import androidx.compose.foundation.Image
import androidx.compose.foundation.background
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.layout.systemBarsPadding
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableLongStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.platform.testTag
import androidx.compose.ui.res.painterResource
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.style.TextAlign
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import com.badralden.app.R
import com.badralden.app.ui.components.MainButton
import com.badralden.app.ui.theme.Badr
import com.badralden.app.ui.theme.Display
import com.badralden.app.util.countdownParts
import com.badralden.app.util.openUrl
import kotlinx.coroutines.delay

@Composable
private fun GateFrame(content: @Composable () -> Unit) {
    Column(
        Modifier.fillMaxSize().background(Badr.Ink).systemBarsPadding().padding(28.dp),
        horizontalAlignment = Alignment.CenterHorizontally,
        verticalArrangement = Arrangement.Center,
    ) {
        Box(Modifier.size(120.dp).clip(RoundedCornerShape(60.dp)).background(Badr.Shell), contentAlignment = Alignment.Center) {
            Image(painterResource(R.drawable.splash_logo), contentDescription = "محمصة بدر الدين", modifier = Modifier.size(140.dp))
        }
        Spacer(Modifier.height(28.dp))
        content()
    }
}

/** «قربنا نفتح» — نفس روح صفحة العدّاد في الموقع. */
@Composable
fun SoonScreen(seconds: Long, onOpened: () -> Unit) {
    var left by remember { mutableLongStateOf(seconds) }
    LaunchedEffect(Unit) {
        while (left > 0) { delay(1000); left-- }
        onOpened()
    }
    GateFrame {
        Text("🧡", fontSize = 28.sp)
        Spacer(Modifier.height(8.dp))
        Text("قربنا نفتح", style = MaterialTheme.typography.displaySmall, color = Badr.Shell, modifier = Modifier.testTag("soon-title"))
        Spacer(Modifier.height(6.dp))
        Text("لسه بيتحمص 😉", style = MaterialTheme.typography.titleMedium, color = Badr.Flame)
        Spacer(Modifier.height(28.dp))
        Row(horizontalArrangement = Arrangement.spacedBy(10.dp)) {
            countdownParts(left).forEach { (n, label) ->
                Column(
                    Modifier.width(70.dp).clip(RoundedCornerShape(16.dp)).background(Badr.Shell.copy(alpha = 0.08f)).padding(vertical = 12.dp),
                    horizontalAlignment = Alignment.CenterHorizontally,
                ) {
                    Text("$n", fontFamily = Display, fontWeight = FontWeight.ExtraBold, fontSize = 28.sp, color = Badr.Shell)
                    Text(label, style = MaterialTheme.typography.labelMedium, color = Badr.Shell2.copy(alpha = 0.8f))
                }
            }
        }
        Spacer(Modifier.height(28.dp))
        Text(
            "لب ومكسرات وبن محمّص كل يوم على دفعات صغيرة.\nأول ما العدّاد يخلص التطبيق هيفتح لوحده.",
            style = MaterialTheme.typography.bodyLarge, color = Badr.Shell2.copy(alpha = 0.85f), textAlign = TextAlign.Center,
        )
    }
}

@Composable
fun MaintenanceScreen(note: String, onRetry: () -> Unit) {
    GateFrame {
        Text("بنظبط حاجات بسيطة", style = MaterialTheme.typography.headlineMedium, color = Badr.Shell, textAlign = TextAlign.Center)
        Spacer(Modifier.height(10.dp))
        Text(
            note.ifBlank { "راجعين على طول. جرّب تاني كمان شوية." },
            style = MaterialTheme.typography.bodyLarge, color = Badr.Shell2.copy(alpha = 0.85f), textAlign = TextAlign.Center,
        )
        Spacer(Modifier.height(24.dp))
        MainButton("جرّب تاني", onRetry, Modifier.fillMaxWidth(0.7f))
    }
}

@Composable
fun UpdateScreen() {
    val ctx = LocalContext.current
    GateFrame {
        Text("فيه نسخة جديدة", style = MaterialTheme.typography.headlineMedium, color = Badr.Shell)
        Spacer(Modifier.height(10.dp))
        Text("حدّث التطبيق من جوجل بلاي علشان تكمّل طلبك.", style = MaterialTheme.typography.bodyLarge, color = Badr.Shell2, textAlign = TextAlign.Center)
        Spacer(Modifier.height(24.dp))
        MainButton("حدّث دلوقتي", { openUrl(ctx, "https://play.google.com/store/apps/details?id=com.badralden.app") }, Modifier.fillMaxWidth(0.7f))
        Spacer(Modifier.height(10.dp))
        Text(
            "أو اطلب من الموقع",
            style = MaterialTheme.typography.labelLarge, color = Badr.Shell2,
            modifier = Modifier.clip(RoundedCornerShape(10.dp)).clickable { openUrl(ctx, "https://badralden.com/") }.padding(10.dp),
        )
    }
}
