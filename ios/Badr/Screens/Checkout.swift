import SwiftUI
import MapKit

struct CheckoutScreen: View {
    @EnvironmentObject var app: AppState

    @State private var name = ""
    @State private var phone = ""
    @State private var email = ""
    @State private var address = ""
    @State private var note = ""
    @State private var pickup = false
    @State private var lat: Double?
    @State private var lng: Double?
    @State private var prefilled = false
    @State private var locating = false
    @State private var placeMsg: String?
    @State private var errors: [String: String] = [:]
    @State private var busy = false
    @State private var quote: QuoteData?
    @State private var quoteErr: String?
    @State private var tick = 0
    @State private var gift = false
    @State private var giftName = ""
    @State private var giftPhone = ""
    @State private var giftMsg = ""
    @State private var showMap = false
    @State private var locator = OneShotLocation()

    private var giftOn: Bool { app.growth?.giftOn == true }
    private var fulfilment: String { pickup ? "pickup" : "delivery" }

    private struct Key: Equatable {
        let cart: [CartItem]; let branch: Int; let coupon: String; let fulfilment: String
        let lat: Double?; let lng: Double?; let tick: Int; let gift: Bool
    }

    var body: some View {
        ScrollView {
            VStack(alignment: .leading, spacing: 14) {
                if !app.loggedIn {
                    Button { app.push(.auth(register: false)) } label: {
                        HStack {
                            Text("عندك حساب؟ ادخل وبياناتك هتتملى لوحدها وتاخد أختام الولاء.")
                                .font(F.body(14)).foregroundStyle(Badr.ink).multilineTextAlignment(.leading)
                            Spacer()
                            Text("دخول").font(F.body(15, .bold)).foregroundStyle(Badr.flameDeep)
                        }
                        .padding(14)
                        .background(RoundedRectangle(cornerRadius: 14, style: .continuous).fill(Badr.shell2))
                    }
                    .buttonStyle(PressStyle())
                }

                ModeSwitch(pickup: $pickup)

                Field(label: "اسمك", text: $name, error: errors["name"], content: .name, maxLength: 60, id: "f-name")
                Field(label: "رقم الموبايل", text: $phone, error: errors["phone"], keyboard: .phonePad, content: .telephoneNumber,
                      maxLength: 20, hint: "هيوصلك عليه كود تأكيد الطلب.", id: "f-phone")
                Field(label: app.config?.emailRequired == true ? "الإيميل (هيوصلك عليه الكود)" : "الإيميل — اختياري",
                      text: $email, error: errors["email"], keyboard: .emailAddress, content: .emailAddress, maxLength: 80, id: "f-email")

                if pickup {
                    Panel {
                        Text("هتستلم من فرع \(app.branchInfo?.name ?? "")").font(F.h3)
                        Text(app.branchInfo?.area ?? "").font(F.body(15)).foregroundStyle(Badr.inkSoft)
                    }
                    .transition(.opacity)
                } else {
                    Field(label: "العنوان بالتفصيل", text: $address, error: errors["address"], content: .fullStreetAddress, lines: 3,
                          maxLength: 300, hint: "المنطقة والشارع ورقم العمارة والدور.", id: "f-address")
                    Panel {
                        Text("مكانك على الخريطة").font(F.label)
                        Text(placeMsg ?? "بيخلّي سعر التوصيل ووقته مظبوطين، والمندوب يوصلك على طول.")
                            .font(F.small).foregroundStyle(lat != nil ? Badr.olive : Badr.inkSoft)
                            .accessibilityIdentifier("place-msg")
                        HStack(spacing: 8) {
                            GhostButton(title: locating ? "بندوّر…" : "📍 خد مكاني الحالي", enabled: !locating, id: "locate") { locate() }
                            GhostButton(title: "🗺 على الخريطة", id: "open-map") { showMap = true }
                        }
                        .padding(.top, 4)
                    }
                    .transition(.opacity)
                }

                if giftOn {
                    GiftBox(on: $gift, name: $giftName, phone: $giftPhone, message: $giftMsg,
                            wrapFee: app.growth?.giftWrapFee ?? 0, errors: errors) { on in
                        if on { withAnimation(Motion.emphasized) { pickup = false } }
                    }
                }

                Field(label: "ملاحظات — اختياري", text: $note, lines: 2, maxLength: 300,
                      hint: "عندك هدية في كارت الولاء؟ اكتبها هنا.", id: "f-note")

                if let q = quote {
                    Summary(q: q, pickup: pickup)
                } else if let quoteErr {
                    ErrorBox(message: quoteErr) { tick += 1 }
                } else {
                    Bone(height: 160, radius: 20)
                }

                let paused = quote?.ordersPaused == true || app.config?.ordersPaused == true
                if paused { Notice(text: "الفرع قافل دلوقتي. بناخد الطلبات \(app.config?.hours.text ?? "").") }
                MainButton(title: "ابعتلي كود التأكيد", busy: busy,
                           enabled: (quote.map { !$0.lines.isEmpty && $0.totals.meetsMin } ?? false) && !paused,
                           id: "send-code") { submit() }
                Text("الدفع كاش عند الاستلام. هنبعتلك كود على \(app.config?.emailRequired == true ? "الإيميل" : "الموبايل") تأكّد بيه الطلب.")
                    .font(F.small).foregroundStyle(Badr.inkSoft).multilineTextAlignment(.center).frame(maxWidth: .infinity)
            }
            .padding(16)
            .padding(.bottom, 24)
            .animation(Motion.emphasized, value: pickup)
        }
        .scrollDismissesKeyboard(.interactively)
        .background(Badr.shell.ignoresSafeArea())
        .keyboardDone()
        .navigationTitle("إتمام الطلب")
        .navigationBarTitleDisplayMode(.inline)
        .sheet(isPresented: $showMap) {
            let b = app.branchInfo
            MapPicker(start: CLLocationCoordinate2D(latitude: lat ?? b?.lat ?? 30.0305, longitude: lng ?? b?.lng ?? 31.488)) { c in
                lat = c.latitude; lng = c.longitude
                placeMsg = "تمام، خدنا لوكيشنك. هنوصلك تحت بيتك من غير ما نتصل ونزعجك."
            }
        }
        .onAppear(perform: prefill)
        .onChange(of: app.me) { _ in prefill() }
        .task(id: Key(cart: app.cart, branch: app.branch, coupon: app.coupon, fulfilment: fulfilment, lat: lat, lng: lng, tick: tick, gift: gift)) {
            await requote()
        }
    }

