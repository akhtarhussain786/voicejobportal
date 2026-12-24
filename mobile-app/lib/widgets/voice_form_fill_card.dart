import 'package:flutter/material.dart';
import 'package:speech_to_text/speech_to_text.dart';
import '../core/theme/app_theme.dart';
import '../core/utils/voice_form_parser.dart';
import '../services/stt_service.dart';

class VoiceFormFillCard extends StatefulWidget {
  final ValueChanged<VoiceFormFields> onFieldsExtracted;
  final Color accentColor;

  const VoiceFormFillCard({
    super.key,
    required this.onFieldsExtracted,
    this.accentColor = AppTheme.primaryDark,
  });

  @override
  State<VoiceFormFillCard> createState() => _VoiceFormFillCardState();
}

class _VoiceFormFillCardState extends State<VoiceFormFillCard> {
  final SttService _stt = SttService();

  bool _isListening = false;
  String _localePref = 'hi'; // 'hi' handles Hindi + Hinglish, 'en' for English
  String _liveText = '';
  String? _errorText;
  double _soundLevel = 0.0;
  VoiceFormFields? _lastParsed;

  @override
  void initState() {
    super.initState();
    _stt.init();
  }

  @override
  void dispose() {
    if (_isListening) {
      _stt.stop();
    }
    super.dispose();
  }

  Future<void> _toggleListening() async {
    if (_isListening) {
      await _stt.finishNow();
      if (mounted) setState(() => _isListening = false);
      return;
    }

    setState(() {
      _isListening = true;
      _errorText = null;
      _liveText = '';
      _lastParsed = null;
    });

    await _stt.listen(
      localePreference: _localePref,
      listenMode: ListenMode.dictation,
      listenDuration: const Duration(seconds: 22),
      pauseFor: const Duration(seconds: 2),
      onSoundLevel: (level) {
        if (mounted) setState(() => _soundLevel = level);
      },
      onResult: (words, isFinal) {
        if (!mounted) return;
        setState(() {
          _liveText = words;
        });

        if (isFinal) {
          setState(() => _isListening = false);
          _handleFinalSpeech(words);
        }
      },
      onError: (msg) {
        if (!mounted) return;
        setState(() {
          _isListening = false;
          _errorText = msg;
        });
      },
      onDoneWithoutResult: () {
        if (!mounted) return;
        setState(() {
          _isListening = false;
          _errorText ??=
              'कोई स्पष्ट आवाज़ नहीं सुनाई दी। कृपया माइक दबाकर दोबारा बोलें।';
        });
      },
    );
  }

  void _handleFinalSpeech(String raw) {
    final trimmed = raw.trim();
    if (trimmed.isEmpty) {
      setState(() {
        _errorText = 'आवाज़ खाली थी। कृपया अपना नाम, नंबर, शहर बोलें।';
      });
      return;
    }

    final parsed = VoiceFormParser.parse(trimmed);
    setState(() {
      _lastParsed = parsed;
      if (!parsed.hasAnyField) {
        _errorText =
            'फ़ॉर्म के लिए कोई जानकारी पहचान नहीं पाई। कृपया ऐसे बोलें: "My name is Akhtar, mobile 9876543210, city Purnia"';
      }
    });

    if (parsed.hasAnyField) {
      widget.onFieldsExtracted(parsed);
    }
  }

