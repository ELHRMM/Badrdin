import Foundation
import UIKit

/// خطأ راجع من السيرفر برسالة جاهزة للعرض.
struct ApiError: Error, LocalizedError {
    let code: String
    let message: String
    var status: Int = 0
    var fields: [String: String] = [:]
    var issues: [Issue] = []
    var errorDescription: String? { message }
    var offline: Bool { code == "offline" }

    static let generic = ApiError(code: "server", message: "حصل عطل مؤقت. جرّب تاني بعد شوية.")
}

/// رد من غير بيانات مطلوبة.
struct NoData: Decodable {}

final class API {
    let base: URL
    var token: () -> String?

    private let session: URLSession
    private let decoder: JSONDecoder = {
        let d = JSONDecoder()
        d.keyDecodingStrategy = .convertFromSnakeCase
        return d
    }()

    init(token: @escaping () -> String?) {
        let raw = (Bundle.main.object(forInfoDictionaryKey: "BadrAPIBase") as? String) ?? "https://badralden.com/"
        base = URL(string: raw.hasSuffix("/") ? raw : raw + "/") ?? URL(string: "https://badralden.com/")!
        self.token = token
        let cfg = URLSessionConfiguration.default
        cfg.timeoutIntervalForRequest = 25
        cfg.timeoutIntervalForResource = 45
        cfg.waitsForConnectivity = false
        cfg.requestCachePolicy = .reloadIgnoringLocalCacheData
        cfg.urlCache = nil
        cfg.httpCookieStorage = nil
        cfg.httpShouldSetCookies = false
        session = URLSession(configuration: cfg)
    }

    /// رابط كامل (السيرفر بيرجّع روابط الصور كاملة؛ ده احتياطي).
    func abs(_ path: String?) -> URL? {
        guard let p = path, !p.isEmpty else { return nil }
        if p.hasPrefix("http://") || p.hasPrefix("https://") { return URL(string: p) }
        return URL(string: p.hasPrefix("/") ? String(p.dropFirst()) : p, relativeTo: base)
    }

    // MARK: - النقل

    private func request(_ path: String, method: String, query: [String: String?] = [:], body: [String: Any]? = nil) -> URLRequest {
        var comps = URLComponents(url: base.appendingPathComponent("api/v1/" + path), resolvingAgainstBaseURL: true)!
        let items = query.compactMap { k, v in v.map { URLQueryItem(name: k, value: $0) } }
        if !items.isEmpty { comps.queryItems = items }
        var req = URLRequest(url: comps.url!)
        req.httpMethod = method
        req.setValue("application/json", forHTTPHeaderField: "Accept")
        let version = Bundle.main.object(forInfoDictionaryKey: "CFBundleShortVersionString") as? String ?? "1"
        req.setValue("BadrAlden-iOS/\(version)", forHTTPHeaderField: "User-Agent")
        if let t = token() { req.setValue("Bearer \(t)", forHTTPHeaderField: "Authorization") }
        if let body {
            req.setValue("application/json; charset=utf-8", forHTTPHeaderField: "Content-Type")
            req.httpBody = try? JSONSerialization.data(withJSONObject: body)
        }
        return req
    }

