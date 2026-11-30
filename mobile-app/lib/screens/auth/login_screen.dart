import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import '../../core/constants/api_constants.dart';
import '../../core/theme/app_theme.dart';
import '../../core/utils/hindi_number_converter.dart';
import '../../providers/auth_provider.dart';
import '../../services/api_service.dart';
import '../../services/stt_service.dart';
import '../../services/tts_service.dart';
import 'otp_screen.dart';

class LoginScreen extends StatefulWidget {
  const LoginScreen({super.key});

  @override
  State<LoginScreen> createState() => _LoginScreenState();
}

class _LoginScreenState extends State<LoginScreen> {
  final TextEditingController _mobileController = TextEditingController();
  final TtsService _tts = TtsService();
  final SttService _stt = SttService();

  bool _isListening = false;
  bool _isLoading = false;
  String _role = 'seeker';

  @override
  void initState() {
    super.initState();
    _stt.init();
    _role = context.read<AuthProvider>().selectedRole;
    _speakGreeting();
  }

  void _selectRole(String role) {
    setState(() => _role = role);
    context.read<AuthProvider>().selectedRole = role;
  }

  Color get _accent =>
      _role == 'recruiter' ? AppTheme.recruiter : AppTheme.primary;

  void _speakGreeting() async {
    await Future.delayed(const Duration(milliseconds: 150));
    if (mounted) {
      _tts.speak('नमस्ते! कृपया अपना 10 अंकों का मोबाइल नंबर बोलें या लिखें।');
    }
  }

  void _listenForMobile() async {
    if (_isListening) {
      await _stt.finishNow();
      if (mounted) setState(() => _isListening = false);
      return;
    }

    setState(() => _isListening = true);

    await _stt.listen(
      listenDuration: const Duration(seconds: 8),
      pauseFor: const Duration(milliseconds: 1000),
      stopEarlyWhen: (words) => HindiNumberConverter.extractMobile(words) != null,
      onResult: (words, isFinal) {
        if (!mounted) return;
        final mobile = HindiNumberConverter.extractMobile(words);
        if (mobile != null) {
          _mobileController.text = mobile;
        } else {
          // Put digits if partial
          final digits = words.replaceAll(RegExp(r'\D'), '');
          if (digits.isNotEmpty) {
            _mobileController.text = digits;
          }
        }
        setState(() {});

        if (isFinal) {
          setState(() => _isListening = false);
          if (_mobileController.text.length == 10) {
            _submit();
          }
        }
      },
      onDoneWithoutResult: () {
        if (mounted) setState(() => _isListening = false);
      },
    );
  }

