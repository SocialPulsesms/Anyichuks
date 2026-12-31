import SwiftUI
import WebKit

struct AgentWebView: UIViewRepresentable {
    let url: URL
    func makeUIView(context: Context) -> WKWebView {
        let config = WKWebViewConfiguration()
        config.allowsInlineMediaPlayback = true
        let webView = WKWebView(frame: .zero, configuration: config)
        webView.load(URLRequest(url: url))
        return webView
    }
    func updateUIView(_ uiView: WKWebView, context: Context) {}
}

struct ContentView: View {
    @StateObject private var tracker = LocationTracker()
    @State private var phone = ""
    @State private var pin = ""
    @State private var loginError: String?
    @State private var isLoggingIn = false
    @State private var showConsentDialog = false
    @State private var showPortal = false

    var body: some View {
        NavigationStack {
            ZStack {
                Color(red: 0.02, green: 0.07, blue: 0.04).ignoresSafeArea()

                if !tracker.isAuthenticated {
                    loginView
                } else if showPortal {
                    VStack(spacing: 0) {
                        HStack {
                            Button("← Tracker Controls") { showPortal = false }
                                .font(.caption.bold())
                                .foregroundColor(.yellow)
                            Spacer()
                            Text(tracker.isShiftActive ? "● LIVE SHIFT" : "○ OFF SHIFT")
                                .font(.caption.bold())
                                .foregroundColor(tracker.isShiftActive ? .green : .gray)
                        }
                        .padding(10)
                        .background(Color.black.opacity(0.85))
                        AgentWebView(url: URL(string: "\(LocationTracker.baseURL)/agent-portal")!)
                    }
                } else {
                    dashboardView
                }
            }
        }
        .alert("Election Shift Safety Consent", isPresented: $showConsentDialog) {
            Button("I Consent — Start Shift") {
                tracker.startShift(consentAccepted: true)
            }
            Button("Cancel", role: .cancel) {}
        } message: {
            Text("While clocked into your active election shift, Anyichuks Agent will collect background GPS coordinates and battery status so the PDP Ebonyi War Room can monitor your safety and polling unit deployment, even when the screen is locked. You can Clock Out at any time.")
        }
    }

    private var loginView: some View {
        VStack(spacing: 16) {
            Text("ANYI GA EMEYA 2027")
                .font(.caption.bold())
                .foregroundColor(.yellow)
            Text("Accredited Agent App")
                .font(.title2.bold())
                .foregroundColor(.white)
            Text("Sign in with your War Room phone number & 6-digit PIN")
                .font(.footnote)
                .foregroundColor(.gray)
                .multilineTextAlignment(.center)

            TextField("Phone Number (e.g. 0803...)", text: $phone)
                .keyboardType(.phonePad)
                .padding()
                .background(Color.white.opacity(0.1))
                .foregroundColor(.white)
                .cornerRadius(12)

            SecureField("6-Digit Agent PIN", text: $pin)
                .keyboardType(.numberPad)
                .padding()
                .background(Color.white.opacity(0.1))
                .foregroundColor(.white)
                .cornerRadius(12)

            if let loginError {
                Text(loginError)
                    .font(.caption)
                    .foregroundColor(.red)
            }

            Button {
                isLoggingIn = true
                loginError = nil
                tracker.login(phone: phone, pin: pin) { result in
                    isLoggingIn = false
                    if case .failure(let err) = result {
                        loginError = err.localizedDescription
                    }
                }
            } label: {
                Text(isLoggingIn ? "Signing In..." : "Sign In to Field Shift")
                    .font(.headline)
                    .frame(maxWidth: .infinity)
                    .padding()
                    .background(Color.green)
                    .foregroundColor(.black)
                    .cornerRadius(12)
            }
            .disabled(isLoggingIn || phone.isEmpty || pin.count < 6)
        }
        .padding(24)
    }

    private var dashboardView: some View {
        ScrollView {
            VStack(alignment: .leading, spacing: 16) {
                HStack {
                    VStack(alignment: .leading, spacing: 4) {
                        Text(tracker.agentName)
                            .font(.title3.bold())
                            .foregroundColor(.white)
                        Text(tracker.agentLocationLabel)
                            .font(.caption)
                            .foregroundColor(.green)
                    }
                    Spacer()
                    Button("Sign Out") { tracker.logout() }
                        .font(.caption.bold())
                        .foregroundColor(.red)
                }

                VStack(alignment: .leading, spacing: 8) {
                    Text(tracker.isShiftActive ? "🟢 SHIFT ACTIVE — BACKGROUND GPS ON" : "⚪ OFF SHIFT — TRACKING PAUSED")
                        .font(.caption.bold())
                        .foregroundColor(tracker.isShiftActive ? .green : .gray)
                    Text(tracker.statusMessage)
                        .font(.footnote)
                        .foregroundColor(.white.opacity(0.85))
                    if let lat = tracker.lastLat, let lng = tracker.lastLng {
                        Text(String(format: "Last GPS: %.5f, %.5f • Offline Queue: %d", lat, lng, tracker.queuedCount))
                            .font(.caption2.monospaced())
                            .foregroundColor(.yellow)
                    }
                }
                .padding()
                .frame(maxWidth: .infinity, alignment: .leading)
                .background(Color.white.opacity(0.06))
                .cornerRadius(14)

                Button {
                    if tracker.isShiftActive {
                        tracker.stopShift()
                    } else {
                        showConsentDialog = true
                    }
                } label: {
                    Text(tracker.isShiftActive ? "⏹ Clock Out & Stop GPS" : "▶ Clock In — Start Shift Tracking")
                        .font(.headline)
                        .frame(maxWidth: .infinity)
                        .padding()
                        .background(tracker.isShiftActive ? Color.orange : Color.green)
                        .foregroundColor(.black)
                        .cornerRadius(12)
                }

                HStack(spacing: 12) {
                    Button {
                        tracker.triggerPanicSOS()
                    } label: {
                        Text("🚨 PANIC SOS")
                            .font(.headline)
                            .frame(maxWidth: .infinity)
                            .padding()
                            .background(Color.red)
                            .foregroundColor(.white)
                            .cornerRadius(12)
                    }

                    if let smsUrl = tracker.smsFallbackURL() {
                        Link(destination: smsUrl) {
                            Text("📲 Offline SMS")
                                .font(.headline)
                                .frame(maxWidth: .infinity)
                                .padding()
                                .background(Color.yellow)
                                .foregroundColor(.black)
                                .cornerRadius(12)
                        }
                    }
                }

                Button {
                    showPortal = true
                } label: {
                    Text("📄 Open Form EC8A & Report Upload Portal")
                        .font(.headline)
                        .frame(maxWidth: .infinity)
                        .padding()
                        .background(Color.white.opacity(0.14))
                        .foregroundColor(.white)
                        .cornerRadius(12)
                }

                Text("Tip for Offline/Dead-Battery Recovery: Enable iPhone Settings → [Your Name] → Find My → Find My iPhone → Turn ON 'Find My network' & 'Send Last Location'.")
                    .font(.caption)
                    .foregroundColor(.gray)
                    .padding(.top, 8)
            }
            .padding(20)
        }
    }
}