  void _clear() {
    if (_isListening) {
      _stt.stop();
    }
    setState(() {
      _isListening = false;
      _liveText = '';
      _errorText = null;
      _lastParsed = null;
    });
  }

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: const Color(0xFFECFDF5),
        borderRadius: BorderRadius.circular(18),
        border: Border.all(
          color: _isListening
              ? AppTheme.error
              : AppTheme.primary.withOpacity(0.35),
          width: _isListening ? 1.5 : 1,
        ),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          // Header + Language Switcher
          Row(
            children: [
              Container(
                padding: const EdgeInsets.all(7),
                decoration: BoxDecoration(
                  color: widget.accentColor.withOpacity(0.12),
                  borderRadius: BorderRadius.circular(10),
                ),
                child: Icon(
                  Icons.record_voice_over_rounded,
                  color: widget.accentColor,
                  size: 18,
                ),
              ),
              const SizedBox(width: 10),
              const Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      'बोलकर फॉर्म भरें (Voice Auto-Fill)',
                      style: TextStyle(
                        fontSize: 14,
                        fontWeight: FontWeight.bold,
                        color: AppTheme.textDark,
                      ),
                    ),
                    Text(
                      'नाम, मोबाइल, ईमेल और शहर एक साथ बोलें',
                      style: TextStyle(
                        fontSize: 11.5,
                        color: AppTheme.textMuted,
                      ),
                    ),
                  ],
                ),
              ),
              // Hindi/Hinglish vs English toggle
              InkWell(
                onTap: _isListening
                    ? null
                    : () => setState(
                          () => _localePref = _localePref == 'hi' ? 'en' : 'hi',
                        ),
                borderRadius: BorderRadius.circular(16),
                child: Container(
                  padding:
                      const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
                  decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(16),
                    border: Border.all(color: AppTheme.border),
                  ),
                  child: Text(
                    _localePref == 'hi' ? 'हिंदी / Hinglish' : 'English',
                    style: const TextStyle(
                      fontSize: 11,
                      fontWeight: FontWeight.bold,
                      color: AppTheme.primaryDark,
                    ),
                  ),
                ),
              ),
            ],
          ),

          const SizedBox(height: 12),

          // Mic Button + Status / Live Transcript
          Row(
            children: [
              _AnimatedMicButton(
                isListening: _isListening,
                size: 56,
                onTap: _toggleListening,
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Container(
                  constraints: const BoxConstraints(minHeight: 56),
                  padding:
                      const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
                  decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(12),
                    border: Border.all(color: AppTheme.border),
                  ),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    mainAxisAlignment: MainAxisAlignment.center,
                    children: [
                      Text(
                        _isListening
                            ? 'सुन रहे हैं... (रोकने के लिए फिर दबाएँ)'
                            : (_liveText.isNotEmpty
                                ? 'आपने कहा:'
                                : 'उदाहरण: "My name is Akhtar, mobile 9876543210, address Purnia, Bihar"'),
                        style: TextStyle(
                          fontSize: 11.5,
                          fontWeight: _isListening
                              ? FontWeight.bold
                              : FontWeight.normal,
                          color: _isListening
                              ? AppTheme.error
                              : AppTheme.textMuted,
                        ),
                      ),
                      if (_liveText.isNotEmpty) ...[
                        const SizedBox(height: 4),
                        Text(
                          _liveText,
                          style: const TextStyle(
                            fontSize: 13.5,
                            fontWeight: FontWeight.w600,
                            color: AppTheme.textDark,
                          ),
                        ),
                      ],
                    ],
                  ),
                ),
              ),
            ],
          ),

          // Extracted Field Chips
          if (_lastParsed != null && _lastParsed!.hasAnyField) ...[
            const SizedBox(height: 10),
            Wrap(
              spacing: 6,
              runSpacing: 6,
              children: [
                if (_lastParsed!.name != null)
                  _detectedChip('Name: ${_lastParsed!.name}'),
                if (_lastParsed!.mobile != null)
                  _detectedChip('Mobile: ${_lastParsed!.mobile}'),
                if (_lastParsed!.email != null)
                  _detectedChip('Email: ${_lastParsed!.email}'),
                if (_lastParsed!.address != null)
                  _detectedChip('City: ${_lastParsed!.address}'),
                if (_lastParsed!.skill != null)
                  _detectedChip('Skill: ${_lastParsed!.skill}'),
                if (_lastParsed!.experienceYears != null)
                  _detectedChip('Exp: ${_lastParsed!.experienceYears} yrs'),
                if (_lastParsed!.expectedSalary != null)
                  _detectedChip('Salary: ₹${_lastParsed!.expectedSalary}'),
                if (_lastParsed!.company != null)
                  _detectedChip('Company: ${_lastParsed!.company}'),
              ],
            ),
          ],

          // Error Message + Retry / Clear Controls
          if (_errorText != null) ...[
            const SizedBox(height: 10),
            Container(
              padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 8),
              decoration: BoxDecoration(
                color: AppTheme.error.withOpacity(0.08),
                borderRadius: BorderRadius.circular(10),
                border: Border.all(color: AppTheme.error.withOpacity(0.35)),
              ),
              child: Row(
                children: [
                  const Icon(Icons.error_outline,
                      size: 16, color: AppTheme.error),
                  const SizedBox(width: 8),
                  Expanded(
                    child: Text(
                      _errorText!,
                      style: const TextStyle(
                        fontSize: 12,
                        color: AppTheme.error,
                        fontWeight: FontWeight.w500,
                      ),
                    ),
                  ),
                ],
              ),
            ),
          ],

          if (_liveText.isNotEmpty || _errorText != null) ...[
            const SizedBox(height: 8),
            Row(
              mainAxisAlignment: MainAxisAlignment.end,
              children: [
                TextButton.icon(
                  onPressed: _clear,
                  icon: const Icon(Icons.clear_rounded, size: 16),
                  label: const Text('साफ़ करें (Clear)',
                      style: TextStyle(fontSize: 12)),
                ),
                const SizedBox(width: 4),
                TextButton.icon(
                  onPressed: _isListening ? null : _toggleListening,
                  icon: const Icon(Icons.refresh_rounded, size: 16),
                  label: const Text('फिर बोलें (Retry)',
                      style: TextStyle(fontSize: 12)),
                ),
              ],
            ),
          ],
        ],
      ),
    );
  }

  Widget _detectedChip(String text) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 4),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: AppTheme.primary.withOpacity(0.4)),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          const Icon(Icons.check_circle_rounded,
              size: 13, color: AppTheme.primaryDark),
          const SizedBox(width: 4),
          Text(
            text,
            style: const TextStyle(
              fontSize: 11.5,
              fontWeight: FontWeight.w600,
              color: AppTheme.primaryDark,
            ),
          ),
        ],
      ),
    );
  }
}