    /// البيانات بتتملى لوحدها: من الحساب لو داخل، وإلا من آخر طلب على الجهاز ده.
    private func prefill() {
        guard !prefilled else { return }
        let c = Prefs.contact
        let m = app.me
        if !app.loggedIn || m != nil { prefilled = true } else { return }
        name = (m?.name).flatMap { $0.isEmpty ? nil : $0 } ?? c["name"] ?? ""
        phone = m?.phone ?? c["phone"] ?? ""
        email = m?.email ?? c["email"] ?? ""
        address = m?.address ?? c["address"] ?? ""
        if let la = m?.lat, let ln = m?.lng {
            lat = la; lng = ln
            placeMsg = "هنستخدم مكانك المحفوظ في حسابك."
        }
    }

    private func requote() async {
        guard !app.cart.isEmpty else { return }
        try? await Task.sleep(nanoseconds: 150_000_000)
        if Task.isCancelled { return }
        let b = app.branch, items = app.cart, c = app.coupon, f = fulfilment
        let la = lat, ln = lng, g = gift && giftOn && !pickup
        do {
            let q = try await app.api.quote(b, items: items, coupon: c, fulfilment: f, lat: la, lng: ln, gift: g)
            quoteErr = nil
            withAnimation(Motion.emphasized) { quote = q }
        } catch is CancellationError {
        } catch let e as URLError where e.code == .cancelled {
        } catch {
            if !app.handle(error) { quoteErr = (error as? ApiError)?.message ?? ApiError.generic.message }
        }
    }

