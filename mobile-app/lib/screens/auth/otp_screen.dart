import 'dart:async';
import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import '../../core/theme/app_theme.dart';
import '../../core/utils/hindi_number_converter.dart';
import '../../providers/auth_provider.dart';
import '../../services/stt_service.dart';
import '../../services/tts_service.dart';
import '../home/home_screen.dart';
import '../onboarding/voice_onboarding_screen.dart';
import '../recruiter/recruiter_home_screen.dart';

class OtpScreen extends StatefulWidget {
  final String mobile;

  const OtpScreen({super.key, required this.mobile});

  @override
  State<OtpScreen> createState() => _OtpScreenState();
}

class _OtpScreenState extends State<OtpScreen> {
  final TextEditingController _otpController = TextEditingController();
  final FocusNode _focusNode = FocusNode();
  final TtsService _tts = TtsService();
  final SttService _stt = SttService();

  bool _isLoading = false;
  bool _isListening = false;
  int _resendSeconds = 30;
  Timer? _timer;

  @override
  void initState() {
    super.initState();
    _stt.init();
    _speakPrompt();
    _startResendTimer();
  }

  void _startResendTimer() {
    _timer?.cancel();
    setState(() => _resendSeconds = 30);
    _timer = Timer.periodic(const Duration(seconds: 1), (t) {
      if (!mounted) {
        t.cancel();
        return;
      }
      if (_resendSeconds > 0) {
        setState(() => _resendSeconds--);
      } else {
        t.cancel();
      }
    });
  }

  void _speakPrompt() async {
    await Future.delayed(const Duration(milliseconds: 150));
    if (mounted) {
      _tts.speak('कृपया 6 अंकों का सत्यापन ओटीपी दर्ज करें।');
    }
  }

  void _listenForOtp() async {
    if (_isListening) {
      await _stt.finishNow();
      if (mounted) setState(() => _isListening = false);
      return;
    }

    setState(() => _isListening = true);

    await _stt.listen(
      listenDuration: const Duration(seconds: 6),
      pauseFor: const Duration(milliseconds: 900),
      stopEarlyWhen: (words) {
        final d = HindiNumberConverter.convertDevanagariDigits(words)
            .replaceAll(RegExp(r'\D'), '');
        return d.length >= 6;
      },
      onResult: (words, isFinal) {
        if (!mounted) return;
        String digits = HindiNumberConverter.convertDevanagariDigits(words);
        digits = digits.replaceAll(RegExp(r'\D'), '');

        if (digits.isNotEmpty) {
          _otpController.text =
              digits.length > 6 ? digits.substring(0, 6) : digits;
          setState(() {});
        }

        if (isFinal) {
          setState(() => _isListening = false);
          if (_otpController.text.length == 6) {
            _verify();
          }
        }
      },
      onDoneWithoutResult: () {
        if (mounted) setState(() => _isListening = false);
      },
    );
  }

