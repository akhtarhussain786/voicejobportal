import 'package:flutter/material.dart';
import '../core/theme/app_theme.dart';
import '../services/tts_service.dart';

class SpeakerButton extends StatefulWidget {
  final String textToSpeak;
  final double size;
  final Color? color;

  const SpeakerButton({
    super.key,
    required this.textToSpeak,
    this.size = 28.0,
    this.color,
  });

  @override
  State<SpeakerButton> createState() => _SpeakerButtonState();
}

class _SpeakerButtonState extends State<SpeakerButton> {
  final TtsService _tts = TtsService();
  bool _isPlaying = false;

  void _toggleSpeak() async {
    if (_isPlaying) {
      await _tts.stop();
      setState(() => _isPlaying = false);
    } else {
      setState(() => _isPlaying = true);
      await _tts.speak(
        widget.textToSpeak,
        onComplete: () {
          if (mounted) {
            setState(() => _isPlaying = false);
          }
        },
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    return InkWell(
      onTap: _toggleSpeak,
      borderRadius: BorderRadius.circular(24),
      child: Container(
        padding: const EdgeInsets.all(8),
        decoration: BoxDecoration(
          color: _isPlaying
              ? AppTheme.secondary.withValues(alpha: 0.2)
              : (widget.color ?? AppTheme.primary).withValues(alpha: 0.1),
          shape: BoxShape.circle,
        ),
        child: Icon(
          _isPlaying ? Icons.volume_up_rounded : Icons.volume_down_rounded,
          color: _isPlaying ? AppTheme.secondary : (widget.color ?? AppTheme.primary),
          size: widget.size,
        ),
      ),
    );
  }
}