    private func locate() {
        locating = true
        Task {
            let loc = await locator.get()
            locating = false
            if let loc {
                lat = loc.coordinate.latitude
                lng = loc.coordinate.longitude
                placeMsg = "تمام، خدنا لوكيشنك. هنوصلك تحت بيتك من غير ما نتصل ونزعجك."
            } else {
                placeMsg = "مقدرناش نوصل لمكانك. اسمح بالمكان من الإعدادات، أو اختار مكانك على الخريطة."
            }
        }
    }

    private func submit() {
        var e: [String: String] = [:]
        if name.trimmingCharacters(in: .whitespaces).count < 3 { e["name"] = "اكتب اسمك كامل." }
        if normalizePhone(phone) == nil { e["phone"] = "رقم موبايل مصري صحيح، مثال 01012345678." }
        if !pickup && address.trimmingCharacters(in: .whitespacesAndNewlines).count < 10 {
            e["address"] = "اكتب العنوان بالتفصيل: المنطقة والشارع ورقم العمارة."
        }
        if app.config?.emailRequired == true && !isEmail(email.trimmingCharacters(in: .whitespaces)) {
            e["email"] = "اكتب إيميل صحيح علشان نبعتلك كود التأكيد."
        }
        let sendGift = gift && giftOn
        if sendGift {
            if pickup { e["fulfilment"] = "الهدية بتتوصّل للعنوان، اختار «توصيل»." }
            if giftName.trimmingCharacters(in: .whitespaces).count < 2 { e["gift_name"] = "اكتب اسم اللي هتوصله الهدية." }
            if normalizePhone(giftPhone) == nil { e["gift_phone"] = "رقم موبايل المستلم، علشان المندوب يكلّمه." }
        }
        withAnimation(Motion.quick) { errors = e }
        guard e.isEmpty else {
            Haptic.error()
            app.say("راجع البيانات اللي باللون الأحمر.")
            return
        }
        busy = true
        let t = { (s: String) in s.trimmingCharacters(in: .whitespacesAndNewlines) }
        Task {
            defer { busy = false }
            let r = await app.attempt {
                try await app.api.checkoutStart(
                    app.branch, items: app.cart, coupon: app.coupon, name: t(name), phone: t(phone), email: t(email),
                    fulfilment: fulfilment, address: t(address), note: t(note),
                    lat: pickup ? nil : lat, lng: pickup ? nil : lng,
                    gift: sendGift ? GiftInput(name: t(giftName), phone: t(giftPhone), message: t(giftMsg)) : nil
                )
            }
            switch r {
            case .success(let s):
                Prefs.contact = ["name": t(name), "phone": t(phone), "email": t(email), "address": t(address)]
                app.push(.otp(id: s.checkoutId, sentTo: s.sentTo, resendAfter: s.resendAfter))
            case .failure(let err):
                guard err.code != "closed" else { return }
                errors = err.fields
                if !err.issues.isEmpty { app.applyIssues(err.issues) }
                Haptic.error()
                app.say(err.message)
            }
        }
    }
}

private struct ModeSwitch: View {
    @Binding var pickup: Bool
    @Namespace private var ns

    var body: some View {
        HStack(spacing: 0) {
            ForEach([false, true], id: \.self) { isPickup in
                let label = isPickup ? "هستلم من الفرع" : "توصيل لحد البيت"
                let on = pickup == isPickup
                Button {
                    Haptic.tap()
                    withAnimation(Motion.emphasized) { pickup = isPickup }
                } label: {
                    Text(label)
                        .font(F.body(15, .semibold))
                        .foregroundStyle(on ? Badr.paper : Badr.ink)
                        .frame(maxWidth: .infinity).padding(.vertical, 11)
                        .background {
                            if on { RoundedRectangle(cornerRadius: 11, style: .continuous).fill(Badr.ink).matchedGeometryEffect(id: "mode", in: ns) }
                        }
                }
                .buttonStyle(.plain)
                .accessibilityIdentifier(isPickup ? "mode-pickup" : "mode-delivery")
                .accessibilityAddTraits(on ? .isSelected : [])
            }
        }
        .padding(4)
        .background(RoundedRectangle(cornerRadius: 14, style: .continuous).fill(Badr.shell2))
    }
}

