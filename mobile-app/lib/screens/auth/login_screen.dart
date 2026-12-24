import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import '../../core/theme/app_theme.dart';
import '../../core/utils/hindi_number_converter.dart';
import '../../providers/auth_provider.dart';
import '../../services/stt_service.dart';
import '../../services/tts_service.dart';
import '../../widgets/server_settings_dialog.dart';
import '../home/home_screen.dart';
import '../onboarding/voice_onboarding_screen.dart';
import '../recruiter/recruiter_home_screen.dart';
import 'forgot_password_screen.dart';
import 'otp_screen.dart';
import 'register_screen.dart';

class LoginScreen extends StatefulWidget {
  final String? initialIdentifier;
  const LoginScreen({super.key, this.initialIdentifier});

  @override
  State<LoginScreen> createState() => _LoginScreenState();
}

class _LoginScreenState extends State<LoginScreen> {
  final _passwordFormKey = GlobalKey<FormState>();
  late final TextEditingController _identifierController;
  final TextEditingController _passwordController = TextEditingController();
  final TextEditingController _mobileController = TextEditingController();

  final TtsService _tts = TtsService();
  final SttService _stt = SttService();

  bool _useOtpMode = false;
  bool _obscurePassword = true;
  bool _isListening = false;
  bool _isLoading = false;
  String _role = 'seeker';

  @override
  void initState() {
    super.initState();
    _stt.init();
    _role = context.read<AuthProvider>().selectedRole;
    _identifierController =
        TextEditingController(text: widget.initialIdentifier ?? '');
    if (widget.initialIdentifier != null &&
        RegExp(r'^\d{10}$').hasMatch(widget.initialIdentifier!.trim())) {
      _mobileController.text = widget.initialIdentifier!.trim();
    }
  }

  void _selectRole(String role) {
    setState(() => _role = role);
    context.read<AuthProvider>().selectedRole = role;
  }

  void _navigateAfterLogin(AuthProvider auth) {
    if (auth.isRecruiter) {
      Navigator.pushAndRemoveUntil(
        context,
        MaterialPageRoute(builder: (_) => const RecruiterHomeScreen()),
        (_) => false,
      );
      return;
    }

    final profile = auth.currentProfile;
    if (profile == null || (profile.name == null || profile.name!.isEmpty)) {
      Navigator.pushAndRemoveUntil(
        context,
        MaterialPageRoute(builder: (_) => const VoiceOnboardingScreen()),
        (_) => false,
      );
    } else {
      Navigator.pushAndRemoveUntil(
        context,
        MaterialPageRoute(builder: (_) => const HomeScreen()),
        (_) => false,
      );
    }
  }

