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
  final TtsService _tts = TtsService();
  final SttService _stt = SttService();

  bool _isLoading = false;
  bool _isListening = false;

  @override
  void initState() {
    super.initState();
    _stt.init();
    _speakPrompt();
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
          _otpController.text = digits.length > 6 ? digits.substring(0, 6) : digits;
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
    _otpController.dispose();
    _tts.stop();
    _stt.stop();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: Colors.white,
      appBar: AppBar(
        title: const Text('ओटीपी सत्यापन'),
      ),
      body: SafeArea(
        child: SingleChildScrollView(
          padding: const EdgeInsets.all(24.0),
        child: Column(
          children: [
            const SizedBox(height: 20),
            Text(
              '${widget.mobile} पर भेजा गया कोड',
              style: const TextStyle(fontSize: 16, color: AppTheme.textMuted),
            ),
            const SizedBox(height: 8),
            const Text(
              'ओटीपी कोड दर्ज करें',
              style: TextStyle(
                fontSize: 24,
                fontWeight: FontWeight.bold,
                color: AppTheme.textDark,
              ),
            ),
            const SizedBox(height: 30),

            // OTP Input
            TextField(
              controller: _otpController,
              keyboardType: TextInputType.number,
              maxLength: 6,
              style: const TextStyle(
                fontSize: 30,
                fontWeight: FontWeight.bold,
                letterSpacing: 10,
              ),
              textAlign: TextAlign.center,
              decoration: InputDecoration(
                hintText: '123456',
                hintStyle: const TextStyle(letterSpacing: 8, color: Colors.grey),
                counterText: '',
                border: OutlineInputBorder(
                  borderRadius: BorderRadius.circular(16),
                  borderSide: const BorderSide(color: AppTheme.primary, width: 2),
                ),
                contentPadding: const EdgeInsets.symmetric(vertical: 18),
              ),
            ),

            const SizedBox(height: 24),

            // Voice Mic Button for OTP
            GestureDetector(
              onTap: _listenForOtp,
              child: Container(
                padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 12),
                decoration: BoxDecoration(
                  color: _isListening
                      ? Colors.red.withOpacity(0.1)
                      : AppTheme.secondary.withOpacity(0.12),
                  borderRadius: BorderRadius.circular(30),
                  border: Border.all(
                    color: _isListening ? Colors.red : AppTheme.secondary,
                  ),
                ),
                child: Row(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Icon(
                      _isListening ? Icons.mic : Icons.mic_none,
                      color: _isListening ? Colors.red : AppTheme.secondary,
                    ),
                    const SizedBox(width: 8),
                    Text(
                      _isListening ? 'सुन रहे हैं... बोलिए' : 'बोलकर ओटीपी डालें',
                      style: TextStyle(
                        fontSize: 16,
                        fontWeight: FontWeight.bold,
                        color: _isListening ? Colors.red : AppTheme.secondary,
                      ),
                    ),
                  ],
                ),
              ),
            ),

            const SizedBox(height: 40),

            // Submit Button
            ElevatedButton(
              onPressed: _isLoading ? null : _verify,
              child: _isLoading
                  ? const CircularProgressIndicator(color: Colors.white)
                  : const Text('सत्यापित करें और आगे बढ़ें'),
            ),
          ],
        ),
        ),
      ),
    );
  }
}