private struct Summary: View {
    let q: QuoteData
    let pickup: Bool

    var body: some View {
        let t = q.totals
        Panel {
            ForEach(q.lines) { l in
                HStack(alignment: .top) {
                    Text("\(l.product.name) — \(l.label)" + (l.grindLabel.map { " (\($0))" } ?? "")).font(F.body(14))
                    Spacer()
                    Text(money(l.amount)).font(F.body(14))
                }
            }
            Divider().padding(.vertical, 4)
            SumRow(label: "المجموع", value: money(t.subtotal))
            if t.discount > 0 { SumRow(label: "الخصم", value: "− \(money(t.discount))", color: Badr.olive) }
            SumRow(label: "التوصيل", value: {
                if pickup { return "ببلاش — هتستلم من الفرع" }
                if t.delivery == 0 { return "مجاني" }
                if t.deliveryEstimated { return "\(money(t.delivery)) تقريبًا" }
                return money(t.delivery) + (t.distanceKm.map { " (\(String(format: "%g", $0)) كم)" } ?? "")
            }())
            if let w = t.giftWrap, w > 0 { SumRow(label: "تغليف هدية", value: money(w)) }
            SumRow(label: "الإجمالي", value: money(t.total), strong: true).padding(.top, 4)
            if !pickup && t.deliveryEstimated {
                Text("ابعت لوكيشنك والسعر يتحسب بالظبط.").font(F.small).foregroundStyle(Badr.inkSoft)
            }
        }
    }
}

/// «ابعته هدية»: اسم ورقم المستلم ورسالة للكارت.
private struct GiftBox: View {
    @Binding var on: Bool
    @Binding var name: String
    @Binding var phone: String
    @Binding var message: String
    let wrapFee: Int
    let errors: [String: String]
    let onToggle: (Bool) -> Void

    var body: some View {
        VStack(alignment: .leading, spacing: 10) {
            Button {
                Haptic.tap()
                let v = !on
                withAnimation(Motion.emphasized) { on = v }
                onToggle(v)
            } label: {
                HStack(spacing: 10) {
                    Text("🎁").font(.system(size: 20))
                    VStack(alignment: .leading, spacing: 2) {
                        Text("ابعته هدية لحد بتحبه").font(F.label).foregroundStyle(Badr.ink)
                        Text(wrapFee > 0 ? "تغليف هدية \(money(wrapFee))" : "تغليف هدية ببلاش").font(F.small).foregroundStyle(Badr.inkSoft)
                    }
                    Spacer()
                    Toggle("", isOn: .constant(on)).labelsHidden().tint(Badr.flame).allowsHitTesting(false)
                }
                .contentShape(Rectangle())
            }
            .buttonStyle(.plain)
            .accessibilityElement(children: .ignore)
            .accessibilityLabel("ابعته هدية لحد بتحبه")
            .accessibilityValue(on ? "متفعّل" : "مش متفعّل")
            .accessibilityAddTraits(.isButton)
            .accessibilityIdentifier("gift-toggle")
            if on {
                Group {
                    Text("هنوصّلها على العنوان اللي فوق من غير أي أسعار جوه العلبة، وهنكلمك تحوّل المبلغ (InstaPay أو محفظة) قبل ما نبعتها علشان المستلم مايدفعش حاجة.")
                        .font(F.small).foregroundStyle(Badr.inkSoft)
                    Field(label: "اسم المستلم", text: $name, error: errors["gift_name"], maxLength: 60, id: "gift-name")
                    Field(label: "موبايل المستلم", text: $phone, error: errors["gift_phone"], keyboard: .phonePad, maxLength: 20,
                          hint: "علشان المندوب يكلّمه.", id: "gift-phone")
                    Field(label: "رسالة على الكارت — اختياري", text: $message, lines: 2, maxLength: 200, id: "gift-message")
                    if let f = errors["fulfilment"] { Text(f).font(F.small).foregroundStyle(Badr.ember) }
                }
                .transition(.opacity.combined(with: .move(edge: .top)))
            }
        }
        .padding(14)
        .background(RoundedRectangle(cornerRadius: 16, style: .continuous).fill(on ? Badr.shell2 : Badr.paper))
        .overlay(RoundedRectangle(cornerRadius: 16, style: .continuous).stroke(on ? Badr.brass : Badr.lineStrong, lineWidth: 1))
    }
}

