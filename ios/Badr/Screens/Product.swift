import SwiftUI

struct ProductScreen: View {
    @EnvironmentObject var app: AppState
    let slug: String
    @State private var state: Load<ProductData> = .loading

    private struct Key: Equatable { let slug: String; let branch: Int }

    var body: some View {
        Group {
            switch state {
            case .loading:
                ScrollView {
                    VStack(alignment: .leading, spacing: 14) {
                        Bone(radius: 24).aspectRatio(1.25, contentMode: .fit)
                        Bone(height: 26, width: 220)
                        Bone(height: 16)
                        Bone(height: 180, radius: 20)
                    }
                    .padding(16)
                }
            case .failed(let m):
                ErrorBox(message: m) { Task { await reload() } }
            case .ok(let d):
                ProductBody(p: d.product, related: d.related)
                    .id(d.product.id)
                    .transition(.opacity)
            }
        }
        .background(Badr.shell.ignoresSafeArea())
        .keyboardDone()
        .navigationTitle(state.value?.product.name ?? "")
        .navigationBarTitleDisplayMode(.inline)
        .task(id: Key(slug: slug, branch: app.branch)) { await reload() }
    }

    private func reload() async {
        let b = app.branch
        let r = await app.load { try await app.api.product(b, slug: slug) }
        if case .loading = r { return }
        withAnimation(Motion.emphasized) { state = r }
    }
}

private struct ProductBody: View {
    @EnvironmentObject var app: AppState
    let p: Product
    let related: [Product]

    @State private var qty = 0
    @State private var grind: String?
    @State private var added = false

    private var grinds: [GrindOption] { app.config?.grindOptions ?? [] }
    private var chosen: Weight? { p.weights.first { $0.qty == qty } }

    var body: some View {
        ScrollView {
            VStack(alignment: .leading, spacing: 0) {
                ProductArt(url: p.image, mark: p.mark, corner: 24)
                    .aspectRatio(1.25, contentMode: .fit)
                    .opacity(p.inStock ? 1 : 0.6)
                    .padding(.horizontal, 16)
                    .enter(0)

                VStack(alignment: .leading, spacing: 6) {
                    if !p.category.name.isEmpty { Text(p.category.name).font(F.small).foregroundStyle(Badr.inkSoft) }
                    Text(p.name).font(F.display(26, .bold)).foregroundStyle(Badr.ink).accessibilityIdentifier("product-name")
                    if !p.blurb.isEmpty { Text(p.blurb).font(F.text).foregroundStyle(Badr.inkSoft) }
                    HStack(alignment: .lastTextBaseline, spacing: 6) {
                        Text(money(p.price)).font(F.display(22, .bold)).foregroundStyle(Badr.ink)
                        Text(p.unitLabel).font(F.body(14)).foregroundStyle(Badr.inkSoft)
                    }
                    .padding(.top, 4)
                }
                .padding(20)
                .enter(1)

                Group {
                    if p.inStock { buyPanel } else { StockAlertPanel(p: p) }
                }
                .padding(.horizontal, 20)
                .enter(2)

                if !related.isEmpty {
                    SectionHeader(title: "من نفس القسم").padding(.top, 26)
                    ScrollView(.horizontal, showsIndicators: false) {
                        HStack(alignment: .top, spacing: 12) {
                            ForEach(related) { r in
                                ProductCard(p: r, compact: true, open: { app.push(.product(r.slug)) })
                                    .frame(width: 150)
                            }
                        }
                        .padding(.horizontal, 16).padding(.vertical, 8)
                    }
                    .padding(.bottom, 24)
                }
            }
            .padding(.bottom, 24)
        }
        .onAppear {
            if qty == 0 { qty = p.defaultQty; grind = grinds.first?.code }
        }
    }

