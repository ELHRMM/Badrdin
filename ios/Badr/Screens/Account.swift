import SwiftUI

// MARK: - حسابي

struct AccountScreen: View {
    @EnvironmentObject var app: AppState
    @State private var askLogout = false

    var body: some View {
        ScrollView {
            VStack(alignment: .leading, spacing: 16) {
                Text("حسابي").font(F.h2).padding(.horizontal, 4)
                if !app.loggedIn {
                    Panel {
                        Text("أهلاً بيك في بدر الدين").font(F.h2)
                        Text("اعمل حساب علشان طلباتك تتحفظ، وبياناتك تتملى لوحدها، وتجمع أختام كارت الولاء وتاخد هدايا.")
                            .font(F.body(15)).foregroundStyle(Badr.inkSoft)
                        MainButton(title: "إنشاء حساب", id: "open-register") { app.push(.auth(register: true)) }.padding(.top, 8)
                        GhostButton(title: "عندي حساب — دخول", id: "open-login", full: true) { app.push(.auth(register: false)) }
                    }
                } else if let m = app.me {
                    VStack(alignment: .leading, spacing: 2) {
                        Text("أهلاً \(m.name.isEmpty ? "بيك" : m.name) 👋").font(F.h2).accessibilityIdentifier("hello")
                        Text(m.phone).font(F.small).foregroundStyle(Badr.inkSoft)
                    }
                    .padding(.horizontal, 4)
                    if m.loyalty.on {
                        LoyaltyCard(stamps: m.loyalty.stamps, rewards: m.loyalty.rewards, needed: m.loyalty.needed).enter(1)
                    }
                    if let g = app.growth, g.refOn, let code = m.refCode, !code.isEmpty {
                        ReferCard(code: code, reward: g.refReward, loyaltyOn: m.loyalty.on).enter(2)
                    }
                } else {
                    Bone(height: 160, radius: 22)
                }

                Panel {
                    if app.loggedIn {
                        MenuRow(icon: "🧾", label: "طلباتي", id: "m-orders") { app.push(.orders) }
                        if app.growth?.subOn == true { MenuRow(icon: "🔁", label: "اشتراكاتي", id: "m-subs") { app.push(.subs) } }
                        MenuRow(icon: "👤", label: "بياناتي ومكاني", id: "m-profile") { app.push(.profile) }
                        MenuRow(icon: "🔑", label: "كلمة المرور", id: "m-password") { app.push(.password) }
                    }
                    NotifRow()
                    MenuRow(icon: "📦", label: "تابع طلب", id: "m-track") { app.push(.trackFind) }
                    MenuRow(icon: "📍", label: "فرعينا", id: "m-branches") { app.push(.branches) }
                    if let wa = app.config?.support.whatsapp {
                        MenuRow(icon: "💬", label: "كلّمنا واتساب", id: "m-wa") { whatsapp(wa) }
                    }
                    MenuRow(icon: "🔒", label: "سياسة الخصوصية", id: "m-privacy") { openURL(app.config?.links.privacy ?? "https://badralden.com/privacy") }
                    MenuRow(icon: "📄", label: "الشروط والأحكام", id: "m-terms", last: !app.loggedIn) { openURL(app.config?.links.terms ?? "https://badralden.com/terms") }
                    if app.loggedIn { MenuRow(icon: "🚪", label: "خروج", id: "m-logout", last: true) { askLogout = true } }
                }

                if app.loggedIn {
                    Button("مسح الحساب") { app.push(.delete) }
                        .font(F.body(15, .semibold)).tint(Badr.ember).padding(10)
                        .accessibilityIdentifier("m-delete")
                }
                Text("نسخة \(Bundle.main.object(forInfoDictionaryKey: "CFBundleShortVersionString") as? String ?? "")")
                    .font(F.body(12)).foregroundStyle(Badr.inkSoft).frame(maxWidth: .infinity)
            }
            .padding(16)
        }
        .accessibilityIdentifier("account")
        .background(Badr.shell.ignoresSafeArea())
        .navigationBarHidden(true)
        .task(id: app.loggedIn) { if app.loggedIn { await app.refreshMe() } }
        .confirmationDialog("تخرج من حسابك؟", isPresented: $askLogout, titleVisibility: .visible) {
            Button("خروج", role: .destructive) {
                Task { await app.logout(); app.say("خرجت من حسابك.") }
            }
            .accessibilityIdentifier("confirm-logout")
            Button("لأ", role: .cancel) {}
        } message: {
            Text("السلة هتفضل زي ما هي.")
        }
    }
}

