import 'package:flutter_tts/flutter_tts.dart';
import 'storage_service.dart';

class TtsService {
  static final TtsService _instance = TtsService._internal();
  factory TtsService() => _instance;
  TtsService._internal();

  final FlutterTts _flutterTts = FlutterTts();
  bool _isSpeaking = false;
  Function()? onSpeakingDone;

  bool get isSpeaking => _isSpeaking;

  Future<void> init() async {
    // Set Hindi (India) voice
    await _flutterTts.setLanguage("hi-IN");
    final rate = StorageService.getVoiceSpeed();
    await _flutterTts.setSpeechRate(rate); // ~0.48 is clear and steady for rural users
    await _flutterTts.setVolume(1.0);
    await _flutterTts.setPitch(1.0);

    _flutterTts.setStartHandler(() {
      _isSpeaking = true;
    });

    _flutterTts.setCompletionHandler(() {
      _isSpeaking = false;
      if (onSpeakingDone != null) {
        onSpeakingDone!();
      }
    });

    _flutterTts.setErrorHandler((msg) {
      _isSpeaking = false;
    });

    _flutterTts.setCancelHandler(() {
      _isSpeaking = false;
    });
  }

  /// Speak Hindi or English text aloud
  Future<void> speak(String text, {Function()? onComplete}) async {
    if (_isSpeaking) {
      await stop();
    }
    onSpeakingDone = onComplete;
    _isSpeaking = true;
    await _flutterTts.speak(text);
  }

  /// Stop ongoing speech playback
  Future<void> stop() async {
    onSpeakingDone = null;
    if (_isSpeaking) {
      _isSpeaking = false;
      await _flutterTts.stop();
    }
  }

  /// Pause ongoing speech
  Future<void> pause() async {
    _isSpeaking = false;
    await _flutterTts.pause();
  }
}
