import Foundation
import UIKit
import CoreLocation

/// القرش ← «١٨٠ ج.م» بنفس شكل الموقع (أرقام عادية ومن غير أصفار زيادة).
func money(_ piastres: Int) -> String {
    let pounds = Decimal(piastres) / 100
    let f = NumberFormatter()
    f.locale = Locale(identifier: "en_US_POSIX")
    f.minimumFractionDigits = 0
    f.maximumFractionDigits = 2
    f.usesGroupingSeparator = false
    return (f.string(from: pounds as NSDecimalNumber) ?? "0") + " ج.م"
}

private let months = ["يناير", "فبراير", "مارس", "إبريل", "مايو", "يونيو", "يوليو", "أغسطس", "سبتمبر", "أكتوبر", "نوفمبر", "ديسمبر"]

/// «١٦ ديسمبر ٢٠٢٦ — ٩:٤٠ م» بتوقيت القاهرة.
func arDate(_ seconds: Int) -> String {
    var cal = Calendar(identifier: .gregorian)
    cal.timeZone = TimeZone(identifier: "Africa/Cairo") ?? .current
    let c = cal.dateComponents([.year, .month, .day, .hour, .minute], from: Date(timeIntervalSince1970: TimeInterval(seconds)))
    let h = c.hour ?? 0
    let h12 = h % 12 == 0 ? 12 : h % 12
    return "\(c.day ?? 1) \(months[(c.month ?? 1) - 1]) \(c.year ?? 2026) — \(h12):\(String(format: "%02d", c.minute ?? 0)) \(h < 12 ? "ص" : "م")"
}

func countdownParts(_ seconds: Int) -> [(Int, String)] {
    let s = max(0, seconds)
    return [(s / 86400, "يوم"), ((s % 86400) / 3600, "ساعة"), ((s % 3600) / 60, "دقيقة"), (s % 60, "ثانية")]
}

func etaText(_ seconds: Int) -> String {
    if seconds <= 0 { return "وصل عندك أهو" }
    let minutes = (seconds + 59) / 60
    if minutes <= 1 { return "أقل من دقيقة" }
    if minutes < 60 { return "\(minutes) دقيقة" }
    let h = minutes / 60, r = minutes % 60
    return r == 0 ? "\(h) ساعة" : "\(h) ساعة و\(r) دقيقة"
}

/// توحيد رقم موبايل مصري (بيقبل أرقام عربية وصيغ دولية) — نفس منطق السيرفر.
func normalizePhone(_ raw: String) -> String? {
    let arabic: [Character: Character] = ["٠": "0", "١": "1", "٢": "2", "٣": "3", "٤": "4", "٥": "5", "٦": "6", "٧": "7", "٨": "8", "٩": "9",
                                          "۰": "0", "۱": "1", "۲": "2", "۳": "3", "۴": "4", "۵": "5", "۶": "6", "۷": "7", "۸": "8", "۹": "9"]
    var d = String(raw.map { arabic[$0] ?? $0 }.filter { $0.isASCII && $0.isNumber })
    if d.hasPrefix("0020") { d = "0" + d.dropFirst(4) } else if d.hasPrefix("20") && d.count == 12 { d = "0" + d.dropFirst(2) }
    return d.range(of: "^01[0125][0-9]{8}$", options: .regularExpression) != nil ? d : nil
}

func isEmail(_ s: String) -> Bool {
    s.range(of: "^[A-Z0-9a-z._%+\\-]+@[A-Za-z0-9.\\-]+\\.[A-Za-z]{2,}$", options: .regularExpression) != nil
}

@MainActor func openURL(_ s: String) {
    guard let u = URL(string: s) else { return }
    UIApplication.shared.open(u)
}

@MainActor func dial(_ phone: String) { openURL("tel:\(phone)") }
@MainActor func whatsapp(_ intl: String) { openURL("https://wa.me/\(intl)") }

/// اهتزازة تأكيد خفيفة.
@MainActor
enum Haptic {
    static func success() { UINotificationFeedbackGenerator().notificationOccurred(.success) }
    static func error() { UINotificationFeedbackGenerator().notificationOccurred(.error) }
    static func tap() { UIImpactFeedbackGenerator(style: .light).impactOccurred() }
}

/// المكان الحالي مرة واحدة (من غير تتبع في الخلفية).
@MainActor
final class OneShotLocation: NSObject, CLLocationManagerDelegate {
    private let manager = CLLocationManager()
    private var cont: CheckedContinuation<CLLocation?, Never>?
    private var waitingAuth = false

    override init() {
        super.init()
        manager.delegate = self
        manager.desiredAccuracy = kCLLocationAccuracyNearestTenMeters
    }

    func get() async -> CLLocation? {
        await withCheckedContinuation { c in
            cont = c
            switch manager.authorizationStatus {
            case .notDetermined:
                waitingAuth = true
                manager.requestWhenInUseAuthorization()
            case .authorizedWhenInUse, .authorizedAlways:
                manager.requestLocation()
            default:
                finish(nil)
            }
        }
    }

    private func finish(_ l: CLLocation?) {
        cont?.resume(returning: l)
        cont = nil
    }

    nonisolated func locationManagerDidChangeAuthorization(_ manager: CLLocationManager) {
        Task { @MainActor in
            guard self.waitingAuth else { return }
            switch manager.authorizationStatus {
            case .notDetermined: return
            case .authorizedWhenInUse, .authorizedAlways:
                self.waitingAuth = false
                manager.requestLocation()
            default:
                self.waitingAuth = false
                self.finish(nil)
            }
        }
    }

    nonisolated func locationManager(_ manager: CLLocationManager, didUpdateLocations locations: [CLLocation]) {
        let l = locations.last
        Task { @MainActor in self.finish(l) }
    }

    nonisolated func locationManager(_ manager: CLLocationManager, didFailWithError error: Error) {
        Task { @MainActor in self.finish(manager.location) }
    }
}