private struct LoyaltyCard: View {
    let stamps: Int
    let rewards: Int
    let needed: Int
    @State private var shown = false

    var body: some View {
        VStack(alignment: .leading, spacing: 14) {
            HStack {
                Text("كارت الولاء").font(F.display(20, .bold)).foregroundStyle(Badr.shell)
                Spacer()
                if rewards > 0 {
                    Text("عندك \(rewards) \(rewards == 1 ? "هدية" : "هدايا") 🎁").font(F.body(14, .bold)).foregroundStyle(Badr.flame)
                }
            }
            Flow(spacing: 10) {
                ForEach(0..<max(needed, 0), id: \.self) { i in
                    let on = i < stamps
                    let k: CGFloat = on ? (shown ? 1 : 0) : 1
                    ZStack {
                        Circle().fill(on ? Badr.flame.opacity(0.18) : Badr.shell.opacity(0.06))
                        Circle().stroke(on ? Badr.flame : Badr.shell.opacity(0.2), lineWidth: 1.5)
                        if on { Text("🌰").font(.system(size: 20)) }
                    }
                    .frame(width: 46, height: 46)
                    .scaleEffect(0.6 + 0.4 * k)
                    .opacity(0.3 + 0.7 * k)
                    .rotationEffect(.degrees((1 - k) * -25))
                    // الأختام بتتختم واحد ورا التاني
                    .animation(Motion.bouncy.delay(0.25 + Double(i) * 0.11), value: shown)
                }
            }
            let left = max(0, needed - stamps)
            Text(rewards > 0 ? "قول للكاشير أو اكتبها في ملاحظات الطلب وهتاخدها."
                 : left <= 1 ? "طلب واحد كمان والهدية تبقى لك."
                 : "فاضلك \(left) طلبات وتاخد هدية. الختم بيتحط لما الطلب يوصلك.")
                .font(F.body(15)).foregroundStyle(Badr.shell2)
        }
        .padding(18)
        .background(RoundedRectangle(cornerRadius: 22, style: .continuous).fill(Badr.ink))
        .accessibilityElement(children: .combine)
        .accessibilityLabel("كارت الولاء: \(stamps) من \(needed) أختام")
        .accessibilityIdentifier("loyalty")
        .onAppear { shown = true }
    }
}

/// مفتاح الإشعارات: بيظهر بس لو الإشعارات متجهزة في التطبيق.
private struct NotifRow: View {
    @EnvironmentObject var app: AppState
    @State private var on = false

    private func refresh() async {
        if app.pushOn { on = await Push.permitted() } else { on = false }
    }

    var body: some View {
        if Push.ready {
            VStack(spacing: 0) {
                HStack(spacing: 12) {
                    Text("🔔").font(.system(size: 18))
                    VStack(alignment: .leading, spacing: 2) {
                        Text("الإشعارات").font(F.text)
                        Text("حالة طلباتك، والصنف لما يرجع، والعروض").font(F.small).foregroundStyle(Badr.inkSoft)
                    }
                    Spacer()
                    Toggle("", isOn: Binding(get: { on }, set: { want in
                        if want {
                            Task { on = await app.enablePush() }
                        } else {
                            on = false
                            app.setPushOn(false)
                        }
                    }))
                    .labelsHidden()
                    .tint(Badr.flame)
                    .accessibilityIdentifier("notif-switch")
                }
                .padding(.vertical, 8).padding(.horizontal, 4)
                Divider().overlay(Badr.line)
            }
            .task { await refresh() }
            .onReceive(NotificationCenter.default.publisher(for: UIApplication.didBecomeActiveNotification)) { _ in
                Task { await refresh() }
            }
        }
    }
}

struct MenuRow: View {
    let icon: String
    let label: String
    let id: String
    var last = false
    let action: () -> Void

    var body: some View {
        VStack(spacing: 0) {
            Button(action: action) {
                HStack(spacing: 12) {
                    Text(icon).font(.system(size: 18))
                    Text(label).font(F.text).foregroundStyle(Badr.ink)
                    Spacer()
                    Image(systemName: "chevron.left").font(.system(size: 13, weight: .semibold)).foregroundStyle(Badr.inkSoft)
                        .flipsForRightToLeftLayoutDirection(false)
                }
                .padding(.vertical, 13).padding(.horizontal, 4)
                .contentShape(Rectangle())
            }
            .buttonStyle(PressStyle(scale: 0.98))
            .accessibilityIdentifier(id)
            if !last { Divider().overlay(Badr.line) }
        }
    }
}

// MARK: - دخول وتسجيل

struct AuthScreen: View {
    @EnvironmentObject var app: AppState
    let startRegister: Bool

