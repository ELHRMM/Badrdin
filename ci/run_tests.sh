#!/usr/bin/env bash
set -x
mkdir -p ci-out/shots
adb wait-for-device
adb shell 'while [[ -z $(getprop sys.boot_completed) ]]; do sleep 1; done'
# شريط حالة نضيف للصور (ساعة ثابتة، شحن كامل، من غير إشعارات)
adb shell settings put global sysui_demo_allowed 1
adb shell am broadcast -a com.android.systemui.demo -e command enter
adb shell am broadcast -a com.android.systemui.demo -e command clock -e hhmm 0941
adb shell am broadcast -a com.android.systemui.demo -e command battery -e level 100 -e plugged false
adb shell am broadcast -a com.android.systemui.demo -e command network -e wifi show -e level 4
adb shell am broadcast -a com.android.systemui.demo -e command notifications -e visible false

adb install -r app/build/outputs/apk/staging/app-staging.apk
adb install -r app/build/outputs/apk/androidTest/staging/app-staging-androidTest.apk
adb logcat -c
adb shell am instrument -w -r -e class com.badralden.app.FlowTest com.badralden.app.staging.test/androidx.test.runner.AndroidJUnitRunner | tee ci-out/instrument.txt
adb pull /sdcard/Android/data/com.badralden.app.staging/files/shots/. ci-out/shots/ || true
adb logcat -d > ci-out/logcat-staging.txt

# فيديو عرض بإيقاع إنسان (الحركة على حقيقتها) — من بيانات نضيفة
adb shell pm clear com.badralden.app.staging || true
adb shell settings put global window_animation_scale 1
adb shell settings put global transition_animation_scale 1
adb shell settings put global animator_duration_scale 1
adb shell screenrecord --bit-rate 10000000 --time-limit 175 /sdcard/demo.mp4 &
REC=$!
sleep 1
adb shell am instrument -w -r -e class com.badralden.app.DemoVideo com.badralden.app.staging.test/androidx.test.runner.AndroidJUnitRunner | tee ci-out/demo-instrument.txt
sleep 2
adb shell pkill -INT screenrecord || true
wait $REC || true
sleep 2
adb pull /sdcard/demo.mp4 ci-out/demo.mp4 || true
adb exec-out screencap -p > ci-out/shots/91-demo-end.png || true

# نسخة الإصدار الحقيقية (مضغوطة بـR8) على الموقع الحقيقي: لازم تفتح من غير ما تقع
adb uninstall com.badralden.app.staging || true
adb install -r ci-out/badr-alden-preview.apk
adb logcat -c
adb shell am start -W -n com.badralden.app/.MainActivity
sleep 25
adb exec-out screencap -p > ci-out/shots/90-release-on-live-site.png
adb shell pidof com.badralden.app > ci-out/release-pid.txt || true
adb logcat -d > ci-out/logcat-release.txt
grep -c "FATAL EXCEPTION" ci-out/logcat-release.txt > ci-out/release-crashes.txt || true

grep -q "OK (1 test)" ci-out/instrument.txt
