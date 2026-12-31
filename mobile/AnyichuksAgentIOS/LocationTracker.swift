import Foundation
import CoreLocation
import UIKit

struct OfflineLocationPing: Codable, Identifiable {
    let id: String
    let client_ping_id: String
    let latitude: Double
    let longitude: Double
    let accuracy: Int?
    let battery_pct: Int?
    let is_charging: Bool
    let is_sos: Bool
    let source: String
    let recorded_at: String
}

struct AgentProfile: Codable {
    let id: Int
    let agent_code: String?
    let name: String
    let phone: String
    let assigned_lga: String?
    let assigned_ward: String?
    let assigned_polling_unit: String?
    let allowed_races: String?
}

final class LocationTracker: NSObject, ObservableObject, CLLocationManagerDelegate {
    static let baseURL = "https://anyigaemeya.org"
    private let manager = CLLocationManager()
    private let queueKey = "anyichuks_ios_offline_pings_v1"
    private let tokenKey = "anyichuks_ios_bearer_token"
    private let shiftKey = "anyichuks_ios_shift_active"
    private let agentKey = "anyichuks_ios_agent_profile"

    @Published var isAuthenticated: Bool = false
    @Published var isShiftActive: Bool = false
    @Published var agentName: String = ""
    @Published var agentLocationLabel: String = ""
    @Published var lastLat: Double?
    @Published var lastLng: Double?
    @Published var queuedCount: Int = 0
    @Published var statusMessage: String = "Ready"
    @Published var sosActive: Bool = false

    private var lastPingTime: Date = .distantPast
    private var isSyncing: Bool = false

    override init() {
        super.init()
        UIDevice.current.isBatteryMonitoringEnabled = true
        manager.delegate = self
        manager.desiredAccuracy = kCLLocationAccuracyBest
        manager.distanceFilter = 25 // meters (adaptive battery saving)
        manager.pausesLocationUpdatesAutomatically = false

        restoreSession()
        queuedCount = loadQueue().count
    }

    private func restoreSession() {
        if let token = KeychainStore.read(key: tokenKey), !token.isEmpty {
            isAuthenticated = true
            isShiftActive = UserDefaults.standard.bool(forKey: shiftKey)
            if let data = UserDefaults.standard.data(forKey: agentKey),
               let profile = try? JSONDecoder().decode(AgentProfile.self, from: data) {
                agentName = profile.name
                agentLocationLabel = [profile.assigned_lga, profile.assigned_ward, profile.assigned_polling_unit]
                    .compactMap { $0 }.filter { !$0.isEmpty }.joined(separator: " • ")
            }
            if isShiftActive {
                startCoreLocationUpdates()
            }
        }
    }

    func login(phone: String, pin: String, completion: @escaping (Result<Void, Error>) -> Void) {
        guard let url = URL(string: "\(Self.baseURL)/api/agent/mobile-login") else { return }
        var req = URLRequest(url: url)
        req.httpMethod = "POST"
        req.setValue("application/json", forHTTPHeaderField: "Content-Type")
        req.setValue("application/json", forHTTPHeaderField: "Accept")
        let body: [String: Any] = [
            "phone": phone.trimmingCharacters(in: .whitespacesAndNewlines),
            "pin": pin.trimmingCharacters(in: .whitespacesAndNewlines)
        ]
        req.httpBody = try? JSONSerialization.data(withJSONObject: body)

        URLSession.shared.dataTask(with: req) { [weak self] data, response, error in
            DispatchQueue.main.async {
                if let error = error {
                    completion(.failure(error))
                    return
                }
                guard let http = response as? HTTPURLResponse, let data = data else {
                    completion(.failure(NSError(domain: "Anyichuks", code: -1, userInfo: [NSLocalizedDescriptionKey: "Network error"])))
                    return
                }
                let json = try? JSONSerialization.jsonObject(with: data) as? [String: Any]
                guard http.statusCode == 200,
                      let token = json?["token"] as? String else {
                    let msg = (json?["error"] as? String)
                        ?? (json?["message"] as? String)
                        ?? "Invalid Phone or 6-Digit PIN"
                    completion(.failure(NSError(domain: "Anyichuks", code: http.statusCode, userInfo: [NSLocalizedDescriptionKey: msg])))
                    return
                }

                KeychainStore.save(key: self?.tokenKey ?? "", value: token)
                if let agentDict = json?["agent"],
                   let agentBytes = try? JSONSerialization.data(withJSONObject: agentDict),
                   let profile = try? JSONDecoder().decode(AgentProfile.self, from: agentBytes) {
                    UserDefaults.standard.set(agentBytes, forKey: self?.agentKey ?? "")
                    self?.agentName = profile.name
                    self?.agentLocationLabel = [profile.assigned_lga, profile.assigned_ward, profile.assigned_polling_unit]
                        .compactMap { $0 }.filter { !$0.isEmpty }.joined(separator: " • ")
                }
                self?.isAuthenticated = true
                self?.statusMessage = "Authenticated"
                completion(.success(()))
            }
        }.resume()
    }