    private func send<T: Decodable>(_ req: URLRequest, as type: T.Type) async throws -> T {
        let data: Data
        let response: URLResponse
        do {
            (data, response) = try await session.data(for: req)
        } catch {
            if (error as? URLError)?.code == .cancelled { throw CancellationError() }
            throw ApiError(code: "offline", message: "مفيش اتصال بالإنترنت، أو السيرفر مش بيرد. اتأكد من النت وجرّب تاني.")
        }
        let status = (response as? HTTPURLResponse)?.statusCode ?? 0
        guard let root = (try? JSONSerialization.jsonObject(with: data)) as? [String: Any] else {
            throw ApiError(code: "server", message: ApiError.generic.message, status: status)
        }
        if (root["ok"] as? Bool) != true {
            var fields: [String: String] = [:]
            if let f = root["fields"] as? [String: Any] {
                for (k, v) in f { fields[k] = (v as? String) ?? "" }
            }
            var issues: [Issue] = []
            if let arr = root["issues"], let raw = try? JSONSerialization.data(withJSONObject: arr) {
                issues = (try? decoder.decode([Issue].self, from: raw)) ?? []
            }
            throw ApiError(
                code: (root["error"] as? String) ?? "error",
                message: (root["message"] as? String) ?? ApiError.generic.message,
                status: status, fields: fields, issues: issues
            )
        }
        if T.self == NoData.self { return NoData() as! T }
        let payload: Any = root["data"] ?? [String: Any]()
        // PHP بيرجّع [] للبيانات الفاضية
        let normalized: Any = ((payload as? [Any])?.isEmpty == true) ? [String: Any]() : payload
        guard let raw = try? JSONSerialization.data(withJSONObject: normalized) else { throw ApiError.generic }
        do {
            return try decoder.decode(T.self, from: raw)
        } catch {
            #if DEBUG
            print("decode \(T.self) failed:", error)
            #endif
            throw ApiError(code: "decode", message: ApiError.generic.message, status: status)
        }
    }

    func get<T: Decodable>(_ path: String, _ type: T.Type, query: [String: String?] = [:]) async throws -> T {
        try await send(request(path, method: "GET", query: query), as: type)
    }

    func post<T: Decodable>(_ path: String, _ type: T.Type, _ body: [String: Any] = [:]) async throws -> T {
        try await send(request(path, method: "POST", body: body), as: type)
    }

    private func itemsJSON(_ items: [CartItem]) -> [[String: Any]] {
        items.map { ["product_id": $0.productId, "qty": $0.qty, "grind": $0.grind ?? NSNull()] }
    }

    private var device: String {
        var sys = utsname()
        uname(&sys)
        let model = withUnsafePointer(to: &sys.machine) {
            $0.withMemoryRebound(to: CChar.self, capacity: 1) { String(cString: $0) }
        }
        return String("Apple \(model)".prefix(60))
    }

    // MARK: - النقاط

    func config() async throws -> AppConfig { try await get("config", AppConfig.self) }
    func home(_ branch: Int) async throws -> HomeData { try await get("home", HomeData.self, query: ["branch": "\(branch)"]) }
    func categories() async throws -> CategoriesData { try await get("categories", CategoriesData.self) }
    func products(_ branch: Int, category: String?, q: String?) async throws -> ProductsData {
        try await get("products", ProductsData.self, query: ["branch": "\(branch)", "category": category, "q": q])
    }
    func product(_ branch: Int, slug: String) async throws -> ProductData {
        try await get("product", ProductData.self, query: ["branch": "\(branch)", "slug": slug])
    }

    func quote(_ branch: Int, items: [CartItem], coupon: String, fulfilment: String, lat: Double?, lng: Double?, gift: Bool = false) async throws -> QuoteData {
        try await post("quote", QuoteData.self, [
            "gift": gift, "branch": branch, "items": itemsJSON(items), "coupon": coupon,
            "fulfilment": fulfilment, "lat": lat ?? NSNull(), "lng": lng ?? NSNull(),
        ])
    }

    func checkoutStart(_ branch: Int, items: [CartItem], coupon: String, name: String, phone: String, email: String,
                       fulfilment: String, address: String, note: String, lat: Double?, lng: Double?, gift: GiftInput?) async throws -> CheckoutStarted {
        var body: [String: Any] = [
            "branch": branch, "items": itemsJSON(items), "coupon": coupon, "name": name, "phone": phone, "email": email,
            "fulfilment": fulfilment, "address": address, "note": note, "lat": lat ?? NSNull(), "lng": lng ?? NSNull(),
        ]
        if let gift {
            body["gift"] = true
            body["gift_name"] = gift.name
            body["gift_phone"] = gift.phone
            body["gift_message"] = gift.message
        }
        return try await post("checkout/start", CheckoutStarted.self, body)
    }

    func checkoutResend(_ id: String) async throws -> MessageData { try await post("checkout/resend", MessageData.self, ["checkout_id": id]) }
    func checkoutVerify(_ id: String, code: String, pushToken: String?) async throws -> OrderData {
        var body: [String: Any] = ["checkout_id": id, "code": code]
        if let pushToken { body["push_token"] = pushToken }
        return try await post("checkout/verify", OrderData.self, body)
    }

