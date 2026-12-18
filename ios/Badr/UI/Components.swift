import SwiftUI

/// شغالين تحت اختبار الواجهة الآلي؟ (بنقفل الملء التلقائي علشان مايظهرش اقتراحات فوق الخانات)
let isUITesting = ProcessInfo.processInfo.arguments.contains("-ui-testing")

// MARK: - أزرار

/// الضغطة: الزرار يصغر سنة وانت ضاغط ويرجع بنطّة.
struct PressStyle: ButtonStyle {
    var scale: CGFloat = 0.97
    func makeBody(configuration: Configuration) -> some View {
        configuration.label
            .scaleEffect(configuration.isPressed ? scale : 1)
            .animation(Motion.bouncy, value: configuration.isPressed)
    }
}

struct MainButton: View {
    let title: String
    var busy = false
    var done: String? = nil
    var enabled = true
    var id: String? = nil
    let action: () -> Void

    var body: some View {
        Button(action: { if enabled && !busy { action() } }) {
            ZStack {
                if busy {
                    ProgressView().tint(.white)
                } else if let done {
                    Label(done, systemImage: "checkmark").transition(.move(edge: .bottom).combined(with: .opacity))
                } else {
                    Text(title).transition(.move(edge: .bottom).combined(with: .opacity))
                }
            }
            .font(F.body(16, .bold))
            .foregroundStyle(enabled ? Color.white : Badr.inkSoft)
            .frame(maxWidth: .infinity, minHeight: 52)
            .background(
                RoundedRectangle(cornerRadius: 14, style: .continuous)
                    .fill(!enabled ? Badr.shell2 : (done != nil ? Badr.olive : Badr.flame))
            )
            .animation(Motion.emphasized, value: done)
            .animation(Motion.emphasized, value: busy)
            .contentShape(Rectangle())
        }
        .buttonStyle(PressStyle())
        .disabled(!enabled || busy)
        .accessibilityIdentifier(id ?? title)
    }
}

struct GhostButton: View {
    let title: String
    var enabled = true
    var id: String? = nil
    var full = false
    let action: () -> Void

    var body: some View {
        Button(action: action) {
            Text(title)
                .font(F.body(15, .semibold))
                .foregroundStyle(enabled ? Badr.ink : Badr.inkSoft)
                .padding(.horizontal, 16)
                .frame(maxWidth: full ? .infinity : nil, minHeight: 46)
                .background(RoundedRectangle(cornerRadius: 14, style: .continuous).stroke(Badr.lineStrong, lineWidth: 1))
                .contentShape(Rectangle())
        }
        .buttonStyle(PressStyle())
        .disabled(!enabled)
        .accessibilityIdentifier(id ?? title)
    }
}

/// اختيار (وزن، طحن، فرع…) بيتلوّن بحركة.
struct Pill: View {
    let text: String
    let selected: Bool
    var sub: String? = nil
    var enabled = true
    var id: String? = nil
    let action: () -> Void

    var body: some View {
        Button(action: { Haptic.tap(); action() }) {
            VStack(spacing: 2) {
                Text(text).font(F.body(15, .semibold))
                if let sub { Text(sub).font(F.small).opacity(0.8) }
            }
            .foregroundStyle(!enabled ? Badr.inkSoft.opacity(0.5) : (selected ? Badr.paper : Badr.ink))
            .padding(.horizontal, 14).padding(.vertical, 9)
            .background(RoundedRectangle(cornerRadius: 14, style: .continuous).fill(selected ? Badr.ink : Badr.paper))
            .overlay(RoundedRectangle(cornerRadius: 14, style: .continuous).stroke(selected ? Badr.ink : Badr.lineStrong, lineWidth: 1))
            .animation(Motion.quick, value: selected)
        }
        .buttonStyle(PressStyle(scale: 0.94))
        .disabled(!enabled)
        .accessibilityIdentifier(id ?? text)
        .accessibilityAddTraits(selected ? .isSelected : [])
    }
}

/// صفوف بتلف لسطر جديد (بديل FlowRow).
struct Flow: Layout {
    var spacing: CGFloat = 8

