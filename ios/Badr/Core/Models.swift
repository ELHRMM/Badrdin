import Foundation

// شكل البيانات اللي راجعة من /api/v1 — كل الفلوس بالقرش (Int).
// الأسماء بتتحوّل لوحدها من snake_case (unit_label → unitLabel).

struct Branch: Codable, Identifiable, Hashable {
    let id: Int
    let name: String
    let short: String
    let area: String
    let map: String
    let lat: Double
    let lng: Double
}

struct Hours: Codable, Hashable { let from: String; let to: String; let text: String }
struct GrindOption: Codable, Hashable, Identifiable { let code: String; let label: String; var id: String { code } }
struct LoyaltyConfig: Codable, Hashable { let on: Bool; let needed: Int }
struct SoonState: Codable, Hashable { let on: Bool; let secondsLeft: Int }
struct MaintenanceState: Codable, Hashable { let on: Bool; let note: String }
struct Support: Codable, Hashable { let whatsapp: String?; let phone: String? }
struct Links: Codable, Hashable { let site: String; let privacy: String; let terms: String; let deleteAccount: String }
struct DeliveryRange: Codable, Hashable { let min: Int; let max: Int }
struct SubInterval: Codable, Hashable, Identifiable { let days: Int; let label: String; var id: Int { days } }

/// مفاتيح «زيادة البيع» من لوحة الإدارة.
struct Growth: Codable, Hashable {
    let refOn: Bool
    let refReward: String
    let giftOn: Bool
    let giftWrapFee: Int
    let subOn: Bool
    let subDiscount: Int
    let subIntervals: [SubInterval]
}

struct AppConfig: Codable {
    let branches: [Branch]
    let hours: Hours
    let open: Bool
    let ordersPaused: Bool
    let minOrder: Int
    let freeDeliveryOver: Int
    let deliveryRange: DeliveryRange
    let otpChannel: String
    let emailRequired: Bool
    let grindOptions: [GrindOption]
    let loyalty: LoyaltyConfig
    let soon: SoonState
    let maintenance: MaintenanceState
    let support: Support
    let links: Links
    let minAppVersion: Int
    let growth: Growth?
    /// أقل إصدار آيفون مسموح (لو السيرفر حدّده)
    let minIosVersion: Int?
}

struct Category: Codable, Hashable, Identifiable { let id: Int; let slug: String; let name: String }

struct Weight: Codable, Hashable, Identifiable {
    let qty: Int
    let label: String
    let price: Int
    let available: Bool
    var id: Int { qty }
}

struct ProductCategory: Codable, Hashable { let slug: String; let name: String }

struct Product: Codable, Hashable, Identifiable {
    let id: Int
    let slug: String
    let name: String
    let blurb: String
    let image: String?
    let mark: String
    let tone: String
    let unit: String
    let unitLabel: String
    let price: Int
    let stock: Int
    let inStock: Bool
    let grind: Bool
    let category: ProductCategory
    let weights: [Weight]
    let defaultQty: Int
}

struct BannerTarget: Codable, Hashable { let type: String; let slug: String }
struct Banner: Codable, Hashable, Identifiable {
    let id: Int
    let title: String
    let subtitle: String
    let image: String?
    let target: BannerTarget
}

struct Shelf: Codable, Hashable, Identifiable {
    let category: Category
    let items: [Product]
    let total: Int
    var id: String { category.slug }
}

struct HomeData: Codable {
    let branch: Int
    let banners: [Banner]
    let best: [Product]
    let shelves: [Shelf]
    let open: Bool
}

struct CategoriesData: Codable { let categories: [Category] }
struct ProductsData: Codable { let products: [Product] }
struct ProductData: Codable { let product: Product; let related: [Product] }

struct QuoteLine: Codable, Hashable, Identifiable {
    let product: Product
    let qty: Int
    let label: String
    let amount: Int
    let short: Bool
    let grind: String?
    let grindLabel: String?
    var id: Int { product.id }
}

