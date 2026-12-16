package com.badralden.app

import android.app.Application
import coil.ImageLoader
import coil.ImageLoaderFactory
import coil.disk.DiskCache
import coil.memory.MemoryCache
import com.badralden.app.data.AppState
import com.badralden.app.push.Push

class BadrApp : Application(), ImageLoaderFactory {

    lateinit var state: AppState
        private set

    override fun onCreate() {
        super.onCreate()
        Push.init(this)
        state = AppState(this)
    }

    /** الصور بتتخزن على الجهاز علشان التطبيق يفتح بسرعة ويوفّر باقة النت. */
    override fun newImageLoader(): ImageLoader = ImageLoader.Builder(this)
        .memoryCache { MemoryCache.Builder(this).maxSizePercent(0.2).build() }
        .diskCache { DiskCache.Builder().directory(cacheDir.resolve("images")).maxSizeBytes(80L * 1024 * 1024).build() }
        .crossfade(true)
        .respectCacheHeaders(true)
        .build()
}