    private var buyPanel: some View {
        Panel {
            Text(p.unit == "piece" ? "العدد" : "الوزن").font(F.label)
            Flow {
                ForEach(p.weights) { w in
                    Pill(text: w.label, selected: qty == w.qty, sub: money(w.price), enabled: w.available, id: "w-\(w.qty)") {
                        withAnimation(Motion.quick) { qty = w.qty }
                    }
                }
            }
            if p.grind && !grinds.isEmpty {
                Text("الطحن").font(F.label).padding(.top, 8)
                Flow {
                    ForEach(grinds) { g in
                        Pill(text: g.label, selected: grind == g.code, id: "g-\(g.code)") { withAnimation(Motion.quick) { grind = g.code } }
                    }
                }
            }
            MainButton(
                title: chosen.map { "أضف للسلة — \(money($0.price))" } ?? "أضف للسلة",
                done: added ? "اتضافت للسلة" : nil,
                enabled: chosen?.available == true,
                id: "add-to-cart"
            ) {
                guard let c = chosen, c.available else { return }
                app.addToCart(p, qty: qty, grind: grind)
                Haptic.success()
                withAnimation(Motion.emphasized) { added = true }
                app.say("اتضاف \(p.name) (\(c.label))", goCart: true)
                DispatchQueue.main.asyncAfter(deadline: .now() + 1.6) { withAnimation(Motion.emphasized) { added = false } }
            }
            .padding(.top, 10)
            if let g = app.growth, g.subOn {
                GhostButton(title: "🔁 اشترك ويوصلك لوحده" + (g.subDiscount > 0 ? " — وفّر \(g.subDiscount)٪" : ""), id: "open-subscribe", full: true) {
                    app.push(.subscribe(p.slug))
                }
            }
        }
    }
}

/// الصنف خلص: نسجّل العميل ونبلّغه أول ما يرجع.
private struct StockAlertPanel: View {
    @EnvironmentObject var app: AppState
    let p: Product
    @State private var phone = ""
    @State private var busy = false
    @State private var pushBusy = false
    @State private var error: String?

    var body: some View {
        Panel {
            Text("خلص من الفرع ده دلوقتي").font(F.h3).foregroundStyle(Badr.ember)
            if Push.ready {
                Text("أول ما يرجع يوصلك إشعار على طول.").font(F.body(15)).foregroundStyle(Badr.inkSoft)
                MainButton(title: "🔔 ابعتلي إشعار لما يرجع", busy: pushBusy, id: "alert-push") {
                    pushBusy = true
                    Task {
                        defer { pushBusy = false }
                        guard await app.enablePush(), let t = app.pushTokenForUse() else {
                            app.say("فعّل الإشعارات من إعدادات الموبايل، أو سيب رقمك.")
                            return
                        }
                        switch await app.attempt({ try await app.api.stockAlert(productId: p.id, branch: app.branch, phone: "", pushToken: t) }) {
                        case .success(let m): app.say(m.message ?? "تمام، هنبلغك.")
                        case .failure(let e): app.say(e.message)
                        }
                    }
                }
                .padding(.top, 6)
                Text("أو سيب رقمك ونبعتلك رسالة:").font(F.small).foregroundStyle(Badr.inkSoft).padding(.top, 8)
            } else {
                Text("سيب رقمك وأول ما يرجع هنبعتلك رسالة.").font(F.body(15)).foregroundStyle(Badr.inkSoft)
            }
            Field(label: "رقم الموبايل", text: $phone, error: error, keyboard: .phonePad, content: .telephoneNumber, maxLength: 20, id: "alert-phone")
            GhostButton(title: "نبّهني لما يرجع", enabled: !busy && !phone.isEmpty, id: "alert-phone-send", full: true) {
                busy = true; error = nil
                Task {
                    defer { busy = false }
                    switch await app.attempt({ try await app.api.stockAlert(productId: p.id, branch: app.branch, phone: phone, pushToken: app.pushTokenForUse()) }) {
                    case .success(let m): app.say(m.message ?? "تمام، هنبلغك."); phone = ""
                    case .failure(let e): error = e.fields["phone"].flatMap { $0.isEmpty ? nil : $0 } ?? e.message
                    }
                }
            }
        }
    }
}