class _AnimatedMicButton extends StatefulWidget {
  final bool isListening;
  final VoidCallback onTap;
  final double size;

  const _AnimatedMicButton({
    required this.isListening,
    required this.onTap,
    this.size = 56,
  });

  @override
  State<_AnimatedMicButton> createState() => _AnimatedMicButtonState();
}

class _AnimatedMicButtonState extends State<_AnimatedMicButton>
    with SingleTickerProviderStateMixin {
  late final AnimationController _controller;

  @override
  void initState() {
    super.initState();
    _controller = AnimationController(
      vsync: this,
      duration: const Duration(milliseconds: 900),
    )..repeat(reverse: true);
  }

  @override
  void dispose() {
    _controller.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return GestureDetector(
      onTap: widget.onTap,
      child: AnimatedBuilder(
        animation: _controller,
        builder: (context, _) {
          final scale =
              widget.isListening ? 1.0 + (_controller.value * 0.14) : 1.0;
          return Transform.scale(
            scale: scale,
            child: Container(
              width: widget.size,
              height: widget.size,
              decoration: BoxDecoration(
                shape: BoxShape.circle,
                color: widget.isListening ? AppTheme.error : AppTheme.secondary,
                boxShadow: [
                  BoxShadow(
                    color: (widget.isListening
                            ? AppTheme.error
                            : AppTheme.secondary)
                        .withOpacity(0.35),
                    blurRadius: widget.isListening ? 18 : 8,
                    spreadRadius: widget.isListening ? 4 : 1,
                  ),
                ],
              ),
              child: Icon(
                widget.isListening
                    ? Icons.graphic_eq_rounded
                    : Icons.mic_rounded,
                color: Colors.white,
                size: widget.size * 0.5,
              ),
            ),
          );
        },
      ),
    );
  }
}
