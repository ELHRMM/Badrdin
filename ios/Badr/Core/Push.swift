import Foundation
import UIKit
import UserNotifications
import FirebaseCore
import FirebaseMessaging

/// الإشعارات (Firebase Cloud Messaging فوق APNs).
/// لو ملف GoogleService-Info.plist مش موجود في التطبيق، الإشعارات بتفضل مقفولة من غير ما حاجة تقع.
enum Push {
    private(set) static var ready = false
    /// بيتنادى لما العميل يدوس على إشعار.
    static var onOpen: ((String?) -> Void)? {
        didSet {
            if let h = onOpen, let p = pending { pending = nil; h(p) }
        }
    }
    /// إشعار اتداس عليه قبل ما الواجهة تجهز.
    private(set) static var pending: String?
    static var onToken: ((String) -> Void)?

    @MainActor static func configure() {
        guard !ready, Bundle.main.path(forResource: "GoogleService-Info", ofType: "plist") != nil else { return }
        FirebaseApp.configure()
        Messaging.messaging().isAutoInitEnabled = true
        Messaging.messaging().delegate = PushDelegate.shared
        UNUserNotificationCenter.current().delegate = PushDelegate.shared
        UIApplication.shared.registerForRemoteNotifications()
        ready = true
    }

    /// أندرويد/آي أو إس سامح بالإشعارات؟
    static func permitted() async -> Bool {
        let s = await UNUserNotificationCenter.current().notificationSettings()
        return s.authorizationStatus == .authorized || s.authorizationStatus == .provisional || s.authorizationStatus == .ephemeral
    }

    /// العميل لسه ماتسألش؟
    static func undetermined() async -> Bool {
        await UNUserNotificationCenter.current().notificationSettings().authorizationStatus == .notDetermined
    }

    /// بيطلب الإذن (مرة واحدة بس بيظهر سؤال النظام).
    static func ask() async -> Bool {
        let ok = (try? await UNUserNotificationCenter.current().requestAuthorization(options: [.alert, .sound, .badge])) ?? false
        if ok { await MainActor.run { UIApplication.shared.registerForRemoteNotifications() } }
        return ok
    }

    static func token() async -> String? {
        guard ready else { return nil }
        return try? await Messaging.messaging().token()
    }

    static func subscribe(_ topic: String) async {
        guard ready else { return }
        try? await Messaging.messaging().subscribe(toTopic: topic)
    }

    static func unsubscribe(_ topic: String) async {
        guard ready else { return }
        try? await Messaging.messaging().unsubscribe(fromTopic: topic)
    }

    /// المكان اللي الإشعار عايز يفتحه — بنقبل أشكال معروفة بس.
    static func safeOpen(_ raw: String?) -> String? {
        guard let s = raw?.trimmingCharacters(in: .whitespaces) else { return nil }
        if s.isEmpty { return "home" }
        if ["home", "orders", "subs", "account"].contains(s) { return s }
        let patterns = ["^track/[A-Za-z0-9]{4,40}$", "^product/[a-z0-9\\-]{1,80}$", "^shop\\?cat=[a-z0-9\\-]{1,40}$"]
        for p in patterns where s.range(of: p, options: .regularExpression) != nil { return s }
        return nil
    }

    static func deliver(_ open: String) {
        if let h = onOpen { h(open) } else { pending = open }
    }

    @MainActor static func openSettings() {
        if let url = URL(string: UIApplication.openNotificationSettingsURLString) {
            UIApplication.shared.open(url)
        }
    }
}

final class PushDelegate: NSObject, MessagingDelegate, UNUserNotificationCenterDelegate {
    static let shared = PushDelegate()

    func messaging(_ messaging: Messaging, didReceiveRegistrationToken fcmToken: String?) {
        guard let t = fcmToken, !t.isEmpty else { return }
        DispatchQueue.main.async { Push.onToken?(t) }
    }

    /// إشعار وصل والتطبيق مفتوح: نعرضه برضه.
    func userNotificationCenter(_ center: UNUserNotificationCenter, willPresent notification: UNNotification,
                                withCompletionHandler completionHandler: @escaping (UNNotificationPresentationOptions) -> Void) {
        completionHandler([.banner, .list, .sound])
    }

    /// العميل داس على الإشعار.
    func userNotificationCenter(_ center: UNUserNotificationCenter, didReceive response: UNNotificationResponse,
                                withCompletionHandler completionHandler: @escaping () -> Void) {
        let open = response.notification.request.content.userInfo["open"] as? String
        DispatchQueue.main.async { Push.deliver(open ?? "") }
        completionHandler()
    }
}
