package com.badralden.app

import android.content.Intent
import android.os.Bundle
import androidx.activity.ComponentActivity
import androidx.activity.SystemBarStyle
import androidx.activity.compose.setContent
import androidx.activity.enableEdgeToEdge
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.ui.ExperimentalComposeUiApi
import androidx.compose.ui.Modifier
import androidx.compose.ui.semantics.semantics
import androidx.compose.ui.semantics.testTagsAsResourceId
import androidx.core.splashscreen.SplashScreen.Companion.installSplashScreen
import com.badralden.app.ui.BadrRoot
import com.badralden.app.ui.theme.BadrTheme

@OptIn(ExperimentalComposeUiApi::class)
class MainActivity : ComponentActivity() {

    @Volatile private var ready = false

    override fun onCreate(savedInstanceState: Bundle?) {
        val splash = installSplashScreen()
        super.onCreate(savedInstanceState)
        splash.setKeepOnScreenCondition { !ready }
        enableEdgeToEdge(
            statusBarStyle = SystemBarStyle.light(android.graphics.Color.TRANSPARENT, android.graphics.Color.TRANSPARENT),
            navigationBarStyle = SystemBarStyle.light(android.graphics.Color.TRANSPARENT, android.graphics.Color.TRANSPARENT),
        )
        val state = (application as BadrApp).state
        // فتح من إشعار (أندرويد بيحط بيانات الإشعار في الـ Intent)
        if (savedInstanceState == null) state.openFromNotification(intent?.getStringExtra("open"))
        setContent {
            BadrTheme {
                // في نسخ الاختبار بس: علامات العناصر بتبان لأدوات الاختبار الآلي (لتسجيل فيديو العرض)
                Box(Modifier.fillMaxSize().then(if (BuildConfig.DEBUG) Modifier.semantics { testTagsAsResourceId = true } else Modifier)) {
                    BadrRoot(state = state, onReady = { ready = true })
                }
            }
        }
    }

    override fun onNewIntent(intent: Intent) {
        super.onNewIntent(intent)
        setIntent(intent)
        (application as BadrApp).state.openFromNotification(intent.getStringExtra("open"))
    }
}
