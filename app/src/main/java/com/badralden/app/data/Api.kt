package com.badralden.app.data

import com.badralden.app.BuildConfig
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.withContext
import kotlinx.serialization.KSerializer
import kotlinx.serialization.json.Json
import kotlinx.serialization.json.JsonArray
import kotlinx.serialization.json.JsonElement
import kotlinx.serialization.json.JsonNull
import kotlinx.serialization.json.JsonObject
import kotlinx.serialization.json.JsonPrimitive
import kotlinx.serialization.json.booleanOrNull
import kotlinx.serialization.json.buildJsonArray
import kotlinx.serialization.json.buildJsonObject
import kotlinx.serialization.json.contentOrNull
import kotlinx.serialization.json.jsonObject
import kotlinx.serialization.json.jsonPrimitive
import kotlinx.serialization.json.put
import okhttp3.Dns
import okhttp3.HttpUrl.Companion.toHttpUrl
import okhttp3.MediaType.Companion.toMediaType
import okhttp3.OkHttpClient
import okhttp3.Request
import okhttp3.RequestBody.Companion.toRequestBody
import java.io.IOException
import java.net.Inet4Address
import java.net.InetAddress
import java.util.concurrent.TimeUnit

/** خطأ راجع من السيرفر برسالة جاهزة للعرض. */
class ApiError(
    val code: String,
    override val message: String,
    val status: Int = 0,
    val fields: Map<String, String> = emptyMap(),
    val issues: List<Issue> = emptyList(),
) : Exception(message) {
    val offline get() = code == "offline"
}

val AppJson = Json {
    ignoreUnknownKeys = true
    coerceInputValues = true
    explicitNulls = false
    encodeDefaults = true
}

class Api(private val token: () -> String?) {

    private val base = BuildConfig.API_BASE
    private val jsonType = "application/json; charset=utf-8".toMediaType()

    /**
     * بعض الشبكات بيبان عندها IPv6 بس مابيشتغلش — من غيرها الاتصال يفضل مستني.
     * بنجرّب عناوين IPv4 الأول، وبعدين IPv6 لو احتجنا.
     */
    private val ipv4First = object : Dns {
        override fun lookup(hostname: String): List<InetAddress> =
            Dns.SYSTEM.lookup(hostname).sortedBy { if (it is Inet4Address) 0 else 1 }
    }

    private val client = OkHttpClient.Builder()
        .dns(ipv4First)
        .connectTimeout(8, TimeUnit.SECONDS)
        .readTimeout(25, TimeUnit.SECONDS)
        .writeTimeout(25, TimeUnit.SECONDS)
        .callTimeout(45, TimeUnit.SECONDS)
        .retryOnConnectionFailure(true)
        .followRedirects(false)
        .build()

    /** رابط صورة كامل (السيرفر بيرجّعها كاملة؛ ده احتياطي). */
    fun abs(path: String?): String? {
        if (path.isNullOrBlank()) return null
        if (path.startsWith("http://") || path.startsWith("https://")) return path
        return base.trimEnd('/') + "/" + path.trimStart('/')
    }

    fun tileUrl(z: Int, x: Int, y: Int): String = base + "index.php?r=tile&z=$z&x=$x&y=$y"

    private suspend fun <T> call(request: Request, ser: KSerializer<T>): T = withContext(Dispatchers.IO) {
        val response = try {
            client.newCall(request).execute()
        } catch (e: IOException) {
            throw ApiError("offline", "مفيش اتصال بالإنترنت، أو السيرفر مش بيرد. اتأكد من النت وجرّب تاني.")
        }
        response.use { res ->
            val text = res.body?.string().orEmpty()
            val root: JsonObject = try {
                AppJson.parseToJsonElement(text).jsonObject
            } catch (e: Exception) {
                throw ApiError("server", "حصل عطل مؤقت. جرّب تاني بعد شوية.", res.code)
            }
            val ok = (root["ok"] as? JsonPrimitive)?.booleanOrNull == true
            if (!ok) {
                val fields = (root["fields"] as? JsonObject)?.mapValues { (_, v) ->
                    (v as? JsonPrimitive)?.contentOrNull.orEmpty()
                } ?: emptyMap()
                val issues = (root["issues"] as? JsonArray)?.let {
                    runCatching { AppJson.decodeFromJsonElement(kotlinx.serialization.builtins.ListSerializer(Issue.serializer()), it) }.getOrNull()
                } ?: emptyList()
                throw ApiError(
                    code = root["error"]?.jsonPrimitive?.contentOrNull ?: "error",
                    message = root["message"]?.jsonPrimitive?.contentOrNull ?: "حصل عطل مؤقت. جرّب تاني بعد شوية.",
                    status = res.code,
                    fields = fields,
                    issues = issues,
                )
            }
            val data = root["data"] ?: JsonObject(emptyMap())
            AppJson.decodeFromJsonElement(ser, data)
        }
    }

