package org.anyigaemeya.agent;

import android.Manifest;
import android.app.Notification;
import android.app.NotificationChannel;
import android.app.NotificationManager;
import android.app.PendingIntent;
import android.app.Service;
import android.content.Context;
import android.content.Intent;
import android.content.IntentFilter;
import android.content.SharedPreferences;
import android.content.pm.PackageManager;
import android.content.pm.ServiceInfo;
import android.location.Location;
import android.location.LocationListener;
import android.location.LocationManager;
import android.os.BatteryManager;
import android.os.Build;
import android.os.Bundle;
import android.os.Handler;
import android.os.IBinder;
import android.os.Looper;
import android.os.VibrationEffect;
import android.os.Vibrator;
import android.os.VibratorManager;

import org.json.JSONObject;

import java.io.BufferedReader;
import java.io.InputStream;
import java.io.InputStreamReader;
import java.io.OutputStream;
import java.net.HttpURLConnection;
import java.net.URL;
import java.nio.charset.StandardCharsets;
import java.text.SimpleDateFormat;
import java.util.Date;
import java.util.Locale;
import java.util.TimeZone;
import java.util.UUID;
import java.util.concurrent.ExecutorService;
import java.util.concurrent.Executors;

/**
 * Persistent Android Foreground Service for Election Day Screen-Off Background GPS Tracking.
 * Adaptive battery-aware intervals + SQLite offline queue + automatic War Room batch sync.
 */
public class LocationTrackingService extends Service implements LocationListener {
    public static final String BASE_URL = "https://anyigaemeya.org";
    public static final String PREFS = "anyichuks_agent_prefs";
    public static final String ACTION_RESTORE_NOTIF = "org.anyigaemeya.agent.RESTORE_NOTIF";
    private static final String CHANNEL_ID = "anyichuks_shift_tracking_v2";
    private static final String SOS_CHANNEL_ID = "anyichuks_sos_dispatch_v1";
    private static final int NOTIF_ID = 2027;
    private static final int SOS_NOTIF_ID = 2030;
    private String lastNotifText = "Active Election Shift • Safety GPS & SOS Alerts ON";

    private LocationManager locationManager;
    private OfflinePingDb db;
    private final ExecutorService netExec = Executors.newSingleThreadExecutor();
    private final ExecutorService sosExec = Executors.newSingleThreadExecutor();
    private final Handler handler = new Handler(Looper.getMainLooper());
    private long lastSavedMs = 0;
    private Location lastSavedLoc = null;
    private volatile long lastNotifiedSosId = -1L;

    private final Runnable syncTicker = new Runnable() {
        @Override
        public void run() {
            syncPendingPingsAsync();
            handler.postDelayed(this, 60_000L); // Heartbeat & retry queued offline pings every 60s
        }
    };

    private final Runnable sosWatchTicker = new Runnable() {
        @Override
        public void run() {
            pollSosRepliesAsync();
            handler.postDelayed(this, 12_000L); // Battery-friendly 12s urgent SOS reply check
        }
    };

    @Override
    public void onCreate() {
        super.onCreate();
        db = new OfflinePingDb(this);
        locationManager = (LocationManager) getSystemService(Context.LOCATION_SERVICE);
        createChannel();
    }

