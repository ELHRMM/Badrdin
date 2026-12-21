package com.badralden.app

import com.badralden.app.util.etaText
import com.badralden.app.util.money
import com.badralden.app.util.normalizePhone
import org.junit.Assert.assertEquals
import org.junit.Assert.assertNull
import org.junit.Test

class UtilTest {
    @Test fun moneyMatchesSite() {
        assertEquals("180 جنيه", money(18000))
        assertEquals("22.5 جنيه", money(2250))
        assertEquals("0.05 جنيه", money(5))
        assertEquals("0 جنيه", money(0))
    }

    @Test fun phonesNormalizeLikeServer() {
        assertEquals("01012345678", normalizePhone("01012345678"))
        assertEquals("01012345678", normalizePhone("٠١٠١٢٣٤٥٦٧٨"))
        assertEquals("01012345678", normalizePhone("+20 101 234 5678"))
        assertEquals("01512345678", normalizePhone("00201512345678"))
        assertNull(normalizePhone("0131234567"))
        assertNull(normalizePhone("123"))
    }

    @Test fun etaReadsNaturally() {
        assertEquals("وصل عندك أهو", etaText(0))
        assertEquals("أقل من دقيقة", etaText(30))
        assertEquals("12 دقيقة", etaText(700))
        assertEquals("1 ساعة و5 دقيقة", etaText(3900))
    }
}
