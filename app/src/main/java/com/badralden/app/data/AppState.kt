package com.badralden.app.data

import android.content.Context
import kotlinx.coroutines.CoroutineScope
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.SupervisorJob
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.launch
import kotlinx.coroutines.sync.Mutex
import kotlinx.coroutines.sync.withLock
import com.badralden.app.push.Push

/**
 * حالة التطبيق العامة: الإعدادات، الفرع، السلة، والعميل الداخل.
 * الشاشات بتقرا منها وبتنادي دوالها — مفيش منطق أسعار هنا، الأسعار من السيرفر بس.
 */
class AppState(context: Context) {

    val store = Store(context.applicationContext)
    private val scope = CoroutineScope(SupervisorJob() + Dispatchers.Main.immediate)

    @Volatile private var tokenValue: String? = null
    val api = Api { tokenValue }

    private val _config = MutableStateFlow<AppConfig?>(null)
    val config: StateFlow<AppConfig?> = _config.asStateFlow()

    private val _branch = MutableStateFlow(1)
    val branch: StateFlow<Int> = _branch.asStateFlow()

    private val _cart = MutableStateFlow<List<CartItem>>(emptyList())
    val cart: StateFlow<List<CartItem>> = _cart.asStateFlow()

    private val _coupon = MutableStateFlow("")
    val coupon: StateFlow<String> = _coupon.asStateFlow()

    private val _me = MutableStateFlow<Me?>(null)
    val me: StateFlow<Me?> = _me.asStateFlow()

    private val _loggedIn = MutableStateFlow(false)
    val loggedIn: StateFlow<Boolean> = _loggedIn.asStateFlow()

    /* ---------------- الإشعارات ---------------- */

    /** العميل سايب الإشعارات شغالة من جوه التطبيق (غير إذن أندرويد نفسه). */
    private val _pushOn = MutableStateFlow(true)
    val pushOn: StateFlow<Boolean> = _pushOn.asStateFlow()

    /** الموبايل ده يقدر يستقبل إشعارات أصلاً (فيه خدمات جوجل وجبنا عنوان). */
    private val _pushAvailable = MutableStateFlow(false)
    val pushAvailable: StateFlow<Boolean> = _pushAvailable.asStateFlow()

    /** مكان طالب يتفتح من إشعار اتداس عليه. */
    private val _open = MutableStateFlow<String?>(null)
    val pendingOpen: StateFlow<String?> = _open.asStateFlow()

    @Volatile private var pushTokenValue: String? = null
    private val pushLock = Mutex()

    /** العنوان اللي بيتبعت مع الطلب/التنبيه — لو العميل قافل الإشعارات مش بنبعته. */
    fun pushTokenForUse(): String? = if (_pushOn.value) pushTokenValue else null

    fun openFromNotification(raw: String?) {
        val safe = Push.safeOpen(raw) ?: return
        _open.value = safe
    }

    fun consumeOpen() { _open.value = null }

    /** تسجيل الموبايل عند السيرفر والاشتراك في مواضيع العروض (الكل + الفرع). */
    fun syncPush() {
        scope.launch { pushSync() }
    }

    private suspend fun pushSync() = pushLock.withLock {
        if (!_pushOn.value) return@withLock
        val t = Push.token() ?: return@withLock
        _pushAvailable.value = true
        if (t != pushTokenValue) {
            pushTokenValue = t
            store.setPushToken(t)
        }
        runCatching { api.pushRegister(t, _branch.value) }
        Push.subscribe("all")
        _config.value?.branches?.forEach { b ->
            if (b.id == _branch.value) Push.subscribe("branch-${b.id}") else Push.unsubscribe("branch-${b.id}")
        }
    }

    fun onNewPushToken(token: String) {
        scope.launch {
            pushTokenValue = token
            store.setPushToken(token)
            pushSync()
        }
    }

    /** مفتاح الإشعارات في «حسابي». */
    fun setPushOn(on: Boolean) {
        _pushOn.value = on
        scope.launch {
            store.setPushOff(!on)
            if (on) {
                pushSync()
            } else {
                pushLock.withLock {
                    val t = pushTokenValue ?: Push.token()
                    if (t != null) runCatching { api.pushForget(t) }
                    Push.unsubscribe("all")
                    _config.value?.branches?.forEach { Push.unsubscribe("branch-${it.id}") }
                }
            }
        }
    }