    func track(_ token: String) async throws -> OrderData { try await get("track", OrderData.self, query: ["t": token]) }
    func trackPhone(_ phone: String) async throws -> PhoneOrders { try await post("track/phone", PhoneOrders.self, ["phone": phone]) }
    func trackFind(ref: String, phone: String) async throws -> TokenOnly { try await post("track/find", TokenOnly.self, ["ref": ref, "phone": phone]) }
    func stockAlert(productId: Int, branch: Int, phone: String, pushToken: String?) async throws -> MessageData {
        var body: [String: Any] = ["product_id": productId, "branch": branch, "phone": phone]
        if let pushToken { body["push_token"] = pushToken }
        return try await post("stock-alert", MessageData.self, body)
    }

    func subs() async throws -> SubsData { try await get("me/subs", SubsData.self) }
    func subCreate(productId: Int, grams: Int, grind: String?, everyDays: Int, fulfilment: String, branch: Int, startInDays: Int, address: String) async throws -> SubsData {
        var body: [String: Any] = [
            "product_id": productId, "grams": grams, "every_days": everyDays, "fulfilment": fulfilment,
            "branch": branch, "start_in_days": startInDays, "address": address,
        ]
        if let grind { body["grind"] = grind }
        return try await post("me/subs/create", SubsData.self, body)
    }
    func subUpdate(id: Int, action: String, everyDays: Int = 0) async throws -> SubsData {
        try await post("me/subs/update", SubsData.self, ["id": id, "action": action, "every_days": everyDays])
    }

    func pushRegister(token: String, branch: Int) async throws { _ = try await post("push/register", NoData.self, ["push_token": token, "branch": branch]) }
    func pushForget(token: String) async throws { _ = try await post("push/forget", NoData.self, ["push_token": token]) }

    func login(_ identifier: String, password: String) async throws -> AuthData {
        try await post("auth/login", AuthData.self, ["identifier": identifier, "password": password, "device": device])
    }
    func register(name: String, phone: String, email: String, password: String, confirm: String, terms: Bool) async throws -> AuthData {
        try await post("auth/register", AuthData.self, [
            "name": name, "phone": phone, "email": email, "password": password,
            "password_confirm": confirm, "terms": terms, "device": device,
        ])
    }
    func claim(_ id: String, code: String) async throws -> AuthData {
        try await post("auth/claim", AuthData.self, ["claim_id": id, "code": code, "device": device])
    }
    func forgotStart(_ identifier: String) async throws -> ResetStarted { try await post("auth/forgot/start", ResetStarted.self, ["identifier": identifier]) }
    func forgotVerify(_ id: String, code: String) async throws -> MessageData { try await post("auth/forgot/verify", MessageData.self, ["reset_id": id, "code": code]) }
    func forgotReset(_ id: String, password: String, confirm: String) async throws -> AuthData {
        try await post("auth/forgot/reset", AuthData.self, ["reset_id": id, "password": password, "password_confirm": confirm, "device": device])
    }
    func logout() async throws { _ = try await post("auth/logout", NoData.self) }
    func me() async throws -> MeData { try await get("me", MeData.self) }
    func updateMe(name: String, address: String, email: String) async throws -> MeData {
        try await post("me", MeData.self, ["name": name, "address": address, "email": email])
    }
    func changePassword(current: String, password: String, confirm: String) async throws -> MessageData {
        try await post("me/password", MessageData.self, ["current": current, "password": password, "password_confirm": confirm])
    }
    func savePlace(lat: Double, lng: Double) async throws -> MessageData { try await post("me/place", MessageData.self, ["lat": lat, "lng": lng]) }
    func clearPlace() async throws -> MessageData { try await post("me/place", MessageData.self, ["clear": true]) }
    func myOrders() async throws -> OrdersData { try await get("me/orders", OrdersData.self) }
    func myOrder(_ token: String) async throws -> OrderData { try await get("me/order", OrderData.self, query: ["t": token]) }
    func deleteAccount(password: String) async throws -> MessageData { try await post("me/delete", MessageData.self, ["password": password]) }
}
