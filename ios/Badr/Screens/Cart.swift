import SwiftUI

struct CartScreen: View {
    @EnvironmentObject var app: AppState
    @State private var quote: QuoteData?
    @State private var error: String?
    @State private var tick = 0
    @State private var notes: [String] = []

    private struct Key: Equatable { let cart: [CartItem]; let coupon: String; let branch: Int; let tick: Int }

    var body: some View {
        Group {
            if app.cart.isEmpty {
                VStack(alignment: .leading, spacing: 0) {
                    Text("السلة").font(F.h2).padding(20)
                    Empty(icon: "🧺", title: "السلة فاضية", text: "اختار أصنافك من المحمصة وهتلاقيها هنا.") {
                        MainButton(title: "اتفرّج على الأصناف") { app.goTab(.shop) }.frame(width: 240)
                    }
                    .accessibilityIdentifier("cart-empty")
                }
            } else {
                filled
            }
        }
        .background(Badr.shell.ignoresSafeArea())
        .navigationBarHidden(true)
        // كل تغيير في السلة = حسبة جديدة من السيرفر (الأسعار مابتتحسبش على الموبايل)
        .task(id: Key(cart: app.cart, coupon: app.coupon, branch: app.branch, tick: tick)) { await requote() }
    }

    private func requote() async {
        guard !app.cart.isEmpty else { quote = nil; error = nil; return }
        try? await Task.sleep(nanoseconds: 200_000_000)
        if Task.isCancelled { return }
        let b = app.branch, items = app.cart, c = app.coupon
        do {
            let q = try await app.api.quote(b, items: items, coupon: c, fulfilment: "delivery", lat: nil, lng: nil)
            error = nil
            if !q.issues.isEmpty {
                notes = q.issues.map(\.message)
                app.applyIssues(q.issues)
            }
            if !c.isEmpty, let ce = q.totals.couponError {
                app.say(ce)
                app.setCoupon("")
            }
            withAnimation(Motion.emphasized) { quote = q }
        } catch is CancellationError {
        } catch let e as URLError where e.code == .cancelled {
        } catch {
            if !app.handle(error) { self.error = (error as? ApiError)?.message ?? ApiError.generic.message }
        }
    }

    private var filled: some View {
        let q = quote
        let paused = q?.ordersPaused == true || app.config?.ordersPaused == true
        return VStack(spacing: 0) {
            ScrollView {
                LazyVStack(alignment: .leading, spacing: 0) {
                    HStack {
                        Text("السلة").font(F.h2)
                        Spacer()
                        Text("فرع \(app.branchInfo?.name ?? "")").font(F.small).foregroundStyle(Badr.inkSoft)
                    }
                    .padding(20)
                    ForEach(notes, id: \.self) { Notice(text: $0).padding(.horizontal, 16).padding(.bottom, 6) }
                    if let q {
                        if let free = app.config?.freeDeliveryOver, free > 0 {
                            FreeDeliveryBar(amount: q.totals.subtotal - q.totals.discount, freeOver: free)
                        }
                        ForEach(q.lines) { line in
                            CartLine(line: line)
                                .transition(.asymmetric(insertion: .opacity, removal: .move(edge: .leading).combined(with: .opacity)))
                        }
                        if !q.with.isEmpty {
                            SectionHeader(title: "ناس كتير بتاخد معاه").padding(.top, 18)
                            ScrollView(.horizontal, showsIndicators: false) {
                                HStack(alignment: .top, spacing: 12) {
                                    ForEach(q.with) { p in
                                        ProductCard(p: p, compact: true, open: { app.push(.product(p.slug)) }) {
                                                app.addToCart(p, qty: p.defaultQty, grind: app.config?.grindOptions.first?.code)
                                                app.say("اتضاف \(p.name)")
                                            }
                                        .frame(width: 150)
                                    }
                                }
                                .padding(.horizontal, 16).padding(.vertical, 8)
                            }
                        }
                        CouponBox().padding(.horizontal, 16).padding(.vertical, 10)
                        TotalsPanel(q: q).padding(.horizontal, 16).padding(.vertical, 6)
                    } else if let error {
                        ErrorBox(message: error) { tick += 1 }
                    } else {
                        ListSkeleton(rows: 2)
                    }
                }
                .padding(.bottom, 20)
                .animation(Motion.emphasized, value: q?.lines.map(\.id))
            }
            .accessibilityIdentifier("cart")
            .scrollDismissesKeyboard(.interactively)

            // الإجمالي وزرار الطلب ثابتين تحت — مش محتاج تنزل تدوّر عليهم
            if let q {
                VStack(spacing: 8) {
                    if paused {
                        Notice(text: "الفرع قافل دلوقتي. بناخد الطلبات \(app.config?.hours.text ?? "").")
                    } else if !q.totals.meetsMin {
                        Notice(text: "أقل طلب \(money(q.totals.minOrder)). زوّد شوية وكمّل.", color: Badr.flameDeep)
                    }
                    HStack(spacing: 12) {
                        VStack(alignment: .leading, spacing: 0) {
                            Text("الإجمالي").font(F.small).foregroundStyle(Badr.inkSoft)
                            Text(money(q.totals.subtotal - q.totals.discount))
                                .font(F.display(21, .heavy)).foregroundStyle(Badr.flameDeep)
                                .contentTransition(.numericText())
                                .animation(Motion.emphasized, value: q.totals.subtotal - q.totals.discount)
                            Text("+ التوصيل").font(F.body(12)).foregroundStyle(Badr.inkSoft)
                        }
                        Spacer()
                        MainButton(title: "كمّل الطلب", enabled: !q.lines.isEmpty && q.totals.meetsMin && !paused, id: "go-checkout") {
                            app.push(.checkout)
                        }
                        .frame(width: 190)
                    }
                }
                .padding(.horizontal, 16).padding(.vertical, 12)
                .background(Badr.paper.ignoresSafeArea(edges: .bottom))
                .overlay(alignment: .top) { Rectangle().fill(Badr.line).frame(height: 1) }
            }
        }
    }
}

