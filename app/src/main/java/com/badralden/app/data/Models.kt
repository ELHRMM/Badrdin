package com.badralden.app.data

import kotlinx.serialization.SerialName
import kotlinx.serialization.Serializable

/* شكل البيانات اللي راجعة من /api/v1 — كل الفلوس بالقرش (Int). */

@Serializable
data class Branch(
    val id: Int,
    val name: String,
    val short: String = "",
    val area: String = "",
    val map: String = "",
    val lat: Double = 0.0,
    val lng: Double = 0.0,
)

@Serializable
data class Hours(val from: String = "09:00", val to: String = "04:00", val text: String = "")

@Serializable
data class GrindOption(val code: String, val label: String)

@Serializable
data class LoyaltyConfig(val on: Boolean = false, val needed: Int = 5)

@Serializable
data class SoonState(val on: Boolean = false, @SerialName("seconds_left") val secondsLeft: Long = 0)

@Serializable
data class MaintenanceState(val on: Boolean = false, val note: String = "")

@Serializable
data class Support(val whatsapp: String? = null, val phone: String? = null)

@Serializable
data class Links(
    val site: String = "https://badralden.com/",
    val privacy: String = "https://badralden.com/privacy",
    val terms: String = "https://badralden.com/terms",
    @SerialName("delete_account") val deleteAccount: String = "https://badralden.com/delete-account",
)

@Serializable
data class Range(val min: Int = 0, val max: Int = 0)

@Serializable
data class SubInterval(val days: Int, val label: String)

/** مفاتيح «زيادة البيع» من لوحة الإدارة. */
@Serializable
data class Growth(
    @SerialName("ref_on") val refOn: Boolean = false,
    @SerialName("ref_reward") val refReward: String = "",
    @SerialName("gift_on") val giftOn: Boolean = false,
    @SerialName("gift_wrap_fee") val giftWrapFee: Int = 0,
    @SerialName("sub_on") val subOn: Boolean = false,
    @SerialName("sub_discount") val subDiscount: Int = 0,
    @SerialName("sub_intervals") val subIntervals: List<SubInterval> = emptyList(),
)

@Serializable
data class AppConfig(
    val branches: List<Branch> = emptyList(),
    val hours: Hours = Hours(),
    val open: Boolean = true,
    @SerialName("orders_paused") val ordersPaused: Boolean = false,
    @SerialName("min_order") val minOrder: Int = 0,
    @SerialName("free_delivery_over") val freeDeliveryOver: Int = 0,
    @SerialName("delivery_range") val deliveryRange: Range = Range(),
    @SerialName("otp_channel") val otpChannel: String = "log",
    @SerialName("email_required") val emailRequired: Boolean = false,
    @SerialName("order_code") val orderCode: Boolean = true,
    @SerialName("grind_options") val grindOptions: List<GrindOption> = emptyList(),
    val loyalty: LoyaltyConfig = LoyaltyConfig(),
    val soon: SoonState = SoonState(),
    val maintenance: MaintenanceState = MaintenanceState(),
    val support: Support = Support(),
    val links: Links = Links(),
    @SerialName("min_app_version") val minAppVersion: Int = 1,
    val tiles: Boolean = false,
    val growth: Growth = Growth(),
)

@Serializable
data class Category(val id: Int, val slug: String, val name: String)

@Serializable
data class Weight(val qty: Int, val label: String, val price: Int, val available: Boolean = true)

@Serializable
data class ProductCategory(val slug: String = "", val name: String = "")

@Serializable
data class Product(
    val id: Int,
    val slug: String,
    val name: String,
    val blurb: String = "",
    val image: String? = null,
    val mark: String = "",
    val tone: String = "",
    val unit: String = "kg",
    @SerialName("unit_label") val unitLabel: String = "للكيلو",
    val price: Int = 0,
    /** السعر قبل الخصم — موجود بس لو المنتج عليه خصم دلوقتي. */
    @SerialName("price_before") val priceBefore: Int? = null,
    @SerialName("sale_percent") val salePercent: Int = 0,
    val stock: Int = 0,
    @SerialName("in_stock") val inStock: Boolean = false,
    val grind: Boolean = false,
    val category: ProductCategory = ProductCategory(),
    val weights: List<Weight> = emptyList(),
    @SerialName("default_qty") val defaultQty: Int = 250,
)

@Serializable
data class BannerTarget(val type: String = "product", val slug: String = "")

@Serializable
data class Banner(
    val id: Int,
    val title: String,
    val subtitle: String = "",
    val image: String? = null,
    val target: BannerTarget = BannerTarget(),
)

@Serializable
data class Shelf(val category: Category, val items: List<Product>, val total: Int = 0)

@Serializable
data class HomeData(
    val branch: Int = 1,
    val banners: List<Banner> = emptyList(),
    val best: List<Product> = emptyList(),
    val shelves: List<Shelf> = emptyList(),
    val open: Boolean = true,
)

@Serializable
data class CategoriesData(val categories: List<Category> = emptyList())

@Serializable
data class ProductsData(val products: List<Product> = emptyList())

@Serializable
data class ProductData(val product: Product, val related: List<Product> = emptyList())

@Serializable
data class QuoteLine(
    val product: Product,
    val qty: Int,
    val label: String,
    val amount: Int,
    val short: Boolean = false,
    val grind: String? = null,
    @SerialName("grind_label") val grindLabel: String? = null,
)

@Serializable
data class Issue(
    @SerialName("product_id") val productId: Int = 0,
    val kind: String = "",
    val message: String = "",
    val qty: Int? = null,
)

@Serializable
data class CouponInfo(val code: String, val label: String)

