package org.anyigaemeya.agent;

import android.Manifest;
import android.app.Activity;
import android.app.AlertDialog;
import android.content.Intent;
import android.content.SharedPreferences;
import android.content.pm.PackageManager;
import android.graphics.Color;
import android.graphics.Typeface;
import android.net.Uri;
import android.os.Build;
import android.os.Bundle;
import android.os.PowerManager;
import android.provider.Settings;
import android.text.InputType;
import android.view.Gravity;
import android.view.View;
import android.webkit.CookieManager;
import android.webkit.GeolocationPermissions;
import android.webkit.JavascriptInterface;
import android.webkit.PermissionRequest;
import android.webkit.ValueCallback;
import android.webkit.WebChromeClient;
import android.webkit.WebSettings;
import android.webkit.WebView;
import android.webkit.WebViewClient;
import android.widget.Button;
import android.widget.EditText;
import android.widget.LinearLayout;
import android.widget.TextView;
import android.widget.Toast;

import org.json.JSONObject;

import java.io.BufferedReader;
import java.io.InputStream;
import java.io.InputStreamReader;
import java.io.OutputStream;
import java.net.HttpURLConnection;
import java.net.URL;
import java.nio.charset.StandardCharsets;
import java.util.concurrent.ExecutorService;
import java.util.concurrent.Executors;

/**
 * Native Anyichuks Field Agent App:
 *  - Native Phone + 6-Digit PIN Bearer auth
 *  - Prominent Consent Disclosure + Background Location + Battery Optimization Exemption
 *  - Persistent Screen-Off Foreground GPS Service (Tecno/Infinix/Samsung resilient)
 *  - 1-Tap PANIC SOS (Live GPS API + Offline SMS Fallback)
 *  - Embedded Full /agent-portal WebView for Form EC8A, Videos, Photos & Reports
 */
public class MainActivity extends Activity {
    private static final int REQ_LOC_FG = 101;
    private static final int REQ_LOC_BG = 102;
    private static final int REQ_FILE = 103;
    private static final int REQ_MIC = 104;

