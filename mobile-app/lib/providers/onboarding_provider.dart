import 'dart:async';
import 'package:flutter/material.dart';
import '../core/constants/app_strings.dart';
import '../core/utils/hindi_number_converter.dart';
import '../services/api_service.dart';
import '../services/stt_service.dart';
import '../services/tts_service.dart';
import 'auth_provider.dart';

enum OnboardingStepState {
  speakingQuestion,
  listeningAnswer,
  confirmingAnswer,
  processing,
  manualFallback,
  completed,
  failed,
}

class OnboardingProvider extends ChangeNotifier {
  final TtsService _tts = TtsService();
  final SttService _stt = SttService();
  final ApiService _apiService = ApiService();

  int _currentQuestionIndex = 0;
  OnboardingStepState _state = OnboardingStepState.speakingQuestion;

  String _currentSpokenText = '';
  String _pendingAnswer = '';
  int _retryCount = 0;
  double _soundLevel = 0.0;
  bool _isAutoFlowActive = false;
  Timer? _silenceTimer;
  String? _submissionError;

  // Optional AuthProvider so a successful save can refresh the local profile
  // cache without firing a second API round-trip.
  AuthProvider? _auth;
  void attachAuth(AuthProvider auth) => _auth = auth;

  final Map<String, dynamic> _answers = {};

  // Getters
  int get currentQuestionIndex => _currentQuestionIndex;
  int get totalQuestions => AppStrings.onboardingQuestions.length;
  OnboardingStepState get state => _state;
  String get currentSpokenText => _currentSpokenText;
  String get pendingAnswer => _pendingAnswer;
  double get soundLevel => _soundLevel;
  String? get submissionError => _submissionError;
  Map<String, dynamic> get answers => _answers;

  Map<String, dynamic> get currentQuestion =>
      AppStrings.onboardingQuestions[_currentQuestionIndex];

  void _cancelSilenceTimer() {
    _silenceTimer?.cancel();
    _silenceTimer = null;
  }

  /// Start the voice onboarding sequence
  Future<void> startVoiceOnboarding() async {
    _cancelSilenceTimer();
    _currentQuestionIndex = 0;
    _answers.clear();
    _isAutoFlowActive = true;
    _retryCount = 0;

    // Pre-warm STT while welcome greeting plays
    _stt.init();

    // Speak welcome greeting first
    _state = OnboardingStepState.speakingQuestion;
    notifyListeners();

    await _tts.speak(
      AppStrings.onboardingWelcome,
      onComplete: () {
        if (_isAutoFlowActive) {
          askCurrentQuestion();
        }
      },
    );
  }

  /// Speak the current question via TTS
  Future<void> askCurrentQuestion() async {
    if (!_isAutoFlowActive) return;

    _cancelSilenceTimer();
    await _stt.stop();

    _state = OnboardingStepState.speakingQuestion;
    _currentSpokenText = '';
    _pendingAnswer = '';
    notifyListeners();

    final qText = currentQuestion['questionHi'] as String;
    await _tts.speak(
      qText,
      onComplete: () {
        if (_isAutoFlowActive) {
          listenForAnswer();
        }
      },
    );
  }

