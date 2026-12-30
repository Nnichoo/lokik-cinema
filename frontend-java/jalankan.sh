#!/bin/sh
# Kompilasi lalu buka aplikasi (macOS dan Linux). Butuh JDK 11 atau lebih baru.
cd "$(dirname "$0")" || exit 1
command -v javac >/dev/null || { echo "JDK belum terpasang. Pasang JDK 11 atau lebih baru."; exit 1; }
mkdir -p build
javac --release 11 -encoding UTF-8 -sourcepath src/main/java -d build src/main/java/lokik/Main.java || exit 1
exec java -cp build:src/main/resources lokik.Main