    private final ExecutorService exec = Executors.newSingleThreadExecutor();
    private SharedPreferences prefs;
    private LinearLayout rootLayout;
    private LinearLayout loginPane;
    private LinearLayout portalPane;
    private TextView headerTitle;
    private TextView statusText;
    private Button shiftBtn;
    private WebView webView;
    private ValueCallback<Uri[]> fileCallback;
    private PermissionRequest pendingWebPermissionRequest;

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        prefs = getSharedPreferences(LocationTrackingService.PREFS, MODE_PRIVATE);

        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.O_MR1) {
            setShowWhenLocked(true);
            setTurnScreenOn(true);
        }

        rootLayout = new LinearLayout(this);
        rootLayout.setOrientation(LinearLayout.VERTICAL);
        rootLayout.setBackgroundColor(Color.parseColor("#050B08"));

        buildLoginPane();
        buildPortalPane();
        setContentView(rootLayout);

        refreshScreenMode();
        handleIncomingIntent(getIntent());
    }

    @Override
    protected void onNewIntent(Intent intent) {
        super.onNewIntent(intent);
        setIntent(intent);
        handleIncomingIntent(intent);
    }

    @Override
    protected void onResume() {
        super.onResume();
        if (prefs != null && prefs.getBoolean("is_on_shift", false)) {
            updateShiftBanner();
        }
    }

    private void handleIncomingIntent(Intent intent) {
        if (intent != null && LocationTrackingService.ACTION_ANSWER_CALL.equals(intent.getAction())) {
            // Agent tapped incoming call alert -> stop native ringtone immediately & jump straight to /agent-portal Answer bar!
            Intent stopRing = new Intent(this, LocationTrackingService.class);
            stopRing.setAction(LocationTrackingService.ACTION_STOP_RING);
            try { startService(stopRing); } catch (Exception ignored) {}
            String token = prefs.getString("api_token", "");
            if (token != null && !token.isEmpty() && webView != null) {
                String cur = webView.getUrl();
                if (cur == null || !cur.contains("/agent-portal")) {
                    webView.loadUrl(LocationTrackingService.BASE_URL + "/agent-portal");
                }
            }
        }
    }

    private void buildLoginPane() {
        loginPane = new LinearLayout(this);
        loginPane.setOrientation(LinearLayout.VERTICAL);
        loginPane.setGravity(Gravity.CENTER_VERTICAL);
        int pad = dp(24);
        loginPane.setPadding(pad, pad, pad, pad);

        TextView badge = new TextView(this);
        badge.setText("ANYICHUKS & OHANIVO FIELD AGENT");
        badge.setTextColor(Color.parseColor("#22E57A"));
        badge.setTextSize(12);
        badge.setTypeface(Typeface.DEFAULT_BOLD);
        loginPane.addView(badge);

        TextView title = new TextView(this);
        title.setText("Accredited Agent Sign In");
        title.setTextColor(Color.WHITE);
        title.setTextSize(24);
        title.setTypeface(Typeface.DEFAULT_BOLD);
        title.setPadding(0, dp(6), 0, dp(6));
        loginPane.addView(title);

        TextView sub = new TextView(this);
        sub.setText("Sign in with your accredited Phone Number and 6-Digit PIN. Supports background shift GPS, offline village EC8A queue, and 1-tap Panic SOS.");
        sub.setTextColor(Color.parseColor("#A1A1AA"));
        sub.setTextSize(13);
        sub.setPadding(0, 0, 0, dp(18));
        loginPane.addView(sub);

        EditText phoneEt = styledInput("Phone Number (e.g. 0803...)", InputType.TYPE_CLASS_PHONE);
        EditText pinEt = styledInput("6-Digit Agent PIN", InputType.TYPE_CLASS_NUMBER | InputType.TYPE_NUMBER_VARIATION_PASSWORD);
        loginPane.addView(phoneEt);
        loginPane.addView(spacer(12));
        loginPane.addView(pinEt);
        loginPane.addView(spacer(16));

        TextView errTv = new TextView(this);
        errTv.setTextColor(Color.parseColor("#FDA4AF"));
        errTv.setTextSize(13);
        errTv.setVisibility(View.GONE);
        loginPane.addView(errTv);

        Button signInBtn = styledButton("SIGN IN TO FIELD PORTAL", "#22E57A", "#04120B");
        signInBtn.setOnClickListener(v -> {
            String phone = phoneEt.getText().toString().trim();
            String pin = pinEt.getText().toString().trim();
            if (phone.length() < 7 || pin.length() != 6) {
                errTv.setText("Enter your valid phone number and 6-digit PIN.");
                errTv.setVisibility(View.VISIBLE);
                return;
            }
            errTv.setVisibility(View.GONE);
            signInBtn.setEnabled(false);
            signInBtn.setText("VERIFYING...");
            exec.execute(() -> doMobileLogin(phone, pin, signInBtn, errTv));
        });
        loginPane.addView(signInBtn);

        rootLayout.addView(loginPane, new LinearLayout.LayoutParams(
                LinearLayout.LayoutParams.MATCH_PARENT, LinearLayout.LayoutParams.MATCH_PARENT));
    }

    private void buildPortalPane() {
        portalPane = new LinearLayout(this);
        portalPane.setOrientation(LinearLayout.VERTICAL);

        // Native Top Safety & Shift Bar
        LinearLayout topBar = new LinearLayout(this);
        topBar.setOrientation(LinearLayout.VERTICAL);
        topBar.setBackgroundColor(Color.parseColor("#081B12"));
        topBar.setPadding(dp(12), dp(10), dp(12), dp(10));

        LinearLayout row1 = new LinearLayout(this);
        row1.setOrientation(LinearLayout.HORIZONTAL);
        row1.setGravity(Gravity.CENTER_VERTICAL);

        headerTitle = new TextView(this);
        headerTitle.setTextColor(Color.WHITE);
        headerTitle.setTextSize(14);
        headerTitle.setTypeface(Typeface.DEFAULT_BOLD);
        row1.addView(headerTitle, new LinearLayout.LayoutParams(0, LinearLayout.LayoutParams.WRAP_CONTENT, 1f));

        Button logoutBtn = miniButton("Log Out", "#3F1219", "#FECDD3");
        logoutBtn.setOnClickListener(v -> {
            final String tok = prefs.getString("api_token", "");
            stopService(new Intent(this, LocationTrackingService.class));
            if (tok != null && !tok.isEmpty()) {
                exec.execute(() -> {
                    try {
                        JSONObject body = new JSONObject();
                        body.put("action", "clock_out");
                        body.put("consent_accepted", true);
                        body.put("source", "ANDROID_APK");
                        LocationTrackingService.postJson(LocationTrackingService.BASE_URL + "/api/agent/shift", tok, body.toString());
                    } catch (Exception ignored) {}
                });
            }
            prefs.edit().clear().apply();
            refreshScreenMode();
        });
        row1.addView(logoutBtn);
        topBar.addView(row1);

        statusText = new TextView(this);
        statusText.setTextColor(Color.parseColor("#86EFAC"));
        statusText.setTextSize(11);
        statusText.setPadding(0, dp(3), 0, dp(8));
        topBar.addView(statusText);

        LinearLayout btnRow = new LinearLayout(this);
        btnRow.setOrientation(LinearLayout.HORIZONTAL);

        shiftBtn = miniButton("▶ Clock In GPS", "#22E57A", "#04120B");
        shiftBtn.setOnClickListener(v -> handleShiftClick());
        btnRow.addView(shiftBtn, new LinearLayout.LayoutParams(0, LinearLayout.LayoutParams.WRAP_CONTENT, 1f));
        btnRow.addView(hSpacer(6));

        Button sosBtn = miniButton("🚨 PANIC SOS", "#E11D48", "#FFFFFF");
        sosBtn.setOnClickListener(v -> handlePanicSos());
        btnRow.addView(sosBtn, new LinearLayout.LayoutParams(0, LinearLayout.LayoutParams.WRAP_CONTENT, 1f));
        btnRow.addView(hSpacer(6));

        Button batBtn = miniButton("🔋 Keep Alive", "#1E293B", "#FDE68A");
        batBtn.setOnClickListener(v -> requestBatteryExemption());
        btnRow.addView(batBtn);

        topBar.addView(btnRow);
        portalPane.addView(topBar);

        // Embedded WebView for Full /agent-portal (Form EC8A, Videos, Reports, My Uploads)
        webView = new WebView(this);
        WebSettings ws = webView.getSettings();
        ws.setJavaScriptEnabled(true);
        ws.setDomStorageEnabled(true);
        ws.setDatabaseEnabled(true);
        ws.setGeolocationEnabled(true);
        ws.setMediaPlaybackRequiresUserGesture(false);
        ws.setAllowFileAccess(false);
        webView.addJavascriptInterface(new Object() {
            @JavascriptInterface
            public void stopRing() {
                runOnUiThread(() -> {
                    Intent stop = new Intent(MainActivity.this, LocationTrackingService.class);
                    stop.setAction(LocationTrackingService.ACTION_STOP_RING);
                    try { startService(stop); } catch (Exception ignored) {}
                });
            }
        }, "AnyichuksNative");
        CookieManager.getInstance().setAcceptCookie(true);
        CookieManager.getInstance().setAcceptThirdPartyCookies(webView, true);

        webView.setWebViewClient(new WebViewClient() {
            @Override
            public boolean shouldOverrideUrlLoading(WebView view, String url) {
                if (url == null) return false;
                if (url.startsWith("sms:") || url.startsWith("smsto:") || url.startsWith("tel:")
                        || url.startsWith("mailto:") || url.startsWith("https://wa.me/")
                        || url.startsWith("whatsapp:")) {
                    try {
                        startActivity(new Intent(Intent.ACTION_VIEW, Uri.parse(url)));
                    } catch (Exception ignored) {}
                    return true;
                }
                Uri uri = Uri.parse(url);
                String host = uri.getHost() != null ? uri.getHost().toLowerCase() : "";
                if (host.equals("anyigaemeya.org") || host.endsWith(".anyigaemeya.org")
                        || host.equals("myprimetech.live") || host.endsWith(".myprimetech.live")) {
                    return false;
                }
                try {
                    startActivity(new Intent(Intent.ACTION_VIEW, uri));
                } catch (Exception ignored) {}
                return true;
            }
        });
        webView.setWebChromeClient(new WebChromeClient() {
            @Override
            public void onGeolocationPermissionsShowPrompt(String origin, GeolocationPermissions.Callback callback) {
                callback.invoke(origin, true, false);
            }

            @Override
            public void onPermissionRequest(final PermissionRequest request) {
                // Strictly allow Microphone/Camera ONLY for official Anyichuks campaign domains!
                Uri origin = request.getOrigin();
                String host = origin != null && origin.getHost() != null ? origin.getHost().toLowerCase() : "";
                boolean trusted = host.equals("anyigaemeya.org") || host.endsWith(".anyigaemeya.org")
                        || host.equals("myprimetech.live") || host.endsWith(".myprimetech.live");
                if (!trusted) {
                    request.deny();
                    return;
                }
                if (checkSelfPermission(Manifest.permission.RECORD_AUDIO) == PackageManager.PERMISSION_GRANTED) {
                    runOnUiThread(() -> request.grant(request.getResources()));
                } else {
                    if (pendingWebPermissionRequest != null) {
                        try { pendingWebPermissionRequest.deny(); } catch (Exception ignored) {}
                    }
                    pendingWebPermissionRequest = request;
                    requestPermissions(new String[]{Manifest.permission.RECORD_AUDIO}, REQ_MIC);
                }
            }

            @Override
            public boolean onShowFileChooser(WebView wv, ValueCallback<Uri[]> cb, FileChooserParams params) {
                fileCallback = cb;
                try {
                    startActivityForResult(params.createIntent(), REQ_FILE);
                    return true;
                } catch (Exception e) {
                    fileCallback = null;
                    return false;
                }
            }
        });

        portalPane.addView(webView, new LinearLayout.LayoutParams(
                LinearLayout.LayoutParams.MATCH_PARENT, 0, 1f));

        rootLayout.addView(portalPane, new LinearLayout.LayoutParams(
                LinearLayout.LayoutParams.MATCH_PARENT, LinearLayout.LayoutParams.MATCH_PARENT));
    }

    private void doMobileLogin(String phone, String pin, Button btn, TextView errTv) {
        try {
            JSONObject payload = new JSONObject();
            payload.put("phone", phone);
            payload.put("pin", pin);

            HttpURLConnection conn = (HttpURLConnection) new URL(LocationTrackingService.BASE_URL + "/api/agent/mobile-login").openConnection();
            conn.setRequestMethod("POST");
            conn.setConnectTimeout(15000);
            conn.setReadTimeout(15000);
            conn.setDoOutput(true);
            conn.setRequestProperty("Content-Type", "application/json");
            conn.setRequestProperty("Accept", "application/json");
            try (OutputStream os = conn.getOutputStream()) {
                os.write(payload.toString().getBytes(StandardCharsets.UTF_8));
            }

            int code = conn.getResponseCode();
            InputStream is = (code >= 200 && code < 300) ? conn.getInputStream() : conn.getErrorStream();
            StringBuilder sb = new StringBuilder();
            if (is != null) {
                try (BufferedReader br = new BufferedReader(new InputStreamReader(is, StandardCharsets.UTF_8))) {
                    String line;
                    while ((line = br.readLine()) != null) sb.append(line);
                }
            }
            conn.disconnect();

            JSONObject resp = new JSONObject(sb.toString());
            if (code >= 200 && code < 300 && resp.optBoolean("success", false)) {
                JSONObject ag = resp.getJSONObject("agent");
                prefs.edit()
                        .putString("api_token", resp.getString("token"))
                        .putString("agent_name", ag.optString("name", "Field Agent"))
                        .putString("agent_code", ag.optString("agent_code", "AGENT"))
                        .putBoolean("is_on_shift", ag.optBoolean("is_on_shift", false))
                        .apply();
                runOnUiThread(this::refreshScreenMode);
            } else {
                String msg = resp.optString("error", "Invalid phone or 6-digit PIN.");
                runOnUiThread(() -> {
                    errTv.setText(msg);
                    errTv.setVisibility(View.VISIBLE);
                    btn.setEnabled(true);
                    btn.setText("SIGN IN TO FIELD PORTAL");
                });
            }
        } catch (Exception e) {
            runOnUiThread(() -> {
                errTv.setText("Network error. Connect briefly once to sign in.");
                errTv.setVisibility(View.VISIBLE);
                btn.setEnabled(true);
                btn.setText("SIGN IN TO FIELD PORTAL");
            });
        }
    }

    private void refreshScreenMode() {
        String token = prefs.getString("api_token", "");
        boolean loggedIn = token != null && !token.isEmpty();
        loginPane.setVisibility(loggedIn ? View.GONE : View.VISIBLE);
        portalPane.setVisibility(loggedIn ? View.VISIBLE : View.GONE);
        if (loggedIn) {
            String name = prefs.getString("agent_name", "Field Agent");
            String code = prefs.getString("agent_code", "AGENT");
            headerTitle.setText("🛡️ " + name + " (" + code + ")");
            updateShiftBanner();
            if (webView.getUrl() == null) {
                webView.loadUrl(LocationTrackingService.BASE_URL + "/agent-login");
            }
        }
    }

    private void updateShiftBanner() {
        boolean onShift = prefs.getBoolean("is_on_shift", false);
        int queued = new OfflinePingDb(this).countQueued();
        int[] bat = LocationTrackingService.readBattery(this);
        statusText.setText((onShift ? "🟢 ON SHIFT (Background GPS ON)" : "⚪ Off Shift")
                + " • 🔋 " + bat[0] + "% • Queued offline: " + queued);
        shiftBtn.setText(onShift ? "⏹ Clock Out" : "▶ Clock In GPS");
        shiftBtn.setBackgroundColor(Color.parseColor(onShift ? "#FBBF24" : "#22E57A"));
    }

    private void handleShiftClick() {
        boolean currentlyOn = prefs.getBoolean("is_on_shift", false);
        if (currentlyOn) {
            prefs.edit().putBoolean("is_on_shift", false).apply();
            stopService(new Intent(this, LocationTrackingService.class));
            sendShiftApi("clock_out");
            updateShiftBanner();
            Toast.makeText(this, "Shift ended. Background GPS stopped.", Toast.LENGTH_SHORT).show();
            return;
        }

        // Prominent explicit disclosure required before requesting background location
        new AlertDialog.Builder(this)
                .setTitle("Election Shift Safety Tracking")
                .setMessage("Anyichuks Field Agent collects your GPS location and battery status in the background ONLY while you are Clocked In on Election Shift, so the Situation Room can monitor safety check-ins and dispatch emergency SOS help even when your screen is locked.\n\nYou can Clock Out anytime to stop tracking immediately.")
                .setPositiveButton("I Consent & Clock In", (d, w) -> requestLocationPermissionsAndStart())
                .setNegativeButton("Cancel", null)
                .show();
    }

    private void requestLocationPermissionsAndStart() {
        if (checkSelfPermission(Manifest.permission.ACCESS_FINE_LOCATION) != PackageManager.PERMISSION_GRANTED) {
            if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.TIRAMISU) {
                requestPermissions(new String[]{
                        Manifest.permission.ACCESS_FINE_LOCATION,
                        Manifest.permission.ACCESS_COARSE_LOCATION,
                        Manifest.permission.RECORD_AUDIO,
                        Manifest.permission.POST_NOTIFICATIONS
                }, REQ_LOC_FG);
            } else {
                requestPermissions(new String[]{
                        Manifest.permission.ACCESS_FINE_LOCATION,
                        Manifest.permission.ACCESS_COARSE_LOCATION,
                        Manifest.permission.RECORD_AUDIO
                }, REQ_LOC_FG);
            }
            return;
        }
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.Q
                && checkSelfPermission(Manifest.permission.ACCESS_BACKGROUND_LOCATION) != PackageManager.PERMISSION_GRANTED) {
            Toast.makeText(this, "Please select 'Allow all the time' so safety GPS works when screen is locked.", Toast.LENGTH_LONG).show();
            requestPermissions(new String[]{Manifest.permission.ACCESS_BACKGROUND_LOCATION}, REQ_LOC_BG);
            return;
        }
        startShiftTrackingNow();
    }

    private void startShiftTrackingNow() {
        prefs.edit().putBoolean("is_on_shift", true).apply();
        Intent svc = new Intent(this, LocationTrackingService.class);
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.O) {
            startForegroundService(svc);
        } else {
            startService(svc);
        }
        sendShiftApi("clock_in");
        updateShiftBanner();
        Toast.makeText(this, "🟢 On Shift! Background GPS & offline queue active.", Toast.LENGTH_SHORT).show();
    }

    private void sendShiftApi(String action) {
        final String token = prefs.getString("api_token", "");
        if (token == null || token.isEmpty()) return;
        exec.execute(() -> {
            try {
                int[] bat = LocationTrackingService.readBattery(this);
                JSONObject body = new JSONObject();
                body.put("action", action);
                body.put("consent_accepted", true);
                body.put("battery_pct", bat[0]);
                body.put("is_charging", bat[1] == 1);
                body.put("source", "ANDROID_APK");
                LocationTrackingService.postJson(LocationTrackingService.BASE_URL + "/api/agent/shift", token, body.toString());
            } catch (Exception ignored) {}
        });
    }

    private void handlePanicSos() {
        new AlertDialog.Builder(this)
                .setTitle("🚨 Send Emergency PANIC SOS?")
                .setMessage("This immediately alerts the Situation Room with your live GPS location (or opens Offline SMS if you have zero mobile data).")
                .setPositiveButton("SEND PANIC SOS NOW", (d, w) -> {
                    final String token = prefs.getString("api_token", "");
                    final String lat = prefs.getString("last_lat", "");
                    final String lng = prefs.getString("last_lng", "");
                    final String code = prefs.getString("agent_code", "AGENT");
                    exec.execute(() -> {
                        try {
                            int[] bat = LocationTrackingService.readBattery(this);
                            JSONObject body = new JSONObject();
                            body.put("note", "EMERGENCY PANIC SOS FROM ANDROID FIELD APP");
                            body.put("battery_pct", bat[0]);
                            body.put("source", "ANDROID_APK");
                            if (!lat.isEmpty() && !lng.isEmpty()) {
                                body.put("latitude", Double.parseDouble(lat));
                                body.put("longitude", Double.parseDouble(lng));
                            }
                            int res = LocationTrackingService.postJson(LocationTrackingService.BASE_URL + "/api/agent/panic-sos", token, body.toString());
                            if (res >= 200 && res < 300) {
                                runOnUiThread(() -> Toast.makeText(this, "🚨 PANIC SOS DELIVERED TO WAR ROOM!", Toast.LENGTH_LONG).show());
                                return;
                            }
                        } catch (Exception ignored) {}
                        // Offline SMS GPS Fallback when mobile data is dead!
                        runOnUiThread(() -> {
                            String mapLink = (!lat.isEmpty() && !lng.isEmpty())
                                    ? "https://maps.google.com/?q=" + lat + "," + lng
                                    : "GPS_PENDING";
                            Intent sms = new Intent(Intent.ACTION_SENDTO, Uri.parse("smsto:"));
                            sms.putExtra("sms_body", "🚨 PANIC SOS | " + code + " | " + mapLink);
                            startActivity(sms);
                        });
                    });
                })
                .setNegativeButton("Cancel", null)
                .show();
    }

    private void requestBatteryExemption() {
        try {
            PowerManager pm = (PowerManager) getSystemService(POWER_SERVICE);
            if (pm != null && !pm.isIgnoringBatteryOptimizations(getPackageName())) {
                Intent i = new Intent(Settings.ACTION_REQUEST_IGNORE_BATTERY_OPTIMIZATIONS);
                i.setData(Uri.parse("package:" + getPackageName()));
                startActivity(i);
            } else {
                Toast.makeText(this, "✓ Battery optimization already disabled for reliable background tracking!", Toast.LENGTH_SHORT).show();
            }
        } catch (Exception e) {
            Toast.makeText(this, "Open Android Settings -> Battery -> Unrestricted for Anyichuks Agent.", Toast.LENGTH_LONG).show();
        }
    }

    @Override
    public void onRequestPermissionsResult(int requestCode, String[] permissions, int[] grantResults) {
        super.onRequestPermissionsResult(requestCode, permissions, grantResults);
        if (requestCode == REQ_LOC_FG) {
            if (checkSelfPermission(Manifest.permission.ACCESS_FINE_LOCATION) == PackageManager.PERMISSION_GRANTED
                    || checkSelfPermission(Manifest.permission.ACCESS_COARSE_LOCATION) == PackageManager.PERMISSION_GRANTED) {
                // Proceed to Step 2 ("Allow all the time") on Android 10+, or start immediately on Android 7–9
                requestLocationPermissionsAndStart();
            } else {
                Toast.makeText(this, "Location permission is needed to track safety shift.", Toast.LENGTH_LONG).show();
            }
        } else if (requestCode == REQ_LOC_BG) {
            if (checkSelfPermission(Manifest.permission.ACCESS_FINE_LOCATION) == PackageManager.PERMISSION_GRANTED
                    || checkSelfPermission(Manifest.permission.ACCESS_COARSE_LOCATION) == PackageManager.PERMISSION_GRANTED) {
                startShiftTrackingNow();
            }
        } else if (requestCode == REQ_MIC && pendingWebPermissionRequest != null) {
            PermissionRequest req = pendingWebPermissionRequest;
            pendingWebPermissionRequest = null;
            if (checkSelfPermission(Manifest.permission.RECORD_AUDIO) == PackageManager.PERMISSION_GRANTED) {
                runOnUiThread(() -> req.grant(req.getResources()));
            } else {
                req.deny();
                Toast.makeText(this, "Microphone permission is needed to speak on In-App Calls.", Toast.LENGTH_LONG).show();
            }
        }
    }

    @Override
    protected void onActivityResult(int requestCode, int resultCode, Intent data) {
        super.onActivityResult(requestCode, resultCode, data);
        if (requestCode == REQ_FILE && fileCallback != null) {
            Uri[] results = WebChromeClient.FileChooserParams.parseResult(resultCode, data);
            fileCallback.onReceiveValue(results);
            fileCallback = null;
        }
    }

    private EditText styledInput(String hint, int type) {
        EditText et = new EditText(this);
        et.setHint(hint);
        et.setInputType(type);
        et.setTextColor(Color.WHITE);
        et.setHintTextColor(Color.parseColor("#71717A"));
        et.setBackgroundColor(Color.parseColor("#11211A"));
        et.setPadding(dp(14), dp(14), dp(14), dp(14));
        return et;
    }

    private Button styledButton(String text, String bgHex, String fgHex) {
        Button b = new Button(this);
        b.setText(text);
        b.setBackgroundColor(Color.parseColor(bgHex));
        b.setTextColor(Color.parseColor(fgHex));
        b.setTypeface(Typeface.DEFAULT_BOLD);
        b.setPadding(dp(14), dp(14), dp(14), dp(14));
        return b;
    }

    private Button miniButton(String text, String bgHex, String fgHex) {
        Button b = new Button(this);
        b.setText(text);
        b.setTextSize(11);
        b.setBackgroundColor(Color.parseColor(bgHex));
        b.setTextColor(Color.parseColor(fgHex));
        b.setTypeface(Typeface.DEFAULT_BOLD);
        b.setPadding(dp(8), dp(6), dp(8), dp(6));
        return b;
    }

    private View spacer(int dpVal) {
        View v = new View(this);
        v.setLayoutParams(new LinearLayout.LayoutParams(LinearLayout.LayoutParams.MATCH_PARENT, dp(dpVal)));
        return v;
    }

    private View hSpacer(int dpVal) {
        View v = new View(this);
        v.setLayoutParams(new LinearLayout.LayoutParams(dp(dpVal), 1));
        return v;
    }

    private int dp(int v) {
        return Math.round(v * getResources().getDisplayMetrics().density);
    }

    @Override
    protected void onDestroy() {
        super.onDestroy();
        if (pendingWebPermissionRequest != null) {
            try { pendingWebPermissionRequest.deny(); } catch (Exception ignored) {}
            pendingWebPermissionRequest = null;
        }
        exec.shutdownNow();
    }
}
