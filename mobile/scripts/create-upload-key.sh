#!/usr/bin/env bash
# Creates the ASR upload keystore OUTSIDE the repository (see docs/mobile.md, "Keystore custody"):
#   ~/.local/share/asr-toolchain/android/keys/asr-upload.jks
#   ~/.local/share/asr-toolchain/android/keys/asr-upload.properties   (storeFile, storePassword, keyAlias, keyPassword)
# Refuses to overwrite an existing key. Prints the SHA-256 fingerprint for ASR_ANDROID_SHA256 (App Links).
#
# Usage: bash mobile/scripts/create-upload-key.sh
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
# shellcheck source=scripts/android-env.sh
source "$SCRIPT_DIR/../../scripts/android-env.sh"

KEYS="$ASR_ANDROID_ROOT/keys"
STORE="$KEYS/asr-upload.jks"
PROPERTIES="$KEYS/asr-upload.properties"
ALIAS="asr-upload"
DNAME="${ASR_KEYSTORE_DNAME:-CN=ASR, O=Universite de Ghardaia, C=DZ}"

if [ -e "$STORE" ] || [ -e "$PROPERTIES" ]; then
    echo "An upload key already exists in $KEYS; refusing to overwrite it." >&2
    exit 1
fi

mkdir -p "$KEYS"
chmod 700 "$KEYS"
umask 077

# PKCS12 uses one password for the store and the key.
PASSWORD="$(openssl rand -base64 32)"
export ASR_KEYSTORE_PASSWORD="$PASSWORD" # passed through the environment, never on the command line

keytool -genkeypair -v -storetype PKCS12 -keyalg RSA -keysize 4096 -validity 10000 \
    -alias "$ALIAS" -keystore "$STORE" -dname "$DNAME" \
    -storepass:env ASR_KEYSTORE_PASSWORD -keypass:env ASR_KEYSTORE_PASSWORD >/dev/null 2>&1

cat > "$PROPERTIES" <<EOF
storeFile=$STORE
storePassword=$PASSWORD
keyAlias=$ALIAS
keyPassword=$PASSWORD
EOF
chmod 600 "$STORE" "$PROPERTIES"

echo "Upload key created: $STORE"
echo "Properties file:    $PROPERTIES"
echo "Back up BOTH files offline, in two separate places. Never commit them."
keytool -list -v -keystore "$STORE" -storepass:env ASR_KEYSTORE_PASSWORD -alias "$ALIAS" | grep -E "SHA256:"