  /// Listen for the candidate's answer via STT
  Future<void> listenForAnswer() async {
    if (!_isAutoFlowActive) return;

    _cancelSilenceTimer();
    _state = OnboardingStepState.listeningAnswer;
    _currentSpokenText = '';
    notifyListeners();

    const listenWindow = Duration(seconds: 12);

    // Fallback timer in case platform recognizer stalls without status callback.
    // Give a generous grace period so slow speakers are not cut off.
    _silenceTimer = Timer(listenWindow + const Duration(seconds: 2), () {
      if (_isAutoFlowActive &&
          _state == OnboardingStepState.listeningAnswer &&
          _currentSpokenText.trim().isEmpty) {
        handleSilenceRetry();
      }
    });

    await _stt.listen(
      listenDuration: listenWindow,
      pauseFor: const Duration(milliseconds: 1800),
      onResult: (words, isFinal) {
        _currentSpokenText = words;
        if (words.trim().isNotEmpty) {
          _cancelSilenceTimer();
        }
        notifyListeners();

        if (isFinal && words.trim().isNotEmpty) {
          _cancelSilenceTimer();
          _pendingAnswer = words.trim();
          confirmSpokenAnswer(_pendingAnswer);
        }
      },
      onSoundLevel: (level) {
        _soundLevel = level;
        notifyListeners();
      },
      onDoneWithoutResult: () {
        _cancelSilenceTimer();
        if (_isAutoFlowActive &&
            _state == OnboardingStepState.listeningAnswer &&
            _currentSpokenText.trim().isEmpty) {
          handleSilenceRetry();
        }
      },
    );
  }

  /// Immediately submit current partial speech when user taps mic, or retry listening
  Future<void> finishListeningNowOrRetry() async {
    _cancelSilenceTimer();
    if (_currentSpokenText.trim().isNotEmpty) {
      await _stt.finishNow();
    } else {
      await _stt.stop();
      await listenForAnswer();
    }
  }

  /// App repeats: "आपने कहा: X, क्या यह सही है? बोलें 'हाँ' या 'नहीं'"
  Future<void> confirmSpokenAnswer(String rawAnswer) async {
    _cancelSilenceTimer();
    _state = OnboardingStepState.confirmingAnswer;
    notifyListeners();

    final prompt = AppStrings.confirmAnswerPrompt(rawAnswer);
    await _tts.speak(
      prompt,
      onComplete: () {
        if (_isAutoFlowActive) {
          listenForConfirmation();
        }
      },
    );
  }

  /// Listen for "हाँ" or "नहीं"
  Future<void> listenForConfirmation() async {
    if (!_isAutoFlowActive) return;

    _cancelSilenceTimer();
    _currentSpokenText = '';
    notifyListeners();

    const confirmWindow = Duration(seconds: 5);

    _silenceTimer = Timer(confirmWindow + const Duration(milliseconds: 500), () {
      if (_isAutoFlowActive && _state == OnboardingStepState.confirmingAnswer) {
        handleSilenceRetry();
      }
    });

    await _stt.listen(
      listenDuration: confirmWindow,
      pauseFor: const Duration(milliseconds: 800),
      stopEarlyWhen: (words) =>
          HindiNumberConverter.isAffirmative(words) ||
          HindiNumberConverter.isNegative(words),
      onResult: (words, isFinal) {
        _currentSpokenText = words;
        notifyListeners();

        if (isFinal) {
          _cancelSilenceTimer();
          if (HindiNumberConverter.isAffirmative(words)) {
            saveCurrentAnswerAndAdvance(_pendingAnswer);
          } else if (HindiNumberConverter.isNegative(words)) {
            _tts.speak(
              'कोई बात नहीं, कृपया दोबारा बोलिए।',
              onComplete: () {
                if (_isAutoFlowActive) {
                  askCurrentQuestion();
                }
              },
            );
          } else {
            handleSilenceRetry();
          }
        }
      },
      onDoneWithoutResult: () {
        _cancelSilenceTimer();
        if (_isAutoFlowActive && _state == OnboardingStepState.confirmingAnswer) {
          handleSilenceRetry();
        }
      },
    );
  }