private struct CartLine: View {
    @EnvironmentObject var app: AppState
    let line: QuoteLine

    var body: some View {
        let p = line.product
        let grinds = app.config?.grindOptions ?? []
        HStack(alignment: .top, spacing: 12) {
            Button { app.push(.product(p.slug)) } label: {
                ProductArt(url: p.image, mark: p.mark, corner: 14).frame(width: 76, height: 76)
            }
            .buttonStyle(PressStyle())
            VStack(alignment: .leading, spacing: 8) {
                HStack(alignment: .top) {
                    Text(p.name).font(F.body(16, .semibold)).foregroundStyle(Badr.ink).lineLimit(2)
                    Spacer()
                    Text(money(line.amount)).font(F.body(15, .bold)).foregroundStyle(Badr.ink)
                        .contentTransition(.numericText()).animation(Motion.emphasized, value: line.amount)
                }
                HStack(spacing: 8) {
                    Menu {
                        ForEach(p.weights.filter { $0.available || $0.qty == line.qty }) { w in
                            Button("\(w.label) — \(money(w.price))") { app.setQty(p.id, w.qty) }
                        }
                    } label: { chip(line.label) }
                    .accessibilityIdentifier("qty-\(p.slug)")
                    if p.grind && !grinds.isEmpty {
                        Menu {
                            ForEach(grinds) { g in Button(g.label) { app.setGrind(p.id, g.code) } }
                        } label: { chip(line.grindLabel ?? "الطحن") }
                        .accessibilityIdentifier("grind-\(p.slug)")
                    }
                }
                Button {
                    Haptic.tap()
                    withAnimation(Motion.emphasized) { app.remove(p.id) }
                } label: {
                    Text("🗑 شيله").font(F.body(14, .semibold)).foregroundStyle(Badr.ember).padding(.vertical, 4)
                }
                .accessibilityIdentifier("remove-\(p.slug)")
            }
        }
        .padding(12)
        .background(RoundedRectangle(cornerRadius: 18, style: .continuous).fill(Badr.paper))
        .overlay(RoundedRectangle(cornerRadius: 18, style: .continuous).stroke(Badr.line, lineWidth: 1))
        .padding(.horizontal, 16).padding(.vertical, 6)
        .accessibilityIdentifier("line-\(p.slug)")
    }

    private func chip(_ text: String) -> some View {
        HStack(spacing: 4) {
            Text(text).font(F.body(14, .semibold)).foregroundStyle(Badr.ink).lineLimit(1)
            Image(systemName: "chevron.down").font(.system(size: 11, weight: .semibold)).foregroundStyle(Badr.inkSoft)
        }
        .padding(.horizontal, 12).padding(.vertical, 7)
        .overlay(RoundedRectangle(cornerRadius: 12, style: .continuous).stroke(Badr.lineStrong, lineWidth: 1))
    }
}