/// اختيار المكان على خريطة Apple: الدبوس ثابت في النص والعميل يحرّك الخريطة.
struct MapPicker: View {
    let start: CLLocationCoordinate2D
    let onPick: (CLLocationCoordinate2D) -> Void
    @Environment(\.dismiss) private var dismiss
    @State private var region: MKCoordinateRegion

    init(start: CLLocationCoordinate2D, onPick: @escaping (CLLocationCoordinate2D) -> Void) {
        self.start = start
        self.onPick = onPick
        _region = State(initialValue: MKCoordinateRegion(center: start, span: MKCoordinateSpan(latitudeDelta: 0.012, longitudeDelta: 0.012)))
    }

    var body: some View {
        NavigationStack {
            ZStack {
                Map(coordinateRegion: $region, showsUserLocation: true)
                    .ignoresSafeArea(edges: .bottom)
                    .accessibilityIdentifier("map")
                Image(systemName: "mappin")
                    .font(.system(size: 40, weight: .bold))
                    .foregroundStyle(Badr.flame)
                    .shadow(color: .black.opacity(0.25), radius: 3, y: 2)
                    .offset(y: -20)
                    .allowsHitTesting(false)
                VStack {
                    Spacer()
                    MainButton(title: "هنا بالظبط", id: "map-confirm") {
                        onPick(region.center)
                        dismiss()
                    }
                    .padding(16)
                }
            }
            .navigationTitle("حرّك الخريطة لمكانك")
            .navigationBarTitleDisplayMode(.inline)
            .toolbar {
                ToolbarItem(placement: .cancellationAction) { Button("إلغاء") { dismiss() } }
            }
        }
        .environment(\.layoutDirection, .rightToLeft)
    }
}

// MARK: - كود التأكيد

struct OtpScreen: View {
    @EnvironmentObject var app: AppState
    let checkoutId: String
    let sentTo: String
    let resendAfter: Int

    @State private var code = ""
    @State private var busy = false
    @State private var error: String?
    @State private var wait = 0
    @FocusState private var focused: Bool
    private let timer = Timer.publish(every: 1, on: .main, in: .common).autoconnect()

