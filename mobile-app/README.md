# रोज़गार वाणी (Rozgar Vaani) - Voice-First Job Portal Mobile App

A **Hindi-first mobile application** developed in Flutter for blue-collar and skilled vocational job seekers across Bihar. The app operates with voice-first principles, guiding candidates through spoken Hindi interactions for onboarding, job discovery, voice search, and one-tap voice applications, backed by offline-first caching.

Consumes the PHP REST API at `/api/v1/`.

---

## 📱 Features

1. **Voice Onboarding (Core Feature)**:
   - Welcomes the user with voice narration: *"नमस्ते! रोज़गार वाणी में आपका स्वागत है..."*.
   - Asks 14 profile questions one by one via TTS (`flutter_tts` in `hi-IN`).
   - Candidate speaks answers via Speech-to-Text (`speech_to_text` in `hi_IN`).
   - Spoken words appear in real-time in large font on screen.
   - Confirmation cycle: *"आपने कहा: X, क्या यह सही है? बोलिए हाँ या नहीं।"*
   - If user says *नहीं*, asks again. If silence persists after 3 retries, falls back to a clean manual text input modal.
   - Full verbal Hindi number conversion: Converts Devanagari digits (`०-९`), spoken digits (*"नौ आठ सात छह..."*), word numbers (*"पच्चीस"*, *"बीस हज़ार"*), and fractions (*"साढ़े चार साल"*, *"डेढ़ साल"*).

2. **Mobile + OTP Authentication**:
   - Speak or type 10-digit mobile number.
   - Enter 6-digit OTP (Dev OTP: `123456`).
   - Securely persists JWT Bearer token in `SharedPreferences`.

3. **Matched Jobs Feed**:
   - Automatically prioritizes jobs matching the candidate's verified skill (e.g., Driver) and city (e.g., Patna).
   - High-contrast cards with large trade icons, bold salary callouts, and minimal text.
   - **Speaker Button**: Tap to hear complete job details read aloud in Hindi.

4. **Natural Hindi Voice Search**:
   - Floating mic button: speak queries like *"पटना में ड्राइवर का काम चाहिए"* or *"गया में सुरक्षा गार्ड की नौकरी"*.
   - `VoiceSearchParser` automatically parses trade skill and Bihar city and filters the feed in real-time.

5. **Voice Application**:
   - Tap any job card or button -> dialog speaks: *"क्या आप इस काम के लिए आवेदन करना चाहते हैं? बोलिए हाँ या नहीं"*.
   - Confirm by voice (*"हाँ"*) or one tap.

6. **My Applications**:
   - Lists submitted applications with clear status badges: *आवेदन भेजा गया (Applied)*, *शॉर्टलिस्ट हुआ (Shortlisted)*, *नौकरी मिल गई 🎉 (Hired)*, *स्वीकार नहीं हुआ (Rejected)*.
   - Speaker button reads status aloud.

7. **Voice-Assisted Profile**:
   - Listen to full profile summary.
   - Re-run voice onboarding anytime to update credentials.
   - Adjust speech playback speed (calm to fast).

8. **Offline-First Mode & Sync Queue**:
   - Local SQLite caching of jobs for browsing without network.
   - If user applies while offline, application is queued in local SQLite (`voicejobportal_offline.db`) and automatically synchronized once internet connectivity resumes.

9. **Bilingual Support**:
   - Default: Hindi (`hi-IN`).
   - Quick toggle pill to English (`en`).

---

## 📁 Folder Structure