  Future<void> _resendOtp() async {
    if (_resendSeconds > 0) return;
    final auth = context.read<AuthProvider>();
    final ok = await auth.sendOtp(widget.mobile);
    if (!mounted) return;
    if (ok) {
      _startResendTimer();
      final hint = auth.devOtpHint;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(hint != null
              ? 'नया ओटीपी भेजा गया (Dev: $hint)'
              : 'नया ओटीपी भेजा गया'),
        ),
      );
    } else {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(auth.errorMessage ?? 'ओटीपी भेजने में समस्या')),
      );
    }
  }

  void _verify() async {
    final otp = _otpController.text.trim();
    if (otp.length != 6) {
      _tts.speak('कृपया 6 अंकों का पूरा कोड डालें।');
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('कृपया 6 अंकों का ओटीपी दर्ज करें')),
      );
      return;
    }

    setState(() => _isLoading = true);
    final auth = Provider.of<AuthProvider>(context, listen: false);
    final success = await auth.verifyOtp(otp);
    setState(() => _isLoading = false);

    if (success && mounted) {
      if (auth.isRecruiter) {
        Navigator.pushAndRemoveUntil(
          context,
          MaterialPageRoute(builder: (_) => const RecruiterHomeScreen()),
          (route) => false,
        );
        return;
      }
      final profile = auth.currentProfile;
      if (profile == null || (profile.name == null || profile.name!.isEmpty)) {
        Navigator.pushAndRemoveUntil(
          context,
          MaterialPageRoute(builder: (_) => const VoiceOnboardingScreen()),
          (route) => false,
        );
      } else {
        Navigator.pushAndRemoveUntil(
          context,
          MaterialPageRoute(builder: (_) => const HomeScreen()),
          (route) => false,
        );
      }
    } else if (mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(auth.errorMessage ?? 'सत्यापन विफल हुआ')),
      );
    }
  }

  @override
  void dispose() {
    _timer?.cancel();
    _otpController.dispose();
    _focusNode.dispose();
    _tts.stop();
    _stt.stop();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final code = _otpController.text;
    return Scaffold(
      backgroundColor: Colors.white,
      appBar: AppBar(
        backgroundColor: Colors.white,
        foregroundColor: AppTheme.textDark,
        elevation: 0,
        centerTitle: false,
        title: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const Text(
              'ओटीपी सत्यापन (Verify OTP)',
              style: TextStyle(
                fontSize: 18,
                fontWeight: FontWeight.bold,
                color: AppTheme.textDark,
              ),
            ),
            Text(
              '+91 ${widget.mobile} पर भेजा गया कोड डालें',
              style: const TextStyle(
                fontSize: 12,
                color: AppTheme.textMuted,
                fontWeight: FontWeight.normal,
              ),
            ),
          ],
        ),
      ),
      body: SafeArea(
        child: SingleChildScrollView(
          padding: const EdgeInsets.symmetric(horizontal: 24, vertical: 20),
          child: Column(
            children: [
              const SizedBox(height: 12),
              Container(
                width: 60,
                height: 60,
                decoration: BoxDecoration(
                  color: AppTheme.primary.withValues(alpha: 0.1),
                  shape: BoxShape.circle,
                ),
                child: const Icon(
                  Icons.mark_email_read_outlined,
                  color: AppTheme.primaryDark,
                  size: 28,
                ),
              ),
              const SizedBox(height: 28),

              // 6 Individual OTP Digit Boxes backed by hidden TextField
              GestureDetector(
                onTap: () => _focusNode.requestFocus(),
                child: Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: List.generate(6, (i) {
                    final hasChar = i < code.length;
                    final isCurrent = i == code.length;
                    return Container(
                      width: 46,
                      height: 56,
                      alignment: Alignment.center,
                      decoration: BoxDecoration(
                        color: hasChar ? Colors.white : const Color(0xFFF3F4F6),
                        borderRadius: BorderRadius.circular(12),
                        border: Border.all(
                          color: hasChar || isCurrent
                              ? AppTheme.primaryDark
                              : AppTheme.border,
                          width: hasChar || isCurrent ? 1.8 : 1,
                        ),
                      ),
                      child: Text(
                        hasChar ? code[i] : '•',
                        style: TextStyle(
                          fontSize: hasChar ? 22 : 20,
                          fontWeight: FontWeight.bold,
                          color:
                              hasChar ? AppTheme.textDark : AppTheme.textMuted,
                        ),
                      ),
                    );
                  }),
                ),
              ),

              // Hidden input capturing keyboard typing
              SizedBox(
                height: 1,
                width: 1,
                child: TextField(
                  controller: _otpController,
                  focusNode: _focusNode,
                  keyboardType: TextInputType.number,
                  maxLength: 6,
                  autofocus: true,
                  decoration: const InputDecoration(
                    border: InputBorder.none,
                    counterText: '',
                  ),
                  onChanged: (v) {
                    setState(() {});
                    if (v.length == 6) {
                      _focusNode.unfocus();
                    }
                  },
                ),
              ),

              const SizedBox(height: 28),

              // Circular Amber Voice Mic
              GestureDetector(
                onTap: _listenForOtp,
                child: Container(
                  width: 68,
                  height: 68,
                  decoration: BoxDecoration(
                    color: _isListening ? AppTheme.error : AppTheme.secondary,
                    shape: BoxShape.circle,
                    boxShadow: [
                      BoxShadow(
                        color:
                            (_isListening ? AppTheme.error : AppTheme.secondary)
                                .withValues(alpha: 0.26),
                        blurRadius: 16,
                        spreadRadius: 3,
                      ),
                    ],
                  ),
                  child: Icon(
                    _isListening ? Icons.graphic_eq_rounded : Icons.mic_rounded,
                    color: Colors.white,
                    size: 30,
                  ),
                ),
              ),
              const SizedBox(height: 12),
              Text(
                _isListening
                    ? 'सुन रहे हैं... बोलें'
                    : 'माइक दबाकर 6-अंकों का कोड बोलें',
                style: TextStyle(
                  fontSize: 13.5,
                  fontWeight: FontWeight.w600,
                  color: _isListening ? AppTheme.error : AppTheme.textMuted,
                ),
              ),
              const SizedBox(height: 16),

              // Resend Countdown
              TextButton.icon(
                onPressed: _resendSeconds == 0 ? _resendOtp : null,
                icon: const Icon(Icons.refresh_rounded, size: 17),
                label: Text(
                  _resendSeconds > 0
                      ? 'पुनः भेजें (Resend) 00:${_resendSeconds.toString().padLeft(2, '0')} में'
                      : 'पुनः भेजें (Resend OTP)',
                  style: const TextStyle(fontSize: 13.5),
                ),
              ),

              const SizedBox(height: 24),

              // Verify Button
              ElevatedButton.icon(
                onPressed: _isLoading ? null : _verify,
                icon: _isLoading
                    ? const SizedBox.shrink()
                    : const Icon(Icons.verified_user_outlined, size: 20),
                label: _isLoading
                    ? const SizedBox(
                        height: 22,
                        width: 22,
                        child: CircularProgressIndicator(
                            strokeWidth: 2.5, color: Colors.white),
                      )
                    : const Text(
                        'सत्यापित करें (Verify)',
                        style: TextStyle(
                            fontSize: 16, fontWeight: FontWeight.bold),
                      ),
                style: ElevatedButton.styleFrom(
                  backgroundColor: AppTheme.primaryDark,
                  foregroundColor: Colors.white,
                  elevation: 0,
                  minimumSize: const Size.fromHeight(54),
                  shape: RoundedRectangleBorder(
                    borderRadius: BorderRadius.circular(14),
                  ),
                ),
              ),
              if (context.watch<AuthProvider>().devOtpHint != null) ...[
                const SizedBox(height: 12),
                Text(
                  'Dev OTP: ${context.watch<AuthProvider>().devOtpHint}',
                  style: const TextStyle(
                      fontSize: 12.5, color: AppTheme.textMuted),
                ),
              ],
            ],
          ),
        ),
      ),
    );
  }
}