private struct CouponBox: View {
    @EnvironmentObject var app: AppState
    @State private var code = ""

    var body: some View {
        if !app.coupon.isEmpty {
            HStack {
                Text("كود الخصم: \(app.coupon)").font(F.body(15, .semibold)).foregroundStyle(Badr.olive)
                Spacer()
                Button("شيله") { app.setCoupon("") }.font(F.body(15, .semibold)).tint(Badr.ember)
            }
        } else {
            HStack(alignment: .bottom, spacing: 8) {
                Field(label: "عندك كود خصم؟", text: $code, maxLength: 24, id: "coupon")
                    .onChange(of: code) { v in
                        let clean = String(v.uppercased().filter { $0.isLetter || $0.isNumber || $0 == "-" || $0 == "_" })
                        if clean != v { code = clean }
                    }
                GhostButton(title: "طبّق", id: "apply-coupon") {
                    let c = code.trimmingCharacters(in: .whitespaces)
                    if !c.isEmpty { app.setCoupon(c) }
                }
            }
        }
    }
}

private struct TotalsPanel: View {
    @EnvironmentObject var app: AppState
    let q: QuoteData

    var body: some View {
        let t = q.totals
        let net = t.subtotal - t.discount
        let free = app.config?.freeDeliveryOver ?? 0
        let range = app.config?.deliveryRange
        let delivery: String = {
            if free > 0 && net >= free { return "مجاني" }
            if let r = range, r.min != r.max { return "من \(money(r.min)) لـ \(money(r.max))" }
            if let r = range { return money(r.min) }
            return "حسب مكانك"
        }()
        return Panel {
            SumRow(label: "المجموع", value: money(t.subtotal))
            if t.discount > 0 {
                SumRow(label: "الخصم" + (t.coupon.map { " (\($0.label))" } ?? ""), value: "− \(money(t.discount))", color: Badr.olive)
            }
            SumRow(label: "التوصيل", value: delivery)
            SumRow(label: "الإجمالي من غير التوصيل", value: money(net), strong: true).padding(.top, 4)
            Text("سعر التوصيل بيتحسب بالظبط من مكانك في الخطوة الجاية — أو استلم من الفرع ببلاش.")
                .font(F.small).foregroundStyle(Badr.inkSoft)
        }
    }
}

/// «فاضلك كذا وتوصيلك يبقى ببلاش» — الشريط بيتملي بحركة كل ما السلة تكبر، ويقلب أخضر أول ما يوصل.
struct FreeDeliveryBar: View {
    let amount: Int
    let freeOver: Int

    var body: some View {
        let reached = amount >= freeOver
        let progress = min(1, max(0, CGFloat(amount) / CGFloat(max(1, freeOver))))
        VStack(alignment: .leading, spacing: 8) {
            Group {
                if reached {
                    Text("🎉 التوصيل بقى ببلاش").font(F.body(15, .bold)).foregroundStyle(Badr.olive)
                } else {
                    (Text("فاضلك ").font(F.body(15)).foregroundColor(Badr.ink)
                     + Text(money(freeOver - amount)).font(F.body(15, .bold)).foregroundColor(Badr.flameDeep)
                     + Text(" وتوصيلك يبقى ببلاش").font(F.body(15)).foregroundColor(Badr.ink))
                }
            }
            .transition(.opacity.combined(with: .move(edge: .bottom)))
            .id(reached)
            GeometryReader { g in
                ZStack(alignment: .leading) {
                    Capsule().fill(Badr.ink.opacity(0.1))
                    Capsule().fill(reached ? Badr.olive : Badr.flame).frame(width: g.size.width * progress)
                }
            }
            .frame(height: 8)
            .animation(.timingCurve(0.2, 0, 0, 1, duration: 0.7), value: progress)
        }
        .padding(14)
        .background(RoundedRectangle(cornerRadius: 16, style: .continuous).fill(Badr.shell2))
        .padding(.horizontal, 16).padding(.vertical, 4)
        .animation(Motion.emphasized, value: reached)
        .accessibilityElement(children: .combine)
        .accessibilityIdentifier("free-bar")
    }
}