```text
mobile-app/
├── android/
│   └── app/
│       └── src/
│           └── main/
│               └── AndroidManifest.xml   # Audio, Internet & Android 11+ STT/TTS queries
├── lib/
│   ├── core/
│   │   ├── constants/
│   │   │   ├── api_constants.dart        # Configurable API endpoints & base URL
│   │   │   └── app_strings.dart          # 14 Hindi onboarding questions & UI strings
│   │   ├── theme/
│   │   │   └── app_theme.dart            # High-contrast Emerald palette & large fonts
│   │   └── utils/
│   │       ├── hindi_number_converter.dart # Devanagari & Hindi words to numeric digits
│   │       └── voice_search_parser.dart   # Natural language voice query parser
│   ├── models/
│   │   ├── user_model.dart               # User credentials & role
│   │   ├── seeker_profile_model.dart     # 14 candidate fields & TTS summary builder
│   │   ├── job_model.dart                # Job posting, salary formatting & narration
│   │   ├── application_model.dart        # Candidate applications & status in Hindi
│   │   └── category_model.dart           # Categories & Bihar cities
│   ├── services/
│   │   ├── api_service.dart              # Dio HTTP client with JWT Bearer interceptor
│   │   ├── tts_service.dart              # FlutterTTS engine (hi-IN voice)
│   │   ├── stt_service.dart              # SpeechToText engine (hi_IN recognition)
│   │   ├── storage_service.dart          # SharedPreferences persistence
│   │   └── offline_service.dart          # SQLite cache & offline application queue
│   ├── providers/
│   │   ├── auth_provider.dart            # Auth state, OTP verify, profile sync
│   │   ├── onboarding_provider.dart      # 14-step voice interview state machine
│   │   ├── job_provider.dart             # Job matching, voice search, apply, offline
│   │   └── locale_provider.dart          # Hindi/English language toggle
│   ├── screens/
│   │   ├── splash_screen.dart            # Auth & onboarding router
│   │   ├── auth/
│   │   │   ├── login_screen.dart         # Speak or type mobile number
│   │   │   └── otp_screen.dart           # Speak or type 6-digit OTP
│   │   ├── onboarding/
│   │   │   └── voice_onboarding_screen.dart # Core 14-question voice interview
│   │   ├── home/
│   │   │   └── home_screen.dart          # Matched feed & voice search
│   │   ├── jobs/
│   │   │   └── job_detail_screen.dart    # Full job specs & voice apply
│   │   ├── applications/
│   │   │   └── applications_screen.dart  # Application statuses with TTS
│   │   └── profile/
│   │       └── profile_screen.dart       # Seeker bio & voice edit
│   ├── widgets/
│   │   ├── voice_mic_button.dart         # Large pulsing microphone button
│   │   ├── speaker_button.dart           # Interactive TTS play/pause icon
│   │   ├── job_card.dart                 # High-contrast job card with skill icon
│   │   ├── voice_confirmation_dialog.dart # "हाँ/नहीं" confirmation modal
│   │   └── language_selector.dart        # Hindi/English toggle pill
│   └── main.dart                         # MultiProvider bootstrap & app entry
├── test/
│   ├── voice_logic_test.dart             # Flutter test suite
│   └── run_voice_tests.dart              # Standalone unit test runner (17 assertions)
├── pubspec.yaml                          # Flutter package dependencies
└── README.md
```

---

## ⚙️ Setup & Running

### 1. Configure Backend Endpoint
In `lib/core/constants/api_constants.dart`:
- **Android Emulator**: `http://10.0.2.2/backend/api/v1` (Default)
- **Physical Device**: Set your development machine's local IP, e.g. `http://192.168.1.5/backend/api/v1`
- **cPanel Production**: `https://yourdomain.com/backend/api/v1`

### 2. Install Packages
```bash
cd mobile-app
flutter pub get
```

### 3. Run Voice Logic Tests
Run the standalone unit test suite to verify Hindi numbers, Devanagari numerals, and voice query parsing:
```bash
dart test/run_voice_tests.dart
```

### 4. Run the App
```bash
flutter run
```

---

## 🔒 Android Permissions Configured

In `android/app/src/main/AndroidManifest.xml`:
- `RECORD_AUDIO`: Voice input for STT.
- `INTERNET` & `ACCESS_NETWORK_STATE`: Communication with backend API.
- `queries` block for `android.speech.RecognitionService` (Google Voice Typing) and `android.intent.action.TTS_SERVICE` (Google Speech Services), ensuring full compatibility with Android 11, 12, 13, and 14+.
