import SwiftUI

// MARK: - اشترك ويوصلك لوحده

struct SubscribeScreen: View {
    @EnvironmentObject var app: AppState
    let slug: String
    @State private var state: Load<Product> = .loading

    private struct Key: Equatable { let slug: String; let branch: Int }

    var body: some View {
        Group {
            if !app.loggedIn {
                Empty(icon: "🔁", title: "ادخل حسابك الأول", text: "الاشتراك بيتربط بحسابك علشان نعرف نوصلك كل مرة ونفكّرك قبلها.") {
                    MainButton(title: "دخول أو حساب جديد", id: "sub-login") { app.push(.auth(register: false)) }.frame(width: 240)
                }
            } else {
                switch state {
                case .loading: ScrollView { ListSkeleton() }
                case .failed(let m): ErrorBox(message: m) { Task { await reload() } }
                case .ok(let p): SubscribeForm(p: p)
                }
            }
        }
        .background(Badr.shell.ignoresSafeArea())
        .keyboardDone()
        .navigationTitle("اشترك ويوصلك لوحده")
        .navigationBarTitleDisplayMode(.inline)
        .task(id: Key(slug: slug, branch: app.branch)) { if app.loggedIn { await reload() } }
        .onChange(of: app.loggedIn) { on in if on { Task { await reload() } } }
    }

    private func reload() async {
        let b = app.branch
        let r = await app.load { try await app.api.product(b, slug: slug).product }
        if case .loading = r { return }
        withAnimation(Motion.emphasized) { state = r }
    }
}

private struct SubscribeForm: View {
    @EnvironmentObject var app: AppState
    let p: Product

    @State private var grams = 0
    @State private var grind: String?
    @State private var every = 21
    @State private var start = 1
    @State private var pickup = false
    @State private var address = ""
    @State private var busy = false
    @State private var addressErr: String?
    @State private var ready = false

    private var discount: Int { app.growth?.subDiscount ?? 0 }
    private var intervals: [SubInterval] { app.growth?.subIntervals ?? [] }
    private var grinds: [GrindOption] { app.config?.grindOptions ?? [] }
    private var chosen: Weight? { p.weights.first { $0.qty == grams } }

    var body: some View {
        let price = chosen?.price ?? 0
        let after = price - price * discount / 100
        ScrollView {
            VStack(alignment: .leading, spacing: 16) {
                VStack(alignment: .leading, spacing: 6) {
                    Text(p.name).font(F.h2)
                    Text("اختار مرة واحدة والطلب بيتعمل لوحده. هيوصلك إشعار قبل كل طلب بيوم، وتقدر توقف أو تأجّل في أي وقت.")
                        .font(F.body(15)).foregroundStyle(Badr.inkSoft)
                    if discount > 0 {
                        Text("وفّر \(discount)٪ على كل طلب اشتراك").font(F.body(15, .bold)).foregroundStyle(Badr.olive)
                            .padding(.horizontal, 10).padding(.vertical, 6)
                            .background(RoundedRectangle(cornerRadius: 10, style: .continuous).fill(Badr.olive.opacity(0.1)))
                            .padding(.top, 4)
                    }
                }
                .enter(0)

                group("الوزن") {
                    ForEach(p.weights) { w in
                        Pill(text: w.label, selected: grams == w.qty, sub: money(w.price), id: "sw-\(w.qty)") { withAnimation(Motion.quick) { grams = w.qty } }
                    }
                }
                if p.grind && !grinds.isEmpty {
                    group("الطحن") {
                        ForEach(grinds) { g in
                            Pill(text: g.label, selected: grind == g.code, id: "sg-\(g.code)") { withAnimation(Motion.quick) { grind = g.code } }
                        }
                    }
                }
                group("يوصلك") {
                    ForEach(intervals) { i in
                        Pill(text: i.label, selected: every == i.days, id: "se-\(i.days)") { withAnimation(Motion.quick) { every = i.days } }
                    }
                }
                group("أول طلب") {
                    ForEach([1, 3, 7, 14], id: \.self) { d in
                        let l = [1: "بكرة", 3: "بعد ٣ أيام", 7: "بعد أسبوع", 14: "بعد أسبوعين"][d] ?? ""
                        Pill(text: l, selected: start == d, id: "ss-\(d)") { withAnimation(Motion.quick) { start = d } }
                    }
                }
                group("الاستلام") {
                    Pill(text: "توصيل", selected: !pickup, id: "sf-delivery") { withAnimation(Motion.emphasized) { pickup = false } }
                    Pill(text: "من فرع \(app.branchInfo?.name ?? "")", selected: pickup, id: "sf-pickup") { withAnimation(Motion.emphasized) { pickup = true } }
                }
                if !pickup {
                    Field(label: "عنوان التوصيل", text: $address, error: addressErr, content: .fullStreetAddress, lines: 2, maxLength: 300,
                          hint: "المنطقة والشارع ورقم العمارة والدور.", id: "s-address")
                        .onChange(of: address) { _ in addressErr = nil }
                        .transition(.opacity.combined(with: .move(edge: .top)))
                }

                Panel {
                    SumRow(label: "كل طلب", value: money(price))
                    if discount > 0 { SumRow(label: "خصم الاشتراك", value: "− \(money(price - after))", color: Badr.olive) }
                    SumRow(label: "هتدفع كل مرة", value: money(after), strong: true)
                    Text("+ التوصيل حسب مكانك. الدفع كاش وانت بتستلم.").font(F.small).foregroundStyle(Badr.inkSoft)
                }
                MainButton(title: "اشترك", busy: busy, enabled: chosen?.available == true, id: "sub-create") { create() }
            }
            .padding(16)
            .padding(.bottom, 24)
        }
        .scrollDismissesKeyboard(.interactively)
        .onAppear {
            guard !ready else { return }
            grams = p.weights.first { $0.qty == 1000 }?.qty ?? p.defaultQty
            grind = grinds.first?.code
            every = intervals.first { $0.days == 21 }?.days ?? intervals.first?.days ?? 21
            address = app.me?.address ?? ""
            ready = true
        }
    }

