package com.badralden.app.ui

import androidx.compose.animation.AnimatedContentTransitionScope.SlideDirection
import androidx.compose.animation.AnimatedContent
import androidx.compose.animation.AnimatedVisibility
import androidx.compose.animation.togetherWith
import androidx.compose.animation.core.Animatable
import androidx.compose.animation.core.spring
import androidx.compose.animation.core.tween
import androidx.compose.animation.fadeIn
import androidx.compose.animation.fadeOut
import androidx.compose.animation.slideInVertically
import androidx.compose.animation.slideOutVertically
import androidx.compose.ui.graphics.graphicsLayer
import androidx.navigation.NavBackStackEntry
import com.badralden.app.ui.components.Motion
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.RowScope
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.padding
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.Home
import androidx.compose.material.icons.filled.Person
import androidx.compose.material.icons.filled.Search
import androidx.compose.material.icons.filled.ShoppingCart
import androidx.compose.material3.Badge
import androidx.compose.material3.BadgedBox
import androidx.compose.material3.Icon
import androidx.compose.material3.NavigationBar
import androidx.compose.material3.NavigationBarItem
import androidx.compose.material3.NavigationBarItemDefaults
import androidx.compose.material3.Scaffold
import androidx.compose.material3.SnackbarHost
import androidx.compose.material3.SnackbarHostState
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.CompositionLocalProvider
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableIntStateOf
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.rememberCoroutineScope
import androidx.compose.runtime.setValue
import androidx.compose.runtime.staticCompositionLocalOf
import androidx.compose.ui.Modifier
import androidx.compose.ui.platform.testTag
import androidx.compose.ui.unit.dp
import androidx.navigation.NavHostController
import androidx.navigation.NavType
import androidx.navigation.compose.NavHost
import androidx.navigation.compose.composable
import androidx.navigation.compose.currentBackStackEntryAsState
import androidx.navigation.compose.rememberNavController
import androidx.navigation.navArgument
import com.badralden.app.BuildConfig
import com.badralden.app.data.ApiError
import com.badralden.app.data.AppState
import com.badralden.app.ui.components.ErrorBox
import com.badralden.app.ui.components.Loading
import com.badralden.app.ui.screens.*
import com.badralden.app.ui.theme.Badr
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.launch

val LocalApp = staticCompositionLocalOf<AppState> { error("no app") }
val LocalSnack = staticCompositionLocalOf<SnackbarHostState> { error("no snack") }

/** حالة ما قبل الفتح: بنجيب الإعدادات ونقرر نفتح إيه. */
private sealed interface Gate {
    data object Loading : Gate
    data class Failed(val error: Throwable) : Gate
    data class Soon(val seconds: Long) : Gate
    data class Maintenance(val note: String) : Gate
    data object Update : Gate
    data object Open : Gate
}

@Composable
fun BadrRoot(state: AppState, onReady: () -> Unit) {
    var gate by remember { mutableStateOf<Gate>(Gate.Loading) }
    var attempt by remember { mutableIntStateOf(0) }

    LaunchedEffect(attempt) {
        if (attempt == 0) state.restore()
        gate = try {
            val c = state.loadConfig()
            when {
                c.maintenance.on -> Gate.Maintenance(c.maintenance.note)
                c.soon.on -> Gate.Soon(c.soon.secondsLeft)
                c.minAppVersion > BuildConfig.VERSION_CODE -> Gate.Update
                else -> Gate.Open
            }
        } catch (e: Exception) {
            Gate.Failed(e)
        }
        onReady()
        if (gate == Gate.Open) state.refreshMe()
    }

    val snack = remember { SnackbarHostState() }
    CompositionLocalProvider(LocalApp provides state, LocalSnack provides snack) {
        AnimatedContent(
            gate,
            contentKey = { it::class },
            transitionSpec = { fadeIn(tween(320)) togetherWith fadeOut(tween(180)) },
            label = "gate",
        ) { g ->
        when (g) {
            Gate.Loading -> Box(Modifier.fillMaxSize().padding(top = 80.dp)) { Loading() }
            is Gate.Failed -> Box(Modifier.fillMaxSize().padding(top = 120.dp)) { ErrorBox(g.error, onRetry = { gate = Gate.Loading; attempt++ }) }
            is Gate.Soon -> SoonScreen(g.seconds, onOpened = { gate = Gate.Loading; attempt++ })
            is Gate.Maintenance -> MaintenanceScreen(g.note, onRetry = { gate = Gate.Loading; attempt++ })
            Gate.Update -> UpdateScreen()
            Gate.Open -> MainShell(snack, onGateClosed = { gate = Gate.Loading; attempt++ })
        }
        }
    }
}