  /// Save answer, format numbers if needed, and advance
  Future<void> saveCurrentAnswerAndAdvance(String rawAnswer) async {
    _cancelSilenceTimer();
    await _stt.stop();

    final qId = currentQuestion['id'] as String;
    dynamic formattedVal = rawAnswer;

    // Normalizations based on input type
    if (qId == 'age') {
      formattedVal = HindiNumberConverter.extractNumber(rawAnswer) ?? rawAnswer;
    } else if (qId == 'mobile') {
      formattedVal = HindiNumberConverter.extractMobile(rawAnswer) ?? rawAnswer;
    } else if (qId == 'experience_years') {
      formattedVal = HindiNumberConverter.extractExperience(rawAnswer) ?? rawAnswer;
    } else if (qId == 'expected_salary') {
      formattedVal = HindiNumberConverter.extractNumber(rawAnswer) ?? rawAnswer;
    } else if (qId == 'availability') {
      if (rawAnswer.contains('तुरंत')) formattedVal = 'immediate';
      else if (rawAnswer.contains('15')) formattedVal = '15_days';
      else if (rawAnswer.contains('महीना') || rawAnswer.contains('1')) formattedVal = '1_month';
      else formattedVal = 'flexible';
    } else if (qId == 'gender') {
      if (rawAnswer.contains('महिला') || rawAnswer.contains('औरत')) formattedVal = 'female';
      else if (rawAnswer.contains('पुरुष') || rawAnswer.contains('मर्द') || rawAnswer.contains('आदमी')) formattedVal = 'male';
      else formattedVal = 'other';
    }

    _answers[qId] = formattedVal;
    _retryCount = 0;

    // Move to next question or complete
    if (_currentQuestionIndex < totalQuestions - 1) {
      _currentQuestionIndex++;
      askCurrentQuestion();
    } else {
      completeOnboarding();
    }
  }

  /// If user said nothing or audio failed, retry up to 3 times, then show text fallback
  void handleSilenceRetry() {
    _cancelSilenceTimer();
    _retryCount++;
    if (_retryCount >= 3) {
      _state = OnboardingStepState.manualFallback;
      _tts.speak(AppStrings.fallbackToText);
      notifyListeners();
    } else {
      _tts.speak(
        AppStrings.notHeardRetry,
        onComplete: () {
          if (_isAutoFlowActive) {
            listenForAnswer();
          }
        },
      );
    }
  }

  /// Submit manual text field answer
  void submitManualAnswer(String answer) {
    if (answer.trim().isNotEmpty) {
      saveCurrentAnswerAndAdvance(answer.trim());
    }
  }

  /// Final submission to backend API
  Future<bool> completeOnboarding([AuthProvider? authProvider]) async {
    final auth = authProvider ?? _auth;
    _cancelSilenceTimer();
    _submissionError = null;
    _state = OnboardingStepState.processing;
    notifyListeners();

    await _tts.speak('बहुत बढ़िया! आपका प्रोफाइल तैयार हो रहा है।');

    try {
      final updatedProfile = await _apiService.updateProfile(_answers);
      if (updatedProfile == null) {
        throw Exception('Profile update returned no data');
      }
      // Refresh local cache from the saved model (no extra API call).
      if (auth != null) {
        await auth.setProfileLocal(updatedProfile);
      }
      _state = OnboardingStepState.completed;
      notifyListeners();
      await _tts.speak(
          'बधाई हो! आपका प्रोफाइल सफलता से बन गया है। अब आप अपने हुनर की नौकरियां देख सकते हैं।');
      return true;
    } catch (e) {
      // Surface the failure instead of pretending success and losing answers.
      _submissionError =
          'प्रोफ़ाइल सेव नहीं हो पाई। कृपया इंटरनेट जाँचकर दोबारा कोशिश करें।';
      _state = OnboardingStepState.failed;
      notifyListeners();
      await _tts.speak(
          'माफ़ कीजिए, प्रोफ़ाइल सेव नहीं हो पाई। कृपया दोबारा कोशिश करें।');
      return false;
    }
  }

  /// Retry the final submission after a failure (answers are preserved).
  Future<bool> retrySubmission() => completeOnboarding();

  void stop() {
    _isAutoFlowActive = false;
    _cancelSilenceTimer();
    _tts.stop();
    _stt.stop();
  }
}
