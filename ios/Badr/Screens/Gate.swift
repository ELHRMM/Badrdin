import SwiftUI

private struct GateFrame<Content: View>: View {
    @ViewBuilder let content: Content
    var body: some View {
        ZStack {
            Badr.ink.ignoresSafeArea()
            VStack(spacing: 0) {
                ZStack {
                    Circle().fill(Badr.shell).frame(width: 120, height: 120)
                    Image("Logo").resizable().scaledToFit().frame(width: 96, height: 96)
                }
                .accessibilityLabel("محمصة بدر الدين")
                .padding(.bottom, 28)
                content
            }
            .padding(28)
        }
    }
}

struct LoadingGate: View {
    var body: some View {
        ZStack {
            Badr.shell.ignoresSafeArea()
            VStack(spacing: 24) {
                Image("Logo").resizable().scaledToFit().frame(width: 120, height: 120)
                ProgressView().tint(Badr.flame)
            }
        }
    }
}

/// «قربنا نفتح» — نفس روح صفحة العدّاد في الموقع.
struct SoonScreen: View {
    let seconds: Int
    let onOpened: () -> Void
    @State private var left = 0
    private let timer = Timer.publish(every: 1, on: .main, in: .common).autoconnect()

    var body: some View {
        GateFrame {
            Text("🧡").font(.system(size: 28))
            Text("قربنا نفتح").font(F.display(32, .heavy)).foregroundStyle(Badr.shell).padding(.top, 8)
                .accessibilityIdentifier("soon-title")
            Text("لسه بيتحمص 😉").font(F.body(17, .semibold)).foregroundStyle(Badr.flame).padding(.top, 6)
            HStack(spacing: 10) {
                ForEach(Array(countdownParts(left).enumerated()), id: \.offset) { _, part in
                    VStack(spacing: 2) {
                        Text("\(part.0)")
                            .font(F.display(28, .heavy)).foregroundStyle(Badr.shell)
                            .contentTransition(.numericText(countsDown: true))
                            .animation(Motion.quick, value: part.0)
                        Text(part.1).font(F.small).foregroundStyle(Badr.shell2.opacity(0.8))
                    }
                    .frame(width: 70).padding(.vertical, 12)
                    .background(RoundedRectangle(cornerRadius: 16, style: .continuous).fill(Badr.shell.opacity(0.08)))
                }
            }
            .padding(.top, 28)
            .accessibilityElement(children: .combine)
            Text("لب ومكسرات وبن محمّص كل يوم على دفعات صغيرة.\nأول ما العدّاد يخلص التطبيق هيفتح لوحده.")
                .font(F.text).foregroundStyle(Badr.shell2.opacity(0.85)).multilineTextAlignment(.center).padding(.top, 28)
        }
        .onAppear { left = seconds }
        .onReceive(timer) { _ in
            if left > 0 { left -= 1 }
            if left == 0 { onOpened() }
        }
    }
}

struct MaintenanceScreen: View {
    let note: String
    let onRetry: () -> Void
    var body: some View {
        GateFrame {
            Text("بنظبط حاجات بسيطة").font(F.display(26, .bold)).foregroundStyle(Badr.shell).multilineTextAlignment(.center)
            Text(note.isEmpty ? "راجعين على طول. جرّب تاني كمان شوية." : note)
                .font(F.text).foregroundStyle(Badr.shell2.opacity(0.85)).multilineTextAlignment(.center).padding(.top, 10)
            MainButton(title: "جرّب تاني", action: onRetry).frame(maxWidth: 260).padding(.top, 24)
        }
    }
}

struct UpdateScreen: View {
    @EnvironmentObject var app: AppState
    var body: some View {
        GateFrame {
            Text("فيه نسخة جديدة").font(F.display(26, .bold)).foregroundStyle(Badr.shell)
            Text("حدّث التطبيق من App Store علشان تكمّل طلبك.")
                .font(F.text).foregroundStyle(Badr.shell2).multilineTextAlignment(.center).padding(.top, 10)
            MainButton(title: "حدّث دلوقتي") {
                openURL("itms-apps://apps.apple.com/eg/search?term=badr%20alden")
            }
            .frame(maxWidth: 260).padding(.top, 24)
            Button("أو اطلب من الموقع") { openURL(app.config?.links.site ?? "https://badralden.com/") }
                .font(F.body(15, .semibold)).foregroundStyle(Badr.shell2).padding(10)
        }
    }
}

struct FailedGate: View {
    let message: String
    let onRetry: () -> Void
    var body: some View {
        ZStack {
            Badr.shell.ignoresSafeArea()
            ErrorBox(message: message, retry: onRetry)
        }
    }
}