    @State private var register = false
    @State private var started = false
    @State private var busy = false
    @State private var errors: [String: String] = [:]
    @State private var top: String?
    @State private var identifier = ""
    @State private var password = ""
    @State private var name = ""
    @State private var phone = ""
    @State private var email = ""
    @State private var newPass = ""
    @State private var confirm = ""
    @State private var terms = false
    @Namespace private var ns

    var body: some View {
        ScrollView {
            VStack(alignment: .leading, spacing: 14) {
                HStack(spacing: 0) {
                    ForEach([false, true], id: \.self) { isReg in
                        let label = isReg ? "حساب جديد" : "دخول"
                        let on = register == isReg
                        Button {
                            withAnimation(Motion.emphasized) { register = isReg; errors = [:]; top = nil }
                        } label: {
                            Text(label).font(F.body(15, .semibold)).foregroundStyle(on ? Badr.paper : Badr.ink)
                                .frame(maxWidth: .infinity).padding(.vertical, 11)
                                .background {
                                    if on { RoundedRectangle(cornerRadius: 11, style: .continuous).fill(Badr.ink).matchedGeometryEffect(id: "tab", in: ns) }
                                }
                        }
                        .buttonStyle(.plain)
                        .accessibilityIdentifier(isReg ? "tab-auth-register" : "tab-auth-login")
                    }
                }
                .padding(4)
                .background(RoundedRectangle(cornerRadius: 14, style: .continuous).fill(Badr.shell2))

                if let top { Notice(text: top) }

                if !register {
                    Field(label: "رقم الموبايل أو الإيميل", text: $identifier, keyboard: .emailAddress, content: .username, maxLength: 80, id: "l-id")
                    Field(label: "كلمة المرور", text: $password, content: .password, secure: true, maxLength: 100, id: "l-pass")
                    MainButton(title: "دخول", busy: busy, enabled: !identifier.isEmpty && !password.isEmpty, id: "l-go") { login() }
                    Button("نسيت كلمة المرور؟") { app.push(.forgot) }
                        .font(F.body(15, .semibold)).tint(Badr.flameDeep).padding(10)
                        .accessibilityIdentifier("l-forgot")
                } else {
                    Field(label: "اسمك بالكامل", text: $name, error: errors["name"], content: .name, maxLength: 60, id: "r-name")
                    Field(label: "رقم الموبايل", text: $phone, error: errors["phone"], keyboard: .phonePad, content: .telephoneNumber, maxLength: 20, id: "r-phone")
                    Field(label: "الإيميل — اختياري", text: $email, error: errors["email"], keyboard: .emailAddress, content: .emailAddress,
                          maxLength: 80, hint: "بيفيدك لو نسيت كلمة المرور.", id: "r-email")
                    Field(label: "كلمة المرور", text: $newPass, error: errors["password"], content: .newPassword, secure: true,
                          maxLength: 100, hint: "٦ حروف على الأقل.", id: "r-pass")
                    Field(label: "تأكيد كلمة المرور", text: $confirm, error: errors["confirm"], content: .newPassword, secure: true, maxLength: 100, id: "r-confirm")
                    HStack(alignment: .top, spacing: 10) {
                        Button { terms.toggle(); Haptic.tap() } label: {
                            Image(systemName: terms ? "checkmark.square.fill" : "square")
                                .font(.system(size: 22)).foregroundStyle(terms ? Badr.flame : Badr.inkSoft)
                        }
                        .accessibilityIdentifier("r-terms")
                        .accessibilityLabel("موافق على الشروط وسياسة الخصوصية")
                        .accessibilityAddTraits(terms ? .isSelected : [])
                        Text(.init("موافق على [الشروط](\(app.config?.links.terms ?? "https://badralden.com/terms")) و[سياسة الخصوصية](\(app.config?.links.privacy ?? "https://badralden.com/privacy"))"))
                            .font(F.body(15)).tint(Badr.flameDeep)
                    }
                    if let e = errors["terms"] { Text(e).font(F.small).foregroundStyle(Badr.ember) }
                    MainButton(title: "اعمل الحساب", busy: busy, enabled: !name.isEmpty && !phone.isEmpty && !newPass.isEmpty, id: "r-go") { signUp() }
                        .padding(.top, 6)
                }
            }
            .padding(16)
        }
        .scrollDismissesKeyboard(.interactively)
        .background(Badr.shell.ignoresSafeArea())
        .keyboardDone()
        .navigationTitle(register ? "إنشاء حساب" : "تسجيل الدخول")
        .navigationBarTitleDisplayMode(.inline)
        .onAppear { if !started { register = startRegister; started = true } }
    }

    private func login() {
        busy = true; top = nil
        Task {
            defer { busy = false }
            switch await app.attempt({ try await app.api.login(identifier.trimmingCharacters(in: .whitespaces), password: password) }) {
            case .success(let r):
                app.signedIn(r)
                app.say("أهلاً بيك تاني.")
                app.pop()
            case .failure(let e): if e.code != "closed" { top = e.message; Haptic.error() }
            }
        }
    }

    private func signUp() {
        busy = true; top = nil; errors = [:]
        Task {
            defer { busy = false }
            let t = { (s: String) in s.trimmingCharacters(in: .whitespaces) }
            switch await app.attempt({ try await app.api.register(name: t(name), phone: t(phone), email: t(email), password: newPass, confirm: confirm, terms: terms) }) {
            case .success(let r):
                if let id = r.claimId {
                    app.say(r.message ?? "بعتنالك كود.")
                    app.push(.claim(id: id, sentTo: r.sentTo ?? ""))
                } else {
                    app.signedIn(r)
                    app.say("أهلاً بيك في بدر الدين. حسابك جاهز.")
                    app.pop()
                }
            case .failure(let e):
                guard e.code != "closed" else { return }
                withAnimation(Motion.quick) { errors = e.fields }
                top = e.message
                Haptic.error()
            }
        }
    }
}

/// الرقم عليه طلبات قديمة كضيف: كود تأكيد قبل ما يتربط بالحساب.
struct ClaimScreen: View {
    @EnvironmentObject var app: AppState
    let claimId: String
    let sentTo: String
    @State private var code = ""
    @State private var busy = false
    @State private var error: String?
    @FocusState private var focused: Bool

    var body: some View {
        ScrollView {
            VStack(spacing: 14) {
                Text("الرقم ده عليه طلبات قبل كده. اكتب الكود اللي وصلك علشان نربطها بحسابك.")
                    .font(F.text).foregroundStyle(Badr.inkSoft).multilineTextAlignment(.center)
                if !sentTo.isEmpty { Text("بعتناه على \(sentTo)").font(F.small).foregroundStyle(Badr.inkSoft) }
                OtpBoxes(code: $code, error: error != nil, focused: $focused)
                    .padding(.top, 8)
                    .onChange(of: code) { v in error = nil; if v.count == 6 { go() } }
                if let error { Text(error).font(F.body(15)).foregroundStyle(Badr.ember).multilineTextAlignment(.center) }
                MainButton(title: "أكّد", busy: busy, enabled: code.count == 6, id: "claim-go") { go() }
            }
            .padding(24)
        }
        .background(Badr.shell.ignoresSafeArea())
        .navigationTitle("أكّد رقمك")
        .navigationBarTitleDisplayMode(.inline)
        .onAppear { focused = true }
    }

    private func go() {
        guard !busy, code.count == 6 else { return }
        busy = true; error = nil
        Task {
            defer { busy = false }
            switch await app.attempt({ try await app.api.claim(claimId, code: code) }) {
            case .success(let r):
                app.signedIn(r)
                app.say("تمام، حسابك جاهز وطلباتك القديمة ظهرت.")
                // نرجع للمكان اللي العميل جه منه قبل شاشة الدخول
                var path = app.paths[app.tab] ?? []
                while let last = path.last, case .claim = last { path.removeLast() }
                if let last = path.last, case .auth = last { path.removeLast() }
                app.paths[app.tab] = path
            case .failure(let e):
                guard e.code != "closed" else { return }
                error = e.message; code = ""; Haptic.error()
            }
        }
    }
}

/// نسيت كلمة المرور: رقم/إيميل ← كود ← كلمة مرور جديدة.
struct ForgotScreen: View {
    @EnvironmentObject var app: AppState
    @State private var stage = "ask"
    @State private var resetId = ""
    @State private var identifier = ""
    @State private var code = ""
    @State private var pass = ""
    @State private var confirm = ""
    @State private var busy = false
    @State private var msg: String?
    @State private var error: String?
    @FocusState private var focused: Bool

    var body: some View {
        ScrollView {
            VStack(spacing: 14) {
                switch stage {
                case "ask":
                    Text("اكتب رقم موبايلك أو الإيميل اللي على الحساب، وهنبعتلك كود.").font(F.text).foregroundStyle(Badr.inkSoft)
                    Field(label: "رقم الموبايل أو الإيميل", text: $identifier, keyboard: .emailAddress, content: .username, maxLength: 80, id: "fg-id")
                    if let error { Text(error).font(F.body(15)).foregroundStyle(Badr.ember) }
                    MainButton(title: "ابعتلي كود", busy: busy, enabled: !identifier.isEmpty, id: "fg-go") { start() }
                case "code":
                    if let msg { Text(msg).font(F.text).foregroundStyle(Badr.inkSoft).multilineTextAlignment(.center) }
                    OtpBoxes(code: $code, error: error != nil, focused: $focused)
                        .onChange(of: code) { v in error = nil; if v.count == 6 { verify() } }
                    if let error { Text(error).font(F.body(15)).foregroundStyle(Badr.ember).multilineTextAlignment(.center) }
                    MainButton(title: "كمّل", busy: busy, enabled: code.count == 6) { verify() }
                default:
                    Text("اكتب كلمة مرور جديدة.").font(F.text).foregroundStyle(Badr.inkSoft)
                    Field(label: "كلمة المرور الجديدة", text: $pass, content: .newPassword, secure: true, maxLength: 100, hint: "٦ حروف على الأقل.")
                    Field(label: "تأكيدها", text: $confirm, content: .newPassword, secure: true, maxLength: 100)
                    if let error { Text(error).font(F.body(15)).foregroundStyle(Badr.ember) }
                    MainButton(title: "احفظ وادخل", busy: busy, enabled: !pass.isEmpty && !confirm.isEmpty) { reset() }
                }
            }
            .padding(16)
            .animation(Motion.emphasized, value: stage)
        }
        .background(Badr.shell.ignoresSafeArea())
        .keyboardDone()
        .navigationTitle("نسيت كلمة المرور")
        .navigationBarTitleDisplayMode(.inline)
    }

    private func start() {
        busy = true; error = nil
        Task {
            defer { busy = false }
            switch await app.attempt({ try await app.api.forgotStart(identifier.trimmingCharacters(in: .whitespaces)) }) {
            case .success(let r): resetId = r.resetId; msg = r.message; stage = "code"; focused = true
            case .failure(let e): if e.code != "closed" { error = e.message }
            }
        }
    }

    private func verify() {
        guard !busy, code.count == 6 else { return }
        busy = true; error = nil
        Task {
            defer { busy = false }
            switch await app.attempt({ try await app.api.forgotVerify(resetId, code: code) }) {
            case .success: stage = "reset"
            case .failure(let e):
                guard e.code != "closed" else { return }
                error = e.message; code = ""
                if e.code == "expired" { stage = "ask" }
            }
        }
    }

    private func reset() {
        busy = true; error = nil
        Task {
            defer { busy = false }
            switch await app.attempt({ try await app.api.forgotReset(resetId, password: pass, confirm: confirm) }) {
            case .success(let r):
                app.signedIn(r)
                app.say("غيّرنا كلمة المرور ودخلناك على حسابك.")
                app.paths[app.tab] = []
            case .failure(let e):
                guard e.code != "closed" else { return }
                error = e.message
                if e.code == "expired" { stage = "ask" }
            }
        }
    }
}

// MARK: - طلباتي

struct OrdersScreen: View {
    @EnvironmentObject var app: AppState
    @State private var state: Load<[Order]> = .loading

    var body: some View {
        Group {
            switch state {
            case .loading: ScrollView { ListSkeleton() }
            case .failed(let m): ErrorBox(message: m) { Task { await reload() } }
            case .ok(let list) where list.isEmpty:
                Empty(icon: "🧾", title: "لسه ماطلبتش", text: "أول طلب هيظهر هنا، وتقدر تطلبه تاني بضغطة.") {
                    MainButton(title: "اطلب دلوقتي") { app.goTab(.shop) }.frame(width: 220)
                }
            case .ok(let list):
                ScrollView {
                    LazyVStack(spacing: 12) {
                        ForEach(Array(list.enumerated()), id: \.element.id) { i, o in
                            Button { app.push(.order(o.token)) } label: { OrderRow(o: o) }
                                .buttonStyle(PressStyle(scale: 0.98))
                                .enter(i)
                        }
                    }
                    .padding(16)
                }
                .accessibilityIdentifier("orders")
                .refreshable { await reload() }
            }
        }
        .background(Badr.shell.ignoresSafeArea())
        .navigationTitle("طلباتي")
        .navigationBarTitleDisplayMode(.inline)
        .task { await reload() }
    }

    private func reload() async {
        let r = await app.load { try await app.api.myOrders().orders }
        if case .loading = r { return }
        withAnimation(Motion.emphasized) { state = r }
    }
}

private struct OrderRow: View {
    let o: Order
    var body: some View {
        HStack {
            VStack(alignment: .leading, spacing: 4) {
                Text(o.ref).font(F.body(16, .bold)).foregroundStyle(Badr.ink)
                Text("\(arDate(o.createdAt)) — فرع \(o.branchName)").font(F.small).foregroundStyle(Badr.inkSoft)
                StatusChip(status: o.status, label: o.statusLabel).padding(.top, 2)
            }
            Spacer()
            Text(money(o.total)).font(F.display(17, .bold)).foregroundStyle(Badr.ink)
        }
        .padding(16)
        .background(RoundedRectangle(cornerRadius: 18, style: .continuous).fill(Badr.paper))
        .overlay(RoundedRectangle(cornerRadius: 18, style: .continuous).stroke(Badr.line, lineWidth: 1))
    }
}

struct StatusChip: View {
    let status: String
    let label: String
    var body: some View {
        let color: Color = {
            switch status {
            case "done": return Badr.olive
            case "cancelled": return Badr.ember
            case "shipping", "ready": return Badr.flameDeep
            default: return Badr.brass
            }
        }()
        Text(label).font(F.body(13, .semibold)).foregroundStyle(color)
            .padding(.horizontal, 10).padding(.vertical, 3)
            .background(RoundedRectangle(cornerRadius: 8, style: .continuous).fill(color.opacity(0.1)))
    }
}

struct OrderScreen: View {
    @EnvironmentObject var app: AppState
    let token: String
    @State private var state: Load<Order> = .loading

    var body: some View {
        Group {
            switch state {
            case .loading: ScrollView { ListSkeleton() }
            case .failed(let m): ErrorBox(message: m) { Task { await reload() } }
            case .ok(let o):
                ScrollView {
                    VStack(spacing: 10) {
                        OrderTimeline(o: o)
                        if o.status != "done" && o.status != "cancelled" {
                            MainButton(title: "تابعه لحظة بلحظة") { app.push(.track(o.token)) }
                        }
                        GhostButton(title: "اطلبه تاني", id: "reorder", full: true) { reorder(o) }
                    }
                    .padding(16)
                }
            }
        }
        .background(Badr.shell.ignoresSafeArea())
        .navigationTitle("تفاصيل الطلب")
        .navigationBarTitleDisplayMode(.inline)
        .task { await reload() }
    }

    private func reload() async {
        let r = await app.load { try await app.api.myOrder(token).order }
        if case .loading = r { return }
        withAnimation(Motion.emphasized) { state = r }
    }

    private func reorder(_ o: Order) {
        if o.branch != app.branch { app.setBranch(o.branch) }
        let grinds = app.config?.grindOptions ?? []
        for i in o.items ?? [] {
            guard let pid = i.productId else { continue }
            let g = grinds.first { $0.label == i.grind }?.code
            app.addRaw(CartItem(productId: pid, qty: i.qty, grind: g, name: i.name, image: nil, mark: String(i.name.prefix(2))))
        }
        app.say("حطّينا الأصناف في السلة. راجعها وكمّل.")
        app.goTab(.cart)
    }
}

// MARK: - بياناتي ومكاني

struct ProfileScreen: View {
    @EnvironmentObject var app: AppState
    @State private var name = ""
    @State private var address = ""
    @State private var email = ""
    @State private var filled = false
    @State private var busy = false
    @State private var errors: [String: String] = [:]
    @State private var placeMsg: String?
    @State private var showMap = false
    @State private var locator = OneShotLocation()

    var body: some View {
        ScrollView {
            VStack(alignment: .leading, spacing: 14) {
                Field(label: "اسمك", text: $name, error: errors["name"], content: .name, maxLength: 60)
                Field(label: "عنوانك", text: $address, content: .fullStreetAddress, lines: 3, maxLength: 300, hint: "المنطقة والشارع ورقم العمارة والدور.")
                Field(label: "الإيميل — اختياري", text: $email, error: errors["email"], keyboard: .emailAddress, content: .emailAddress, maxLength: 80)
                Text("الرقم \(app.me?.phone ?? "") هو مفتاح حسابك، مابيتغيّرش من هنا.").font(F.small).foregroundStyle(Badr.inkSoft)
                MainButton(title: "احفظ", busy: busy) { save() }

                Panel {
                    Text("مكانك المحفوظ").font(F.h3)
                    Text(placeMsg ?? (app.me?.lat != nil ? "مكانك محفوظ عندنا، وبيتحط لوحده في طلباتك."
                                      : "لما نعرف مكانك بنحسب التوصيل صح ويتحط لوحده في طلباتك الجاية."))
                        .font(F.small).foregroundStyle(Badr.inkSoft)
                    HStack(spacing: 8) {
                        GhostButton(title: "📍 مكاني الحالي") {
                            Task {
                                if let l = await locator.get() {
                                    await savePlace(l.coordinate.latitude, l.coordinate.longitude)
                                } else {
                                    placeMsg = "مقدرناش نوصل لمكانك. اسمح بالمكان من الإعدادات أو اختار على الخريطة."
                                }
                            }
                        }
                        GhostButton(title: "🗺 على الخريطة") { showMap = true }
                    }
                    .padding(.top, 4)
                    if app.me?.lat != nil {
                        Button("امسح المكان") {
                            Task {
                                switch await app.attempt({ try await app.api.clearPlace() }) {
                                case .success(let m): placeMsg = m.message; await app.refreshMe()
                                case .failure(let e): placeMsg = e.message
                                }
                            }
                        }
                        .font(F.body(15, .semibold)).tint(Badr.ember).padding(.top, 6)
                    }
                }
                .padding(.top, 8)
            }
            .padding(16)
        }
        .scrollDismissesKeyboard(.interactively)
        .background(Badr.shell.ignoresSafeArea())
        .keyboardDone()
        .navigationTitle("بياناتي ومكاني")
        .navigationBarTitleDisplayMode(.inline)
        .onAppear(perform: fill)
        .onChange(of: app.me) { _ in fill() }
        .sheet(isPresented: $showMap) {
            let b = app.branchInfo
            MapPicker(start: .init(latitude: app.me?.lat ?? b?.lat ?? 30.0305, longitude: app.me?.lng ?? b?.lng ?? 31.488)) { c in
                Task { await savePlace(c.latitude, c.longitude) }
            }
        }
    }

    private func fill() {
        guard !filled, let m = app.me else { return }
        name = m.name; address = m.address ?? ""; email = m.email ?? ""; filled = true
    }

    private func savePlace(_ lat: Double, _ lng: Double) async {
        switch await app.attempt({ try await app.api.savePlace(lat: lat, lng: lng) }) {
        case .success(let m): placeMsg = m.message; await app.refreshMe()
        case .failure(let e): placeMsg = e.message
        }
    }

    private func save() {
        busy = true; errors = [:]
        Task {
            defer { busy = false }
            let t = { (s: String) in s.trimmingCharacters(in: .whitespacesAndNewlines) }
            switch await app.attempt({ try await app.api.updateMe(name: t(name), address: t(address), email: t(email)) }) {
            case .success(let r):
                app.me = r.me
                Haptic.success()
                app.say(r.message ?? "حفظنا بياناتك.")
            case .failure(let e):
                guard e.code != "closed" else { return }
                errors = e.fields
                app.say(e.message)
            }
        }
    }
}

struct PasswordScreen: View {
    @EnvironmentObject var app: AppState
    @State private var current = ""
    @State private var pass = ""
    @State private var confirm = ""
    @State private var busy = false
    @State private var errors: [String: String] = [:]
    @State private var top: String?

    var body: some View {
        ScrollView {
            VStack(alignment: .leading, spacing: 14) {
                if let top { Notice(text: top) }
                Field(label: "كلمة المرور الحالية", text: $current, error: errors["current"], content: .password, secure: true, maxLength: 100)
                Field(label: "الجديدة", text: $pass, error: errors["password"], content: .newPassword, secure: true, maxLength: 100, hint: "٦ حروف على الأقل.")
                Field(label: "تأكيد الجديدة", text: $confirm, content: .newPassword, secure: true, maxLength: 100)
                Text("لما تغيّرها، أي جهاز تاني داخل بحسابك هيطلع.").font(F.small).foregroundStyle(Badr.inkSoft)
                MainButton(title: "غيّرها", busy: busy, enabled: !current.isEmpty && !pass.isEmpty) {
                    busy = true; errors = [:]; top = nil
                    Task {
                        defer { busy = false }
                        switch await app.attempt({ try await app.api.changePassword(current: current, password: pass, confirm: confirm) }) {
                        case .success(let m): app.say(m.message ?? "غيّرنا كلمة المرور."); app.pop()
                        case .failure(let e):
                            guard e.code != "closed" else { return }
                            errors = e.fields; top = e.message
                        }
                    }
                }
            }
            .padding(16)
        }
        .background(Badr.shell.ignoresSafeArea())
        .keyboardDone()
        .navigationTitle("كلمة المرور")
        .navigationBarTitleDisplayMode(.inline)
    }
}

/// مسح الحساب من جوه التطبيق — شرط Apple (Guideline 5.1.1(v)).
struct DeleteAccountScreen: View {
    @EnvironmentObject var app: AppState
    @State private var pass = ""
    @State private var sure = false
    @State private var busy = false
    @State private var error: String?

    var body: some View {
        ScrollView {
            VStack(alignment: .leading, spacing: 14) {
                Panel {
                    Text("إيه اللي بيتمسح؟").font(F.h3)
                    ForEach([
                        "حسابك وكلمة المرور، وكل الأجهزة اللي داخل منها.",
                        "اسمك ورقمك وإيميلك وعنوانك ومكانك — من الحساب ومن كل طلباتك القديمة.",
                        "أختام كارت الولاء والهدايا اللي لسه ماخدتهاش، واشتراكاتك.",
                        "رسايل التأكيد وتنبيهات «رجع المتاح» والإشعارات على جهازك.",
                    ], id: \.self) { Text("• \($0)").font(F.body(15)) }
                    Text("بنحتفظ بس بقيمة الفواتير والأصناف من غير أي بيانات تخصك، علشان الحسابات.")
                        .font(F.small).foregroundStyle(Badr.inkSoft).padding(.top, 4)
                }
                Field(label: "اكتب كلمة المرور علشان نتأكد إنه انت", text: $pass, content: .password, secure: true, maxLength: 100, id: "del-pass")
                Button { sure.toggle(); Haptic.tap() } label: {
                    HStack(spacing: 10) {
                        Image(systemName: sure ? "checkmark.square.fill" : "square").font(.system(size: 22)).foregroundStyle(sure ? Badr.ember : Badr.inkSoft)
                        Text("فاهم إن المسح نهائي ومينفعش يرجع.").font(F.body(15)).foregroundStyle(Badr.ink)
                    }
                }
                .accessibilityIdentifier("del-sure")
                .accessibilityAddTraits(sure ? .isSelected : [])
                if let error { Notice(text: error) }
                MainButton(title: "امسح حسابي نهائيًا", busy: busy, enabled: sure && !pass.isEmpty, id: "del-go") { delete() }
                Button {
                    openURL(app.config?.links.deleteAccount ?? "https://badralden.com/delete-account")
                } label: {
                    Text("تقدر كمان تمسحه من الموقع: \(app.config?.links.deleteAccount ?? "badralden.com/delete-account")")
                        .font(F.small).foregroundStyle(Badr.inkSoft).multilineTextAlignment(.leading)
                }
            }
            .padding(16)
        }
        .accessibilityIdentifier("delete-screen")
        .background(Badr.shell.ignoresSafeArea())
        .keyboardDone()
        .navigationTitle("مسح الحساب")
        .navigationBarTitleDisplayMode(.inline)
    }

    private func delete() {
        busy = true; error = nil
        Task {
            defer { busy = false }
            let token = app.pushTokenForUse()
            switch await app.attempt({ try await app.api.deleteAccount(password: pass) }) {
            case .success(let m):
                if let token { try? await app.api.pushForget(token: token) }
                app.forgetSession()
                app.clearCart()
                app.say(m.message ?? "مسحنا حسابك.")
                app.goTab(.account)
            case .failure(let e):
                guard e.code != "closed" else { return }
                error = e.message
            }
        }
    }
}

// MARK: - فرعينا

struct BranchesScreen: View {
    @EnvironmentObject var app: AppState
    var body: some View {
        ScrollView {
            VStack(spacing: 12) {
                ForEach(app.config?.branches ?? []) { b in
                    Panel {
                        Text("فرع \(b.name)").font(F.h2)
                        Text(b.area).font(F.body(15)).foregroundStyle(Badr.inkSoft)
                        Text("مواعيدنا \(app.config?.hours.text ?? "")").font(F.small).foregroundStyle(Badr.inkSoft)
                        HStack(spacing: 8) {
                            if !b.map.isEmpty { GhostButton(title: "🗺 الخريطة") { openURL(b.map) } }
                            GhostButton(title: "🧭 Apple Maps") {
                                openURL("https://maps.apple.com/?ll=\(b.lat),\(b.lng)&q=\("بدر الدين \(b.name)".addingPercentEncoding(withAllowedCharacters: .urlQueryAllowed) ?? "")")
                            }
                            if let ph = app.config?.support.phone { GhostButton(title: "📞 اتصل") { dial(ph) } }
                        }
                        .padding(.top, 8)
                    }
                }
            }
            .padding(16)
        }
        .background(Badr.shell.ignoresSafeArea())
        .navigationTitle("فرعينا")
        .navigationBarTitleDisplayMode(.inline)
    }
}
