import SwiftUI

/// متابعة الطلب — بتتحدّث لوحدها كل ١٥ ثانية.
struct TrackScreen: View {
    @EnvironmentObject var app: AppState
    let token: String
    @State private var order: Order?
    @State private var error: String?
    @State private var tick = 0

    var body: some View {
        Group {
            if let o = order {
                ScrollView { OrderTimeline(o: o).padding(16) }
                    .refreshable { await fetch() }
            } else if let error {
                ErrorBox(message: error) { tick += 1 }
            } else {
                ScrollView { ListSkeleton() }
            }
        }
        .background(Badr.shell.ignoresSafeArea())
        .navigationTitle("متابعة الطلب")
        .navigationBarTitleDisplayMode(.inline)
        .task(id: tick) {
            while !Task.isCancelled {
                await fetch()
                if let o = order, o.status == "done" || o.status == "cancelled" { break }
                try? await Task.sleep(nanoseconds: 15_000_000_000)
            }
        }
    }

    private func fetch() async {
        do {
            let o = try await app.api.track(token).order
            withAnimation(Motion.emphasized) { order = o }
            error = nil
        } catch is CancellationError {
        } catch {
            if app.handle(error) { return }
            if order == nil { self.error = (error as? ApiError)?.message ?? ApiError.generic.message }
        }
    }
}

private let flowSteps = [("new", "استلمنا الطلب"), ("preparing", "بنجهّزه"), ("shipping", "خرج للتوصيل"), ("done", "اتسلّم")]
private let pickupSteps = [("new", "استلمنا الطلب"), ("preparing", "بنجهّزه"), ("ready", "جاهز في الفرع"), ("done", "اتسلّم")]

struct OrderTimeline: View {
    let o: Order

    var body: some View {
        VStack(alignment: .leading, spacing: 12) {
            Panel {
                Text("طلب \(o.ref)").font(F.h2).accessibilityIdentifier("track-ref")
                Text("فرع \(o.branchName) — \(arDate(o.createdAt))").font(F.small).foregroundStyle(Badr.inkSoft)
                StatusSteps(status: o.status, fulfilment: o.fulfilment, etaSeconds: o.etaSeconds).padding(.top, 4)
            }
            Panel {
                Text("الأصناف").font(F.label)
                ForEach(Array((o.items ?? []).enumerated()), id: \.offset) { _, i in
                    HStack(alignment: .top) {
                        Text("\(i.name) — \(i.label)" + (i.grind.map { " (\($0))" } ?? "")).font(F.body(14))
                        Spacer()
                        Text(money(i.amount)).font(F.body(14))
                    }
                }
                Divider().padding(.vertical, 4)
                SumRow(label: "المجموع", value: money(o.subtotal))
                if o.discount > 0 { SumRow(label: "الخصم", value: "− \(money(o.discount))", color: Badr.olive) }
                if let w = o.giftWrap, w > 0 { SumRow(label: "تغليف هدية", value: money(w)) }
                SumRow(label: "التوصيل", value: o.fulfilment == "pickup" ? "من الفرع" : (o.delivery == 0 ? "مجاني" : money(o.delivery)))
                SumRow(label: "الإجمالي", value: money(o.total), strong: true)
                if let a = o.address, !a.isEmpty {
                    Text("العنوان: \(a)").font(F.small).foregroundStyle(Badr.inkSoft).padding(.top, 4)
                }
            }
        }
    }
}

/// مراحل الطلب + الوقت الفاضل لو خرج للتوصيل.
struct StatusSteps: View {
    let status: String
    let fulfilment: String
    let etaSeconds: Int?
    @State private var left = -1
    private let timer = Timer.publish(every: 1, on: .main, in: .common).autoconnect()

    var body: some View {
        VStack(alignment: .leading, spacing: 0) {
            if status == "cancelled" {
                Notice(text: "الطلب ده اتلغى. لو فيه حاجة غلط كلّمنا على الفرع.")
            } else {
                let steps = fulfilment == "pickup" ? pickupSteps : flowSteps
                let idx = steps.firstIndex { $0.0 == status } ?? (status == "ready" ? 1 : 0)
                VStack(alignment: .leading, spacing: 0) {
                    ForEach(Array(steps.enumerated()), id: \.offset) { i, s in
                        StepRow(index: i, label: s.1, done: i <= idx, now: i == idx && status != "done",
                                last: i == steps.count - 1, fill: i < idx)
                    }
                }
                .padding(.top, 10)
                .accessibilityElement(children: .combine)
                if status == "shipping" && left >= 0 {
                    Text("هيوصلك خلال \(etaText(left))").font(F.body(17, .bold)).foregroundStyle(Badr.flameDeep)
                        .padding(.top, 12).accessibilityIdentifier("eta")
                    let total = max(60, etaSeconds ?? 0)
                    ProgressView(value: min(1, max(0, 1 - Double(left) / Double(total)))).tint(Badr.flame)
                }
            }
        }
        .onAppear { left = etaSeconds ?? -1 }
        .onChange(of: etaSeconds) { v in left = v ?? -1 }
        .onReceive(timer) { _ in if status == "shipping" && left > 0 { left -= 1 } }
    }
}

