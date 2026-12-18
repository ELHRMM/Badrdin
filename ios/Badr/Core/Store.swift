import Foundation
import Security

/// مفتاح الدخول بيتحفظ في Keychain (مشفّر ومربوط بالجهاز ده بس).
enum Keychain {
    private static let service = "com.badralden.app.session"
    private static let account = "api-token"

    static func read() -> String? {
        let q: [String: Any] = [
            kSecClass as String: kSecClassGenericPassword,
            kSecAttrService as String: service,
            kSecAttrAccount as String: account,
            kSecReturnData as String: true,
            kSecMatchLimit as String: kSecMatchLimitOne,
        ]
        var out: AnyObject?
        guard SecItemCopyMatching(q as CFDictionary, &out) == errSecSuccess, let data = out as? Data else { return nil }
        return String(data: data, encoding: .utf8)
    }

    static func save(_ value: String) {
        delete()
        let q: [String: Any] = [
            kSecClass as String: kSecClassGenericPassword,
            kSecAttrService as String: service,
            kSecAttrAccount as String: account,
            kSecAttrAccessible as String: kSecAttrAccessibleAfterFirstUnlockThisDeviceOnly,
            kSecValueData as String: Data(value.utf8),
        ]
        SecItemAdd(q as CFDictionary, nil)
    }

    static func delete() {
        let q: [String: Any] = [
            kSecClass as String: kSecClassGenericPassword,
            kSecAttrService as String: service,
            kSecAttrAccount as String: account,
        ]
        SecItemDelete(q as CFDictionary)
    }
}

/// إعدادات وسلة على الجهاز (مفيش فيها أي بيانات سرية).
enum Prefs {
    private static let d = UserDefaults.standard
    private static let coder = (JSONEncoder(), JSONDecoder())

    static var branch: Int {
        get { d.integer(forKey: "branch") }
        set { d.set(newValue, forKey: "branch") }
    }

    static var coupon: String {
        get { d.string(forKey: "coupon") ?? "" }
        set { d.set(newValue, forKey: "coupon") }
    }

    static var cart: [CartItem] {
        get {
            guard let data = d.data(forKey: "cart") else { return [] }
            return (try? coder.1.decode([CartItem].self, from: data)) ?? []
        }
        set { d.set(try? coder.0.encode(newValue), forKey: "cart") }
    }

    /// بيانات الطلب اللي العميل كتبها قبل كده (علشان تتملى لوحدها).
    static var contact: [String: String] {
        get { (d.dictionary(forKey: "contact") as? [String: String]) ?? [:] }
        set { d.set(newValue, forKey: "contact") }
    }

    static var pushToken: String? {
        get { d.string(forKey: "push_token") }
        set { d.set(newValue, forKey: "push_token") }
    }

    static var pushOff: Bool {
        get { d.bool(forKey: "push_off") }
        set { d.set(newValue, forKey: "push_off") }
    }

    /// خروج أو مسح حساب: نمسح أي بيانات شخصية.
    static func wipePersonal() {
        d.removeObject(forKey: "contact")
        Keychain.delete()
    }
}