    func logout() {
        stopShift()
        KeychainStore.delete(key: tokenKey)
        UserDefaults.standard.removeObject(forKey: agentKey)
        UserDefaults.standard.set(false, forKey: shiftKey)
        isAuthenticated = false
        agentName = ""
        agentLocationLabel = ""
        statusMessage = "Signed out"
    }

    func requestAlwaysPermission() {
        manager.requestAlwaysAuthorization()
    }

    func startShift(consentAccepted: Bool = true) {
        guard consentAccepted else { return }
        requestAlwaysPermission()
        isShiftActive = true
        UserDefaults.standard.set(true, forKey: shiftKey)
        startCoreLocationUpdates()
        postShiftState(action: "clock_in", consentAccepted: true)
    }

    func stopShift() {
        isShiftActive = false
        UserDefaults.standard.set(false, forKey: shiftKey)
        manager.stopUpdatingLocation()
        manager.allowsBackgroundLocationUpdates = false
        postShiftState(action: "clock_out", consentAccepted: true)
    }

    private func startCoreLocationUpdates() {
        manager.allowsBackgroundLocationUpdates = true
        manager.showsBackgroundLocationIndicator = true
        manager.startUpdatingLocation()
        statusMessage = "Active Shift — Background GPS Running"
    }

    private func postShiftState(action: String, consentAccepted: Bool) {
        guard let token = KeychainStore.read(key: tokenKey),
              let url = URL(string: "\(Self.baseURL)/api/agent/shift") else { return }
        var req = URLRequest(url: url)
        req.httpMethod = "POST"
        req.setValue("Bearer \(token)", forHTTPHeaderField: "Authorization")
        req.setValue("application/json", forHTTPHeaderField: "Content-Type")
        req.setValue("application/json", forHTTPHeaderField: "Accept")
        var payload: [String: Any] = [
            "action": action,
            "consent_accepted": consentAccepted,
            "is_charging": isDeviceCharging(),
            "source": "IOS_APP"
        ]
        if let battery = currentBatteryPct() {
            payload["battery_pct"] = battery
        }
        if let lat = lastLat, let lng = lastLng {
            payload["latitude"] = lat
            payload["longitude"] = lng
        }
        req.httpBody = try? JSONSerialization.data(withJSONObject: payload)
        URLSession.shared.dataTask(with: req).resume()
    }

