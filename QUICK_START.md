# ⚡ Quick Start - Build EXE & APK

## 🪟 Windows EXE (5 minutes)

```bash
# 1. Clone repo
git clone https://github.com/xyzpeter99-dotcom/ssgms.git
cd ssgms

# 2. Install dependencies
npm install

# 3. Build EXE (Choose one):

# Option A: PowerShell (Windows)
cd build
powershell -ExecutionPolicy Bypass -File windows-setup.ps1

# Option B: Command line (any OS)
npm run build-windows

# 4. Find your EXE
# → dist/SSGMS Setup.exe
```

**Done!** Share `dist/SSGMS Setup.exe` with users. They can run it directly.

---

## 📱 Android APK (10 minutes)

### Prerequisites
```bash
# Install JDK 11+
# Install Android Studio
# Set environment variables:

# Windows (PowerShell as Admin):
[Environment]::SetEnvironmentVariable("ANDROID_SDK_ROOT", "C:\Android\sdk", "User")

# Mac/Linux:
export ANDROID_SDK_ROOT=$HOME/Android/Sdk
```

### Build APK
```bash
# 1. Clone repo
git clone https://github.com/xyzpeter99-dotcom/ssgms.git
cd ssgms

# 2. Install dependencies
npm install
npm install --save @capacitor/core @capacitor/cli @capacitor/android

# 3. Initialize Capacitor (first time only)
npx cap init "SSGMS" "com.nalikule.ssgms"
npx cap add android

# 4. Build APK
bash build/android-build.sh

# 5. Find your APK
# → android/app/build/outputs/apk/debug/app-debug.apk
```

**Done!** Share `app-debug.apk` with testers or upload to Google Play Store.

---

## 📋 File Structure After Build

```
ssgms/
├── dist/
│   └── SSGMS Setup.exe          ← Windows installer
├── android/
│   └── app/build/outputs/
│       ├── apk/debug/
│       │   └── app-debug.apk    ← Android debug APK
│       └── bundle/release/
│           └── app-release.aab  ← For Google Play
├── build/
│   ├── index.html
│   └── (all production files)
└── electron/
    └── main.js
```

---

## ✅ Verification

### Test Windows EXE
```bash
npm run electron-dev
# Opens app in Electron window
```

### Test Android APK
```bash
# Connect phone via USB with USB Debugging enabled
adb install android/app/build/outputs/apk/debug/app-debug.apk
```

---

## 🐛 Common Issues

| Issue | Fix |
|-------|-----|
| `npm: command not found` | Install Node.js from nodejs.org |
| `ANDROID_SDK_ROOT not set` | See Prerequisites section |
| `Port 3000 already in use` | Kill the process using `lsof -i :3000` or `netstat` |
| APK won't install | Enable "Install from unknown sources" on Android |

---

## 📚 Full Documentation
See `BUILD_GUIDE.md` for detailed setup and troubleshooting.