    /** بيتنادى مرة واحدة أول ما التطبيق يفتح. */
    suspend fun restore() {
        tokenValue = store.token()
        _loggedIn.value = tokenValue != null
        _branch.value = store.branch()
        _cart.value = store.cart()
        _coupon.value = store.coupon()
        _pushOn.value = !store.pushOff()
        pushTokenValue = store.pushToken()
        _pushAvailable.value = pushTokenValue != null && Push.ready
    }

    suspend fun loadConfig(): AppConfig {
        val c = api.config()
        _config.value = c
        if (c.branches.none { it.id == _branch.value } && c.branches.isNotEmpty()) {
            setBranch(c.branches.first().id)
        }
        syncPush()
        return c
    }

    fun branchInfo(id: Int = _branch.value): Branch? = _config.value?.branches?.firstOrNull { it.id == id }

    /** تغيير الفرع بيفضّي السلة، لأن الأسعار والمتاح بيختلفوا من فرع للتاني. */
    fun setBranch(id: Int) {
        if (id == _branch.value) return
        _branch.value = id
        _cart.value = emptyList()
        scope.launch { store.setBranch(id); store.setCart(emptyList()) }
        syncPush()
    }

    /* ---------------- السلة ---------------- */

    fun cartCount(): Int = _cart.value.size

    fun addToCart(p: Product, qty: Int, grind: String?) {
        val list = _cart.value.toMutableList()
        val idx = list.indexOfFirst { it.productId == p.id }
        val item = CartItem(p.id, qty, if (p.grind) grind else null, p.name, p.image, p.mark)
        if (idx >= 0) list[idx] = item else list.add(item)
        saveCart(list)
    }

    /** «اطلبه تاني»: بنحط الأصناف زي ما هي، والسيرفر هيراجع المتاح والأسعار في السلة. */
    fun addToCartRaw(item: CartItem) {
        val list = _cart.value.toMutableList()
        val idx = list.indexOfFirst { it.productId == item.productId }
        if (idx >= 0) list[idx] = item else list.add(item)
        saveCart(list.take(40))
    }

    fun setQty(productId: Int, qty: Int) =
        saveCart(_cart.value.map { if (it.productId == productId) it.copy(qty = qty) else it })

    fun setGrind(productId: Int, grind: String?) =
        saveCart(_cart.value.map { if (it.productId == productId) it.copy(grind = grind) else it })

    fun remove(productId: Int) = saveCart(_cart.value.filterNot { it.productId == productId })

    fun clearCart() {
        saveCart(emptyList())
        setCoupon("")
    }

    /** السيرفر قال إن صنف اتشال أو اتقص: نظبط السلة على كلامه. */
    fun applyIssues(issues: List<Issue>) {
        if (issues.isEmpty()) return
        var list = _cart.value
        issues.forEach { i ->
            list = when (i.kind) {
                "short" -> list.map { if (it.productId == i.productId && i.qty != null) it.copy(qty = i.qty) else it }
                else -> list.filterNot { it.productId == i.productId }
            }
        }
        saveCart(list)
    }

    private fun saveCart(list: List<CartItem>) {
        _cart.value = list
        scope.launch { store.setCart(list) }
    }

    fun setCoupon(code: String) {
        _coupon.value = code
        scope.launch { store.setCoupon(code) }
    }

    /* ---------------- الحساب ---------------- */

    suspend fun signedIn(auth: AuthData) {
        val t = auth.token ?: return
        tokenValue = t
        store.setToken(t)
        _loggedIn.value = true
        _me.value = auth.me
        syncPush()
    }

    suspend fun refreshMe(): Me? {
        if (tokenValue == null) return null
        return try {
            val m = api.me().me
            _me.value = m
            m
        } catch (e: ApiError) {
            if (e.status == 401) forgetSession()
            null
        }
    }

    fun setMe(m: Me) { _me.value = m }

    suspend fun logout() {
        runCatching { api.logout() }
        forgetSession()
    }

    /** التوكن اتلغى (خروج، مسح حساب، أو باسورد اتغيّر من جهاز تاني). */
    suspend fun forgetSession() {
        tokenValue = null
        _me.value = null
        _loggedIn.value = false
        store.wipePersonal()
        syncPush()
    }
}