    func sizeThatFits(proposal: ProposedViewSize, subviews: Subviews, cache: inout ()) -> CGSize {
        let width = proposal.width ?? .infinity
        var x: CGFloat = 0, y: CGFloat = 0, rowH: CGFloat = 0, maxX: CGFloat = 0
        for v in subviews {
            let s = v.sizeThatFits(.unspecified)
            if x > 0 && x + s.width > width { x = 0; y += rowH + spacing; rowH = 0 }
            x += s.width + spacing
            rowH = max(rowH, s.height)
            maxX = max(maxX, x - spacing)
        }
        return CGSize(width: min(maxX, width), height: y + rowH)
    }

    func placeSubviews(in bounds: CGRect, proposal: ProposedViewSize, subviews: Subviews, cache: inout ()) {
        // SwiftUI بيعكس الترتيب لوحده في العربي، فبنرصّ من البداية عادي
        var x: CGFloat = 0, y: CGFloat = 0, rowH: CGFloat = 0
        for v in subviews {
            let s = v.sizeThatFits(.unspecified)
            if x > 0 && x + s.width > bounds.width { x = 0; y += rowH + spacing; rowH = 0 }
            v.place(at: CGPoint(x: bounds.minX + x, y: bounds.minY + y), proposal: ProposedViewSize(s))
            x += s.width + spacing
            rowH = max(rowH, s.height)
        }
    }
}

// MARK: - خانات

struct Field: View {
    let label: String
    @Binding var text: String
    var error: String? = nil
    var keyboard: UIKeyboardType = .default
    var content: UITextContentType? = nil
    var secure = false
    var lines = 1
    var maxLength = 200
    var hint: String? = nil
    var id: String? = nil

    var body: some View {
        VStack(alignment: .leading, spacing: 6) {
            Text(label).font(F.label).foregroundStyle(Badr.ink)
            Group {
                // تحت الاختبار الآلي بس: خانة عادية (المحاكي بيضيّع الحروف المكتوبة آليًا في خانات الباسورد)
                if secure && !isUITesting {
                    SecureField("", text: $text)
                } else if lines > 1 {
                    TextField("", text: $text, axis: .vertical).lineLimit(lines...max(lines, 5))
                } else {
                    TextField("", text: $text)
                }
            }
            .font(F.body(16))
            .keyboardType(keyboard)
            .textContentType(isUITesting ? nil : content)
            .autocorrectionDisabled(keyboard != .default)
            .textInputAutocapitalization(.never)
            .padding(.horizontal, 14).padding(.vertical, 12)
            .background(RoundedRectangle(cornerRadius: 12, style: .continuous).fill(Badr.paper))
            .overlay(RoundedRectangle(cornerRadius: 12, style: .continuous).stroke(error != nil ? Badr.ember : Badr.lineStrong, lineWidth: error != nil ? 1.5 : 1))
            .onChange(of: text) { v in if v.count > maxLength { text = String(v.prefix(maxLength)) } }
            .accessibilityIdentifier(id ?? label)
            if let error {
                Text(error).font(F.small).foregroundStyle(Badr.ember).transition(.opacity)
            } else if let hint {
                Text(hint).font(F.small).foregroundStyle(Badr.inkSoft)
            }
        }
        .animation(Motion.quick, value: error)
    }
}

// MARK: - كروت

struct Panel<Content: View>: View {
    @ViewBuilder let content: Content
    var body: some View {
        VStack(alignment: .leading, spacing: 8) { content }
            .padding(16)
            .frame(maxWidth: .infinity, alignment: .leading)
            .background(RoundedRectangle(cornerRadius: 20, style: .continuous).fill(Badr.paper))
            .overlay(RoundedRectangle(cornerRadius: 20, style: .continuous).stroke(Badr.line, lineWidth: 1))
    }
}

struct SumRow: View {
    let label: String
    let value: String
    var strong = false
    var color: Color = Badr.ink
    var body: some View {
        HStack {
            Text(label).font(strong ? F.body(16, .bold) : F.body(15)).foregroundStyle(strong ? Badr.ink : Badr.inkSoft)
            Spacer()
            Text(value)
                .font(strong ? F.display(19, .heavy) : F.body(15, .semibold))
                .foregroundStyle(strong ? Badr.flameDeep : color)
                .contentTransition(.numericText())
                .animation(Motion.emphasized, value: value)
        }
    }
}

