import SwiftUI
import UIKit

final class AppDelegate: NSObject, UIApplicationDelegate {
    func application(_ application: UIApplication, didFinishLaunchingWithOptions launchOptions: [UIApplication.LaunchOptionsKey: Any]? = nil) -> Bool {
        Push.configure()
        return true
    }
}

@main
struct BadrApp: App {
    @UIApplicationDelegateAdaptor(AppDelegate.self) private var delegate
    @StateObject private var app = AppState()
    @Environment(\.scenePhase) private var phase

    init() {
        Self.styleBars()
    }

    var body: some Scene {
        WindowGroup {
            RootView()
                .environmentObject(app)
                .environment(\.layoutDirection, .rightToLeft)
                .environment(\.locale, Locale(identifier: "ar_EG@numbers=latn"))
                .preferredColorScheme(.light)
                .tint(Badr.flame)
                .onAppear {
                    let state = app
                    Push.onToken = { [weak state] t in state?.onPushToken(t) }
                    Push.onOpen = { [weak state] where_ in state?.open(where_) }
                }
                .onOpenURL { url in app.openLink(url) }
                .onContinueUserActivity(NSUserActivityTypeBrowsingWeb) { a in if let u = a.webpageURL { app.openLink(u) } }
        }
        .onChange(of: phase) { p in
            // رجع للتطبيق: نشوف لو المحل فتح/اتقفل
            if p == .active, case .open = app.gate { Task { try? await app.loadConfig() } }
        }
    }

    private static func styleBars() {
        // العربي من اليمين للشمال في كل حتة، حتى لو لغة الموبايل إنجليزي
        UIView.appearance().semanticContentAttribute = .forceRightToLeft

        let ink = UIColor(red: 0x2E / 255, green: 0x1A / 255, blue: 0x10 / 255, alpha: 1)
        let shell = UIColor(red: 0xFA / 255, green: 0xF3 / 255, blue: 0xE6 / 255, alpha: 1)
        let paper = UIColor(red: 0xFF / 255, green: 0xFA / 255, blue: 0xF1 / 255, alpha: 1)
        let flame = UIColor(red: 0xED / 255, green: 0x6A / 255, blue: 0x1E / 255, alpha: 1)
        let soft = UIColor(red: 0x7A / 255, green: 0x59 / 255, blue: 0x42 / 255, alpha: 1)
        let titleFont = UIFont(name: "Almarai-Bold", size: 17) ?? .boldSystemFont(ofSize: 17)
        let tabFont = UIFont(name: "IBMPlexSansArabic-SemiBold", size: 11) ?? .systemFont(ofSize: 11, weight: .semibold)

        let nav = UINavigationBarAppearance()
        nav.configureWithOpaqueBackground()
        nav.backgroundColor = shell
        nav.shadowColor = .clear
        nav.titleTextAttributes = [.foregroundColor: ink, .font: titleFont]
        UINavigationBar.appearance().standardAppearance = nav
        UINavigationBar.appearance().scrollEdgeAppearance = nav
        UINavigationBar.appearance().compactAppearance = nav
        UINavigationBar.appearance().tintColor = ink

        let tab = UITabBarAppearance()
        tab.configureWithOpaqueBackground()
        tab.backgroundColor = paper
        for item in [tab.stackedLayoutAppearance, tab.inlineLayoutAppearance, tab.compactInlineLayoutAppearance] {
            item.normal.iconColor = soft
            item.normal.titleTextAttributes = [.foregroundColor: soft, .font: tabFont]
            item.selected.iconColor = flame
            item.selected.titleTextAttributes = [.foregroundColor: flame, .font: tabFont]
        }
        UITabBar.appearance().standardAppearance = tab
        UITabBar.appearance().scrollEdgeAppearance = tab
    }
}

extension AppState {
    /// رابط من برّه (badralden.com أو badralden://) — بنفتح بس الأشكال المعروفة.
    func openLink(_ url: URL) {
        let host = url.host?.lowercased() ?? ""
        var path = url.path.trimmingCharacters(in: CharacterSet(charactersIn: "/"))
        if url.scheme == "badralden" { path = ([host] + url.pathComponents.filter { $0 != "/" }).joined(separator: "/") }
        else if host != "badralden.com" && host != "www.badralden.com" { return }
        let q = URLComponents(url: url, resolvingAgainstBaseURL: false)?.queryItems ?? []
        if let ref = q.first(where: { $0.name == "ref" })?.value, ref.range(of: "^BD[A-HJKMNP-Z2-9]{5}$", options: .regularExpression) != nil {
            setCoupon(ref)
            say("طبّقنا كود صاحبك \(ref) على سلتك 🧡")
        }
        if path.hasPrefix("product/") { open(path) }
        else if path == "track", let t = q.first(where: { $0.name == "t" })?.value { open("track/" + t) }
        else if let c = q.first(where: { $0.name == "cat" })?.value, path == "shop" { open("shop?cat=" + c) }
    }
}