  Future<void> _submitPasswordLogin() async {
    if (!_passwordFormKey.currentState!.validate()) return;

    setState(() => _isLoading = true);
    final auth = context.read<AuthProvider>();
    final success = await auth.loginWithPassword(
      _identifierController.text.trim(),
      _passwordController.text,
    );
    setState(() => _isLoading = false);

    if (!mounted) return;
    if (success) {
      _navigateAfterLogin(auth);
    } else {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(auth.errorMessage ?? 'Login failed'),
          backgroundColor: AppTheme.error,
        ),
      );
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
      stopEarlyWhen: (words) =>
          HindiNumberConverter.extractMobile(words) != null,
      onResult: (words, isFinal) {
        if (!mounted) return;
        final mobile = HindiNumberConverter.extractMobile(words);
        if (mobile != null) {
          _mobileController.text = mobile;
        } else {
          final digits = words.replaceAll(RegExp(r'\D'), '');
          if (digits.isNotEmpty) {
            _mobileController.text = digits;
          }
        }
        setState(() {});

        if (isFinal) {
          setState(() => _isListening = false);
          if (_mobileController.text.length == 10) {
            _submitOtp();
          }
        }
      },
      onDoneWithoutResult: () {
        if (mounted) setState(() => _isListening = false);
      },
    );
  }

  void _submitOtp() async {
    final mobile = _mobileController.text.trim();
    if (mobile.length != 10) {
      _tts.speak('कृपया सही 10 अंकों का मोबाइल नंबर दर्ज करें।');
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
            content: Text('कृपया 10 अंकों का मान्य मोबाइल नंबर लिखें')),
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

  @override
  void dispose() {
    _identifierController.dispose();
    _passwordController.dispose();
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
        backgroundColor: Colors.white,
        foregroundColor: AppTheme.textDark,
        elevation: 0,
        centerTitle: false,
        title: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const Text(
              'लॉगिन (Login)',
              style: TextStyle(
                fontSize: 19,
                fontWeight: FontWeight.bold,
                color: AppTheme.textDark,
              ),
            ),
            Text(
              _useOtpMode
                  ? 'ओटीपी या आवाज़ से प्रवेश करें'
                  : 'अपने खाते में प्रवेश करें',
              style: const TextStyle(
                fontSize: 12,
                color: AppTheme.textMuted,
                fontWeight: FontWeight.normal,
              ),
            ),
          ],
        ),
        actions: [
          IconButton(
            icon: const Icon(Icons.settings_outlined, color: AppTheme.textMuted),
            tooltip: 'सर्वर सेटिंग',
            onPressed: () => showServerSettingsDialog(context),
          ),
        ],
      ),
      body: SafeArea(
        child: SingleChildScrollView(
          padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 12),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              // Solid Pill Mode Switcher
              Container(
                padding: const EdgeInsets.all(4),
                decoration: BoxDecoration(
                  color: const Color(0xFFF3F4F6),
                  borderRadius: BorderRadius.circular(14),
                ),
                child: Row(
                  children: [
                    Expanded(
                      child: _ModeTab(
                        label: 'Password',
                        icon: Icons.lock_outline_rounded,
                        selected: !_useOtpMode,
                        onTap: () => setState(() => _useOtpMode = false),
                      ),
                    ),
                    Expanded(
                      child: _ModeTab(
                        label: 'OTP / Voice',
                        icon: Icons.mic_rounded,
                        selected: _useOtpMode,
                        onTap: () => setState(() => _useOtpMode = true),
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 22),

              if (!_useOtpMode) ...[
                Form(
                  key: _passwordFormKey,
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [
                      const _FieldLabel(
                        icon: Icons.phone_android_rounded,
                        text: 'मोबाइल नंबर / Email',
                      ),
                      const SizedBox(height: 8),
                      TextFormField(
                        controller: _identifierController,
                        keyboardType: TextInputType.emailAddress,
                        decoration: _softInputDecoration('9876543210 या email'),
                        validator: (v) => (v == null || v.trim().isEmpty)
                            ? 'Enter your mobile number or email'
                            : null,
                      ),
                      const SizedBox(height: 16),
                      const _FieldLabel(
                        icon: Icons.key_outlined,
                        text: 'पासवर्ड (Password)',
                      ),
                      const SizedBox(height: 8),
                      TextFormField(
                        controller: _passwordController,
                        obscureText: _obscurePassword,
                        decoration: _softInputDecoration('••••••••').copyWith(
                          suffixIcon: IconButton(
                            icon: Icon(
                              _obscurePassword
                                  ? Icons.visibility_off_outlined
                                  : Icons.visibility_outlined,
                              color: AppTheme.textMuted,
                            ),
                            onPressed: () => setState(
                                () => _obscurePassword = !_obscurePassword),
                          ),
                        ),
                        validator: (v) => (v == null || v.isEmpty)
                            ? 'Enter your password'
                            : null,
                      ),
                      Align(
                        alignment: Alignment.centerRight,
                        child: TextButton.icon(
                          onPressed: () async {
                            final returnedId = await Navigator.push<String>(
                              context,
                              MaterialPageRoute(
                                builder: (_) => ForgotPasswordScreen(
                                  initialIdentifier:
                                      _identifierController.text.trim(),
                                ),
                              ),
                            );
                            if (returnedId != null && returnedId.isNotEmpty) {
                              _identifierController.text = returnedId;
                            }
                          },
                          icon: const Icon(Icons.help_outline_rounded, size: 15),
                          label: const Text(
                            'Forgot Password?',
                            style: TextStyle(fontSize: 13),
                          ),
                        ),
                      ),
                      const SizedBox(height: 6),
                      ElevatedButton.icon(
                        onPressed: _isLoading ? null : _submitPasswordLogin,
                        icon: _isLoading
                            ? const SizedBox.shrink()
                            : const Icon(Icons.login_rounded, size: 20),
                        label: _isLoading
                            ? const SizedBox(
                                height: 22,
                                width: 22,
                                child: CircularProgressIndicator(
                                    strokeWidth: 2.5, color: Colors.white),
                              )
                            : const Text(
                                'Login',
                                style: TextStyle(
                                  fontSize: 16,
                                  fontWeight: FontWeight.bold,
                                ),
                              ),
                        style: ElevatedButton.styleFrom(
                          backgroundColor: AppTheme.primaryDark,
                          foregroundColor: Colors.white,
                          elevation: 0,
                          minimumSize: const Size.fromHeight(52),
                          shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(14),
                          ),
                        ),
                      ),
                      const SizedBox(height: 18),

                      // Warm Amber Helper Card for OTP-only accounts
                      Container(
                        padding: const EdgeInsets.all(14),
                        decoration: BoxDecoration(
                          color: const Color(0xFFFFFBEB),
                          borderRadius: BorderRadius.circular(16),
                          border: Border.all(color: const Color(0xFFFDE68A)),
                        ),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            const Text(
                              'पासवर्ड नहीं बनाया है?',
                              style: TextStyle(
                                fontSize: 14,
                                fontWeight: FontWeight.bold,
                                color: Color(0xFF92400E),
                              ),
                            ),
                            const SizedBox(height: 4),
                            const Text(
                              'Accounts without a password can log in with OTP or set one now.',
                              style: TextStyle(
                                fontSize: 12.5,
                                color: Color(0xFF78350F),
                              ),
                            ),
                            const SizedBox(height: 12),
                            Row(
                              children: [
                                Expanded(
                                  child: OutlinedButton.icon(
                                    onPressed: () {
                                      final clean = _identifierController.text
                                          .replaceAll(RegExp(r'\D'), '');
                                      if (clean.length == 10) {
                                        _mobileController.text = clean;
                                      }
                                      setState(() => _useOtpMode = true);
                                    },
                                    icon: const Icon(Icons.sms_outlined,
                                        size: 16),
                                    label: const Text('Login via OTP',
                                        style: TextStyle(fontSize: 12.5)),
                                    style: OutlinedButton.styleFrom(
                                      backgroundColor: Colors.white,
                                      foregroundColor: AppTheme.textDark,
                                      side: const BorderSide(
                                          color: Color(0xFFFCD34D)),
                                      shape: RoundedRectangleBorder(
                                        borderRadius: BorderRadius.circular(10),
                                      ),
                                    ),
                                  ),
                                ),
                                const SizedBox(width: 10),
                                Expanded(
                                  child: OutlinedButton.icon(
                                    onPressed: () {
                                      Navigator.push(
                                        context,
                                        MaterialPageRoute(
                                          builder: (_) => ForgotPasswordScreen(
                                            initialIdentifier:
                                                _identifierController.text
                                                    .trim(),
                                          ),
                                        ),
                                      );
                                    },
                                    icon: const Icon(Icons.lock_reset_rounded,
                                        size: 16),
                                    label: const Text('Set Password',
                                        style: TextStyle(fontSize: 12.5)),
                                    style: OutlinedButton.styleFrom(
                                      backgroundColor: Colors.white,
                                      foregroundColor: AppTheme.textDark,
                                      side: const BorderSide(
                                          color: Color(0xFFFCD34D)),
                                      shape: RoundedRectangleBorder(
                                        borderRadius: BorderRadius.circular(10),
                                      ),
                                    ),
                                  ),
                                ),
                              ],
                            ),
                          ],
                        ),
                      ),
                    ],
                  ),
                ),
              ] else ...[
                // Role selector for OTP login
                Row(
                  children: [
                    Expanded(
                      child: _RoleOption(
                        icon: Icons.person_search_rounded,
                        titleHi: 'नौकरी चाहिए',
                        titleEn: 'Job Seeker',
                        color: AppTheme.primaryDark,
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
                const SizedBox(height: 22),
                const _FieldLabel(
                  icon: Icons.phone_android_rounded,
                  text: '10-अंकों का मोबाइल नंबर (Mobile)',
                ),
                const SizedBox(height: 8),
                TextField(
                  controller: _mobileController,
                  keyboardType: TextInputType.phone,
                  maxLength: 10,
                  style: const TextStyle(
                    fontSize: 20,
                    fontWeight: FontWeight.bold,
                    letterSpacing: 2,
                  ),
                  decoration: InputDecoration(
                    hintText: '98765 43210',
                    prefixText: '+91  ',
                    prefixStyle: const TextStyle(
                      fontSize: 18,
                      fontWeight: FontWeight.bold,
                      color: AppTheme.textMuted,
                    ),
                    counterText: '',
                    filled: true,
                    fillColor: AppTheme.background,
                    contentPadding: const EdgeInsets.symmetric(
                        horizontal: 16, vertical: 16),
                    border: OutlineInputBorder(
                      borderRadius: BorderRadius.circular(14),
                      borderSide: const BorderSide(color: AppTheme.border),
                    ),
                    enabledBorder: OutlineInputBorder(
                      borderRadius: BorderRadius.circular(14),
                      borderSide: const BorderSide(color: AppTheme.border),
                    ),
                    focusedBorder: OutlineInputBorder(
                      borderRadius: BorderRadius.circular(14),
                      borderSide: const BorderSide(
                          color: AppTheme.primaryDark, width: 1.8),
                    ),
                  ),
                ),
                const SizedBox(height: 26),

                // Large Circular Amber Voice Mic Button
                Center(
                  child: Column(
                    children: [
                      GestureDetector(
                        onTap: _listenForMobile,
                        child: Container(
                          width: 74,
                          height: 74,
                          decoration: BoxDecoration(
                            color: _isListening
                                ? AppTheme.error
                                : AppTheme.secondary,
                            shape: BoxShape.circle,
                            boxShadow: [
                              BoxShadow(
                                color: (_isListening
                                        ? AppTheme.error
                                        : AppTheme.secondary)
                                    .withValues(alpha: 0.28),
                                blurRadius: 18,
                                spreadRadius: 4,
                              ),
                            ],
                          ),
                          child: Icon(
                            _isListening
                                ? Icons.graphic_eq_rounded
                                : Icons.mic_rounded,
                            color: Colors.white,
                            size: 34,
                          ),
                        ),
                      ),
                      const SizedBox(height: 12),
                      Text(
                        _isListening
                            ? 'सुन रहे हैं... बोलें'
                            : 'माइक दबाकर नंबर बोलें',
                        style: TextStyle(
                          fontSize: 14,
                          fontWeight: FontWeight.bold,
                          color:
                              _isListening ? AppTheme.error : AppTheme.textDark,
                        ),
                      ),
                      const SizedBox(height: 2),
                      const Text(
                        'Tap mic and speak your 10-digit number',
                        style:
                            TextStyle(fontSize: 12, color: AppTheme.textMuted),
                      ),
                    ],
                  ),
                ),
                const SizedBox(height: 28),

                ElevatedButton.icon(
                  onPressed: _isLoading ? null : _submitOtp,
                  icon: _isLoading
                      ? const SizedBox.shrink()
                      : const Icon(Icons.sms_outlined, size: 20),
                  label: _isLoading
                      ? const SizedBox(
                          height: 22,
                          width: 22,
                          child: CircularProgressIndicator(
                              strokeWidth: 2.5, color: Colors.white),
                        )
                      : const Text(
                          'ओटीपी प्राप्त करें (Send OTP)',
                          style: TextStyle(
                              fontSize: 16, fontWeight: FontWeight.bold),
                        ),
                  style: ElevatedButton.styleFrom(
                    backgroundColor: _role == 'recruiter'
                        ? AppTheme.recruiter
                        : AppTheme.primaryDark,
                    foregroundColor: Colors.white,
                    elevation: 0,
                    minimumSize: const Size.fromHeight(54),
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(14),
                    ),
                  ),
                ),
              ],

              const SizedBox(height: 20),
              Row(
                mainAxisAlignment: MainAxisAlignment.center,
                children: [
                  const Text(
                    "Don't have a profile? ",
                    style: TextStyle(color: AppTheme.textMuted, fontSize: 13),
                  ),
                  TextButton(
                    onPressed: () {
                      Navigator.pushReplacement(
                        context,
                        MaterialPageRoute(
                          builder: (_) => const RegisterScreen(),
                        ),
                      );
                    },
                    child: const Text(
                      'Create Profile',
                      style: TextStyle(fontWeight: FontWeight.bold),
                    ),
                  ),
                ],
              ),
            ],
          ),
        ),
      ),
    );
  }

  InputDecoration _softInputDecoration(String hint) {
    return InputDecoration(
      hintText: hint,
      hintStyle: const TextStyle(color: AppTheme.textMuted, fontSize: 14),
      filled: true,
      fillColor: const Color(0xFFF3F4F6),
      contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 14),
      border: OutlineInputBorder(
        borderRadius: BorderRadius.circular(12),
        borderSide: BorderSide.none,
      ),
      focusedBorder: OutlineInputBorder(
        borderRadius: BorderRadius.circular(12),
        borderSide: const BorderSide(color: AppTheme.primaryDark, width: 1.5),
      ),
    );
  }
}