    var body: some View {
        ScrollView {
            VStack(spacing: 0) {
                ZStack { Circle().fill(Badr.shell2).frame(width: 72, height: 72); Text("🔐").font(.system(size: 32)) }
                Text("اكتب الكود اللي وصلك").font(F.h2).padding(.top, 16)
                Text(sentTo.isEmpty ? "بعتناه على الموبايل" : "بعتناه على \(sentTo)")
                    .font(F.body(15)).foregroundStyle(Badr.inkSoft).padding(.top, 6)
                OtpBoxes(code: $code, error: error != nil, focused: $focused)
                    .padding(.top, 24)
                    .onChange(of: code) { v in
                        error = nil
                        if v.count == 6 { verify() }
                    }
                if let error {
                    Text(error).font(F.body(15)).foregroundStyle(Badr.ember).multilineTextAlignment(.center)
                        .padding(.top, 12).accessibilityIdentifier("otp-error")
                }
                MainButton(title: "أكّد الطلب", busy: busy, enabled: code.count == 6, id: "verify") { verify() }.padding(.top, 20)
                Button {
                    Task {
                        switch await app.attempt({ try await app.api.checkoutResend(checkoutId) }) {
                        case .success(let m): app.say(m.message ?? "بعتنا كود جديد."); wait = 30
                        case .failure(let e):
                            app.say(e.message)
                            if e.code == "expired" { app.pop() }
                        }
                    }
                } label: {
                    Text(wait > 0 ? "تقدر تطلب كود جديد بعد \(wait) ثانية" : "ماوصلكش؟ ابعت كود جديد")
                        .font(F.body(15, .semibold)).foregroundStyle(wait > 0 ? Badr.inkSoft : Badr.flameDeep).padding(10)
                }
                .disabled(wait > 0)
                .padding(.top, 12)
            }
            .padding(24)
        }
        .background(Badr.shell.ignoresSafeArea())
        .navigationTitle("أكّد طلبك")
        .navigationBarTitleDisplayMode(.inline)
        .onAppear { wait = resendAfter; focused = true }
        .onReceive(timer) { _ in if wait > 0 { wait -= 1 } }
    }

    private func verify() {
        guard !busy, code.count == 6 else { return }
        busy = true; error = nil
        Task {
            defer { busy = false }
            switch await app.attempt({ try await app.api.checkoutVerify(checkoutId, code: code, pushToken: app.pushTokenForUse()) }) {
            case .success(let d):
                app.clearCart()
                Task { await app.refreshMe() }
                // الدفع خلص: السلة تتقفل ونروح لصفحة النجاح من غير رجوع للكود
                app.paths[app.tab] = [.done(d.order.token)]
            case .failure(let e):
                guard e.code != "closed" else { return }
                Haptic.error()
                error = e.message
                code = ""
                if ["expired", "cart_changed", "out_of_stock", "min_order"].contains(e.code) {
                    if !e.issues.isEmpty { app.applyIssues(e.issues) }
                    app.say(e.message)
                    app.pop()
                }
            }
        }
    }
}

/// ٦ خانات للكود، والكيبورد بيقترح الكود اللي وصل في رسالة لوحده.
struct OtpBoxes: View {
    @Binding var code: String
    var error = false
    var focused: FocusState<Bool>.Binding

    var body: some View {
        ZStack {
            TextField("", text: $code)
                .keyboardType(.numberPad)
                .textContentType(isUITesting ? nil : .oneTimeCode)
                .focused(focused)
                .foregroundStyle(.clear)
                .tint(.clear)
                .accessibilityIdentifier("otp")
                .onChange(of: code) { v in
                    let d = String(v.filter { $0.isASCII && $0.isNumber }.prefix(6))
                    if d != v { code = d }
                }
            HStack(spacing: 8) {
                ForEach(0..<6, id: \.self) { i in
                    let chars = Array(code)
                    let ch = i < chars.count ? String(chars[i]) : ""
                    let active = i == chars.count && focused.wrappedValue
                    Text(ch)
                        .font(F.display(24, .bold))
                        .foregroundStyle(Badr.ink)
                        .frame(width: 46, height: 56)
                        .background(RoundedRectangle(cornerRadius: 12, style: .continuous).fill(Badr.paper))
                        .overlay(RoundedRectangle(cornerRadius: 12, style: .continuous)
                            .stroke(error ? Badr.ember : (active ? Badr.flame : Badr.lineStrong), lineWidth: active || error ? 2 : 1))
                        .scaleEffect(ch.isEmpty ? 1 : 1.04)
                        .animation(Motion.bouncy, value: ch)
                }
            }
            .environment(\.layoutDirection, .leftToRight)
            .allowsHitTesting(false)
        }
        .contentShape(Rectangle())
        .onTapGesture { focused.wrappedValue = true }
    }
}

