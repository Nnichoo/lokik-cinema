@echo off
rem Kompilasi lalu buka aplikasi (Windows). Butuh JDK 11 atau lebih baru.
cd /d "%~dp0"
where javac >nul 2>nul || (echo JDK belum terpasang. Pasang JDK 11 atau lebih baru. & pause & exit /b 1)
if not exist build mkdir build
javac --release 11 -encoding UTF-8 -sourcepath src\main\java -d build src\main\java\lokik\Main.java || (pause & exit /b 1)
java -cp "build;src\main\resources" lokik.Main || pause
