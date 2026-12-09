# AmparaFoodPortal — Hybrid Android & iOS Mobile App (Capacitor)

This Capacitor mobile shell packages **AmparaFoodPortal** (`https://food.jsoftcloud.com`) into native **Android (Google Play Store)** and **iOS (Apple App Store)** apps sharing the exact same Laravel backend, database, and UI.

- **App Name:** `AmparaFoodPortal`
- **Package / Bundle ID:** `com.jsoftcloud.amparafoodportal`
- **Live Server URL:** `https://food.jsoftcloud.com`

---

## 1. Install Dependencies & Generate Native Projects

```bash
cd mobile
npm install
npx cap add android
npx cap add ios
npx cap sync
```

---

## 2. Build Android APK (Direct Testing) & AAB (Google Play Store)

1. Open the Android project in **Android Studio**:
   ```bash
   npx cap open android
   ```
2. **Test on a Phone or Emulator:** Click **Run ▶** in Android Studio.
3. **Build Signed Release for Google Play Store:**
   - In Android Studio: **Build → Generate Signed App Bundle / APK → Android App Bundle (`.aab`)**.
   - Create a keystore (keep your `.jks` file and passwords safely backed up!).
   - Upload the generated `.aab` to **Google Play Console** → **Production / Internal Testing**.
   - Or via command line (once keystore is configured):
     ```bash
     cd mobile/android
     ./gradlew bundleRelease
     ```

---

## 3. Build iOS App (Apple App Store)

*(Requires macOS with Xcode, or a cloud macOS CI service like Codemagic / Expo EAS / GitHub Actions macOS runner.)*

```bash
cd mobile
npx cap open ios
```
In Xcode: select your Apple Developer Team under **Signing & Capabilities** → **Product → Archive → Distribute App → App Store Connect**.

---

## 4. App Updates
Because the app loads `https://food.jsoftcloud.com` directly, **every feature, menu, shop, or bugfix you push to Hostinger updates automatically for all Android and iOS users** — no Play Store / App Store resubmission needed unless you change native permissions or app icons!
