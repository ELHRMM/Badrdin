import SwiftUI

extension Color {
    init(hex: UInt32, alpha: Double = 1) {
        self.init(.sRGB,
                  red: Double((hex >> 16) & 0xFF) / 255,
                  green: Double((hex >> 8) & 0xFF) / 255,
                  blue: Double(hex & 0xFF) / 255,
                  opacity: alpha)
    }
}

/// ألوان البراند — نفس الموقع وتطبيق الأندرويد.
enum Badr {
    static let shell = Color(hex: 0xFAF3E6)
    static let shell2 = Color(hex: 0xF3E8D2)
    static let paper = Color(hex: 0xFFFAF1)
    static let ink = Color(hex: 0x2E1A10)
    static let inkSoft = Color(hex: 0x7A5942)
    static let flame = Color(hex: 0xED6A1E)
    static let flameDeep = Color(hex: 0xD2550F)
    static let ember = Color(hex: 0x9C2A14)
    static let brass = Color(hex: 0xB8873A)
    static let olive = Color(hex: 0x51612E)
    static let line = Color(hex: 0x2E1A10, alpha: 0.14)
    static let lineStrong = Color(hex: 0x2E1A10, alpha: 0.30)
}

/// الخطوط: Almarai للعناوين و IBM Plex Sans Arabic للنص — وبيكبروا مع حجم الخط في إعدادات الآيفون.
enum F {
    static func display(_ size: CGFloat, _ weight: Font.Weight = .bold, relativeTo style: Font.TextStyle = .title2) -> Font {
        let name: String
        switch weight {
        case .heavy, .black: name = "Almarai-ExtraBold"
        case .bold, .semibold: name = "Almarai-Bold"
        default: name = "Almarai-Regular"
        }
        return .custom(name, size: size, relativeTo: style)
    }

    static func body(_ size: CGFloat = 16, _ weight: Font.Weight = .regular, relativeTo style: Font.TextStyle = .body) -> Font {
        let name: String
        switch weight {
        case .bold, .heavy, .black: name = "IBMPlexSansArabic-Bold"
        case .semibold: name = "IBMPlexSansArabic-SemiBold"
        case .medium: name = "IBMPlexSansArabic-Medium"
        default: name = "IBMPlexSansArabic-Regular"
        }
        return .custom(name, size: size, relativeTo: style)
    }

    static let h1 = display(28, .heavy, relativeTo: .largeTitle)
    static let h2 = display(22, .bold, relativeTo: .title2)
    static let h3 = display(18, .bold, relativeTo: .title3)
    static let label = body(15, .semibold, relativeTo: .subheadline)
    static let text = body(16)
    static let small = body(13, .regular, relativeTo: .footnote)
}

/// إيقاع الحركة: بداية سريعة ونهاية هادية.
enum Motion {
    static let emphasized = Animation.timingCurve(0.2, 0, 0, 1, duration: 0.32)
    static let quick = Animation.easeOut(duration: 0.18)
    static let bouncy = Animation.spring(response: 0.35, dampingFraction: 0.55)
}
