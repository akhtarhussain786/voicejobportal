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

  String? _resolvedLocaleId;
  String? _resolvedEnglishLocaleId;
  String? _lastErrorMessage;

  String? get resolvedLocaleId => _resolvedLocaleId;
  String? get lastErrorMessage => _lastErrorMessage;

  int _sessionId = 0;
  bool _sessionCompleted = false;
  String _lastWords = '';
  Function(String recognizedWords, bool isFinal)? _activeOnResult;
  VoidCallback? _activeOnDoneWithoutResult;
  Function(String message)? _activeOnError;

  bool get isListening => _isListening;
  bool get isAvailable => _isInitialized;

  Future<bool> init() {
    if (_isInitialized) return Future.value(true);
    _initFuture ??= _performInit();
    return _initFuture!;
  }

  Future<bool> _performInit() async {
    _lastErrorMessage = null;
    try {
      _isInitialized = await _speechToText.initialize(
        finalTimeout: const Duration(seconds: 2),
        options: [SpeechToText.androidNoBluetooth],
        onError: (val) {
          if (kDebugMode) {
            debugPrint('[STT] error: ${val.errorMsg} (permanent: ${val.permanent})');
          }
          _isListening = false;
          final msg = _mapErrorToFriendlyMessage(val.errorMsg);
          _lastErrorMessage = msg;
          if (!_sessionCompleted) {
            _sessionCompleted = true;
            _activeOnError?.call(msg);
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
      if (_isInitialized) {
        await _resolveLocales();
      } else {
        _initFuture = null;
        final hasPerm = await _speechToText.hasPermission;
        _lastErrorMessage = hasPerm
            ? 'इस डिवाइस पर वॉइस पहचान उपलब्ध नहीं है। (Speech recognition unavailable)'
            : 'माइक्रोफ़ोन की अनुमति नहीं मिली। कृपया Settings से Mic permission दें।';
      }
      return _isInitialized;
    } catch (e) {
      _isInitialized = false;
      _initFuture = null;
      _lastErrorMessage =
          'वॉइस सेवा शुरू करने में समस्या हुई। कृपया दोबारा कोशिश करें।';
      return false;
    }
  }

  String _mapErrorToFriendlyMessage(String errorMsg) {
    final lower = errorMsg.toLowerCase();
    if (lower.contains('permission')) {
      return 'माइक्रोफ़ोन की अनुमति नहीं मिली। कृपया Settings से Mic permission दें।';
    }
    if (lower.contains('network')) {
      return 'इंटरनेट कनेक्शन की समस्या है। कृपया नेटवर्क जांचें।';
    }
    if (lower.contains('no_match') || lower.contains('speech_timeout')) {
      return 'आवाज़ साफ़ नहीं सुनाई दी। कृपया माइक के पास साफ़ बोलें।';
    }
    if (lower.contains('busy')) {
      return 'माइक्रोफ़ोन अभी व्यस्त है। कृपया एक पल बाद कोशिश करें।';
    }
    return 'आवाज़ पहचानने में समस्या हुई। कृपया पुनः प्रयास करें।';
  }

  /// Pick best Hindi & English locales supported by the device.
  Future<void> _resolveLocales() async {
    try {
      final locales = await _speechToText.locales();
      String norm(String s) => s.toLowerCase().replaceAll('-', '_');

      for (final l in locales) {
        if (norm(l.localeId) == 'hi_in') {
          _resolvedLocaleId = l.localeId;
          break;
        }
      }
      if (_resolvedLocaleId == null) {
        for (final l in locales) {
          if (norm(l.localeId).startsWith('hi')) {
            _resolvedLocaleId = l.localeId;
            break;
          }
        }
      }
      for (final l in locales) {
        if (norm(l.localeId) == 'en_in') {
          _resolvedEnglishLocaleId = l.localeId;
          break;
        }
      }
      if (_resolvedEnglishLocaleId == null) {
        for (final l in locales) {
          if (norm(l.localeId).startsWith('en')) {
            _resolvedEnglishLocaleId = l.localeId;
            break;
          }
        }
      }
      if (_resolvedLocaleId == null) {
        final sys = await _speechToText.systemLocale();
        _resolvedLocaleId = sys?.localeId;
      }

      if (kDebugMode) {
        debugPrint('[STT] resolved hi=${_resolvedLocaleId ?? "(default)"} en=${_resolvedEnglishLocaleId ?? "(default)"}');
      }
    } catch (e) {
      if (kDebugMode) debugPrint('[STT] locale resolution failed: $e');
    }
  }

  /// Start voice recognition. [localePreference] can be 'hi' (default, handles Hindi/Hinglish) or 'en'.
  Future<void> listen({
    required Function(String recognizedWords, bool isFinal) onResult,
    Function(double soundLevel)? onSoundLevel,
    bool Function(String words)? stopEarlyWhen,
    VoidCallback? onDoneWithoutResult,
    Function(String message)? onError,
    String localePreference = 'hi',
    ListenMode listenMode = ListenMode.confirmation,
    Duration listenDuration = const Duration(seconds: 7),
    Duration pauseFor = const Duration(milliseconds: 1100),
  }) async {
    await TtsService().stop();

    if (!_isInitialized) {
      final available = await init();
      if (!available) {
        onError?.call(_lastErrorMessage ??
            'माइक्रोफ़ोन या वॉइस सेवा उपलब्ध नहीं है।');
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
    _lastErrorMessage = null;
    _activeOnResult = onResult;
    _activeOnDoneWithoutResult = onDoneWithoutResult;
    _activeOnError = onError;
    _isListening = true;

    final targetLocale = localePreference == 'en'
        ? (_resolvedEnglishLocaleId ?? _resolvedLocaleId)
        : _resolvedLocaleId;

    await _speechToText.listen(
      localeId: targetLocale,
      listenFor: listenDuration,
      pauseFor: pauseFor,
      listenOptions: SpeechListenOptions(
        listenMode: listenMode,
        partialResults: true,
        cancelOnError: false,
        autoPunctuation: false,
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
    _activeOnError = null;
    if (_isListening) {
      _isListening = false;
      await _speechToText.cancel();
    }
  }
}