struct RootView: View {
    @EnvironmentObject var app: AppState

    var body: some View {
        ZStack {
            switch app.gate {
            case .loading: LoadingGate()
            case .failed(let m): FailedGate(message: m) { Task { await app.boot() } }
            case .soon(let s): SoonScreen(seconds: s) { Task { await app.boot() } }
            case .maintenance(let n): MaintenanceScreen(note: n) { Task { await app.boot() } }
            case .update: UpdateScreen()
            case .open: MainTabs().transition(.opacity)
            }
        }
        .animation(Motion.emphasized, value: app.gate)
        .task { if case .loading = app.gate { await app.boot() } }
    }
}

struct MainTabs: View {
    @EnvironmentObject var app: AppState

    var body: some View {
        TabView(selection: Binding(get: { app.tab }, set: { t in
            // ضغطة تانية على نفس التبويب ترجّعه لأوله
            if t == app.tab { app.paths[t] = [] }
            app.tab = t
            Haptic.tap()
        })) {
            stack(.home) { HomeScreen() }
                .tabItem { Label("الرئيسية", systemImage: "house") }
                .tag(Tab.home)
            stack(.shop) { ShopScreen() }
                .tabItem { Label("المحمصة", systemImage: "square.grid.2x2") }
                .tag(Tab.shop)
            stack(.cart) { CartScreen() }
                .tabItem { Label("السلة", systemImage: "bag") }
                .badge(app.cart.count)
                .tag(Tab.cart)
            stack(.account) { AccountScreen() }
                .tabItem { Label("حسابي", systemImage: "person") }
                .tag(Tab.account)
        }
        .overlay(alignment: .bottom) { ToastHost() }
        .onAppear { app.syncPush() }
    }

    private func stack<V: View>(_ t: Tab, @ViewBuilder root: () -> V) -> some View {
        NavigationStack(path: Binding(get: { app.paths[t] ?? [] }, set: { app.paths[t] = $0 })) {
            root()
                .navigationDestination(for: Route.self) { r in destination(r) }
        }
    }

    @ViewBuilder
    private func destination(_ r: Route) -> some View {
        switch r {
        case .product(let s): ProductScreen(slug: s)
        case .shop(let c): ShopScreen(initialCategory: c, showsTitle: false)
        case .checkout: CheckoutScreen()
        case .otp(let id, let sentTo, let wait): OtpScreen(checkoutId: id, sentTo: sentTo, resendAfter: wait)
        case .done(let t): DoneScreen(token: t)
        case .track(let t): TrackScreen(token: t)
        case .trackFind: TrackFindScreen()
        case .auth(let reg): AuthScreen(startRegister: reg)
        case .claim(let id, let sentTo): ClaimScreen(claimId: id, sentTo: sentTo)
        case .forgot: ForgotScreen()
        case .orders: OrdersScreen()
        case .order(let t): OrderScreen(token: t)
        case .profile: ProfileScreen()
        case .password: PasswordScreen()
        case .delete: DeleteAccountScreen()
        case .branches: BranchesScreen()
        case .subs: SubsScreen()
        case .subscribe(let s): SubscribeScreen(slug: s)
        }
    }
}

/// الرسالة المؤقتة تحت، فوق شريط التبويبات.
private struct ToastHost: View {
    @EnvironmentObject var app: AppState
    @State private var shown: ToastMsg?

    var body: some View {
        VStack {
            if let t = shown {
                HStack(spacing: 12) {
                    Text(t.text).font(F.body(15, .medium)).foregroundStyle(Badr.paper).multilineTextAlignment(.leading)
                    if t.goCart && app.tab != .cart {
                        Button("روح للسلة") {
                            shown = nil
                            app.goTab(.cart)
                        }
                        .font(F.body(15, .bold)).tint(Badr.flame)
                        .accessibilityIdentifier("toast-cart")
                    }
                }
                .padding(.horizontal, 18).padding(.vertical, 12)
                .background(Capsule().fill(Badr.ink.opacity(0.95)))
                .shadow(color: .black.opacity(0.18), radius: 10, y: 4)
                .padding(.horizontal, 16)
                .transition(.move(edge: .bottom).combined(with: .opacity))
                .accessibilityElement(children: .contain)
                .accessibilityIdentifier("toast")
                .onTapGesture { withAnimation(Motion.emphasized) { shown = nil } }
            }
        }
        .padding(.bottom, 62)
        .animation(Motion.emphasized, value: shown)
        .onChange(of: app.toast) { t in
            guard let t else { return }
            shown = t
            UIAccessibility.post(notification: .announcement, argument: t.text)
            DispatchQueue.main.asyncAfter(deadline: .now() + 3.2) {
                if shown == t { shown = nil }
            }
        }
    }
}