private val tabs = listOf("home", "shop", "cart", "account")

@Composable
private fun MainShell(snack: SnackbarHostState, onGateClosed: () -> Unit) {
    val nav = rememberNavController()
    val app = LocalApp.current
    val cart by app.cart.collectAsState()
    val entry by nav.currentBackStackEntryAsState()
    val route = entry?.destination?.route?.substringBefore("?")?.substringBefore("/")
    val showBar = route in tabs

    // الإشعار اتداس عليه: نروح للمكان اللي فيه (طلب، منتج، قسم)
    val open by app.pendingOpen.collectAsState()
    LaunchedEffect(open) {
        val o = open ?: return@LaunchedEffect
        app.consumeOpen()
        runCatching {
            when (o) {
                "home" -> nav.goTab("home")
                "orders" -> if (app.loggedIn.value) nav.navigate("orders") else nav.goTab("account")
                "subs" -> if (app.loggedIn.value) nav.navigate("subs") else nav.goTab("account")
                "account" -> nav.goTab("account")
                else -> nav.navigate(o) { launchSingleTop = true }
            }
        }
    }

    // رقم السلة بينطّ لما صنف يتضاف (مش لما يتشال)
    val bump = remember { Animatable(1f) }
    var lastSize by remember { mutableIntStateOf(-1) }
    LaunchedEffect(cart) {
        val grew = lastSize >= 0 && (cart.size > lastSize || (route != "cart" && cart.isNotEmpty()))
        lastSize = cart.size
        if (grew) {
            bump.snapTo(1.45f)
            bump.animateTo(1f, spring(dampingRatio = 0.35f, stiffness = 520f))
        }
    }

    Scaffold(
        containerColor = Badr.Shell,
        snackbarHost = { SnackbarHost(snack) },
        bottomBar = {
            AnimatedVisibility(
                showBar,
                enter = slideInVertically(tween(Motion.MEDIUM, easing = Motion.Emphasized)) { it } + fadeIn(tween(200)),
                exit = slideOutVertically(tween(200, easing = Motion.Exit)) { it } + fadeOut(tween(160)),
            ) {
                NavigationBar(containerColor = Badr.Paper, tonalElevation = 0.dp) {
                    TabItem("home", "الرئيسية", route, nav) { Icon(Icons.Filled.Home, null) }
                    TabItem("shop", "الأصناف", route, nav) { Icon(Icons.Filled.Search, null) }
                    TabItem("cart", "السلة", route, nav) {
                        BadgedBox(badge = {
                            if (cart.isNotEmpty()) Badge(
                                containerColor = Badr.Flame,
                                modifier = Modifier.graphicsLayer { scaleX = bump.value; scaleY = bump.value },
                            ) { Text("${cart.size}") }
                        }) {
                            Icon(Icons.Filled.ShoppingCart, null, Modifier.graphicsLayer { rotationZ = (bump.value - 1f) * 30f })
                        }
                    }
                    TabItem("account", "حسابي", route, nav) { Icon(Icons.Filled.Person, null) }
                }
            }
        },
    ) { pad ->
        Column(Modifier.fillMaxSize().padding(bottom = pad.calculateBottomPadding())) {
            BadrNav(nav, onGateClosed)
        }
    }
}

@Composable
private fun RowScope.TabItem(key: String, label: String, route: String?, nav: NavHostController, icon: @Composable () -> Unit) {
    NavigationBarItem(
        selected = route == key,
        onClick = { nav.goTab(key) },
        icon = icon,
        label = { Text(label) },
        colors = NavigationBarItemDefaults.colors(
            selectedIconColor = Badr.FlameDeep,
            selectedTextColor = Badr.FlameDeep,
            indicatorColor = Badr.Shell2,
            unselectedIconColor = Badr.InkSoft,
            unselectedTextColor = Badr.InkSoft,
        ),
        modifier = Modifier.testTag("tab-$key"),
    )
}

/**
 * التنقل بين التبويبات: الرئيسية دايمًا أول الشاشات، وأي تبويب بيتفتح فوقها مباشرة.
 * (مش بنرجّع تاريخ التبويب القديم — ده كان بيرجّع شاشات المفروض تكون اتقفلت، زي شاشة مسح الحساب)
 */
fun NavHostController.goTab(key: String) {
    if (key == "home") {
        if (!popBackStack("home", inclusive = false)) navigate("home")
        return
    }
    navigate(key) {
        popUpTo("home") { inclusive = false }
        launchSingleTop = true
    }
}

private fun isTab(e: NavBackStackEntry) = e.destination.route?.substringBefore("?")?.substringBefore("/") in tabs

