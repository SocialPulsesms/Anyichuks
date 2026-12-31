package org.anyigaemeya.agent;

import android.content.ContentValues;
import android.content.Context;
import android.database.Cursor;
import android.database.sqlite.SQLiteDatabase;
import android.database.sqlite.SQLiteOpenHelper;

import org.json.JSONArray;
import org.json.JSONObject;

import java.util.ArrayList;
import java.util.List;

/**
 * Local SQLite Offline Breadcrumb Queue.
 * Stores satellite GPS pings when an agent is in a zero-network village and
 * batch-syncs them safely once any 2G/3G/4G signal returns.
 */
public class OfflinePingDb extends SQLiteOpenHelper {
    private static final String DB_NAME = "anyichuks_offline_gps.db";
    private static final int DB_VER = 1;

    public OfflinePingDb(Context ctx) {
        super(ctx, DB_NAME, null, DB_VER);
    }

    @Override
    public void onCreate(SQLiteDatabase db) {
        db.execSQL("CREATE TABLE IF NOT EXISTS pings (" +
                "id INTEGER PRIMARY KEY AUTOINCREMENT," +
                "client_ping_id TEXT UNIQUE," +
                "latitude REAL NOT NULL," +
                "longitude REAL NOT NULL," +
                "accuracy INTEGER," +
                "battery_pct INTEGER," +
                "is_charging INTEGER DEFAULT 0," +
                "is_sos INTEGER DEFAULT 0," +
                "recorded_at TEXT NOT NULL" +
                ")");
    }

    @Override
    public void onUpgrade(SQLiteDatabase db, int oldVersion, int newVersion) {
        // Keep queued pings intact across upgrades
    }

    public synchronized void insertPing(String clientId, double lat, double lng, int acc, int bat, boolean charging, boolean sos, String isoTime) {
        SQLiteDatabase db = getWritableDatabase();
        ContentValues cv = new ContentValues();
        cv.put("client_ping_id", clientId);
        cv.put("latitude", lat);
        cv.put("longitude", lng);
        cv.put("accuracy", acc);
        cv.put("battery_pct", bat);
        cv.put("is_charging", charging ? 1 : 0);
        cv.put("is_sos", sos ? 1 : 0);
        cv.put("recorded_at", isoTime);
        db.insertWithOnConflict("pings", null, cv, SQLiteDatabase.CONFLICT_IGNORE);
    }

    public synchronized int countQueued() {
        SQLiteDatabase db = getReadableDatabase();
        Cursor c = db.rawQuery("SELECT COUNT(*) FROM pings", null);
        try {
            return c.moveToFirst() ? c.getInt(0) : 0;
        } finally {
            c.close();
        }
    }

    public static class Batch {
        public final JSONArray jsonArray;
        public final List<Long> rowIds;
        public Batch(JSONArray arr, List<Long> ids) {
            this.jsonArray = arr;
            this.rowIds = ids;
        }
    }

    public synchronized Batch readBatch(int limit) {
        SQLiteDatabase db = getReadableDatabase();
        JSONArray arr = new JSONArray();
        List<Long> ids = new ArrayList<>();
        Cursor c = db.rawQuery("SELECT id, client_ping_id, latitude, longitude, accuracy, battery_pct, is_charging, is_sos, recorded_at FROM pings ORDER BY id ASC LIMIT " + limit, null);
        try {
            while (c.moveToNext()) {
                ids.add(c.getLong(0));
                JSONObject o = new JSONObject();
                o.put("client_ping_id", c.getString(1));
                o.put("latitude", c.getDouble(2));
                o.put("longitude", c.getDouble(3));
                o.put("accuracy", c.getInt(4));
                o.put("battery_pct", c.getInt(5));
                o.put("is_charging", c.getInt(6) == 1);
                o.put("is_sos", c.getInt(7) == 1);
                o.put("source", "ANDROID_APK");
                o.put("recorded_at", c.getString(8));
                arr.put(o);
            }
        } catch (Exception ignored) {
        } finally {
            c.close();
        }
        return new Batch(arr, ids);
    }

    public synchronized void deleteByIds(List<Long> ids) {
        if (ids == null || ids.isEmpty()) return;
        SQLiteDatabase db = getWritableDatabase();
        StringBuilder sb = new StringBuilder("DELETE FROM pings WHERE id IN (");
        for (int i = 0; i < ids.size(); i++) {
            if (i > 0) sb.append(',');
            sb.append(ids.get(i));
        }
        sb.append(')');
        db.execSQL(sb.toString());
    }
}
