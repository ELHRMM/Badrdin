import SwiftUI

struct ShopScreen: View {
    @EnvironmentObject var app: AppState
    var initialCategory: String? = nil
    var showsTitle = true

    @State private var cat: String?
    @State private var started = false
    @State private var typed = ""
    @State private var query = ""
    @State private var cats: [Category] = []
    @State private var state: Load<[Product]> = .loading

    private struct Key: Equatable { let branch: Int; let cat: String?; let query: String }

    var body: some View {
        VStack(spacing: 0) {
            VStack(alignment: .leading, spacing: 10) {
                if showsTitle {
                    Text("كل الأصناف").font(F.h2).foregroundStyle(Badr.ink).padding(.horizontal, 20)
                }
                HStack(spacing: 8) {
                    Image(systemName: "magnifyingglass").foregroundStyle(Badr.inkSoft)
                    TextField("دوّر على صنف… لب، كاجو، بن", text: $typed)
                        .font(F.body(16))
                        .submitLabel(.search)
                        .autocorrectionDisabled()
                        .accessibilityIdentifier("search")
                        .onChange(of: typed) { v in if v.count > 40 { typed = String(v.prefix(40)) } }
                    if !typed.isEmpty {
                        Button { typed = "" } label: { Image(systemName: "xmark.circle.fill").foregroundStyle(Badr.inkSoft) }
                            .accessibilityLabel("امسح")
                    }
                }
                .padding(.horizontal, 14).padding(.vertical, 12)
                .background(RoundedRectangle(cornerRadius: 14, style: .continuous).fill(Badr.paper))
                .overlay(RoundedRectangle(cornerRadius: 14, style: .continuous).stroke(Badr.lineStrong, lineWidth: 1))
                .padding(.horizontal, 16)
                ScrollView(.horizontal, showsIndicators: false) {
                    HStack(spacing: 8) {
                        Pill(text: "الكل", selected: cat == nil, id: "cat-all") { withAnimation(Motion.quick) { cat = nil } }
                        ForEach(cats) { k in
                            Pill(text: k.name, selected: cat == k.slug, id: "cat-\(k.slug)") { withAnimation(Motion.quick) { cat = k.slug } }
                        }
                    }
                    .padding(.horizontal, 16).padding(.vertical, 2)
                }
            }
            .padding(.top, 12).padding(.bottom, 8)

            Group {
                switch state {
                case .loading:
                    ScrollView { GridSkeleton() }
                case .failed(let m):
                    ErrorBox(message: m) { Task { await reload() } }
                case .ok(let list) where list.isEmpty:
                    Empty(icon: "🔎", title: "مالقيناش حاجة",
                          text: query.isEmpty ? "القسم ده فاضي في الفرع ده دلوقتي." : "جرّب كلمة تانية أو شيل البحث.")
                case .ok(let list):
                    ScrollView {
                        VStack(alignment: .leading, spacing: 12) {
                            Text("\(list.count) صنف").font(F.small).foregroundStyle(Badr.inkSoft)
                            LazyVGrid(columns: [GridItem(.adaptive(minimum: 150), spacing: 12, alignment: .top)], spacing: 18) {
                                ForEach(Array(list.enumerated()), id: \.element.id) { i, p in
                                    ProductCard(p: p, open: { app.push(.product(p.slug)) }) { app.quickAdd(p) }
                                    .enter(i)
                                }
                            }
                        }
                        .padding(16)
                    }
                    .accessibilityIdentifier("grid")
                    .scrollDismissesKeyboard(.immediately)
                    .refreshable { await reload(quiet: true) }
                }
            }
            .frame(maxHeight: .infinity)
            .transition(.opacity)
        }
        .background(Badr.shell.ignoresSafeArea())
        .navigationTitle(showsTitle ? "" : (cats.first { $0.slug == cat }?.name ?? "الأصناف"))
        .navigationBarHidden(showsTitle)
        .onAppear {
            if !started { cat = initialCategory; started = true }
        }
        .task {
            if cats.isEmpty, case .ok(let c) = await app.load({ try await app.api.categories().categories }) { cats = c }
        }
        // البحث بيستنى العميل يخلص كتابة قبل ما يسأل السيرفر
        .task(id: typed) {
            try? await Task.sleep(nanoseconds: 350_000_000)
            if !Task.isCancelled { query = typed.trimmingCharacters(in: .whitespaces) }
        }
        .task(id: Key(branch: app.branch, cat: started ? cat : initialCategory, query: query)) { await reload() }
    }

    private func reload(quiet: Bool = false) async {
        if !quiet { state = .loading }
        let b = app.branch, c = started ? cat : initialCategory, q = query
        let r = await app.load { try await app.api.products(b, category: c, q: q.isEmpty ? nil : q).products }
        if case .loading = r { return }
        withAnimation(Motion.emphasized) { state = r }
    }
}