    func triggerPanicSOS(note: String = "Emergency SOS triggered from iOS Agent App") {
        guard let token = KeychainStore.read(key: tokenKey),
              let url = URL(string: "\(Self.baseURL)/api/agent/panic-sos") else { return }
        var req = URLRequest(url: url)
        req.httpMethod = "POST"
        req.setValue("Bearer \(token)", forHTTPHeaderField: "Authorization")
        req.setValue("application/json", forHTTPHeaderField: "Content-Type")
        req.setValue("application/json", forHTTPHeaderField: "Accept")
        var payload: [String: Any] = [
            "note": note,
            "source": "IOS_APP"
        ]
        if let battery = currentBatteryPct() {
            payload["battery_pct"] = battery
        }
        if let lat = lastLat, let lng = lastLng {
            payload["latitude"] = lat
            payload["longitude"] = lng
        }
        req.httpBody = try? JSONSerialization.data(withJSONObject: payload)

        URLSession.shared.dataTask(with: req) { [weak self] _, response, _ in
            DispatchQueue.main.async {
                if let http = response as? HTTPURLResponse, (200...299).contains(http.statusCode) {
                    self?.sosActive = true
                    self?.statusMessage = "🚨 SOS SENT TO WAR ROOM"
                } else {
                    self?.statusMessage = "No internet — Tap Offline SMS SOS!"
                }
            }
        }.resume()
    }

    func smsFallbackURL() -> URL? {
        let coords = (lastLat != nil && lastLng != nil)
            ? String(format: "https://maps.google.com/?q=%.6f,%.6f", lastLat!, lastLng!)
            : "GPS locating"
        let msg = "SOS ANYICHUKS AGENT \(agentName) (\(agentLocationLabel)) Battery:\(currentBatteryPct() ?? -1)% Location: \(coords)"
        let encoded = msg.addingPercentEncoding(withAllowedCharacters: .urlQueryAllowed) ?? ""
        return URL(string: "sms:&body=\(encoded)")
    }

    // MARK: - CLLocationManagerDelegate
    func locationManagerDidChangeAuthorization(_ manager: CLLocationManager) {
        let status = manager.authorizationStatus
        if isShiftActive && (status == .authorizedAlways || status == .authorizedWhenInUse) {
            startCoreLocationUpdates()
        }
    }

    func locationManager(_ manager: CLLocationManager, didUpdateLocations locations: [CLLocation]) {
        guard isShiftActive, let loc = locations.last else { return }
        lastLat = loc.coordinate.latitude
        lastLng = loc.coordinate.longitude

        let now = Date()
        let isMoving = loc.speed > 0.8
        let minInterval: TimeInterval = isMoving ? 90 : 300 // 1.5m moving, 5m stationary
        guard now.timeIntervalSince(lastPingTime) >= minInterval else { return }
        lastPingTime = now

        let pingId = "ios_" + UUID().uuidString.replacingOccurrences(of: "-", with: "").prefix(20)
        let ping = OfflineLocationPing(
            id: pingId,
            client_ping_id: pingId,
            latitude: loc.coordinate.latitude,
            longitude: loc.coordinate.longitude,
            accuracy: loc.horizontalAccuracy >= 0 ? Int(round(loc.horizontalAccuracy)) : nil,
            battery_pct: currentBatteryPct(),
            is_charging: isDeviceCharging(),
            is_sos: false,
            source: "IOS_APP",
            recorded_at: ISO8601DateFormatter().string(from: now)
        )
        enqueueAndSync(ping)
    }

    private func enqueueAndSync(_ ping: OfflineLocationPing) {
        var queue = loadQueue()
        queue.append(ping)
        if queue.count > 500 {
            queue = Array(queue.suffix(500))
        }
        saveQueue(queue)
        queuedCount = queue.count
        flushQueue()
    }