    private fun builder(path: String): Request.Builder {
        val b = Request.Builder()
            .header("Accept", "application/json")
            .header("User-Agent", "BadrAlden-Android/${BuildConfig.VERSION_NAME}")
        token()?.let { b.header("Authorization", "Bearer $it") }
        return b
    }

    suspend fun <T> get(path: String, ser: KSerializer<T>, query: Map<String, String?> = emptyMap()): T {
        val url = (base + "api/v1/" + path).toHttpUrl().newBuilder().apply {
            query.forEach { (k, v) -> if (v != null) addQueryParameter(k, v) }
        }.build()
        return call(builder(path).url(url).get().build(), ser)
    }

    suspend fun <T> post(path: String, ser: KSerializer<T>, body: JsonObject = JsonObject(emptyMap())): T {
        val req = builder(path)
            .url(base + "api/v1/" + path)
            .post(body.toString().toRequestBody(jsonType))
            .build()
        return call(req, ser)
    }

    /* ---------------- النقاط ---------------- */

    suspend fun config() = get("config", AppConfig.serializer())
    suspend fun home(branch: Int) = get("home", HomeData.serializer(), mapOf("branch" to "$branch"))
    suspend fun categories() = get("categories", CategoriesData.serializer())
    suspend fun products(branch: Int, category: String?, q: String?) =
        get("products", ProductsData.serializer(), mapOf("branch" to "$branch", "category" to category, "q" to q))
    suspend fun product(branch: Int, slug: String) =
        get("product", ProductData.serializer(), mapOf("branch" to "$branch", "slug" to slug))

    suspend fun quote(branch: Int, items: List<CartItem>, coupon: String, fulfilment: String, lat: Double?, lng: Double?, gift: Boolean = false) =
        post("quote", QuoteData.serializer(), buildJsonObject {
            put("gift", gift)
            put("branch", branch)
            put("items", itemsJson(items))
            put("coupon", coupon)
            put("fulfilment", fulfilment)
            put("lat", lat?.let { JsonPrimitive(it) } ?: JsonNull)
            put("lng", lng?.let { JsonPrimitive(it) } ?: JsonNull)
        })

    suspend fun checkoutStart(
        branch: Int, items: List<CartItem>, coupon: String, name: String, phone: String, email: String,
        fulfilment: String, address: String, note: String, lat: Double?, lng: Double?,
        gift: GiftInput? = null,
    ) = post("checkout/start", CheckoutStarted.serializer(), buildJsonObject {
        if (gift != null) {
            put("gift", true)
            put("gift_name", gift.name)
            put("gift_phone", gift.phone)
            put("gift_message", gift.message)
        }
        put("branch", branch)
        put("items", itemsJson(items))
        put("coupon", coupon)
        put("name", name)
        put("phone", phone)
        put("email", email)
        put("fulfilment", fulfilment)
        put("address", address)
        put("note", note)
        put("lat", lat?.let { JsonPrimitive(it) } ?: JsonNull)
        put("lng", lng?.let { JsonPrimitive(it) } ?: JsonNull)
    })

    suspend fun checkoutResend(id: String) = post("checkout/resend", MessageData.serializer(), buildJsonObject { put("checkout_id", id) })
    suspend fun checkoutVerify(id: String, code: String, pushToken: String?) =
        post("checkout/verify", OrderData.serializer(), buildJsonObject {
            put("checkout_id", id); put("code", code)
            if (pushToken != null) put("push_token", pushToken)
        })