@Serializable
data class Totals(
    val subtotal: Int = 0,
    val discount: Int = 0,
    val coupon: CouponInfo? = null,
    @SerialName("coupon_error") val couponError: String? = null,
    val delivery: Int = 0,
    @SerialName("distance_km") val distanceKm: Double? = null,
    @SerialName("delivery_estimated") val deliveryEstimated: Boolean = false,
    val total: Int = 0,
    @SerialName("min_order") val minOrder: Int = 0,
    @SerialName("meets_min") val meetsMin: Boolean = true,
    @SerialName("gift_wrap") val giftWrap: Int = 0,
)

@Serializable
data class QuoteData(
    val branch: Int = 1,
    val lines: List<QuoteLine> = emptyList(),
    val issues: List<Issue> = emptyList(),
    val totals: Totals = Totals(),
    val with: List<Product> = emptyList(),
    @SerialName("orders_paused") val ordersPaused: Boolean = false,
)

@Serializable
data class CheckoutStarted(
    @SerialName("checkout_id") val checkoutId: String,
    val channel: String = "",
    @SerialName("sent_to") val sentTo: String = "",
    val message: String = "",
    @SerialName("resend_after") val resendAfter: Int = 30,
    /** false = التأكيد بالكود مقفول من الإدارة: نأكّد الطلب على طول من غير شاشة الكود. */
    val verify: Boolean = true,
)

@Serializable
data class OrderItem(
    @SerialName("product_id") val productId: Int? = null,
    val name: String,
    val qty: Int,
    val label: String,
    val amount: Int,
    val grind: String? = null,
)

@Serializable
data class OrderEvent(val status: String, val label: String, val note: String? = null, val at: Long = 0)

@Serializable
data class Order(
    val ref: String,
    val token: String,
    val branch: Int = 1,
    @SerialName("branch_name") val branchName: String = "",
    val status: String = "new",
    @SerialName("status_label") val statusLabel: String = "",
    val fulfilment: String = "delivery",
    val subtotal: Int = 0,
    val delivery: Int = 0,
    val discount: Int = 0,
    val coupon: String? = null,
    val total: Int = 0,
    @SerialName("created_at") val createdAt: Long = 0,
    @SerialName("eta_seconds") val etaSeconds: Long? = null,
    @SerialName("eta_text") val etaText: String? = null,
    val customer: String? = null,
    val address: String? = null,
    val gift: Boolean = false,
    @SerialName("gift_wrap") val giftWrap: Int = 0,
    @SerialName("gift_name") val giftName: String? = null,
    @SerialName("gift_message") val giftMessage: String? = null,
    val sub: Boolean = false,
    val items: List<OrderItem> = emptyList(),
    val events: List<OrderEvent> = emptyList(),
)

@Serializable
data class OrderData(val order: Order)

/** طلب في نتيجة التتبع بالموبايل — حالة بس، من غير أي بيانات شخصية. */
@Serializable
data class PhoneOrder(
    val ref: String,
    @SerialName("branch_name") val branchName: String = "",
    val status: String = "new",
    @SerialName("status_label") val statusLabel: String = "",
    val fulfilment: String = "delivery",
    @SerialName("created_at") val createdAt: Long = 0,
    @SerialName("eta_seconds") val etaSeconds: Long? = null,
    val items: Int = 0,
)

@Serializable
data class PhoneOrders(val orders: List<PhoneOrder> = emptyList())

@Serializable
data class OrdersData(val orders: List<Order> = emptyList())

@Serializable
data class MeLoyalty(val on: Boolean = false, val stamps: Int = 0, val rewards: Int = 0, val needed: Int = 5)

@Serializable
data class Me(
    val id: Int,
    val name: String = "",
    val phone: String = "",
    val email: String? = null,
    val address: String? = null,
    val lat: Double? = null,
    val lng: Double? = null,
    @SerialName("orders_count") val ordersCount: Int = 0,
    val loyalty: MeLoyalty = MeLoyalty(),
    @SerialName("ref_code") val refCode: String? = null,
)

@Serializable
data class MeData(val me: Me, val message: String? = null)

@Serializable
data class AuthData(
    val token: String? = null,
    val me: Me? = null,
    @SerialName("claim_id") val claimId: String? = null,
    @SerialName("sent_to") val sentTo: String? = null,
    val message: String? = null,
)

@Serializable
data class ResetStarted(@SerialName("reset_id") val resetId: String, val message: String = "")

@Serializable
data class MessageData(val message: String = "")

@Serializable
data class TokenOnly(val token: String)

/** صنف في السلة على الجهاز. الأسعار الحقيقية بتيجي من /quote. */
@Serializable
data class CartItem(
    val productId: Int,
    val qty: Int,
    val grind: String? = null,
    val name: String = "",
    val image: String? = null,
    val mark: String = "",
)

/** اشتراك بن. */
@Serializable
data class Sub(
    val id: Int,
    val label: String,
    @SerialName("product_slug") val productSlug: String = "",
    val branch: Int = 1,
    @SerialName("branch_name") val branchName: String = "",
    @SerialName("every_days") val everyDays: Int = 21,
    @SerialName("every_label") val everyLabel: String = "",
    val fulfilment: String = "delivery",
    val status: String = "active",
    @SerialName("next_at") val nextAt: Long = 0,
    @SerialName("next_text") val nextText: String = "",
)

@Serializable
data class SubsData(val subs: List<Sub> = emptyList(), val discount: Int = 0, val message: String? = null, val id: Int? = null)

/** بيانات الهدية اللي بتتبعت مع الطلب. */
data class GiftInput(val name: String, val phone: String, val message: String)
