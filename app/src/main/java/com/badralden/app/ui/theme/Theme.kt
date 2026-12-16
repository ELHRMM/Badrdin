package com.badralden.app.ui.theme

import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Shapes
import androidx.compose.material3.Typography
import androidx.compose.material3.lightColorScheme
import androidx.compose.runtime.Composable
import androidx.compose.runtime.CompositionLocalProvider
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.platform.LocalLayoutDirection
import androidx.compose.ui.text.TextStyle
import androidx.compose.ui.text.font.Font
import androidx.compose.ui.text.font.FontFamily
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.LayoutDirection
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import com.badralden.app.R

/** نفس ألوان الموقع بالظبط (app.css :root). */
object Badr {
    val Shell = Color(0xFFFAF3E6)
    val Shell2 = Color(0xFFF3E8D2)
    val Paper = Color(0xFFFFFAF1)
    val Ink = Color(0xFF2E1A10)
    val InkSoft = Color(0xFF7A5942)
    val Flame = Color(0xFFED6A1E)
    val FlameDeep = Color(0xFFD2550F)
    val Ember = Color(0xFF9C2A14)
    val Brass = Color(0xFFB8873A)
    val Olive = Color(0xFF51612E)
    val Line = Color(0x242E1A10)
    val LineStrong = Color(0x4D2E1A10)
}

val Display = FontFamily(
    Font(R.font.almarai_regular, FontWeight.Normal),
    Font(R.font.almarai_bold, FontWeight.Bold),
    Font(R.font.almarai_extrabold, FontWeight.ExtraBold),
)

val Body = FontFamily(
    Font(R.font.plex_regular, FontWeight.Normal),
    Font(R.font.plex_medium, FontWeight.Medium),
    Font(R.font.plex_semibold, FontWeight.SemiBold),
    Font(R.font.plex_bold, FontWeight.Bold),
)

private val colors = lightColorScheme(
    primary = Badr.Flame,
    onPrimary = Color.White,
    primaryContainer = Badr.Shell2,
    onPrimaryContainer = Badr.Ink,
    secondary = Badr.Ink,
    onSecondary = Badr.Paper,
    secondaryContainer = Badr.Shell2,
    onSecondaryContainer = Badr.Ink,
    tertiary = Badr.Brass,
    background = Badr.Shell,
    onBackground = Badr.Ink,
    surface = Badr.Paper,
    onSurface = Badr.Ink,
    surfaceVariant = Badr.Shell2,
    onSurfaceVariant = Badr.InkSoft,
    surfaceContainer = Badr.Paper,
    surfaceContainerHigh = Badr.Paper,
    surfaceContainerHighest = Badr.Shell2,
    surfaceContainerLow = Badr.Shell,
    outline = Badr.LineStrong,
    outlineVariant = Badr.Line,
    error = Badr.Ember,
    onError = Color.White,
)

private val type = Typography(
    displaySmall = TextStyle(fontFamily = Display, fontWeight = FontWeight.ExtraBold, fontSize = 30.sp, lineHeight = 40.sp),
    headlineMedium = TextStyle(fontFamily = Display, fontWeight = FontWeight.ExtraBold, fontSize = 26.sp, lineHeight = 36.sp),
    headlineSmall = TextStyle(fontFamily = Display, fontWeight = FontWeight.ExtraBold, fontSize = 22.sp, lineHeight = 30.sp),
    titleLarge = TextStyle(fontFamily = Display, fontWeight = FontWeight.ExtraBold, fontSize = 20.sp, lineHeight = 28.sp),
    titleMedium = TextStyle(fontFamily = Display, fontWeight = FontWeight.Bold, fontSize = 17.sp, lineHeight = 24.sp),
    titleSmall = TextStyle(fontFamily = Body, fontWeight = FontWeight.SemiBold, fontSize = 15.sp, lineHeight = 22.sp),
    bodyLarge = TextStyle(fontFamily = Body, fontWeight = FontWeight.Normal, fontSize = 16.sp, lineHeight = 26.sp),
    bodyMedium = TextStyle(fontFamily = Body, fontWeight = FontWeight.Normal, fontSize = 14.sp, lineHeight = 23.sp),
    bodySmall = TextStyle(fontFamily = Body, fontWeight = FontWeight.Normal, fontSize = 12.5.sp, lineHeight = 20.sp),
    labelLarge = TextStyle(fontFamily = Body, fontWeight = FontWeight.SemiBold, fontSize = 15.sp, lineHeight = 20.sp),
    labelMedium = TextStyle(fontFamily = Body, fontWeight = FontWeight.Medium, fontSize = 13.sp, lineHeight = 18.sp),
    labelSmall = TextStyle(fontFamily = Body, fontWeight = FontWeight.Medium, fontSize = 11.sp, lineHeight = 16.sp),
)

private val shapes = Shapes(
    extraSmall = RoundedCornerShape(8.dp),
    small = RoundedCornerShape(10.dp),
    medium = RoundedCornerShape(14.dp),
    large = RoundedCornerShape(20.dp),
    extraLarge = RoundedCornerShape(28.dp),
)

/** التطبيق عربي من اليمين للشمال دايمًا، مهما كانت لغة الموبايل. */
@Composable
fun BadrTheme(content: @Composable () -> Unit) {
    MaterialTheme(colorScheme = colors, typography = type, shapes = shapes) {
        CompositionLocalProvider(LocalLayoutDirection provides LayoutDirection.Rtl) {
            content()
        }
    }
}