    suspend fun track(token: String) = get("track", OrderData.serializer(), mapOf("t" to token))
    suspend fun trackPhone(phone: String) =
        post("track/phone", PhoneOrders.serializer(), buildJsonObject { put("phone", phone) })
    suspend fun trackFind(ref: String, phone: String) =
        post("track/find", TokenOnly.serializer(), buildJsonObject { put("ref", ref); put("phone", phone) })
    suspend fun stockAlert(productId: Int, branch: Int, phone: String, pushToken: String?) =
        post("stock-alert", MessageData.serializer(), buildJsonObject {
            put("product_id", productId); put("branch", branch); put("phone", phone)
            if (pushToken != null) put("push_token", pushToken)
        })

    suspend fun subs() = get("me/subs", SubsData.serializer())
    suspend fun subCreate(productId: Int, grams: Int, grind: String?, everyDays: Int, fulfilment: String, branch: Int, startInDays: Int, address: String) =
        post("me/subs/create", SubsData.serializer(), buildJsonObject {
            put("product_id", productId); put("grams", grams)
            if (grind != null) put("grind", grind)
            put("every_days", everyDays); put("fulfilment", fulfilment); put("branch", branch)
            put("start_in_days", startInDays); put("address", address)
        })
    suspend fun subUpdate(id: Int, action: String, everyDays: Int = 0) =
        post("me/subs/update", SubsData.serializer(), buildJsonObject {
            put("id", id); put("action", action); put("every_days", everyDays)
        })

    suspend fun pushRegister(token: String, branch: Int) =
        post("push/register", JsonObject.serializer(), buildJsonObject { put("push_token", token); put("branch", branch) })
    suspend fun pushForget(token: String) =
        post("push/forget", JsonObject.serializer(), buildJsonObject { put("push_token", token) })

    suspend fun login(identifier: String, password: String) =
        post("auth/login", AuthData.serializer(), buildJsonObject { put("identifier", identifier); put("password", password); put("device", device()) })

    suspend fun register(name: String, phone: String, email: String, password: String, confirm: String, terms: Boolean) =
        post("auth/register", AuthData.serializer(), buildJsonObject {
            put("name", name); put("phone", phone); put("email", email)
            put("password", password); put("password_confirm", confirm); put("terms", terms); put("device", device())
        })

    suspend fun claim(id: String, code: String) =
        post("auth/claim", AuthData.serializer(), buildJsonObject { put("claim_id", id); put("code", code); put("device", device()) })

    suspend fun forgotStart(identifier: String) =
        post("auth/forgot/start", ResetStarted.serializer(), buildJsonObject { put("identifier", identifier) })
    suspend fun forgotVerify(id: String, code: String) =
        post("auth/forgot/verify", MessageData.serializer(), buildJsonObject { put("reset_id", id); put("code", code) })
    suspend fun forgotReset(id: String, password: String, confirm: String) =
        post("auth/forgot/reset", AuthData.serializer(), buildJsonObject {
            put("reset_id", id); put("password", password); put("password_confirm", confirm); put("device", device())
        })

    suspend fun logout() = post("auth/logout", MessageData.serializer())
    suspend fun me() = get("me", MeData.serializer())
    suspend fun updateMe(name: String, address: String, email: String) =
        post("me", MeData.serializer(), buildJsonObject { put("name", name); put("address", address); put("email", email) })
    suspend fun changePassword(current: String, password: String, confirm: String) =
        post("me/password", MessageData.serializer(), buildJsonObject { put("current", current); put("password", password); put("password_confirm", confirm) })
    suspend fun savePlace(lat: Double, lng: Double) =
        post("me/place", MessageData.serializer(), buildJsonObject { put("lat", lat); put("lng", lng) })
    suspend fun clearPlace() = post("me/place", MessageData.serializer(), buildJsonObject { put("clear", true) })
    suspend fun myOrders() = get("me/orders", OrdersData.serializer())
    suspend fun myOrder(token: String) = get("me/order", OrderData.serializer(), mapOf("t" to token))
    suspend fun deleteAccount(password: String) =
        post("me/delete", MessageData.serializer(), buildJsonObject { put("password", password) })

    private fun itemsJson(items: List<CartItem>): JsonElement = buildJsonArray {
        items.forEach { i ->
            add(buildJsonObject {
                put("product_id", i.productId)
                put("qty", i.qty)
                put("grind", i.grind?.let { JsonPrimitive(it) } ?: JsonNull)
            })
        }
    }

    private fun device(): String =
        (android.os.Build.MANUFACTURER + " " + android.os.Build.MODEL).trim().take(60)
}
