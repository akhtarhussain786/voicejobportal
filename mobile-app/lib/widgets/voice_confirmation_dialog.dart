import 'package:flutter/material.dart';
import '../core/theme/app_theme.dart';
import '../core/utils/hindi_number_converter.dart';
import '../models/job_model.dart';
import '../services/stt_service.dart';
import '../services/tts_service.dart';

class VoiceConfirmationDialog extends StatefulWidget {
  final JobModel job;
  final VoidCallback onConfirm;
  final VoidCallback onCancel;

  const VoiceConfirmationDialog({
    super.key,
    required this.job,
    required this.onConfirm,
    required this.onCancel,
  });

  @override
  State<VoiceConfirmationDialog> createState() => _VoiceConfirmationDialogState();
}

class _VoiceConfirmationDialogState extends State<VoiceConfirmationDialog> {
  final TtsService _tts = TtsService();
  final SttService _stt = SttService();
  String _spokenFeedback = '';
  bool _isListening = false;

  @override
  void initState() {
    super.initState();
    _startVoiceConfirmation();
  }

  void _startVoiceConfirmation() async {
    final prompt =
        'क्या आप ${widget.job.companyName ?? "कंपनी"} में ${widget.job.title} के काम के लिए आवेदन करना चाहते हैं? बोलिए हाँ या नहीं।';

    await _tts.speak(
      prompt,
      onComplete: () {
        _listenForAnswer();
      },
    );
  }

  void _listenForAnswer() async {
    if (!mounted) return;
    setState(() => _isListening = true);

    await _stt.listen(
      listenDuration: const Duration(seconds: 5),
      pauseFor: const Duration(milliseconds: 800),
      stopEarlyWhen: (words) =>
          HindiNumberConverter.isAffirmative(words) ||
          HindiNumberConverter.isNegative(words),
      onResult: (words, isFinal) {
        if (!mounted) return;
        setState(() => _spokenFeedback = words);

        if (isFinal) {
          setState(() => _isListening = false);
          if (HindiNumberConverter.isAffirmative(words)) {
            widget.onConfirm();
          } else if (HindiNumberConverter.isNegative(words)) {
            widget.onCancel();
          }
        }
      },
      onDoneWithoutResult: () {
        if (mounted) {
          setState(() => _isListening = false);
        }
      },
    );
  }

  @override
  void dispose() {
    _tts.stop();
    _stt.stop();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return AlertDialog(
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(20)),
      title: Row(
        children: [
          Container(
            padding: const EdgeInsets.all(8),
            decoration: BoxDecoration(
              color: AppTheme.primary.withValues(alpha: 0.12),
              shape: BoxShape.circle,
            ),
            child: const Icon(Icons.record_voice_over_rounded, color: AppTheme.primary),
          ),
          const SizedBox(width: 12),
          const Expanded(
            child: Text(
              'आवेदन की पुष्टि',
              style: TextStyle(fontWeight: FontWeight.bold, fontSize: 20),
            ),
          ),
        ],
      ),
      content: Column(
        mainAxisSize: MainAxisSize.min,
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            'क्या आप "${widget.job.title}" (${widget.job.companyName}) के लिए आवेदन करना चाहते हैं?',
            style: const TextStyle(fontSize: 16, height: 1.4),
          ),
          const SizedBox(height: 16),
          Container(
            padding: const EdgeInsets.all(12),
            decoration: BoxDecoration(
              color: _isListening
                  ? Colors.red.withValues(alpha: 0.1)
                  : AppTheme.background,
              borderRadius: BorderRadius.circular(12),
              border: Border.all(
                color: _isListening ? Colors.red : AppTheme.border,
              ),
            ),
            child: Row(
              children: [
                Icon(
                  _isListening ? Icons.mic : Icons.mic_none,
                  color: _isListening ? Colors.red : AppTheme.textMuted,
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: Text(
                    _isListening
                        ? 'सुन रहे हैं... बोलिए "हाँ" या "नहीं"'
                        : (_spokenFeedback.isNotEmpty
                            ? 'आपने कहा: "$_spokenFeedback"'
                            : 'बोलिए "हाँ" या नीचे बटन दबाएँ'),
                    style: TextStyle(
                      fontSize: 14,
                      fontWeight: FontWeight.w600,
                      color: _isListening ? Colors.red : AppTheme.textDark,
                    ),
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
      actions: [
        TextButton(
          onPressed: widget.onCancel,
          child: const Text('नहीं (रद्द करें)', style: TextStyle(color: Colors.grey, fontSize: 16)),
        ),
        ElevatedButton(
          onPressed: widget.onConfirm,
          style: ElevatedButton.styleFrom(
            backgroundColor: AppTheme.primary,
            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
          ),
          child: const Text('हाँ (आवेदन करें)', style: TextStyle(fontSize: 16)),
        ),
      ],
    );
  }
}