    private func group<C: View>(_ title: String, @ViewBuilder _ content: () -> C) -> some View {
        VStack(alignment: .leading, spacing: 8) {
            Text(title).font(F.label)
            Flow { content() }
        }
    }

    private func create() {
        if !pickup && address.trimmingCharacters(in: .whitespacesAndNewlines).count < 10 {
            withAnimation(Motion.quick) { addressErr = "اكتب العنوان بالتفصيل." }
            Haptic.error()
            return
        }
        busy = true
        Task {
            defer { busy = false }
            let r = await app.attempt {
                try await app.api.subCreate(productId: p.id, grams: grams, grind: p.grind ? grind : nil, everyDays: every,
                                            fulfilment: pickup ? "pickup" : "delivery", branch: app.branch, startInDays: start,
                                            address: address.trimmingCharacters(in: .whitespacesAndNewlines))
            }
            switch r {
            case .success(let d):
                Haptic.success()
                app.say(d.message ?? "اشتراكك اتعمل.")
                await app.refreshMe()
                app.pop()
                app.goTab(.account)
                app.push(.subs)
            case .failure(let e):
                if e.code != "closed" { app.say(e.message) }
            }
        }
    }
}

// MARK: - اشتراكاتي

struct SubsScreen: View {
    @EnvironmentObject var app: AppState
    @State private var subs: [Sub]?
    @State private var err: String?
    @State private var tick = 0
    @State private var busyId: Int?
    @State private var askCancel: Sub?

    var body: some View {
        Group {
            if let list = subs {
                if list.isEmpty {
                    Empty(icon: "🔁", title: "مفيش اشتراكات", text: "افتح أي بن واختار «اشترك ويوصلك لوحده»، والطلب هيتعمل كل فترة من غير ما تفتكر.") {
                        MainButton(title: "اختار البن") { app.goTab(.shop) }.frame(width: 220)
                    }
                } else {
                    ScrollView {
                        VStack(spacing: 12) {
                            ForEach(Array(list.enumerated()), id: \.element.id) { i, s in card(s).enter(i) }
                            Text("الطلب بيتعمل الساعة ٩ الصبح يوم معاده. الدفع كاش وانت بتستلم.")
                                .font(F.small).foregroundStyle(Badr.inkSoft).multilineTextAlignment(.center).padding(.top, 4)
                        }
                        .padding(16)
                    }
                    .accessibilityIdentifier("subs")
                }
            } else if let err {
                ErrorBox(message: err) { tick += 1 }
            } else {
                ScrollView { ListSkeleton(rows: 2) }
            }
        }
        .background(Badr.shell.ignoresSafeArea())
        .navigationTitle("اشتراكاتي")
        .navigationBarTitleDisplayMode(.inline)
        .task(id: tick) {
            switch await app.attempt({ try await app.api.subs() }) {
            case .success(let d): withAnimation(Motion.emphasized) { subs = d.subs }; err = nil
            case .failure(let e): if e.code != "closed" { err = e.message }
            }
        }
        .confirmationDialog("تلغي الاشتراك؟", isPresented: Binding(get: { askCancel != nil }, set: { if !$0 { askCancel = nil } }),
                            titleVisibility: .visible, presenting: askCancel) { s in
            Button("الغي", role: .destructive) { act(s, "cancel") }
            Button("رجوع", role: .cancel) {}
        } message: { s in
            Text("«\(s.label)» مش هيتعمل تاني. تقدر توقفه بدل ما تلغيه.")
        }
    }