class _FieldLabel extends StatelessWidget {
  final IconData icon;
  final String text;
  const _FieldLabel({required this.icon, required this.text});

  @override
  Widget build(BuildContext context) {
    return Row(
      children: [
        Icon(icon, size: 16, color: AppTheme.primaryDark),
        const SizedBox(width: 6),
        Text(
          text,
          style: const TextStyle(
            fontSize: 13.5,
            fontWeight: FontWeight.w600,
            color: AppTheme.textDark,
          ),
        ),
      ],
    );
  }
}

class _ModeTab extends StatelessWidget {
  final String label;
  final IconData icon;
  final bool selected;
  final VoidCallback onTap;

  const _ModeTab({
    required this.label,
    required this.icon,
    required this.selected,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    return InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(10),
      child: AnimatedContainer(
        duration: const Duration(milliseconds: 160),
        padding: const EdgeInsets.symmetric(vertical: 11, horizontal: 8),
        decoration: BoxDecoration(
          color: selected ? AppTheme.primaryDark : Colors.transparent,
          borderRadius: BorderRadius.circular(10),
        ),
        child: Row(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Icon(
              icon,
              size: 16,
              color: selected ? Colors.white : AppTheme.textMuted,
            ),
            const SizedBox(width: 6),
            Text(
              label,
              style: TextStyle(
                fontSize: 13.5,
                fontWeight: FontWeight.bold,
                color: selected ? Colors.white : AppTheme.textMuted,
              ),
            ),
          ],
        ),
      ),
    );
  }
}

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
      borderRadius: BorderRadius.circular(14),
      child: AnimatedContainer(
        duration: const Duration(milliseconds: 180),
        padding: const EdgeInsets.symmetric(vertical: 14, horizontal: 10),
        decoration: BoxDecoration(
          color: selected ? color.withValues(alpha: 0.08) : Colors.white,
          borderRadius: BorderRadius.circular(14),
          border: Border.all(
            color: selected ? color : AppTheme.border,
            width: selected ? 1.8 : 1,
          ),
        ),
        child: Column(
          children: [
            Icon(icon, size: 26, color: selected ? color : AppTheme.textMuted),
            const SizedBox(height: 6),
            Text(
              titleHi,
              style: TextStyle(
                fontSize: 14,
                fontWeight: FontWeight.bold,
                color: selected ? color : AppTheme.textDark,
              ),
            ),
            Text(
              titleEn,
              style: const TextStyle(fontSize: 11.5, color: AppTheme.textMuted),
            ),
          ],
        ),
      ),
    );
  }
}