@Composable
private fun BadrNav(nav: NavHostController, onGateClosed: () -> Unit) {
    val scope = rememberCoroutineScope()
    val snack = LocalSnack.current
    val say: (String) -> Unit = { msg -> scope.launch(Dispatchers.Main) { snack.currentSnackbarData?.dismiss(); snack.showSnackbar(msg) } }
    /** لو السيرفر قال «قفلنا» أو «بنظبط» في نص الاستخدام، نرجع لشاشة البوابة. */
    val onApiError: (Throwable) -> Boolean = { e ->
        val code = (e as? ApiError)?.code
        if (code == "soon" || code == "maintenance") { onGateClosed(); true } else false
    }

    NavHost(
        nav,
        startDestination = "home",
        // التنقّل: الشاشة الجديدة بتدخل من الشمال (التطبيق عربي)، والرجوع بيعكس الاتجاه.
        // بين التبويبات: تلاشي هادي من غير انزلاق.
        enterTransition = {
            if (isTab(initialState) && isTab(targetState)) fadeIn(tween(220, delayMillis = 60))
            else slideIntoContainer(SlideDirection.Start, tween(Motion.MEDIUM, easing = Motion.Emphasized)) { it / 4 } + fadeIn(tween(240))
        },
        exitTransition = {
            if (isTab(initialState) && isTab(targetState)) fadeOut(tween(120))
            else slideOutOfContainer(SlideDirection.Start, tween(Motion.MEDIUM, easing = Motion.Emphasized)) { it / 10 } + fadeOut(tween(200))
        },
        popEnterTransition = {
            slideIntoContainer(SlideDirection.End, tween(Motion.MEDIUM, easing = Motion.Emphasized)) { it / 10 } + fadeIn(tween(240))
        },
        popExitTransition = {
            slideOutOfContainer(SlideDirection.End, tween(Motion.MEDIUM, easing = Motion.Emphasized)) { it / 4 } + fadeOut(tween(200))
        },
    ) {
        composable("home") {
            HomeScreen(
                openProduct = { nav.navigate("product/$it") },
                openCategory = { nav.navigate("shop?cat=$it") },
                openTrack = { nav.navigate("trackfind") },
                openBranches = { nav.navigate("branches") },
                say = say, onApiError = onApiError,
            )
        }
        composable(
            "shop?cat={cat}&q={q}",
            arguments = listOf(
                navArgument("cat") { type = NavType.StringType; nullable = true; defaultValue = null },
                navArgument("q") { type = NavType.StringType; nullable = true; defaultValue = null },
            ),
        ) { e ->
            ShopScreen(
                initialCategory = e.arguments?.getString("cat"),
                openProduct = { nav.navigate("product/$it") },
                say = say, onApiError = onApiError,
            )
        }
        composable("product/{slug}", arguments = listOf(navArgument("slug") { type = NavType.StringType })) { e ->
            ProductScreen(
                slug = e.arguments?.getString("slug").orEmpty(),
                onBack = { nav.popBackStack() },
                openProduct = { nav.navigate("product/$it") },
                openCart = { nav.goTab("cart") },
                openSubscribe = { nav.navigate("subscribe/$it") },
                say = say, onApiError = onApiError,
            )
        }
        composable("cart") {
            CartScreen(
                openProduct = { nav.navigate("product/$it") },
                openShop = { nav.goTab("shop") },
                checkout = { nav.navigate("checkout") },
                say = say, onApiError = onApiError,
            )
        }
        composable("checkout") { e ->
            val picked = e.savedStateHandle.getStateFlow("picked", "").collectAsState()
            CheckoutScreen(
                onBack = { nav.popBackStack() },
                pickedPlace = picked.value,
                openMap = { lat, lng -> nav.navigate("map?lat=$lat&lng=$lng") },
                openOtp = { id -> nav.navigate("otp/$id") },
                onPlaced = { token -> nav.navigate("done/$token") { popUpTo("cart") { inclusive = false } } },
                openLogin = { nav.navigate("auth?tab=login") },
                say = say, onApiError = onApiError,
            )
        }
        composable("otp/{id}", arguments = listOf(navArgument("id") { type = NavType.StringType })) { e ->
            OtpScreen(
                checkoutId = e.arguments?.getString("id").orEmpty(),
                onBack = { nav.popBackStack() },
                onPlaced = { token ->
                    nav.navigate("done/$token") { popUpTo("cart") { inclusive = false } }
                },
                onExpired = { nav.popBackStack("cart", inclusive = false) },
                say = say,
            )
        }
        composable("done/{token}", arguments = listOf(navArgument("token") { type = NavType.StringType })) { e ->
            val token = e.arguments?.getString("token").orEmpty()
            DoneScreen(
                token = token,
                openTrack = { nav.navigate("track/$token") },
                goHome = { nav.goTab("home") },
            )
        }
        composable("track/{token}", arguments = listOf(navArgument("token") { type = NavType.StringType })) { e ->
            TrackScreen(token = e.arguments?.getString("token").orEmpty(), onBack = { nav.popBackStack() }, onApiError = onApiError)
        }
        composable("trackfind") {
            TrackFindScreen(onBack = { nav.popBackStack() }, openTrack = { nav.navigate("track/$it") })
        }
        composable("account") {
            AccountScreen(
                openAuth = { tab -> nav.navigate("auth?tab=$tab") },
                openOrders = { nav.navigate("orders") },
                openProfile = { nav.navigate("profile") },
                openPassword = { nav.navigate("password") },
                openDelete = { nav.navigate("delete") },
                openTrack = { nav.navigate("trackfind") },
                openBranches = { nav.navigate("branches") },
                openSubs = { nav.navigate("subs") },
                say = say,
            )
        }
        composable("subs") {
            SubsScreen(onBack = { nav.popBackStack() }, openShop = { nav.goTab("shop") }, say = say, onApiError = onApiError)
        }
        composable("subscribe/{slug}", arguments = listOf(navArgument("slug") { type = NavType.StringType })) { e ->
            SubscribeScreen(
                slug = e.arguments?.getString("slug").orEmpty(),
                onBack = { nav.popBackStack() },
                openAuth = { nav.navigate("auth?tab=login") },
                onDone = { nav.navigate("subs") { popUpTo("subscribe/{slug}") { inclusive = true } } },
                say = say, onApiError = onApiError,
            )
        }
        composable("auth?tab={tab}", arguments = listOf(navArgument("tab") { type = NavType.StringType; defaultValue = "login" })) { e ->
            AuthScreen(
                initialTab = e.arguments?.getString("tab") ?: "login",
                onBack = { nav.popBackStack() },
                onDone = { nav.popBackStack() },
                openForgot = { nav.navigate("forgot") },
                openClaim = { id -> nav.navigate("claim/$id") },
                say = say,
            )
        }
        composable("claim/{id}", arguments = listOf(navArgument("id") { type = NavType.StringType })) { e ->
            ClaimScreen(
                claimId = e.arguments?.getString("id").orEmpty(),
                onBack = { nav.popBackStack() },
                onDone = { nav.goTab("account") },
                say = say,
            )
        }
        composable("forgot") {
            ForgotScreen(onBack = { nav.popBackStack() }, onDone = { nav.goTab("account") }, say = say)
        }
        composable("orders") {
            OrdersScreen(onBack = { nav.popBackStack() }, openOrder = { nav.navigate("order/$it") }, openShop = { nav.goTab("shop") }, onApiError = onApiError)
        }
        composable("order/{token}", arguments = listOf(navArgument("token") { type = NavType.StringType })) { e ->
            val token = e.arguments?.getString("token").orEmpty()
            OrderScreen(
                token = token,
                onBack = { nav.popBackStack() },
                openTrack = { nav.navigate("track/$token") },
                openCart = { nav.goTab("cart") },
                say = say, onApiError = onApiError,
            )
        }
        composable("profile") { e ->
            val picked = e.savedStateHandle.getStateFlow("picked", "").collectAsState()
            ProfileScreen(
                onBack = { nav.popBackStack() },
                pickedPlace = picked.value,
                openMap = { lat, lng -> nav.navigate("map?lat=$lat&lng=$lng") },
                say = say,
            )
        }
        composable("password") { PasswordScreen(onBack = { nav.popBackStack() }, say = say) }
        composable("delete") {
            DeleteAccountScreen(onBack = { nav.popBackStack() }, onDeleted = { nav.goTab("home") }, say = say)
        }
        composable("branches") { BranchesScreen(onBack = { nav.popBackStack() }) }
        composable(
            "map?lat={lat}&lng={lng}",
            arguments = listOf(
                navArgument("lat") { type = NavType.StringType; defaultValue = "" },
                navArgument("lng") { type = NavType.StringType; defaultValue = "" },
            ),
        ) { e ->
            MapPickerScreen(
                startLat = e.arguments?.getString("lat")?.toDoubleOrNull(),
                startLng = e.arguments?.getString("lng")?.toDoubleOrNull(),
                onBack = { nav.popBackStack() },
                onPicked = { lat, lng ->
                    nav.previousBackStackEntry?.savedStateHandle?.set("picked", "$lat,$lng")
                    nav.popBackStack()
                },
            )
        }
    }
}