    private func card(_ s: Sub) -> some View {
        let active = s.status == "active"
        let intervals = app.growth?.subIntervals ?? []
        return VStack(alignment: .leading, spacing: 6) {
            Text(s.label).font(F.body(17, .bold)).foregroundStyle(active ? Badr.ink : Badr.inkSoft)
            Text("\(s.everyLabel) — \(s.fulfilment == "pickup" ? "استلام من فرع \(s.branchName)" : "توصيل")")
                .font(F.small).foregroundStyle(Badr.inkSoft)
            Text(active ? "الطلب الجاي: \(s.nextText)" : "⏸ متوقف")
                .font(F.body(15, .semibold)).foregroundStyle(active ? Badr.olive : Badr.ember)
            Flow {
                ForEach(intervals) { iv in
                    Pill(text: iv.label, selected: s.everyDays == iv.days, enabled: busyId == nil, id: "sub-\(s.id)-e\(iv.days)") {
                        if s.everyDays != iv.days { act(s, "every", iv.days) }
                    }
                }
            }
            .padding(.top, 6)
            HStack(spacing: 8) {
                if active {
                    GhostButton(title: "أجّل الجاي", enabled: busyId == nil, id: "sub-\(s.id)-skip") { act(s, "skip") }
                    GhostButton(title: "وقّف", enabled: busyId == nil, id: "sub-\(s.id)-pause") { act(s, "pause") }
                } else {
                    GhostButton(title: "رجّعه", enabled: busyId == nil, id: "sub-\(s.id)-resume") { act(s, "resume") }
                }
                Button("الغي") { askCancel = s }
                    .font(F.body(15, .semibold)).tint(Badr.ember).disabled(busyId != nil)
                    .accessibilityIdentifier("sub-\(s.id)-cancel")
            }
            .padding(.top, 6)
        }
        .padding(16)
        .frame(maxWidth: .infinity, alignment: .leading)
        .background(RoundedRectangle(cornerRadius: 18, style: .continuous).fill(Badr.paper))
        .overlay(RoundedRectangle(cornerRadius: 18, style: .continuous).stroke(Badr.line, lineWidth: 1))
        .opacity(busyId == s.id ? 0.6 : 1)
        .animation(Motion.quick, value: busyId)
        .accessibilityElement(children: .contain)
        .accessibilityIdentifier("sub-\(s.id)")
    }

    private func act(_ s: Sub, _ action: String, _ days: Int = 0) {
        busyId = s.id
        Task {
            defer { busyId = nil }
            switch await app.attempt({ try await app.api.subUpdate(id: s.id, action: action, everyDays: days) }) {
            case .success(let r):
                withAnimation(Motion.emphasized) { subs = r.subs }
                if let m = r.message { app.say(m) }
            case .failure(let e): if e.code != "closed" { app.say(e.message) }
            }
        }
    }
}

// MARK: - ادعي صاحبك

struct ReferCard: View {
    let code: String
    let reward: String
    let loyaltyOn: Bool
    @State private var copied = false

    private var text: String {
        "جرّب بن محمصة بدر الدين 🧡 استخدم كودي \(code) وخد \(reward) على أول طلب: https://badralden.com/?ref=\(code)"
    }

    var body: some View {
        VStack(alignment: .leading, spacing: 12) {
            VStack(alignment: .leading, spacing: 4) {
                Text("🤝 ادعي صاحبك").font(F.h3)
                Text("صاحبك ياخد \(reward) على أول طلب" + (loyaltyOn ? "، وانت تاخد ختم زيادة في كارت الولاء لما يستلم طلبه." : "."))
                    .font(F.body(15)).foregroundStyle(Badr.inkSoft)
            }
            Text(code)
                .font(.system(size: 22, weight: .bold, design: .monospaced))
                .kerning(3)
                .foregroundStyle(Badr.ink)
                .padding(.horizontal, 16).padding(.vertical, 8)
                .background(RoundedRectangle(cornerRadius: 12, style: .continuous).fill(Badr.paper))
                .overlay(RoundedRectangle(cornerRadius: 12, style: .continuous).stroke(Badr.brass, lineWidth: 1))
                .environment(\.layoutDirection, .leftToRight)
                .textSelection(.enabled)
                .accessibilityIdentifier("ref-code")
            HStack(spacing: 8) {
                ShareLink(item: text) {
                    Text("ابعت لصاحبك").font(F.body(16, .bold)).foregroundStyle(.white)
                        .frame(maxWidth: .infinity, minHeight: 52)
                        .background(RoundedRectangle(cornerRadius: 14, style: .continuous).fill(Badr.flame))
                }
                .buttonStyle(PressStyle())
                .accessibilityIdentifier("ref-share")
                GhostButton(title: copied ? "اتنسخ ✓" : "انسخ", id: "ref-copy") {
                    UIPasteboard.general.string = text
                    Haptic.success()
                    withAnimation(Motion.quick) { copied = true }
                    DispatchQueue.main.asyncAfter(deadline: .now() + 1.6) { withAnimation(Motion.quick) { copied = false } }
                }
            }
        }
        .padding(16)
        .frame(maxWidth: .infinity, alignment: .leading)
        .background(RoundedRectangle(cornerRadius: 20, style: .continuous).fill(Badr.shell2))
        .accessibilityElement(children: .contain)
        .accessibilityIdentifier("refer")
    }
}