/// مرحلة في خط التتبع: الدواير بتنوّر واحدة ورا التانية، والخط بينهم بيتملي، والمرحلة الحالية حواليها نبضة.
private struct StepRow: View {
    let index: Int
    let label: String
    let done: Bool
    let now: Bool
    let last: Bool
    let fill: Bool
    @State private var lit = false
    @State private var line = false

    var body: some View {
        HStack(alignment: .top, spacing: 12) {
            VStack(spacing: 3) {
                ZStack {
                    if now && lit { PulseRing(color: Badr.flame).frame(width: 28, height: 28) }
                    Circle().fill(lit ? Badr.flame : Badr.shell2).frame(width: 28, height: 28).scaleEffect(lit ? 1 : 0.85)
                    if done {
                        Image(systemName: "checkmark").font(.system(size: 13, weight: .bold)).foregroundStyle(Badr.paper)
                            .scaleEffect(lit ? 1 : 0.2).opacity(lit ? 1 : 0)
                    } else {
                        Text("\(index + 1)").font(F.body(13)).foregroundStyle(Badr.inkSoft)
                    }
                }
                if !last {
                    ZStack(alignment: .top) {
                        Capsule().fill(Badr.shell2)
                        GeometryReader { g in Capsule().fill(Badr.flame).frame(height: line ? g.size.height : 0) }
                    }
                    .frame(width: 3, height: 22)
                }
            }
            Text(label)
                .font(now ? F.body(17, .bold) : F.body(16))
                .foregroundStyle(done ? Badr.ink : Badr.inkSoft)
                .padding(.top, 3)
        }
        .onAppear { animate() }
        .onChange(of: done) { _ in animate() }
        .onChange(of: fill) { _ in animate() }
    }

    private func animate() {
        let d = Double(index) * 0.26
        withAnimation(Motion.emphasized.delay(d)) { lit = done }
        withAnimation(.timingCurve(0.2, 0, 0, 1, duration: 0.38).delay(d + 0.2)) { line = fill }
    }
}

/// تتبع برقم الموبايل بس — حالة الطلبات الشغالة، وبتتحدّث لوحدها.
/// السيرفر مابيرجّعش عنوان ولا أسماء ولا أصناف هنا.
struct TrackFindScreen: View {
    @EnvironmentObject var app: AppState
    @State private var phone = ""
    @State private var busy = false
    @State private var error: String?
    @State private var shown = ""
    @State private var orders: [PhoneOrder]?

    var body: some View {
        ScrollView {
            VStack(alignment: .leading, spacing: 14) {
                Text("اكتب رقم الموبايل اللي طلبت بيه وهتشوف حالة طلبك على طول.")
                    .font(F.body(15)).foregroundStyle(Badr.inkSoft)
                Field(label: "رقم الموبايل", text: $phone, keyboard: .phonePad, content: .telephoneNumber, maxLength: 20, id: "t-phone")
                    .onChange(of: phone) { _ in error = nil }
                if let error { Text(error).font(F.body(15)).foregroundStyle(Badr.ember).accessibilityIdentifier("t-error") }
                MainButton(title: "دوّر على طلبي", busy: busy, enabled: !phone.isEmpty, id: "t-go") {
                    busy = true; error = nil
                    let p = phone.trimmingCharacters(in: .whitespaces)
                    Task {
                        defer { busy = false }
                        switch await app.attempt({ try await app.api.trackPhone(p) }) {
                        case .success(let r): withAnimation(Motion.emphasized) { orders = r.orders }; shown = p
                        case .failure(let e): if e.code != "closed" { error = e.message; orders = nil }
                        }
                    }
                }
                if let list = orders {
                    ForEach(Array(list.enumerated()), id: \.element.id) { i, o in
                        Panel {
                            Text("طلب \(o.ref)").font(F.h2).accessibilityIdentifier("track-ref")
                            Text("فرع \(o.branchName) — \(arDate(o.createdAt))").font(F.small).foregroundStyle(Badr.inkSoft)
                            StatusSteps(status: o.status, fulfilment: o.fulfilment, etaSeconds: o.etaSeconds)
                        }
                        .accessibilityIdentifier("t-order")
                        .enter(i)
                    }
                    Text("علشان خصوصيتك، العنوان وتفاصيل الطلب بتظهر بس في «طلباتي» لما تدخل حسابك، أو من الجهاز اللي طلبت منه.")
                        .font(F.small).foregroundStyle(Badr.inkSoft)
                }
            }
            .padding(16)
        }
        .keyboardDone()
        .background(Badr.shell.ignoresSafeArea())
        .navigationTitle("تابع طلبك")
        .navigationBarTitleDisplayMode(.inline)
        .onAppear { if phone.isEmpty { phone = app.me?.phone ?? "" } }
        // بتتحدّث كل ١٥ ثانية طول ما فيه طلب لسه ماخلصش
        .task(id: shown) {
            guard !shown.isEmpty else { return }
            while !Task.isCancelled {
                try? await Task.sleep(nanoseconds: 15_000_000_000)
                guard orders?.contains(where: { $0.status != "done" && $0.status != "cancelled" }) == true else { break }
                if let r = try? await app.api.trackPhone(shown) { orders = r.orders }
            }
        }
    }
}
