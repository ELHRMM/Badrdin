import XCTest
import SQLite3

/// جولة كاملة على سيرفر الاختبار: تصفّح ← سلة ← طلب هدية بكود ← تتبع ← حساب ← اشتراك ← مسح الحساب.
/// الصور بتتحفظ كمرفقات ولو اتحدد مكان على الجهاز بتتكتب فيه كمان (صور App Store).
final class FlowUITests: XCTestCase {
    private var app: XCUIApplication!
    private var shotsDir: URL?

    override func setUp() {
        continueAfterFailure = false
        app = XCUIApplication()
        app.launchArguments = ["-ui-testing", "-AppleLanguages", "(ar)", "-AppleLocale", "ar_EG"]
        if let dir = ProcessInfo.processInfo.environment["SHOTS_DIR"], !dir.isEmpty {
            shotsDir = URL(fileURLWithPath: dir)
            try? FileManager.default.createDirectory(at: shotsDir!, withIntermediateDirectories: true)
        }
    }

    // MARK: - أدوات

    private func el(_ id: String) -> XCUIElement { app.descendants(matching: .any)[id].firstMatch }

    private func prefixed(_ p: String) -> XCUIElement {
        app.descendants(matching: .any).matching(NSPredicate(format: "identifier BEGINSWITH %@", p)).firstMatch
    }

    private func suffixed(_ p: String, _ s: String) -> XCUIElement {
        app.descendants(matching: .any).matching(NSPredicate(format: "identifier BEGINSWITH %@ AND identifier ENDSWITH %@", p, s)).firstMatch
    }

    @discardableResult
    private func wait(_ e: XCUIElement, _ t: TimeInterval = 20, _ what: String) -> XCUIElement {
        if !e.waitForExistence(timeout: t) {
            shot("zz-failure-\(what)")
            let texts = app.staticTexts.allElementsBoundByIndex.prefix(40).map(\.label).joined(separator: " | ")
            XCTFail("مالقيناش \(what) — على الشاشة: \(texts)")
        }
        return e
    }

    @discardableResult
    private func wait(_ id: String, _ t: TimeInterval = 20) -> XCUIElement { wait(el(id), t, id) }

    private func dismissKeyboard() {
        guard app.keyboards.count > 0 else { return }
        let done = app.buttons["kb-done"].firstMatch
        if done.exists && done.isHittable { done.tap() } else { app.keyboards.buttons.element(boundBy: app.keyboards.buttons.count - 1).tap() }
        _ = app.keyboards.firstMatch.waitForNonExistence(timeout: 3)
    }

    private func reveal(_ e: XCUIElement) {
        var n = 0
        while (!e.exists || !e.isHittable) && n < 10 {
            app.swipeUp(velocity: .slow)
            n += 1
        }
    }

    private func tap(_ e: XCUIElement, _ what: String) {
        wait(e, 20, what)
        dismissKeyboard()
        reveal(e)
        e.tap()
    }

    private func tap(_ id: String) { tap(el(id), id) }

    private func type(_ id: String, _ text: String) {
        let e = el(id)
        tap(e, id)
        e.typeText(text)
        dismissKeyboard()
    }

    /// خانات الباسورد: حرف حرف، ونتأكد إن العدد مظبوط (الكتابة السريعة فيها بتضيّع حروف).
    private func typeSecret(_ id: String, _ text: String) {
        let e = el(id)
        for attempt in 0..<3 {
            tap(e, id)
            if attempt > 0 { e.typeText(String(repeating: XCUIKeyboardKey.delete.rawValue, count: 40)) }
            for ch in text {
                e.typeText(String(ch))
                Thread.sleep(forTimeInterval: 0.12)
            }
            let n = (e.value as? String)?.count ?? 0
            dismissKeyboard()
            if n == text.count { return }
        }
        XCTFail("الباسورد ماتكتبش صح في \(id)")
    }

    private func tab(_ label: String) {
        let b = app.tabBars.buttons[label]
        wait(b, 10, "tab \(label)")
        b.tap()
    }

    private func back() {
        let b = app.navigationBars.buttons.element(boundBy: 0)
        wait(b, 10, "back")
        b.tap()
    }

    private func shot(_ name: String) {
        Thread.sleep(forTimeInterval: 0.9) // نستنى الحركة تخلص
        let s = XCUIScreen.main.screenshot()
        let a = XCTAttachment(screenshot: s)
        a.name = name
        a.lifetime = .keepAlways
        add(a)
        if let dir = shotsDir { try? s.pngRepresentation.write(to: dir.appendingPathComponent("\(name).png")) }
    }

    /// آخر كود اتبعت للرقم (السيرفر التجريبي بيسجّل الرسايل بدل ما يبعتها).
    private func otp(_ phone: String) -> String {
        for _ in 0..<15 {
            let sem = DispatchSemaphore(value: 0)
            var code = ""
            let url = URL(string: "http://127.0.0.1:8099/?phone=\(phone)")!
            URLSession.shared.dataTask(with: url) { d, _, _ in
                if let d, let j = try? JSONSerialization.jsonObject(with: d) as? [String: Any] { code = j["code"] as? String ?? "" }
                sem.signal()
            }.resume()
            _ = sem.wait(timeout: .now() + 5)
            if code.count != 6 { code = otpFromDB(phone) }
            if code.count == 6 { return code }
            Thread.sleep(forTimeInterval: 1)
        }
        XCTFail("مفيش كود للرقم \(phone)")
        return ""
    }