    func flushQueue() {
        guard !isSyncing,
              let token = KeychainStore.read(key: tokenKey),
              let url = URL(string: "\(Self.baseURL)/api/agent/location-pings") else { return }

        let all = loadQueue()
        guard !all.isEmpty else { return }
        let batch = Array(all.prefix(50))
        isSyncing = true

        var req = URLRequest(url: url)
        req.httpMethod = "POST"
        req.setValue("Bearer \(token)", forHTTPHeaderField: "Authorization")
        req.setValue("application/json", forHTTPHeaderField: "Content-Type")
        req.setValue("application/json", forHTTPHeaderField: "Accept")

        let pingsList: [[String: Any]] = batch.map { p in
            var dict: [String: Any] = [
                "client_ping_id": p.client_ping_id,
                "latitude": p.latitude,
                "longitude": p.longitude,
                "is_charging": p.is_charging,
                "is_sos": p.is_sos,
                "source": p.source,
                "recorded_at": p.recorded_at
            ]
            if let acc = p.accuracy { dict["accuracy"] = acc }
            if let bat = p.battery_pct { dict["battery_pct"] = bat }
            return dict
        }
        req.httpBody = try? JSONSerialization.data(withJSONObject: ["pings": pingsList])

        URLSession.shared.dataTask(with: req) { [weak self] _, response, _ in
            DispatchQueue.main.async {
                guard let self = self else { return }
                self.isSyncing = false
                if let http = response as? HTTPURLResponse {
                    if (200...299).contains(http.statusCode) {
                        let sentIds = Set(batch.map { $0.client_ping_id })
                        let remaining = self.loadQueue().filter { !sentIds.contains($0.client_ping_id) }
                        self.saveQueue(remaining)
                        self.queuedCount = remaining.count
                        self.statusMessage = remaining.isEmpty
                            ? "Synced live at \(DateFormatter.localizedString(from: Date(), dateStyle: .none, timeStyle: .short))"
                            : "Syncing (\(remaining.count) queued)..."
                    } else if http.statusCode == 401 {
                        // Suspended or token revoked by Admin -> stop immediately
                        self.logout()
                    } else {
                        self.statusMessage = "Offline — \(self.queuedCount) GPS pings saved locally"
                    }
                } else {
                    self.statusMessage = "Offline — \(self.queuedCount) GPS pings saved locally"
                }
            }
        }.resume()
    }

    private func loadQueue() -> [OfflineLocationPing] {
        guard let data = UserDefaults.standard.data(forKey: queueKey),
              let items = try? JSONDecoder().decode([OfflineLocationPing].self, from: data) else {
            return []
        }
        return items
    }

    private func saveQueue(_ items: [OfflineLocationPing]) {
        if let data = try? JSONEncoder().encode(items) {
            UserDefaults.standard.set(data, forKey: queueKey)
        }
    }

    private func currentBatteryPct() -> Int? {
        let lvl = UIDevice.current.batteryLevel
        return lvl < 0 ? nil : Int(round(lvl * 100))
    }

    private func isDeviceCharging() -> Bool {
        let state = UIDevice.current.batteryState
        return state == .charging || state == .full
    }
}

enum KeychainStore {
    static func save(key: String, value: String) {
        let data = Data(value.utf8)
        let query: [String: Any] = [
            kSecClass as String: kSecClassGenericPassword,
            kSecAttrAccount as String: key
        ]
        SecItemDelete(query as CFDictionary)
        var attrs = query
        attrs[kSecValueData as String] = data
        attrs[kSecAttrAccessible as String] = kSecAttrAccessibleAfterFirstUnlock
        SecItemAdd(attrs as CFDictionary, nil)
    }

    static func read(key: String) -> String? {
        let query: [String: Any] = [
            kSecClass as String: kSecClassGenericPassword,
            kSecAttrAccount as String: key,
            kSecReturnData as String: true,
            kSecMatchLimit as String: kSecMatchLimitOne
        ]
        var result: AnyObject?
        guard SecItemCopyMatching(query as CFDictionary, &result) == errSecSuccess,
              let data = result as? Data else { return nil }
        return String(data: data, encoding: .utf8)
    }

    static func delete(key: String) {
        let query: [String: Any] = [
            kSecClass as String: kSecClassGenericPassword,
            kSecAttrAccount as String: key
        ]
        SecItemDelete(query as CFDictionary)
    }
}
