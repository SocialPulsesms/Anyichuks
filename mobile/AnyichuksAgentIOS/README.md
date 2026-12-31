# Anyichuks Field Agent — Native iOS App (SwiftUI + CoreLocation)

Apple iOS does **not** run `.apk` files (APK is Android-only). iPhones install native apps as signed `.ipa` packages distributed via **Apple TestFlight** or **Apple Business Manager / MDM** using an Apple Developer account (`$99/year`).

## Immediate Option (Zero Waiting — Works on Every iPhone Today)
1. Open Safari on the agent's iPhone and visit `https://anyigaemeya.org/agent-portal`.
2. Tap **Share → Add to Home Screen** (`Anyichuks Agent`).
3. Turn on **Settings → [Apple ID] → Find My → Find My iPhone → Find My network + Send Last Location** so the phone remains trackable even if switched off or battery dies.

## Building & Distributing the Native Background GPS `.ipa` (Xcode + TestFlight)
This folder contains the complete, production-ready SwiftUI + CoreLocation background GPS source code connected to your live API (`https://anyigaemeya.org/api/agent/*`):
- `AnyichuksAgentApp.swift` — App entry point
- `LocationTracker.swift` — Always-on CoreLocation shift tracker (`allowsBackgroundLocationUpdates = true`), Keychain Bearer token storage, offline UserDefaults GPS breadcrumb queue, automatic batch sync to `/api/agent/location-pings`, and 1-tap Panic SOS + Offline SMS fallback
- `ContentView.swift` — Native Phone + 6-Digit PIN login, explicit consent dialog, Shift Clock-In/Out controls, Panic SOS, and embedded `WKWebView` for `/agent-portal` (Form EC8A uploads & reports)
- `Info.plist` — Required `UIBackgroundModes` (`location`, `fetch`), location disclosure strings, and camera/photo permissions

### Steps in Xcode (5 Minutes)
1. Open **Xcode** on your Mac → **File → New → Project → iOS App** (`Product Name: AnyichuksAgent`, `Bundle ID: org.anyigaemeya.agent`, Interface: **SwiftUI**, Language: **Swift**).
2. Replace the generated Swift files and `Info.plist` with the files in `mobile/AnyichuksAgentIOS/`.
3. Under **Signing & Capabilities**:
   - Select your **Apple Developer Team**.
   - Click **+ Capability → Background Modes** and tick **Location updates** and **Background fetch**.
4. Select **Any iOS Device (arm64)** → **Product → Archive** → **Distribute App → TestFlight & App Store** (or **Ad Hoc / Enterprise** `.ipa`).
5. Invite all iPhone field agents via a single **TestFlight Public Link** — they tap once to install and get full lock-screen background GPS!