struct SectionHeader: View {
    let title: String
    var action: (String, () -> Void)? = nil
    var body: some View {
        HStack {
            Text(title).font(F.h3).foregroundStyle(Badr.ink)
            Spacer()
            if let action {
                Button(action.0, action: action.1).font(F.body(14, .semibold)).tint(Badr.flameDeep)
            }
        }
        .padding(.horizontal, 20)
    }
}

/// صورة المنتج، ولو مفيش صورة: ميدالية بأول حروف الاسم.
struct ProductArt: View {
    let url: String?
    let mark: String
    var corner: CGFloat = 18

    var body: some View {
        ZStack {
            Badr.shell2
            if let s = url, let u = URL(string: s) {
                AsyncImage(url: u, transaction: Transaction(animation: .easeOut(duration: 0.25))) { phase in
                    switch phase {
                    case .success(let img): img.resizable().scaledToFill().transition(.opacity)
                    case .failure: Medal(mark: mark)
                    default: Shimmer()
                    }
                }
            } else {
                Medal(mark: mark)
            }
        }
        .clipShape(RoundedRectangle(cornerRadius: corner, style: .continuous))
    }
}

struct Medal: View {
    let mark: String
    var body: some View {
        GeometryReader { g in
            let d = min(g.size.width, g.size.height) * 0.46
            ZStack {
                Circle().fill(Badr.paper).frame(width: d, height: d)
                Circle().stroke(Badr.brass, lineWidth: 1.5).frame(width: d, height: d)
                Text(mark).font(F.display(d * 0.32, .bold)).foregroundStyle(Badr.inkSoft)
            }
            .frame(maxWidth: .infinity, maxHeight: .infinity)
        }
    }
}

struct ProductCard: View {
    let p: Product
    var compact = false
    var open: (() -> Void)? = nil
    var quickAdd: (() -> Void)? = nil
    @State private var added = false
    @State private var pressed = false

    var body: some View {
        VStack(alignment: .leading, spacing: 8) {
            ProductArt(url: p.image, mark: p.mark)
                .aspectRatio(compact ? 0.95 : 1.1, contentMode: .fit)
                .overlay(alignment: .topLeading) {
                    if !p.inStock {
                        Text("خلص").font(F.small).foregroundStyle(.white)
                            .padding(.horizontal, 8).padding(.vertical, 3)
                            .background(Capsule().fill(Badr.ember)).padding(8)
                    }
                }
            Text(p.name).font(F.body(compact ? 14 : 15, .semibold)).foregroundStyle(Badr.ink).lineLimit(2)
            HStack(alignment: .center) {
                VStack(alignment: .leading, spacing: 0) {
                    Text(money(p.price)).font(F.body(15, .bold)).foregroundStyle(Badr.ink)
                    Text(p.unitLabel).font(F.small).foregroundStyle(Badr.inkSoft)
                }
                Spacer(minLength: 4)
                if let quickAdd, p.inStock {
                    Button {
                        Haptic.success()
                        withAnimation(Motion.bouncy) { added = true }
                        quickAdd()
                        DispatchQueue.main.asyncAfter(deadline: .now() + 1.3) { withAnimation(Motion.quick) { added = false } }
                    } label: {
                        Image(systemName: added ? "checkmark" : "plus")
                            .font(.system(size: 16, weight: .bold))
                            .foregroundStyle(.white)
                            .frame(width: compact ? 32 : 36, height: compact ? 32 : 36)
                            .background(Circle().fill(added ? Badr.olive : Badr.flame))
                    }
                    .buttonStyle(PressStyle(scale: 0.86))
                    .accessibilityLabel("أضف \(p.name) للسلة")
                    .accessibilityIdentifier("quick-add-\(p.slug)")
                }
            }
        }
        .contentShape(Rectangle())
        .scaleEffect(pressed ? 0.97 : 1)
        .animation(Motion.bouncy, value: pressed)
        .onTapGesture {
            guard let open else { return }
            pressed = true
            DispatchQueue.main.asyncAfter(deadline: .now() + 0.12) { pressed = false }
            open()
        }
        .accessibilityElement(children: .contain)
        .accessibilityAddTraits(open == nil ? [] : .isButton)
        .accessibilityIdentifier("product-\(p.slug)")
    }
}