struct Issue: Codable, Hashable {
    let productId: Int
    let kind: String
    let message: String
    let qty: Int?
}

struct CouponInfo: Codable, Hashable { let code: String; let label: String }

struct Totals: Codable, Hashable {
    let subtotal: Int
    let discount: Int
    let coupon: CouponInfo?
    let couponError: String?
    let delivery: Int
    let distanceKm: Double?
    let deliveryEstimated: Bool
    let total: Int
    let minOrder: Int
    let meetsMin: Bool
    let giftWrap: Int?
}

struct QuoteData: Codable {
    let branch: Int
    let lines: [QuoteLine]
    let issues: [Issue]
    let totals: Totals
    let with: [Product]
    let ordersPaused: Bool
}

struct CheckoutStarted: Codable {
    let checkoutId: String
    let channel: String
    let sentTo: String
    let message: String
    let resendAfter: Int
}

struct OrderItem: Codable, Hashable {
    let productId: Int?
    let name: String
    let qty: Int
    let label: String
    let amount: Int
    let grind: String?
}

struct OrderEvent: Codable, Hashable {
    let status: String
    let label: String
    let note: String?
    let at: Int
}

struct Order: Codable, Hashable, Identifiable {
    let ref: String
    let token: String
    let branch: Int
    let branchName: String
    let status: String
    let statusLabel: String
    let fulfilment: String
    let subtotal: Int
    let delivery: Int
    let discount: Int
    let coupon: String?
    let total: Int
    let createdAt: Int
    let etaSeconds: Int?
    let etaText: String?
    let gift: Bool?
    let giftWrap: Int?
    let sub: Bool?
    let giftName: String?
    let giftMessage: String?
    let customer: String?
    let address: String?
    let items: [OrderItem]?
    let events: [OrderEvent]?
    var id: String { token }
}

struct OrderData: Codable { let order: Order }
struct OrdersData: Codable { let orders: [Order] }

struct MeLoyalty: Codable, Hashable { let on: Bool; let stamps: Int; let rewards: Int; let needed: Int }

struct Me: Codable, Hashable {
    let id: Int
    let name: String
    let phone: String
    let email: String?
    let address: String?
    let lat: Double?
    let lng: Double?
    let ordersCount: Int
    let loyalty: MeLoyalty
    let refCode: String?
}

struct MeData: Codable { let me: Me; let message: String? }

struct AuthData: Codable {
    let token: String?
    let me: Me?
    let claimId: String?
    let sentTo: String?
    let message: String?
}

struct ResetStarted: Codable { let resetId: String; let message: String }
struct MessageData: Codable { let message: String? }
struct TokenOnly: Codable { let token: String }

/// اشتراك بن.
struct Sub: Codable, Hashable, Identifiable {
    let id: Int
    let label: String
    let productSlug: String
    let branch: Int
    let branchName: String
    let everyDays: Int
    let everyLabel: String
    let fulfilment: String
    let status: String
    let nextAt: Int
    let nextText: String
}

struct SubsData: Codable { let subs: [Sub]; let discount: Int?; let message: String?; let id: Int? }

/// صنف في السلة على الجهاز. الأسعار الحقيقية بتيجي من /quote.
struct CartItem: Codable, Hashable, Identifiable {
    let productId: Int
    var qty: Int
    var grind: String?
    var name: String
    var image: String?
    var mark: String
    var id: Int { productId }
}

/// بيانات الهدية اللي بتتبعت مع الطلب.
struct GiftInput { let name: String; let phone: String; let message: String }


/// طلب في نتيجة التتبع بالموبايل — حالة بس، من غير أي بيانات شخصية.
struct PhoneOrder: Decodable, Hashable, Identifiable {
    var id: String { ref }
    let ref: String
    let branchName: String
    let status: String
    let statusLabel: String
    let fulfilment: String
    let createdAt: Int
    let etaSeconds: Int?
    let items: Int
}

struct PhoneOrders: Decodable { let orders: [PhoneOrder] }
