# موديلات الـJSON — الأسماء لازم تفضل زي ما هي علشان kotlinx.serialization
-keepattributes *Annotation*, InnerClasses, Signature, Exceptions
-keep,includedescriptorclasses class com.badralden.app.data.**$$serializer { *; }
-keepclassmembers class com.badralden.app.data.** {
    *** Companion;
}
-keepclasseswithmembers class com.badralden.app.data.** {
    kotlinx.serialization.KSerializer serializer(...);
}
-dontwarn org.slf4j.**