// MARK: - تم الطلب

struct DoneScreen: View {
    @EnvironmentObject var app: AppState
    let token: String
    @State private var state: Load<Order> = .loading

    var body: some View {
        ScrollView {
            VStack(spacing: 0) {
                SuccessCheck()
                Text("طلبك اتأكد 🧡").font(F.h1).accessibilityIdentifier("done-title").enter(4)
                Text("بدأنا نجهّزه دلوقتي. تقدر تتابعه لحظة بلحظة.")
                    .font(F.text).foregroundStyle(Badr.inkSoft).multilineTextAlignment(.center).padding(.top, 6).enter(5)
                Group {
                    switch state {
                    case .loading: Bone(height: 160, radius: 20)
                    case .failed(let m): ErrorBox(message: m) { Task { await load() } }
                    case .ok(let o):
                        Panel {
                            SumRow(label: "رقم الطلب", value: o.ref)
                            SumRow(label: "الفرع", value: o.branchName)
                            SumRow(label: "الاستلام", value: o.fulfilment == "pickup" ? "من الفرع" : "توصيل")
                            if let w = o.giftWrap, w > 0 { SumRow(label: "تغليف هدية", value: money(w)) }
                            SumRow(label: "الإجمالي", value: money(o.total), strong: true)
                            if o.gift == true {
                                Text("🎁 هديتك في الطريق. هنكلمك تحوّل المبلغ قبل ما نبعتها، علشان المستلم مايدفعش حاجة.")
                                    .font(F.small).foregroundStyle(Badr.inkSoft).padding(.top, 6)
                            }
                            Text("الدفع كاش عند الاستلام.").font(F.small).foregroundStyle(Badr.inkSoft)
                        }
                    }
                }
                .padding(.top, 22).enter(6)
                NotifOffer(title: "تحب نبلغك أول بأول؟", text: "هيوصلك إشعار لما طلبك يتجهّز ويخرج للتوصيل.").padding(.top, 16).enter(7)
                MainButton(title: "تابع طلبك", id: "open-track") { app.paths[app.tab] = [.track(token)] }.padding(.top, 16).enter(7)
                GhostButton(title: "رجوع للرئيسية", id: "go-home", full: true) { app.goTab(.home) }.padding(.top, 10).enter(8)
            }
            .padding(24)
        }
        .background(Badr.shell.ignoresSafeArea())
        .navigationBarBackButtonHidden(true)
        .navigationBarTitleDisplayMode(.inline)
        .task { await load() }
    }

    private func load() async {
        let r = await app.load { try await app.api.track(token).order }
        if case .loading = r { return }
        withAnimation(Motion.emphasized) { state = r }
    }
}

/// عرض تفعيل الإشعارات بعد الطلب (بيختفي لو مفعّلة أصلًا).
struct NotifOffer: View {
    @EnvironmentObject var app: AppState
    let title: String
    let text: String
    @State private var live = true
    @State private var busy = false

    var body: some View {
        Group {
            if Push.ready && !live {
                Panel {
                    HStack(alignment: .top, spacing: 12) {
                        Text("🔔").font(.system(size: 24))
                        VStack(alignment: .leading, spacing: 4) {
                            Text(title).font(F.label)
                            Text(text).font(F.small).foregroundStyle(Badr.inkSoft)
                        }
                    }
                    GhostButton(title: busy ? "لحظة…" : "فعّل الإشعارات", enabled: !busy, id: "notif-offer", full: true) {
                        busy = true
                        Task {
                            let ok = await app.enablePush()
                            busy = false
                            if ok {
                                withAnimation(Motion.emphasized) { live = true }
                                app.say("تمام، هنبلغك أول بأول.")
                            }
                        }
                    }
                }
                .transition(.opacity.combined(with: .scale(scale: 0.96)))
            }
        }
        .task {
            if app.pushOn { live = await Push.permitted() } else { live = false }
        }
    }
}