    @Override
    public int onStartCommand(Intent intent, int flags, int startId) {
        SharedPreferences sp = getSharedPreferences(PREFS, MODE_PRIVATE);
        if (intent != null && ACTION_RESTORE_NOTIF.equals(intent.getAction())) {
            // User swiped the persistent notification on Android 14+ -> immediately restore foreground notification while shift is active!
            if (sp.getBoolean("is_on_shift", false)) {
                Notification restored = buildNotification(lastNotifText);
                if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.Q) {
                    startForeground(NOTIF_ID, restored, ServiceInfo.FOREGROUND_SERVICE_TYPE_LOCATION);
                } else {
                    startForeground(NOTIF_ID, restored);
                }
                return START_STICKY;
            } else {
                stopSelf();
                return START_NOT_STICKY;
            }
        }
        int[] bat = readBattery(this);
        lastNotifText = "Active Election Shift • GPS & SOS Alerts ON • Bat " + bat[0] + "% • Queued: " + db.countQueued();
        Notification notif = buildNotification(lastNotifText);
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.Q) {
            startForeground(NOTIF_ID, notif, ServiceInfo.FOREGROUND_SERVICE_TYPE_LOCATION);
        } else {
            startForeground(NOTIF_ID, notif);
        }
        startLocationUpdates();
        handler.removeCallbacks(syncTicker);
        handler.post(syncTicker);
        handler.removeCallbacks(sosWatchTicker);
        handler.postDelayed(sosWatchTicker, 3_000L);
        return START_STICKY;
    }

    private void startLocationUpdates() {
        if (checkSelfPermission(Manifest.permission.ACCESS_FINE_LOCATION) != PackageManager.PERMISSION_GRANTED
                && checkSelfPermission(Manifest.permission.ACCESS_COARSE_LOCATION) != PackageManager.PERMISSION_GRANTED) {
            return;
        }
        try {
            if (locationManager.isProviderEnabled(LocationManager.GPS_PROVIDER)) {
                locationManager.requestLocationUpdates(LocationManager.GPS_PROVIDER, 60_000L, 25f, this, Looper.getMainLooper());
                Location last = locationManager.getLastKnownLocation(LocationManager.GPS_PROVIDER);
                if (last != null) onLocationChanged(last);
            }
        } catch (Exception ignored) {}
        try {
            if (locationManager.isProviderEnabled(LocationManager.NETWORK_PROVIDER)) {
                locationManager.requestLocationUpdates(LocationManager.NETWORK_PROVIDER, 120_000L, 50f, this, Looper.getMainLooper());
            }
        } catch (Exception ignored) {}
    }

    @Override
    public void onLocationChanged(Location loc) {
        if (loc == null) return;
        long now = System.currentTimeMillis();
        float moved = lastSavedLoc != null ? loc.distanceTo(lastSavedLoc) : 99999f;
        // Battery-aware adaptive interval: 2 min if moving >= 50m, 8 min if stationary at Polling Unit
        long minInterval = moved >= 50f ? 120_000L : 480_000L;
        if (lastSavedMs != 0 && (now - lastSavedMs) < minInterval) {
            return;
        }
        lastSavedMs = now;
        lastSavedLoc = loc;

        int[] bat = readBattery(this);
        String iso = nowIsoUtc();
        String clientId = "apk_" + Long.toString(now, 36) + "_" + UUID.randomUUID().toString().substring(0, 6);

        SharedPreferences sp = getSharedPreferences(PREFS, MODE_PRIVATE);
        sp.edit()
                .putString("last_lat", String.format(Locale.US, "%.6f", loc.getLatitude()))
                .putString("last_lng", String.format(Locale.US, "%.6f", loc.getLongitude()))
                .putInt("last_bat", bat[0])
                .apply();

        db.insertPing(clientId, loc.getLatitude(), loc.getLongitude(), Math.round(loc.getAccuracy()), bat[0], bat[1] == 1, false, iso);
        syncPendingPingsAsync();
    }

    private void syncPendingPingsAsync() {
        final SharedPreferences sp = getSharedPreferences(PREFS, MODE_PRIVATE);
        final String token = sp.getString("api_token", "");
        if (token == null || token.isEmpty()) return;

        netExec.execute(() -> {
            OfflinePingDb.Batch batch = db.readBatch(50);
            try {
                if (!batch.rowIds.isEmpty()) {
                    JSONObject body = new JSONObject();
                    body.put("pings", batch.jsonArray);
                    int code = postJson(BASE_URL + "/api/agent/location-pings", token, body.toString());
                    if (code >= 200 && code < 300) {
                        db.deleteByIds(batch.rowIds);
                        int[] bat = readBattery(this);
                        updateNotifText("Shift Active • Live Online • Bat " + bat[0] + "% • Queued: " + db.countQueued());
                    } else if (code == 401) {
                        sp.edit().putBoolean("is_on_shift", false).remove("api_token").apply();
                        stopSelf();
                    } else {
                        updateNotifText("Shift Active (Offline) • Saved on phone: " + db.countQueued());
                    }
                    return;
                }

                // No queued pings -> send lightweight 60s live heartbeat so phone returning online jumps immediately back to Live Dashboard!
                int[] bat = readBattery(this);
                JSONObject hb = new JSONObject();
                hb.put("battery_pct", bat[0]);
                hb.put("is_charging", bat[1] == 1);
                String latStr = sp.getString("last_lat", "");
                String lngStr = sp.getString("last_lng", "");
                if (!latStr.isEmpty() && !lngStr.isEmpty()) {
                    hb.put("latitude", Double.parseDouble(latStr));
                    hb.put("longitude", Double.parseDouble(lngStr));
                }
                int hbCode = postJson(BASE_URL + "/api/agent/heartbeat", token, hb.toString());
                if (hbCode >= 200 && hbCode < 300) {
                    updateNotifText("Shift Active • Live Online • Bat " + bat[0] + "% • Queued: 0");
                } else if (hbCode == 401) {
                    sp.edit().putBoolean("is_on_shift", false).remove("api_token").apply();
                    stopSelf();
                } else {
                    updateNotifText("Shift Active (Offline) • Waiting for signal • Bat " + bat[0] + "%");
                }
            } catch (Exception e) {
                updateNotifText("Shift Active (Offline) • Saved on phone: " + db.countQueued());
            }
        });
    }

    public static int postJson(String urlStr, String bearerToken, String jsonBody) throws Exception {
        HttpURLConnection conn = (HttpURLConnection) new URL(urlStr).openConnection();
        conn.setRequestMethod("POST");
        conn.setConnectTimeout(15000);
        conn.setReadTimeout(15000);
        conn.setDoOutput(true);
        conn.setRequestProperty("Content-Type", "application/json");
        conn.setRequestProperty("Accept", "application/json");
        if (bearerToken != null && !bearerToken.isEmpty()) {
            conn.setRequestProperty("Authorization", "Bearer " + bearerToken);
        }
        byte[] bytes = jsonBody.getBytes(StandardCharsets.UTF_8);
        try (OutputStream os = conn.getOutputStream()) {
            os.write(bytes);
        }
        int code = conn.getResponseCode();
        conn.disconnect();
        return code;
    }

    public static String getJson(String urlStr, String bearerToken) throws Exception {
        HttpURLConnection conn = (HttpURLConnection) new URL(urlStr).openConnection();
        conn.setRequestMethod("GET");
        conn.setConnectTimeout(8000);
        conn.setReadTimeout(8000);
        conn.setRequestProperty("Accept", "application/json");
        if (bearerToken != null && !bearerToken.isEmpty()) {
            conn.setRequestProperty("Authorization", "Bearer " + bearerToken);
        }
        int code = conn.getResponseCode();
        InputStream is = (code >= 200 && code < 300) ? conn.getInputStream() : null;
        if (is == null) {
            conn.disconnect();
            return null;
        }
        StringBuilder sb = new StringBuilder();
        try (BufferedReader br = new BufferedReader(new InputStreamReader(is, StandardCharsets.UTF_8))) {
            String line;
            while ((line = br.readLine()) != null) sb.append(line);
        }
        conn.disconnect();
        return sb.toString();
    }

    private void pollSosRepliesAsync() {
        final SharedPreferences sp = getSharedPreferences(PREFS, MODE_PRIVATE);
        final String token = sp.getString("api_token", "");
        if (token == null || token.isEmpty()) return;

        sosExec.execute(() -> {
            try {
                String raw = getJson(BASE_URL + "/api/agent/dispatch-poll", token);
                if (raw == null || raw.isEmpty()) return;
                JSONObject resp = new JSONObject(raw);
                if (!resp.optBoolean("success", false)) return;

                JSONObject latestReply = resp.optJSONObject("latest_reply");
                if (latestReply != null) {
                    long replyId = latestReply.optLong("id", -1L);
                    if (replyId > 0 && replyId != lastNotifiedSosId) {
                        lastNotifiedSosId = replyId;
                        String body = latestReply.optString("body", "Urgent Command Centre Reply");
                        handler.post(() -> showSosReplyAlert(body));
                    }
                }
            } catch (Exception ignored) {}
        });
    }

    private Vibrator getHardwareVibrator() {
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.S) {
            VibratorManager vm = (VibratorManager) getSystemService(Context.VIBRATOR_MANAGER_SERVICE);
            return vm != null ? vm.getDefaultVibrator() : null;
        }
        return (Vibrator) getSystemService(Context.VIBRATOR_SERVICE);
    }

    private void showSosReplyAlert(String body) {
        try {
            Vibrator vib = getHardwareVibrator();
            if (vib != null && vib.hasVibrator()) {
                long[] pat = new long[]{0, 650, 150, 650, 150, 800};
                int[] amps = new int[]{0, 255, 0, 255, 0, 255};
                if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.O) {
                    vib.vibrate(VibrationEffect.createWaveform(pat, amps, -1));
                } else {
                    vib.vibrate(pat, -1);
                }
            }
        } catch (Exception ignored) {}

        try {
            Intent openIntent = new Intent(this, MainActivity.class);
            openIntent.addFlags(Intent.FLAG_ACTIVITY_NEW_TASK | Intent.FLAG_ACTIVITY_SINGLE_TOP);
            PendingIntent pi = PendingIntent.getActivity(this, 2030, openIntent, PendingIntent.FLAG_IMMUTABLE | PendingIntent.FLAG_UPDATE_CURRENT);
            Notification.Builder b = Build.VERSION.SDK_INT >= Build.VERSION_CODES.O
                    ? new Notification.Builder(this, SOS_CHANNEL_ID)
                    : new Notification.Builder(this);
            b.setContentTitle("⚡ COMMAND CENTRE SOS REPLY")
                    .setContentText(body)
                    .setSmallIcon(android.R.drawable.ic_dialog_alert)
                    .setCategory(Notification.CATEGORY_MESSAGE)
                    .setVisibility(Notification.VISIBILITY_PUBLIC)
                    .setAutoCancel(true)
                    .setContentIntent(pi);
            if (Build.VERSION.SDK_INT < Build.VERSION_CODES.O) {
                b.setPriority(Notification.PRIORITY_HIGH);
            }
            NotificationManager nm = (NotificationManager) getSystemService(NOTIFICATION_SERVICE);
            if (nm != null) nm.notify(SOS_NOTIF_ID, b.build());
        } catch (Exception ignored) {}
    }

    public static int[] readBattery(Context ctx) {
        try {
            Intent bi = ctx.registerReceiver(null, new IntentFilter(Intent.ACTION_BATTERY_CHANGED));
            if (bi != null) {
                int level = bi.getIntExtra(BatteryManager.EXTRA_LEVEL, -1);
                int scale = bi.getIntExtra(BatteryManager.EXTRA_SCALE, 100);
                int status = bi.getIntExtra(BatteryManager.EXTRA_STATUS, -1);
                int pct = level >= 0 && scale > 0 ? Math.round((level * 100f) / scale) : 100;
                int chg = (status == BatteryManager.BATTERY_STATUS_CHARGING || status == BatteryManager.BATTERY_STATUS_FULL) ? 1 : 0;
                return new int[]{pct, chg};
            }
        } catch (Exception ignored) {}
        return new int[]{100, 0};
    }

    public static String nowIsoUtc() {
        SimpleDateFormat sdf = new SimpleDateFormat("yyyy-MM-dd'T'HH:mm:ss'Z'", Locale.US);
        sdf.setTimeZone(TimeZone.getTimeZone("UTC"));
        return sdf.format(new Date());
    }

    private void createChannel() {
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.O) {
            // IMPORTANCE_DEFAULT (silent, no beep) keeps notification expanded & non-minimized at top of shade and lock screen!
            NotificationChannel ch = new NotificationChannel(CHANNEL_ID, "Election Shift Safety Tracking (Active)", NotificationManager.IMPORTANCE_DEFAULT);
            ch.setDescription("Persistent non-minimizable status bar alert while on Election Day shift.");
            ch.setSound(null, null);
            ch.enableVibration(false);
            ch.setShowBadge(true);
            ch.setLockscreenVisibility(Notification.VISIBILITY_PUBLIC);
            NotificationManager nm = (NotificationManager) getSystemService(NOTIFICATION_SERVICE);
            if (nm != null) {
                nm.createNotificationChannel(ch);

                // High-priority urgent SOS reply alert channel
                NotificationChannel sosCh = new NotificationChannel(SOS_CHANNEL_ID, "Command Centre SOS Replies", NotificationManager.IMPORTANCE_HIGH);
                sosCh.setDescription("Urgent Command Centre SOS reply alerts.");
                sosCh.setLockscreenVisibility(Notification.VISIBILITY_PUBLIC);
                sosCh.enableVibration(true);
                nm.createNotificationChannel(sosCh);
            }
        }
    }

    private Notification buildNotification(String text) {
        lastNotifText = text;
        Intent i = new Intent(this, MainActivity.class);
        PendingIntent pi = PendingIntent.getActivity(this, 0, i, PendingIntent.FLAG_IMMUTABLE | PendingIntent.FLAG_UPDATE_CURRENT);

        // If swiped away on Android 14+, immediately re-post while shift is active
        Intent restoreIntent = new Intent(this, LocationTrackingService.class);
        restoreIntent.setAction(ACTION_RESTORE_NOTIF);
        PendingIntent deletePi = Build.VERSION.SDK_INT >= Build.VERSION_CODES.O
                ? PendingIntent.getForegroundService(this, 2028, restoreIntent, PendingIntent.FLAG_IMMUTABLE | PendingIntent.FLAG_UPDATE_CURRENT)
                : PendingIntent.getService(this, 2028, restoreIntent, PendingIntent.FLAG_IMMUTABLE | PendingIntent.FLAG_UPDATE_CURRENT);

        Notification.Builder b = Build.VERSION.SDK_INT >= Build.VERSION_CODES.O
                ? new Notification.Builder(this, CHANNEL_ID)
                : new Notification.Builder(this);
        b.setContentTitle("🛡️ Anyichuks Agent — LIVE SHIFT ACTIVE")
                .setContentText(text)
                .setSmallIcon(android.R.drawable.ic_menu_mylocation)
                .setOngoing(true)
                .setAutoCancel(false)
                .setOnlyAlertOnce(true)
                .setVisibility(Notification.VISIBILITY_PUBLIC)
                .setCategory(Notification.CATEGORY_SERVICE)
                .setContentIntent(pi)
                .setDeleteIntent(deletePi);
        if (Build.VERSION.SDK_INT < Build.VERSION_CODES.O) {
            b.setPriority(Notification.PRIORITY_HIGH);
        }
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.S) {
            b.setForegroundServiceBehavior(Notification.FOREGROUND_SERVICE_IMMEDIATE);
        }
        Notification n = b.build();
        n.flags |= Notification.FLAG_NO_CLEAR | Notification.FLAG_ONGOING_EVENT;
        return n;
    }

    private void updateNotifText(String text) {
        NotificationManager nm = (NotificationManager) getSystemService(NOTIFICATION_SERVICE);
        if (nm != null) nm.notify(NOTIF_ID, buildNotification(text));
    }

    @Override
    public void onDestroy() {
        super.onDestroy();
        handler.removeCallbacks(syncTicker);
        handler.removeCallbacks(sosWatchTicker);
        try { locationManager.removeUpdates(this); } catch (Exception ignored) {}
        try { if (db != null) db.close(); } catch (Exception ignored) {}
        netExec.shutdownNow();
        sosExec.shutdownNow();
    }

    @Override public IBinder onBind(Intent intent) { return null; }
    @Override public void onStatusChanged(String provider, int status, Bundle extras) {}
    @Override public void onProviderEnabled(String provider) {}
    @Override public void onProviderDisabled(String provider) {}
}
