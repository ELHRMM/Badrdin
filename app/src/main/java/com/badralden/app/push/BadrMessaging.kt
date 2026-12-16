package com.badralden.app.push

import com.badralden.app.BadrApp
import com.google.firebase.messaging.FirebaseMessagingService
import com.google.firebase.messaging.RemoteMessage

/** بيستقبل الإشعارات وتغيّر عنوان الموبايل. */
class BadrMessaging : FirebaseMessagingService() {

    override fun onNewToken(token: String) {
        (application as? BadrApp)?.state?.onNewPushToken(token)
    }

    override fun onMessageReceived(message: RemoteMessage) {
        val state = (application as? BadrApp)?.state
        if (state != null && !state.pushOn.value) return
        val d = message.data
        val title = d["title"] ?: message.notification?.title ?: return
        val body = d["body"] ?: message.notification?.body.orEmpty()
        val open = Push.safeOpen(d["open"]) ?: "home"
        Push.show(this, title, body, open, d["channel"] ?: Push.OFFERS)
    }
}
