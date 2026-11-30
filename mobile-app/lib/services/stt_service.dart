import 'package:flutter/foundation.dart';
import 'package:speech_to_text/speech_to_text.dart';
import 'tts_service.dart';

class SttService {
  static final SttService _instance = SttService._internal();
  factory SttService() => _instance;
  SttService._internal();

  final SpeechToText _speechToText = SpeechToText();
  bool _isInitialized = false;
  bool _isListening = false;
  Future<bool>? _initFuture;

  int _sessionId = 0;
  bool _sessionCompleted = false;
  String _lastWords = '';
  Function(String recognizedWords, bool isFinal)? _activeOnResult;
  VoidCallback? _activeOnDoneWithoutResult;

  bool get isListening => _isListening;
  bool get isAvailable => _isInitialized;

  Future<bool> init() {
    if (_isInitialized) return Future.value(true);
    _initFuture ??= _performInit();
    return _initFuture!;
  }

  Future<bool> _performInit() async {
    try {
      _isInitialized = await _speechToText.initialize(
        finalTimeout: const Duration(milliseconds: 350),
        options: [SpeechToText.androidNoBluetooth],
        onError: (val) {
          _isListening = false;
          if (!_sessionCompleted) {
            _sessionCompleted = true;
            _activeOnDoneWithoutResult?.call();
          }
        },
        onStatus: (status) {
          if (status == 'done' || status == 'notListening') {
            _isListening = false;
            if (status == 'done' && !_sessionCompleted) {
              _sessionCompleted = true;
              final trimmed = _lastWords.trim();
              if (trimmed.isNotEmpty && _activeOnResult != null) {
                _activeOnResult!(trimmed, true);
              } else {
                _activeOnDoneWithoutResult?.call();
              }
            }
          }
        },
      );
      if (!_isInitialized) {
        _initFuture = null;
      }
      return _isInitialized;
    } catch (e) {
      _isInitialized = false;
      _initFuture = null;
      return false;
    }
  }

  /// Start voice recognition with Hindi locale (hi_IN)
  Future<void> listen({
    required Function(String recognizedWords, bool isFinal) onResult,
    Function(double soundLevel)? onSoundLevel,
    bool Function(String words)? stopEarlyWhen,
    VoidCallback? onDoneWithoutResult,
    ListenMode listenMode = ListenMode.confirmation,
    Duration listenDuration = const Duration(seconds: 7),
    Duration pauseFor = const Duration(milliseconds: 1100),
  }) async {
    // Stop TTS immediately so the microphone does not pick up app speech
    await TtsService().stop();

    if (!_isInitialized) {
      final available = await init();
      if (!available) {
        onDoneWithoutResult?.call();
        return;
      }
    }

    if (_isListening) {
      await _speechToText.cancel();
      _isListening = false;
    }

    final currentSession = ++_sessionId;
    _sessionCompleted = false;
    _lastWords = '';
    _activeOnResult = onResult;
    _activeOnDoneWithoutResult = onDoneWithoutResult;
    _isListening = true;

    await _speechToText.listen(
      localeId: 'hi_IN', // Hindi India speech recognition
      listenFor: listenDuration,
      pauseFor: pauseFor,
      listenOptions: SpeechListenOptions(
        listenMode: listenMode,
        partialResults: true,
        cancelOnError: true,
      ),
      onSoundLevelChange: onSoundLevel,
      onResult: (result) {
        if (currentSession != _sessionId || _sessionCompleted) return;

        final words = result.recognizedWords;
        _lastWords = words;

        if (!result.finalResult &&
            stopEarlyWhen != null &&
            words.trim().isNotEmpty &&
            stopEarlyWhen(words)) {
          _sessionCompleted = true;
          _isListening = false;
          onResult(words, true);
          _speechToText.cancel();
          return;
        }

        if (result.finalResult) {
          _sessionCompleted = true;
          _isListening = false;
        }

        onResult(words, result.finalResult);
      },
    );
  }

  /// Immediately finalize current partial speech if available, otherwise stop
  Future<void> finishNow() async {
    if (!_isListening) return;
    _isListening = false;
    final trimmed = _lastWords.trim();
    if (!_sessionCompleted && trimmed.isNotEmpty && _activeOnResult != null) {
      _sessionCompleted = true;
      final cb = _activeOnResult!;
      await _speechToText.cancel();
      cb(trimmed, true);
      return;
    }
    _sessionCompleted = true;
    await _speechToText.stop();
  }

  /// Stop listening manually
  Future<void> stop() async {
    _sessionId++;
    _sessionCompleted = true;
    _activeOnResult = null;
    _activeOnDoneWithoutResult = null;
    if (_isListening) {
      _isListening = false;
      await _speechToText.cancel();
    }
  }
}
