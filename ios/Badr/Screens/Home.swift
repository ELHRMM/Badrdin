import SwiftUI

struct HomeScreen: View {
    @EnvironmentObject var app: AppState
    @State private var state: Load<HomeData> = .loading

    var body: some View {
        ScrollView {
            VStack(spacing: 0) {
                HomeHeader()
                switch state {
                case .loading:
                    ListSkeleton()
                case .failed(let m):
                    ErrorBox(message: m) { Task { await reload() } }.frame(minHeight: 360)
                case .ok(let home):
                    content(home)
                }
            }
            .padding(.bottom, 24)
        }
        .accessibilityIdentifier("home")
        .background(Badr.shell.ignoresSafeArea())
        .ignoresSafeArea(edges: .top)
        .refreshable { await reload(quiet: true) }
        .task(id: app.branch) { await reload() }
        .navigationBarHidden(true)
    }

    private func reload(quiet: Bool = false) async {
        if !quiet, state.value == nil { state = .loading }
        let b = app.branch
        let r = await app.load { try await app.api.home(b) }
        if case .loading = r { return }
        if quiet, case .failed = r, state.value != nil { return }
        withAnimation(Motion.emphasized) { state = r }
    }

    @ViewBuilder
    private func content(_ home: HomeData) -> some View {
        StatusStrip(open: app.config?.open ?? home.open, hours: app.config?.hours.text ?? "", place: app.branchInfo?.short ?? "")
            .enter(0)
        if !home.banners.isEmpty {
            Banners(list: home.banners) { b in
                if b.target.type == "category" {
                    app.push(.shop(category: b.target.slug))
                } else if !b.target.slug.isEmpty {
                    app.push(.product(b.target.slug))
                }
            }
            .enter(1)
        }
        if !home.best.isEmpty {
            SectionHeader(title: "الأكتر طلبًا").padding(.top, 22).enter(2)
            ScrollView(.horizontal, showsIndicators: false) {
                HStack(alignment: .top, spacing: 14) {
                    ForEach(home.best) { p in
                        ProductCard(p: p, open: { app.push(.product(p.slug)) }) { app.quickAdd(p) }
                        .frame(width: 158)
                    }
                }
                .padding(.horizontal, 20).padding(.vertical, 8)
            }
            .enter(3)
        }
        ForEach(Array(home.shelves.enumerated()), id: \.element.id) { i, shelf in
            VStack(spacing: 6) {
                SectionHeader(title: shelf.category.name,
                              action: (shelf.total > shelf.items.count ? "عرض الكل (\(shelf.total))" : "عرض الكل", { app.push(.shop(category: shelf.category.slug)) }))
                HStack(alignment: .top, spacing: 10) {
                    ForEach(shelf.items.prefix(3)) { p in
                        ProductCard(p: p, compact: true, open: { app.push(.product(p.slug)) }) { app.quickAdd(p) }
                        .frame(maxWidth: .infinity)
                    }
                    ForEach(0..<max(0, 3 - min(3, shelf.items.count)), id: \.self) { _ in Color.clear.frame(maxWidth: .infinity) }
                }
                .padding(.horizontal, 16)
            }
            .padding(.top, 26)
            .enter(4 + i)
        }
        HStack(spacing: 10) {
            QuickTile(icon: "📦", label: "تابع طلبك") { app.push(.trackFind) }
            QuickTile(icon: "📍", label: "فرعينا") { app.push(.branches) }
        }
        .padding(.horizontal, 16).padding(.top, 28)
        .enter(6)
    }
}

private struct HomeHeader: View {
    @EnvironmentObject var app: AppState

    var body: some View {
        VStack(alignment: .leading, spacing: 14) {
            HStack(spacing: 12) {
                ZStack {
                    Circle().fill(Badr.shell).frame(width: 46, height: 46)
                    Image("Logo").resizable().scaledToFit().frame(width: 40, height: 40)
                }
                VStack(alignment: .leading, spacing: 2) {
                    Text("محمصة بدر الدين").font(F.display(20, .bold)).foregroundStyle(Badr.shell)
                    Text("بنحمّص كل يوم على دفعات صغيرة").font(F.small).foregroundStyle(Badr.shell2.opacity(0.75))
                }
                Spacer()
            }
            if let branches = app.config?.branches, branches.count > 1 {
                HStack(spacing: 4) {
                    ForEach(branches) { b in
                        let on = b.id == app.branch
                        Button {
                            Haptic.tap()
                            withAnimation(Motion.emphasized) { app.setBranch(b.id) }
                        } label: {
                            Text("فرع \(b.name)")
                                .font(F.body(14, .semibold))
                                .foregroundStyle(on ? Badr.ink : Badr.shell2)
                                .padding(.horizontal, 16).padding(.vertical, 8)
                                .background(RoundedRectangle(cornerRadius: 11, style: .continuous).fill(on ? Badr.shell : .clear))
                        }
                        .buttonStyle(PressStyle(scale: 0.95))
                        .accessibilityIdentifier("branch-\(b.id)")
                        .accessibilityAddTraits(on ? .isSelected : [])
                    }
                }
                .padding(4)
                .background(RoundedRectangle(cornerRadius: 14, style: .continuous).fill(Badr.shell.opacity(0.08)))
            }
        }
        .padding(.horizontal, 20)
        .padding(.top, 14 + topInset)
        .padding(.bottom, 18)
        .frame(maxWidth: .infinity, alignment: .leading)
        .background(LinearGradient(colors: [Badr.ink, Color(hex: 0x3F2417)], startPoint: .top, endPoint: .bottom))
    }

