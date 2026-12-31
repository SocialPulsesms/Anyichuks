#!/usr/bin/env bash
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "$0")/../.." && pwd)"
APP_DIR="$ROOT_DIR/mobile/AnyichuksAgentAndroid"
BUILD_DIR="$APP_DIR/build"
OUT_DIR="$ROOT_DIR/public/downloads"

JAVA_HOME="${JAVA_HOME:-/Applications/Android Studio.app/Contents/jbr/Contents/Home}"
ANDROID_SDK="${ANDROID_SDK:-$HOME/Library/Android/sdk}"
BUILD_TOOLS="$ANDROID_SDK/build-tools/35.0.0"
PLATFORM_JAR="$ANDROID_SDK/platforms/android-34/android.jar"

KEYSTORE="$ROOT_DIR/storage/app/anyichuks-agent-release.jks"
KEYPASS_FILE="$ROOT_DIR/storage/app/anyichuks-agent-release.pass"

export PATH="$JAVA_HOME/bin:$BUILD_TOOLS:$PATH"

mkdir -p "$BUILD_DIR/gen" "$BUILD_DIR/obj" "$BUILD_DIR/dex" "$BUILD_DIR/res_compiled" "$OUT_DIR"
mkdir -p "$APP_DIR/res/mipmap-hdpi" "$APP_DIR/res/mipmap-xhdpi" "$APP_DIR/res/mipmap-xxhdpi" "$APP_DIR/res/mipmap-xxxhdpi"

# 1. Generate launcher icons from campaign favicon if missing
SRC_ICON="$ROOT_DIR/public/images/favicon.jpg"
if [ -f "$SRC_ICON" ]; then
  sips -s format png -z 72 72 "$SRC_ICON" --out "$APP_DIR/res/mipmap-hdpi/ic_launcher.png" >/dev/null
  sips -s format png -z 96 96 "$SRC_ICON" --out "$APP_DIR/res/mipmap-xhdpi/ic_launcher.png" >/dev/null
  sips -s format png -z 144 144 "$SRC_ICON" --out "$APP_DIR/res/mipmap-xxhdpi/ic_launcher.png" >/dev/null
  sips -s format png -z 192 192 "$SRC_ICON" --out "$APP_DIR/res/mipmap-xxxhdpi/ic_launcher.png" >/dev/null
fi

# 2. Ensure persistent release keystore exists (gitignored)
if [ ! -f "$KEYSTORE" ]; then
  PASS="$(openssl rand -hex 18)"
  printf '%s' "$PASS" > "$KEYPASS_FILE"
  chmod 600 "$KEYPASS_FILE"
  keytool -genkeypair -v \
    -keystore "$KEYSTORE" \
    -storepass "$PASS" \
    -keypass "$PASS" \
    -alias anyichuks_agent \
    -keyalg RSA \
    -keysize 2048 \
    -validity 10000 \
    -dname "CN=Anyi Ga Emeya 2027, OU=Ebonyi Field Operations, O=Anyichuks Campaign, L=Abakaliki, ST=Ebonyi, C=NG"
  chmod 600 "$KEYSTORE"
fi
PASS="$(cat "$KEYPASS_FILE")"

# 3. Compile resources with aapt2
rm -rf "$BUILD_DIR/res_compiled"/* "$BUILD_DIR/gen"/* "$BUILD_DIR/obj"/* "$BUILD_DIR/dex"/*
aapt2 compile --dir "$APP_DIR/res" -o "$BUILD_DIR/res_compiled/resources.zip"

# 4. Link resources + AndroidManifest.xml -> unsigned APK + R.java
aapt2 link \
  -o "$BUILD_DIR/app-unsigned.apk" \
  -I "$PLATFORM_JAR" \
  --manifest "$APP_DIR/AndroidManifest.xml" \
  --java "$BUILD_DIR/gen" \
  "$BUILD_DIR/res_compiled/resources.zip"

# 5. Compile Java sources -> bytecode (Java 11 target for Android D8)
find "$APP_DIR/src" "$BUILD_DIR/gen" -name "*.java" > "$BUILD_DIR/sources.txt"
javac --release 11 \
  -classpath "$PLATFORM_JAR" \
  -d "$BUILD_DIR/obj" \
  @"$BUILD_DIR/sources.txt"

# 6. Dex bytecode -> classes.dex (minSdk 24)
CLASS_FILES=()
while IFS= read -r f; do
  CLASS_FILES+=("$f")
done < <(find "$BUILD_DIR/obj" -name "*.class")

d8 --min-api 24 --lib "$PLATFORM_JAR" --output "$BUILD_DIR/dex" "${CLASS_FILES[@]}"

# 7. Package classes.dex into APK
cp "$BUILD_DIR/app-unsigned.apk" "$BUILD_DIR/app-unaligned.apk"
zip -j -q "$BUILD_DIR/app-unaligned.apk" "$BUILD_DIR/dex/classes.dex"

# 8. Align & sign APK (v1 + v2 + v3 signatures for Android 7–15 compatibility)
zipalign -p -f 4 "$BUILD_DIR/app-unaligned.apk" "$BUILD_DIR/app-aligned.apk"
apksigner sign \
  --v1-signing-enabled true \
  --v2-signing-enabled true \
  --v3-signing-enabled true \
  --ks "$KEYSTORE" \
  --ks-key-alias anyichuks_agent \
  --ks-pass "pass:$PASS" \
  --key-pass "pass:$PASS" \
  --out "$OUT_DIR/AnyichuksAgent.apk" \
  "$BUILD_DIR/app-aligned.apk"

# 9. Verify APK signature
apksigner verify --verbose "$OUT_DIR/AnyichuksAgent.apk"
ls -lh "$OUT_DIR/AnyichuksAgent.apk"
