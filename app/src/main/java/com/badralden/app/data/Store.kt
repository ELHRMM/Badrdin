package com.badralden.app.data

import android.content.Context
import androidx.datastore.preferences.core.Preferences
import androidx.datastore.preferences.core.booleanPreferencesKey
import androidx.datastore.preferences.core.edit
import androidx.datastore.preferences.core.intPreferencesKey
import androidx.datastore.preferences.core.stringPreferencesKey
import androidx.datastore.preferences.preferencesDataStore
import kotlinx.coroutines.flow.first
import kotlinx.serialization.builtins.ListSerializer

private val Context.prefs by preferencesDataStore(name = "badr")

/** تخزين محلي جوه مساحة التطبيق الخاصة (ومستثنى من النسخ الاحتياطي). */
class Store(private val context: Context) {

    private object K {
        val token = stringPreferencesKey("token")
        val branch = intPreferencesKey("branch")
        val cart = stringPreferencesKey("cart")
        val name = stringPreferencesKey("name")
        val phone = stringPreferencesKey("phone")
        val email = stringPreferencesKey("email")
        val address = stringPreferencesKey("address")
        val coupon = stringPreferencesKey("coupon")
        val pushToken = stringPreferencesKey("push_token")
        val pushOff = booleanPreferencesKey("push_off")
    }

    private suspend fun read(): Preferences = context.prefs.data.first()

    suspend fun token(): String? = read()[K.token]
    suspend fun setToken(value: String?) {
        context.prefs.edit {
            if (value == null) {
                it.remove(K.token)
            } else {
                it[K.token] = value
            }
        }
    }

    suspend fun branch(): Int = read()[K.branch] ?: 1
    suspend fun setBranch(value: Int) = context.prefs.edit { it[K.branch] = value }

    suspend fun cart(): List<CartItem> = read()[K.cart]?.let {
        runCatching { AppJson.decodeFromString(ListSerializer(CartItem.serializer()), it) }.getOrNull()
    } ?: emptyList()

    suspend fun setCart(items: List<CartItem>) = context.prefs.edit {
        it[K.cart] = AppJson.encodeToString(ListSerializer(CartItem.serializer()), items)
    }

    suspend fun coupon(): String = read()[K.coupon].orEmpty()
    suspend fun setCoupon(value: String) = context.prefs.edit { it[K.coupon] = value }

    /** آخر بيانات اتكتبت في الطلب — بتتملى لوحدها المرة الجاية. */
    data class Contact(val name: String, val phone: String, val email: String, val address: String)

    suspend fun contact(): Contact = read().let {
        Contact(it[K.name].orEmpty(), it[K.phone].orEmpty(), it[K.email].orEmpty(), it[K.address].orEmpty())
    }

    suspend fun setContact(c: Contact) = context.prefs.edit {
        it[K.name] = c.name; it[K.phone] = c.phone; it[K.email] = c.email; it[K.address] = c.address
    }

    /** عنوان الإشعارات بتاع الموبايل ده، واختيار العميل لو قفلها من التطبيق. */
    suspend fun pushToken(): String? = read()[K.pushToken]
    suspend fun setPushToken(value: String) = context.prefs.edit { it[K.pushToken] = value }
    suspend fun pushOff(): Boolean = read()[K.pushOff] ?: false
    suspend fun setPushOff(value: Boolean) = context.prefs.edit { it[K.pushOff] = value }

    /** خروج أو مسح حساب: مسح كل حاجة تخص الشخص. */
    suspend fun wipePersonal() = context.prefs.edit {
        it.remove(K.token); it.remove(K.name); it.remove(K.phone); it.remove(K.email); it.remove(K.address)
    }
}
