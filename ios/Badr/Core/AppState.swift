import Foundation
import SwiftUI

enum Gate: Equatable {
    case loading
    case failed(String)
    case soon(Int)
    case maintenance(String)
    case update
    case open
}

struct ToastMsg: Equatable {
    let id = UUID()
    let text: String
    var goCart = false
}

enum Tab: Hashable { case home, shop, cart, account }

/// مسارات التنقّل جوه كل تبويب.
enum Route: Hashable {
    case product(String)
    case shop(category: String?)
    case checkout
    case otp(id: String, sentTo: String, resendAfter: Int)
    case done(String)
    case track(String)
    case trackFind
    case auth(register: Bool)
    case claim(id: String, sentTo: String)
    case forgot
    case orders
    case order(String)
    case profile
    case password
    case delete
    case branches
    case subs
    case subscribe(String)
}

/// حالة التطبيق كلها في مكان واحد.
@MainActor
final class AppState: ObservableObject {
    @Published var gate: Gate = .loading
    @Published var config: AppConfig?
    @Published var branch: Int = 1
    @Published var cart: [CartItem] = []
    @Published var coupon: String = ""
    @Published var me: Me?
    @Published var loggedIn = false

    // التنقّل
    @Published var tab: Tab = .home
    @Published var paths: [Tab: [Route]] = [.home: [], .shop: [], .cart: [], .account: []]
    @Published var toast: ToastMsg?

    // الإشعارات
    @Published var pushOn = true
    @Published var pushAvailable = false
    private(set) var pushToken: String?

    /// المفتاح محفوظ في صندوق آمن للخيوط، علشان طلبات الشبكة تقراه من أي خيط.
    nonisolated let session: SessionBox
    private var token: String? {
        get { session.value }
        set { session.value = newValue }
    }
    nonisolated let api: API

    init() {
        let box = SessionBox()
        session = box
        api = API(token: { box.value })
        token = Keychain.read()
        loggedIn = token != nil
        branch = Prefs.branch == 0 ? 1 : Prefs.branch
        cart = Prefs.cart
        coupon = Prefs.coupon
        pushOn = !Prefs.pushOff
        pushToken = Prefs.pushToken
        pushAvailable = pushToken != nil && Push.ready
    }

    // MARK: - البوابة

    func boot() async {
        gate = .loading
        do {
            let c = try await loadConfig()
            gate = Self.gateFor(c)
        } catch let e as ApiError {
            gate = .failed(e.message)
        } catch {
            gate = .failed(ApiError.generic.message)
        }
    }

    static func gateFor(_ c: AppConfig) -> Gate {
        if c.maintenance.on { return .maintenance(c.maintenance.note) }
        if c.soon.on { return .soon(c.soon.secondsLeft) }
        let build = Int(Bundle.main.object(forInfoDictionaryKey: "CFBundleVersion") as? String ?? "1") ?? 1
        if let min = c.minIosVersion, build < min { return .update }
        return .open
    }

    @discardableResult
    func loadConfig() async throws -> AppConfig {
        let c = try await api.config()
        config = c
        if !c.branches.contains(where: { $0.id == branch }), let first = c.branches.first {
            setBranch(first.id)
        }
        syncPush()
        return c
    }

    /// أي طلب رجّع «مقفول» (صيانة/قريبًا): نرجع للبوابة.
    func handle(_ error: Error) -> Bool {
        guard let e = error as? ApiError else { return false }
        if e.status == 503 || e.code == "maintenance" || e.code == "soon" {
            Task { await boot() }
            return true
        }
        if e.status == 401 && loggedIn {
            forgetSession()
        }
        return false
    }

    func say(_ text: String, goCart: Bool = false) {
        guard !text.isEmpty else { return }
        toast = ToastMsg(text: text, goCart: goCart)
    }

    var branchInfo: Branch? { config?.branches.first { $0.id == branch } }
    var growth: Growth? { config?.growth }

    func setBranch(_ id: Int) {
        guard id != branch else { return }
        branch = id
        Prefs.branch = id
        saveCart([])
        syncPush()
    }

    // MARK: - التنقّل

    func push(_ r: Route, on t: Tab? = nil) {
        let target = t ?? tab
        paths[target, default: []].append(r)
        if t != nil { tab = target }
    }

    func pop() {
        if !(paths[tab]?.isEmpty ?? true) { paths[tab]?.removeLast() }
    }

    func goTab(_ t: Tab, reset: Bool = true) {
        if reset { paths[t] = [] }
        tab = t
    }

    /// فتح مكان جاي من إشعار.
    func open(_ raw: String?) {
        guard let where_ = Push.safeOpen(raw) else { return }
        switch where_ {
        case "home": goTab(.home)
        case "orders":
            goTab(.account)
            if loggedIn { push(.orders) }
        case "subs":
            goTab(.account)
            if loggedIn { push(.subs) }
        case "account": goTab(.account)
        default:
            if where_.hasPrefix("track/") {
                goTab(.home); push(.track(String(where_.dropFirst(6))))
            } else if where_.hasPrefix("product/") {
                goTab(.home); push(.product(String(where_.dropFirst(8))))
            } else if where_.hasPrefix("shop?cat=") {
                goTab(.shop); push(.shop(category: String(where_.dropFirst(9))), on: .shop)
            }
        }
    }

    // MARK: - السلة

    func addToCart(_ p: Product, qty: Int, grind: String?) {
        var list = cart
        let item = CartItem(productId: p.id, qty: qty, grind: p.grind ? grind : nil, name: p.name, image: p.image, mark: p.mark)
        if let i = list.firstIndex(where: { $0.productId == p.id }) { list[i] = item } else { list.append(item) }
        saveCart(list)
    }