// MARK: - حالات

struct Empty<Action: View>: View {
    let icon: String
    let title: String
    let text: String
    @ViewBuilder var action: Action

    var body: some View {
        VStack(spacing: 10) {
            Text(icon).font(.system(size: 44))
            Text(title).font(F.h2).foregroundStyle(Badr.ink)
            Text(text).font(F.text).foregroundStyle(Badr.inkSoft).multilineTextAlignment(.center)
            action.padding(.top, 8)
        }
        .padding(32)
        .frame(maxWidth: .infinity, maxHeight: .infinity)
    }
}

extension Empty where Action == EmptyView {
    init(icon: String, title: String, text: String) {
        self.init(icon: icon, title: title, text: text) { EmptyView() }
    }
}

struct ErrorBox: View {
    let message: String
    var retry: (() -> Void)? = nil
    var body: some View {
        Empty(icon: "☕️", title: "حصلت مشكلة", text: message) {
            if let retry { MainButton(title: "جرّب تاني", id: "retry", action: retry).frame(width: 200) }
        }
    }
}

struct Notice: View {
    let text: String
    var color: Color = Badr.ember
    var body: some View {
        Text(text).font(F.body(14, .medium)).foregroundStyle(color)
            .padding(12).frame(maxWidth: .infinity, alignment: .leading)
            .background(RoundedRectangle(cornerRadius: 14, style: .continuous).fill(color.opacity(0.08)))
    }
}

// MARK: - تحميل

/// لمعة بتعدّي على الهيكل الرمادي وقت التحميل.
struct Shimmer: View {
    @State private var phase: CGFloat = -0.6
    @Environment(\.accessibilityReduceMotion) private var reduce

    var body: some View {
        GeometryReader { g in
            Badr.shell2.overlay {
                if !reduce {
                    LinearGradient(colors: [.clear, .white.opacity(0.55), .clear], startPoint: .leading, endPoint: .trailing)
                        .frame(width: g.size.width * 0.7)
                        .offset(x: g.size.width * phase)
                }
            }
            .clipped()
        }
        .onAppear {
            guard !reduce else { return }
            withAnimation(.linear(duration: 1.3).repeatForever(autoreverses: false)) { phase = 1.6 }
        }
    }
}

struct Bone: View {
    var height: CGFloat? = nil
    var width: CGFloat? = nil
    var radius: CGFloat = 12
    var body: some View {
        Shimmer().frame(width: width, height: height).clipShape(RoundedRectangle(cornerRadius: radius, style: .continuous))
    }
}

struct ListSkeleton: View {
    var rows = 3
    var body: some View {
        VStack(spacing: 12) {
            ForEach(0..<rows, id: \.self) { i in Bone(height: i == 0 ? 140 : 84, radius: 20) }
        }
        .padding(16)
        .accessibilityLabel("بيحمّل")
    }
}

struct GridSkeleton: View {
    var body: some View {
        LazyVGrid(columns: [GridItem(.flexible(), spacing: 12), GridItem(.flexible(), spacing: 12)], spacing: 18) {
            ForEach(0..<4, id: \.self) { _ in
                VStack(alignment: .leading, spacing: 8) {
                    Bone(radius: 18).aspectRatio(1.1, contentMode: .fit)
                    Bone(height: 14, radius: 7)
                    Bone(height: 12, width: 70, radius: 6)
                }
            }
        }
        .padding(16)
        .accessibilityLabel("بيحمّل")
    }
}

// MARK: - حركة

/// دخول ناعم أول مرة (طلوع + ظهور)، متتابع حسب الترتيب.
struct Enter: ViewModifier {
    let index: Int
    @State private var shown = false
    @Environment(\.accessibilityReduceMotion) private var reduce

    func body(content: Content) -> some View {
        content
            .opacity(shown || reduce ? 1 : 0)
            .offset(y: shown || reduce ? 0 : 18)
            .onAppear {
                guard !shown else { return }
                withAnimation(Motion.emphasized.delay(Double(min(index, 8)) * 0.045)) { shown = true }
            }
    }
}

extension View {
    func enter(_ index: Int = 0) -> some View { modifier(Enter(index: index)) }
}

