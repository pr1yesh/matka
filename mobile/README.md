# Matka Platform Android App

This Capacitor app packages the existing Laravel site in an Android WebView. The Android app requires the Laravel site to be deployed at a public HTTPS URL; it is not a standalone backend.

## Requirements

- Node.js 24 or newer and npm
- Android Studio with Android SDK and platform tools
- JDK 21 for the generated Android Gradle project
- A deployed Matka Platform HTTPS URL

## Setup

```bash
cd mobile
npm ci
cp .env.example .env
```

Edit `.env` and set `MATKA_WEB_URL` to the real HTTPS origin, for example `https://matka.example.com`. Do not use localhost for an APK installed on a physical phone.

## Build a debug APK

```bash
cd mobile
set -a
source .env
set +a
npm run apk:debug
```

The APK is written to `android/app/build/outputs/apk/debug/app-debug.apk`. Install it on a connected Android device with Android Studio or `adb install`.

To open the generated project in Android Studio:

```bash
npm run android
```

If the native Android project is missing, generate it with `npm run android:add`.

## Build on GitHub Actions

The repository includes a manual `android-apk` workflow. Push this branch, open **Actions → android-apk → Run workflow**, and enter the deployed HTTPS URL. Download the `matka-platform-android-debug` artifact from the completed run.

## Release builds

Debug APKs are for development. A distributable release APK must be signed with a release keystore and the signing secrets must be kept outside Git. Store credentials in a secure CI secret store or local environment, never in this project.

## Distribution note

Real-money gambling apps are restricted by Google Play and by local laws. Confirm that the product and operator meet the laws and store policies in every target market before distributing the APK. This wrapper does not change those requirements.