    func addRaw(_ item: CartItem) {
        var list = cart
        if let i = list.firstIndex(where: { $0.productId == item.productId }) { list[i] = item } else { list.append(item) }
        saveCart(Array(list.prefix(40)))
    }

    func setQty(_ productId: Int, _ qty: Int) {
        saveCart(cart.map { var c = $0; if c.productId == productId { c.qty = qty }; return c })
    }

    func setGrind(_ productId: Int, _ grind: String?) {
        saveCart(cart.map { var c = $0; if c.productId == productId { c.grind = grind }; return c })
    }

    func remove(_ productId: Int) { saveCart(cart.filter { $0.productId != productId }) }

    func clearCart() {
        saveCart([])
        setCoupon("")
    }

    func setCoupon(_ code: String) {
        coupon = code
        Prefs.coupon = code
    }

    /// السيرفر قال إن صنف اتشال أو اتقص: نظبط السلة على كلامه.
    func applyIssues(_ issues: [Issue]) {
        guard !issues.isEmpty else { return }
        var list = cart
        for i in issues {
            if i.kind == "short", let q = i.qty {
                list = list.map { var c = $0; if c.productId == i.productId { c.qty = q }; return c }
            } else {
                list.removeAll { $0.productId == i.productId }
            }
        }
        saveCart(list)
    }

    private func saveCart(_ list: [CartItem]) {
        cart = list
        Prefs.cart = list
    }

    // MARK: - الحساب

    func signedIn(_ auth: AuthData) {
        guard let t = auth.token else { return }
        token = t
        Keychain.save(t)
        loggedIn = true
        me = auth.me
        syncPush()
    }

    @discardableResult
    func refreshMe() async -> Me? {
        guard token != nil else { return nil }
        do {
            let m = try await api.me().me
            me = m
            return m
        } catch let e as ApiError {
            if e.status == 401 { forgetSession() }
            return nil
        } catch {
            return nil
        }
    }

    func logout() async {
        try? await api.logout()
        forgetSession()
    }

    /// التوكن اتلغى (خروج، مسح حساب، أو باسورد اتغيّر من جهاز تاني).
    func forgetSession() {
        token = nil
        me = nil
        loggedIn = false
        Prefs.wipePersonal()
        syncPush()
    }

    // MARK: - الإشعارات

    func pushTokenForUse() -> String? { pushOn ? pushToken : nil }

    func onPushToken(_ t: String) {
        pushToken = t
        Prefs.pushToken = t
        syncPush()
    }

    func syncPush() {
        guard pushOn, Push.ready else { return }
        Task {
            guard let t = await Push.token() else { return }
            pushAvailable = true
            if t != pushToken { pushToken = t; Prefs.pushToken = t }
            try? await api.pushRegister(token: t, branch: branch)
            await Push.subscribe("all")
            for b in config?.branches ?? [] {
                if b.id == branch { await Push.subscribe("branch-\(b.id)") } else { await Push.unsubscribe("branch-\(b.id)") }
            }
        }
    }

    func setPushOn(_ on: Bool) {
        pushOn = on
        Prefs.pushOff = !on
        if on {
            syncPush()
        } else {
            Task {
                if let t = pushToken { try? await api.pushForget(token: t) }
                await Push.unsubscribe("all")
                for b in config?.branches ?? [] { await Push.unsubscribe("branch-\(b.id)") }
            }
        }
    }
}


/// مكان واحد للمفتاح بقفل، يتقري من أي خيط.
final class SessionBox: @unchecked Sendable {
    private let lock = NSLock()
    private var _value: String?
    var value: String? {
        get { lock.lock(); defer { lock.unlock() }; return _value }
        set { lock.lock(); _value = newValue; lock.unlock() }
    }
}

/// حالة تحميل شاشة.
enum Load<T> {
    case loading
    case failed(String)
    case ok(T)

    var value: T? { if case .ok(let v) = self { return v }; return nil }
}

extension AppState {
    /// بيشغّل طلب ويحوّل الخطأ لرسالة (ولو المحل اتقفل يرجّع للبوابة).
    func load<T>(_ f: () async throws -> T) async -> Load<T> {
        do {
            return .ok(try await f())
        } catch is CancellationError {
            return .loading
        } catch {
            _ = handle(error)
            return .failed((error as? ApiError)?.message ?? ApiError.generic.message)
        }
    }

    /// نفس الكلام بس للأزرار: بيرجّع الخطأ لو حصل.
    func attempt<T>(_ f: () async throws -> T) async -> Result<T, ApiError> {
        do {
            return .success(try await f())
        } catch {
            if handle(error) { return .failure(ApiError(code: "closed", message: (error as? ApiError)?.message ?? "")) }
            return .failure((error as? ApiError) ?? .generic)
        }
    }

    func quickAdd(_ p: Product) {
        addToCart(p, qty: p.defaultQty, grind: config?.grindOptions.first?.code)
        let w = p.weights.first { $0.qty == p.defaultQty }?.label ?? ""
        say("اتضاف \(p.name)\(w.isEmpty ? "" : " (\(w))") للسلة", goCart: true)
    }
}

extension AppState {
    /// تفعيل الإشعارات: بيسأل النظام مرة واحدة، ولو العميل رافض قبل كده بيفتح الإعدادات.
    func enablePush() async -> Bool {
        guard Push.ready else { return false }
        if await Push.undetermined() {
            guard await Push.ask() else { return false }
        } else if !(await Push.permitted()) {
            Push.openSettings()
            return false
        }
        if !pushOn { setPushOn(true) }
        guard let t = await Push.token() else { return false }
        onPushToken(t)
        pushAvailable = true
        return true
    }
}