/// حلقة بتنبض حوالين المرحلة الحالية.
struct PulseRing: View {
    let color: Color
    @State private var on = false
    @Environment(\.accessibilityReduceMotion) private var reduce
    var body: some View {
        Circle().fill(color.opacity(on ? 0 : 0.45))
            .scaleEffect(on ? 1.8 : 1)
            .onAppear {
                guard !reduce else { return }
                withAnimation(.easeOut(duration: 1.5).repeatForever(autoreverses: false)) { on = true }
            }
    }
}

/// علامة صح بتترسم ودايرة بتنطّ وحبّات بتطير — لنجاح الطلب.
struct SuccessCheck: View {
    var size: CGFloat = 108
    @State private var pop: CGFloat = 0
    @State private var ring: CGFloat = 0
    @State private var tick: CGFloat = 0
    @State private var burst: CGFloat = 0

    var body: some View {
        ZStack {
            ForEach(0..<10, id: \.self) { k in
                let ang = Double(k) * 36 - 90
                let r = size / 2 * (1.05 + 0.55 * burst)
                Circle()
                    .fill([Badr.flame, Badr.brass, Badr.olive, Badr.ember][k % 4])
                    .frame(width: k % 2 == 0 ? 10 : 7, height: k % 2 == 0 ? 10 : 7)
                    .offset(x: cos(ang * .pi / 180) * r, y: sin(ang * .pi / 180) * r)
                    .opacity(burst > 0 && burst < 1 ? Double(1 - burst) : 0)
            }
            Circle().fill(Badr.olive.opacity(0.13)).frame(width: size, height: size).scaleEffect(pop)
            Circle().trim(from: 0, to: ring)
                .stroke(Badr.olive, style: StrokeStyle(lineWidth: 4, lineCap: .round))
                .rotationEffect(.degrees(-90))
                .frame(width: size * 0.86, height: size * 0.86)
            CheckShape().trim(from: 0, to: tick)
                .stroke(Badr.olive, style: StrokeStyle(lineWidth: 7, lineCap: .round, lineJoin: .round))
                .frame(width: size, height: size)
        }
        .frame(width: size * 1.7, height: size * 1.7)
        .environment(\.layoutDirection, .leftToRight)
        .accessibilityElement()
        .accessibilityLabel("تم")
        .onAppear {
            Haptic.success()
            withAnimation(.spring(response: 0.45, dampingFraction: 0.5)) { pop = 1 }
            withAnimation(Motion.emphasized.delay(0.09).speed(0.6)) { ring = 1 }
            withAnimation(Motion.emphasized.delay(0.38)) { tick = 1 }
            withAnimation(.easeOut(duration: 0.76).delay(0.42)) { burst = 1 }
        }
    }
}

struct CheckShape: Shape {
    func path(in rect: CGRect) -> Path {
        let c = CGPoint(x: rect.midX, y: rect.midY), r = rect.width / 2
        var p = Path()
        p.move(to: CGPoint(x: c.x - r * 0.36, y: c.y + r * 0.02))
        p.addLine(to: CGPoint(x: c.x - r * 0.1, y: c.y + r * 0.28))
        p.addLine(to: CGPoint(x: c.x + r * 0.4, y: c.y - r * 0.26))
        return p
    }
}

// MARK: - رسالة مؤقتة

struct ToastView: View {
    let text: String
    var body: some View {
        Text(text)
            .font(F.body(15, .medium))
            .foregroundStyle(Badr.paper)
            .multilineTextAlignment(.center)
            .padding(.horizontal, 18).padding(.vertical, 12)
            .background(Capsule().fill(Badr.ink.opacity(0.94)))
            .padding(.horizontal, 20)
            .accessibilityIdentifier("toast")
    }
}


// MARK: - الكيبورد

extension View {
    /// زرار «تم» فوق الكيبورد (كيبورد الأرقام مالوش زرار يقفله).
    func keyboardDone() -> some View {
        toolbar {
            ToolbarItemGroup(placement: .keyboard) {
                Spacer()
                Button("تم") {
                    UIApplication.shared.sendAction(#selector(UIResponder.resignFirstResponder), to: nil, from: nil, for: nil)
                }
                .font(F.body(16, .bold))
                .accessibilityIdentifier("kb-done")
            }
        }
    }
}