  void _submit() async {
    final mobile = _mobileController.text.trim();
    if (mobile.length != 10) {
      _tts.speak('कृपया सही 10 अंकों का मोबाइल नंबर दर्ज करें।');
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('कृपया 10 अंकों का मान्य मोबाइल नंबर लिखें')),
      );
      return;
    }

    setState(() => _isLoading = true);
    final auth = Provider.of<AuthProvider>(context, listen: false);
    final success = await auth.sendOtp(mobile);
    setState(() => _isLoading = false);

    if (success && mounted) {
      _tts.speak('आपके नंबर पर 6 अंकों का ओटीपी भेजा गया है।');
      Navigator.push(
        context,
        MaterialPageRoute(builder: (_) => OtpScreen(mobile: mobile)),
      );
    } else if (mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(auth.errorMessage ?? 'ओटीपी भेजने में विफल')),
      );
    }
  }

  void _showServerDialog() {
    final controller = TextEditingController(text: ApiConstants.baseUrl);
    showDialog(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('सर्वर सेटिंग (API URL)'),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const Text(
              'यदि फोन USB से जुड़ा है तो USB (127.0.0.1) चुनें। यदि Wi-Fi पर हैं तो Wi-Fi IP चुनें:',
              style: TextStyle(fontSize: 13),
            ),
            const SizedBox(height: 12),
            TextField(
              controller: controller,
              decoration: const InputDecoration(
                labelText: 'Server Base URL',
                border: OutlineInputBorder(),
              ),
            ),
            const SizedBox(height: 12),
            Wrap(
              spacing: 8,
              children: [
                ActionChip(
                  label: const Text('USB (127.0.0.1)'),
                  onPressed: () => controller.text = 'http://127.0.0.1:8000/api/v1',
                ),
                ActionChip(
                  label: const Text('Wi-Fi (192.168.31.120)'),
                  onPressed: () => controller.text = 'http://192.168.31.120:8000/api/v1',
                ),
              ],
            ),
          ],
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(ctx),
            child: const Text('रद्द करें'),
          ),
          ElevatedButton(
            onPressed: () {
              final newUrl = controller.text.trim();
              if (newUrl.isNotEmpty) {
                ApiService().setBaseUrl(newUrl);
                Navigator.pop(ctx);
                ScaffoldMessenger.of(context).showSnackBar(
                  SnackBar(content: Text('सर्वर URL सेट किया गया: $newUrl')),
                );
              }
            },
            child: const Text('सेव करें'),
          ),
        ],
      ),
    );
  }

  @override
  void dispose() {
    _mobileController.dispose();
    _tts.stop();
    _stt.stop();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: Colors.white,
      appBar: AppBar(
        title: const Text('साइन इन / लॉगिन'),
        actions: [
          IconButton(
            icon: const Icon(Icons.settings_outlined),
            tooltip: 'सर्वर सेटिंग',
            onPressed: _showServerDialog,
          ),
        ],
      ),
      body: SafeArea(
        child: SingleChildScrollView(
          padding: const EdgeInsets.all(24.0),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.center,
          children: [
            const SizedBox(height: 12),
            // Role selector: Job Seeker vs Recruiter
            Row(
              children: [
                Expanded(
                  child: _RoleOption(
                    icon: Icons.person_search_rounded,
                    titleHi: 'नौकरी चाहिए',
                    titleEn: 'Job Seeker',
                    color: AppTheme.primary,
                    selected: _role == 'seeker',
                    onTap: () => _selectRole('seeker'),
                  ),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: _RoleOption(
                    icon: Icons.business_center_rounded,
                    titleHi: 'भर्ती करनी है',
                    titleEn: 'Recruiter',
                    color: AppTheme.recruiter,
                    selected: _role == 'recruiter',
                    onTap: () => _selectRole('recruiter'),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 28),
            Container(
              padding: const EdgeInsets.all(16),
              decoration: BoxDecoration(
                color: _accent.withOpacity(0.1),
                shape: BoxShape.circle,
              ),
              child: Icon(
                Icons.phone_android_rounded,
                size: 54,
                color: _accent,
              ),
            ),
            const SizedBox(height: 20),
            const Text(
              'मोबाइल नंबर दर्ज करें',
              style: TextStyle(
                fontSize: 24,
                fontWeight: FontWeight.bold,
                color: AppTheme.textDark,
              ),
            ),
            const SizedBox(height: 8),
            const Text(
              'बोलकर या लिखकर 10 अंकों का नंबर डालें',
              style: TextStyle(fontSize: 16, color: AppTheme.textMuted),
            ),
            const SizedBox(height: 36),

            // Mobile Input Field
            TextField(
              controller: _mobileController,
              keyboardType: TextInputType.phone,
              maxLength: 10,
              style: const TextStyle(
                fontSize: 24,
                fontWeight: FontWeight.bold,
                letterSpacing: 3,
              ),
              textAlign: TextAlign.center,
              decoration: InputDecoration(
                prefixText: '+91 ',
                prefixStyle: const TextStyle(fontSize: 24, fontWeight: FontWeight.bold),
                hintText: '9876543210',
                hintStyle: const TextStyle(letterSpacing: 2, color: Colors.grey),
                counterText: '',
                border: OutlineInputBorder(
                  borderRadius: BorderRadius.circular(16),
                  borderSide: const BorderSide(color: AppTheme.primary, width: 2),
                ),
                contentPadding: const EdgeInsets.symmetric(vertical: 18),
              ),
            ),

            const SizedBox(height: 24),

            // Voice Mic Button for Speaking Mobile Number
            GestureDetector(
              onTap: _listenForMobile,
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
                      _isListening ? 'सुन रहे हैं... बोलिए' : 'माइक दबाकर नंबर बोलें',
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
              onPressed: _isLoading ? null : _submit,
              child: _isLoading
                  ? const CircularProgressIndicator(color: Colors.white)
                  : const Text('ओटीपी प्राप्त करें (Send OTP)'),
            ),

            const SizedBox(height: 24),
            Container(
              padding: const EdgeInsets.all(12),
              decoration: BoxDecoration(
                color: AppTheme.background,
                borderRadius: BorderRadius.circular(12),
                border: Border.all(color: AppTheme.border),
              ),
              child: Text(
                _role == 'recruiter'
                    ? 'भर्ती के लिए: 9876543210 डालें, ओटीपी 123456। नया नंबर डालने पर खाता एडमिन स्वीकृति के बाद चालू होगा।'
                    : 'डेमो परीक्षण के लिए: किसी भी 10 अंकों का नंबर डालें (जैसे 9123456780)। ओटीपी: 123456',
                style: const TextStyle(fontSize: 13, color: AppTheme.textMuted),
                textAlign: TextAlign.center,
              ),
            ),
          ],
        ),
        ),
      ),
    );
  }
}

/// A large, tappable role-selection card for the login screen.
class _RoleOption extends StatelessWidget {
  final IconData icon;
  final String titleHi;
  final String titleEn;
  final Color color;
  final bool selected;
  final VoidCallback onTap;

  const _RoleOption({
    required this.icon,
    required this.titleHi,
    required this.titleEn,
    required this.color,
    required this.selected,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    return InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(16),
      child: AnimatedContainer(
        duration: const Duration(milliseconds: 180),
        padding: const EdgeInsets.symmetric(vertical: 16, horizontal: 10),
        decoration: BoxDecoration(
          color: selected ? color.withOpacity(0.10) : Colors.white,
          borderRadius: BorderRadius.circular(16),
          border: Border.all(
            color: selected ? color : AppTheme.border,
            width: selected ? 2 : 1,
          ),
        ),
        child: Column(
          children: [
            Icon(icon, size: 30, color: selected ? color : AppTheme.textMuted),
            const SizedBox(height: 8),
            Text(
              titleHi,
              style: TextStyle(
                fontSize: 15,
                fontWeight: FontWeight.bold,
                color: selected ? color : AppTheme.textDark,
              ),
            ),
            Text(
              titleEn,
              style: const TextStyle(fontSize: 12, color: AppTheme.textMuted),
            ),
          ],
        ),
      ),
    );
  }
}