    private var topInset: CGFloat {
        (UIApplication.shared.connectedScenes.first as? UIWindowScene)?.keyWindow?.safeAreaInsets.top ?? 47
    }
}

/// الحالة في سطر والمواعيد كاملة في سطر تحتها — مفيش حاجة بتتقص.
private struct StatusStrip: View {
    let open: Bool
    let hours: String
    let place: String
    var body: some View {
        VStack(alignment: .leading, spacing: 2) {
            HStack(spacing: 8) {
                Circle().fill(open ? Badr.olive : Badr.ember).frame(width: 9, height: 9)
                Text(open ? "فاتحين دلوقتي" : "قافلين دلوقتي").font(F.body(14, .semibold)).foregroundStyle(open ? Badr.olive : Badr.ember)
                Spacer()
                if !place.isEmpty { Text(place).font(F.small).foregroundStyle(Badr.inkSoft).lineLimit(1) }
            }
            if !hours.isEmpty {
                Text("مواعيدنا \(hours)").font(F.body(13, .medium)).foregroundStyle(Badr.inkSoft)
                    .fixedSize(horizontal: false, vertical: true)
                    .padding(.leading, 17)
            }
        }
        .padding(.horizontal, 20).padding(.vertical, 12)
    }
}

/// البانر بيتغيّر للي بعده كل ٥ ثواني — زي الموقع.
/// المقاس بياخد نسبة الصورة نفسها علشان تظهر كاملة على أي شاشة من غير ما تتقص.
private struct Banners: View {
    let list: [Banner]
    let onTap: (Banner) -> Void
    @State private var page = 0
    @State private var ratios: [Int: CGFloat] = [:]
    private var ratio: CGFloat { min(4, max(1, ratios.values.min() ?? 3)) }
    private let timer = Timer.publish(every: 5, on: .main, in: .common).autoconnect()

    var body: some View {
        VStack(spacing: 10) {
            TabView(selection: $page) {
                ForEach(Array(list.enumerated()), id: \.element.id) { i, b in
                    Button { onTap(b) } label: {
                        ZStack(alignment: .bottomLeading) {
                            BannerImage(url: b.image) { r in ratios[i] = r }
                            if !b.title.isEmpty || !b.subtitle.isEmpty {
                                VStack(alignment: .leading, spacing: 2) {
                                    if !b.title.isEmpty { Text(b.title).font(F.display(20, .bold)).foregroundStyle(Badr.shell).lineLimit(2) }
                                    if !b.subtitle.isEmpty { Text(b.subtitle).font(F.body(14)).foregroundStyle(Badr.shell2).lineLimit(2) }
                                }
                                .padding(18)
                                .frame(maxWidth: .infinity, alignment: .leading)
                                .background(LinearGradient(colors: [.clear, Badr.ink.opacity(0.72)], startPoint: .top, endPoint: .bottom))
                                .clipShape(RoundedRectangle(cornerRadius: 22, style: .continuous))
                            }
                        }
                    }
                    .buttonStyle(PressStyle(scale: 0.98))
                    .padding(.horizontal, 16)
                    .tag(i)
                }
            }
            .tabViewStyle(.page(indexDisplayMode: .never))
            .aspectRatio(ratio, contentMode: .fit)
            .animation(Motion.emphasized, value: ratio)
            .accessibilityIdentifier("banners")
            if list.count > 1 {
                HStack(spacing: 6) {
                    ForEach(0..<list.count, id: \.self) { i in
                        Capsule().fill(i == page ? Badr.flame : Badr.lineStrong)
                            .frame(width: i == page ? 18 : 7, height: 7)
                            .animation(.spring(response: 0.3, dampingFraction: 0.7), value: page)
                    }
                }
            }
        }
        .onReceive(timer) { _ in
            guard list.count > 1 else { return }
            withAnimation(Motion.emphasized) { page = (page + 1) % list.count }
        }
    }
}

private struct QuickTile: View {
    let icon: String
    let label: String
    let action: () -> Void
    var body: some View {
        Button(action: action) {
            HStack(spacing: 10) {
                Text(icon).font(.system(size: 22))
                Text(label).font(F.body(15, .semibold)).foregroundStyle(Badr.ink)
                Spacer(minLength: 0)
            }
            .padding(16)
            .background(RoundedRectangle(cornerRadius: 18, style: .continuous).fill(Badr.paper))
            .overlay(RoundedRectangle(cornerRadius: 18, style: .continuous).stroke(Badr.line, lineWidth: 1))
        }
        .buttonStyle(PressStyle())
        .accessibilityIdentifier(label)
    }
}

/// صورة البانر كاملة (من غير قص)، وبتبلّغ بنسبتها أول ما تتحمّل.
private struct BannerImage: View {
    let url: String?
    let onRatio: (CGFloat) -> Void
    @State private var image: UIImage?

    var body: some View {
        ZStack {
            Badr.shell2
            if let image {
                Image(uiImage: image).resizable().scaledToFit().transition(.opacity)
            } else {
                Shimmer()
            }
        }
        .clipShape(RoundedRectangle(cornerRadius: 22, style: .continuous))
        .task(id: url) {
            guard let s = url, let u = URL(string: s),
                  let res = try? await URLSession.shared.data(from: u),
                  let img = UIImage(data: res.0), img.size.height > 0 else { return }
            withAnimation(.easeOut(duration: 0.25)) { image = img }
            onRatio(img.size.width / img.size.height)
        }
    }
}
