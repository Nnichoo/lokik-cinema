#!/bin/sh
# Tes frontend Java. Tanpa pilihan: hanya tes model.
# Tes aplikasi membuat akun dan pesanan, jadi arahkan ke server dengan database percobaan:
#   ./uji.sh http://127.0.0.1:8125/api email-petugas email-admin kata-sandi
cd "$(dirname "$0")" || exit 1
mkdir -p build/uji
javac --release 11 -Xlint:all -encoding UTF-8 -d build/uji $(find src -name "*.java") || exit 1
java -cp build/uji:src/main/resources lokik.UjiModel || exit 1
[ -z "$1" ] && exit 0
exec java -Dlokik.databasePercobaan=ya -Dlokik.api="$1" -Dlokik.petugas="$2" -Dlokik.admin="$3" -Dlokik.sandi="$4" \
    -cp build/uji:src/main/resources lokik.ui.UjiAplikasi