    /// احتياطي: نقرا الكود من داتابيز سيرفر الاختبار مباشرة (المحاكي شايف ملفات الماك).
    private func otpFromDB(_ phone: String) -> String {
        guard let path = ProcessInfo.processInfo.environment["OTP_DB"], !path.isEmpty else { return "" }
        var db: OpaquePointer?
        guard sqlite3_open_v2(path, &db, SQLITE_OPEN_READONLY, nil) == SQLITE_OK else { return "" }
        defer { sqlite3_close(db) }
        var st: OpaquePointer?
        guard sqlite3_prepare_v2(db, "SELECT body FROM messages WHERE target = ? ORDER BY id DESC LIMIT 1", -1, &st, nil) == SQLITE_OK else { return "" }
        defer { sqlite3_finalize(st) }
        sqlite3_bind_text(st, 1, phone, -1, unsafeBitCast(-1, to: sqlite3_destructor_type.self))
        guard sqlite3_step(st) == SQLITE_ROW, let c = sqlite3_column_text(st, 0) else { return "" }
        let body = String(cString: c)
        guard let r = body.range(of: "[0-9]{6}", options: .regularExpression) else { return "" }
        return String(body[r])
    }

    // MARK: - الجولة

    func testJourney() {
        // أي سؤال من النظام (حفظ كلمة المرور وغيره): «مش دلوقتي»
        addUIInterruptionMonitor(withDescription: "system") { alert in
            for label in ["Not Now", "ليس الآن", "Don’t Allow", "عدم السماح", "Cancel", "إلغاء"] where alert.buttons[label].exists {
                alert.buttons[label].tap()
                return true
            }
            return false
        }
        app.launch()

        // ١. الرئيسية
        wait("home", 60)
        wait(prefixed("product-"), 30, "products")
        shot("01-home")

        // ٢. الأصناف + فلتر البن
        tab("المحمصة")
        wait("grid", 30)
        shot("02-shop")
        tap("cat-coffee")
        wait(prefixed("product-coffee"), 20, "coffee")
        shot("03-shop-coffee")

        // ٣. منتج بن بطحن
        tap(prefixed("product-coffee"), "first coffee")
        wait("product-name")
        tap("w-500")
        tap("g-espresso")
        shot("04-product-coffee")
        tap("add-to-cart")
        back()

        // ٤. لب سوري كيلو
        tap("cat-lub")
        wait("grid")
        tap(el("product-lub-soury"), "lub")
        wait("product-name")
        tap("w-1000")
        shot("05-product-lub")
        tap("add-to-cart")
        back()

        // ٥. السلة
        tab("السلة")
        wait("cart")
        wait("line-lub-soury")
        wait(prefixed("line-coffee"), 20, "coffee line")
        wait("free-bar")
        shot("06-cart")
        tap("go-checkout")

        // ٦. إتمام الطلب كهدية
        wait("f-name")
        type("f-name", "تجربة التطبيق")
        type("f-phone", "01012345678")
        type("f-address", "التجمع الخامس، شارع التسعين، عمارة ١٢، الدور التالت")
        type("f-note", "من غير سكر")
        app.swipeDown(velocity: .fast)
        shot("07-checkout")
        tap("gift-toggle")
        type("gift-name", "منى")
        type("gift-phone", "01099990000")
        type("gift-message", "كل سنة وانتي طيبة")
        shot("07b-gift")
        tap("send-code")

        // ٧. الكود
        let box = wait("otp", 30)
        shot("08-otp")
        box.tap()
        box.typeText(otp("01012345678"))
        wait("done-title", 30)
        shot("09-done")

        // ٨. التتبع
        tap("open-track")
        wait("track-ref", 30)
        shot("10-track")
        back()
        tab("الرئيسية")
        wait("home")

        // ٩. حساب جديد
        tab("حسابي")
        wait("account")
        shot("11-account-guest")

        // التتبع برقم الموبايل بس
        tap("m-track")
        type("t-phone", "01012345678")
        tap("t-go")
        wait("t-order", 30)
        shot("10b-track-phone")
        back()
        wait("account")
        tap("open-register")
        type("r-name", "عميل تجريبي")
        type("r-phone", "01198765432")
        typeSecret("r-pass", "secret123")
        typeSecret("r-confirm", "secret123")
        tap("r-terms")
        tap("r-go")
        wait("hello", 30)
        wait("loyalty")
        wait("ref-code")
        shot("12-account")

        // ١٠. اشتراك البن
        tab("المحمصة")
        wait("grid")
        tap("cat-coffee")
        tap(prefixed("product-coffee"), "first coffee")
        wait("product-name")
        tap("open-subscribe")
        wait("sub-create", 30)
        type("s-address", "التجمع الخامس، شارع التسعين، عمارة ١٢، الدور التالت")
        app.swipeDown(velocity: .fast)
        shot("16-subscribe")
        tap("sub-create")
        wait("subs", 30)
        shot("17-subs")
        tap(suffixed("sub-", "-skip"), "skip")
        Thread.sleep(forTimeInterval: 1.5)
        tap(suffixed("sub-", "-pause"), "pause")
        wait(suffixed("sub-", "-resume"), 20, "resume")
        shot("18-subs-paused")
        tap(suffixed("sub-", "-resume"), "resume")
        wait(suffixed("sub-", "-pause"), 20, "pause again")
        back()

        // ١١. طلباتي
        wait("m-orders")
        tap("m-orders")
        Thread.sleep(forTimeInterval: 1.5)
        shot("13-orders")
        back()

        // ١٢. مسح الحساب (شرط Apple)
        tap("m-delete")
        wait("delete-screen")
        shot("14-delete")
        typeSecret("del-pass", "secret123")
        tap("del-sure")
        tap("del-go")
        wait("open-register", 30)
        shot("15-after-delete")
    }
}
