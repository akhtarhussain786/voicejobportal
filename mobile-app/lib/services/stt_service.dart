import 'package:speech_to_text/speech_to_text.dart';

class SttService {
  static final SttService _instance = SttService._internal();
  factory SttService() => _instance;
  SttService._internal();

  final SpeechToText _speechToText = SpeechToText();
  bool _isInitialized = false;
  bool _isListening = false;

  bool get isListening => _isListening;
  bool get isAvailable => _isInitialized;

  Future<bool> init() async {
    if (_isInitialized) return true;
    try {
      _isInitialized = await _speechToText.initialize(
        onError: (val) {
          _isListening = false;
        },
        onStatus: (status) {
          if (status == 'done' || status == 'notListening') {
            _isListening = false;
          }
        },
      );
      return _isInitialized;
    } catch (e) {
      _isInitialized = false;
      return false;
    }
  }

  /// Start voice recognition with Hindi locale (hi_IN)
  Future<void> listen({
    required Function(String recognizedWords, bool isFinal) onResult,
    Function(double soundLevel)? onSoundLevel,
    Duration listenDuration = const Duration(seconds: 10),
    Duration pauseFor = const Duration(seconds: 3),
  }) async {
    if (!_isInitialized) {
      final available = await init();
      if (!available) return;
    }

    if (_isListening) {
      await stop();
    }

    _isListening = true;
    await _speechToText.listen(
      localeId: 'hi_IN', // Hindi India speech recognition
      listenMode: ListenMode.confirmation,
      listenFor: listenDuration,
      pauseFor: pauseFor,
      partialResults: true,
      onSoundLevelChange: onSoundLevel,
      onResult: (result) {
        onResult(result.recognizedWords, result.finalResult);
        if (result.finalResult) {
          _isListening = false;
        }
      },
    );
  }

  /// Stop listening manually
  Future<void> stop() async {
    if (_isListening) {
      _isListening = false;
      await _speechToText.stop();
    }
  }
}
