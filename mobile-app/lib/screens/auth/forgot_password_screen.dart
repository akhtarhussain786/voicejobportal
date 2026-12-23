import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import '../../core/theme/app_theme.dart';
import '../../providers/auth_provider.dart';

class ForgotPasswordScreen extends StatefulWidget {
  final String? initialIdentifier;
  const ForgotPasswordScreen({super.key, this.initialIdentifier});

  @override
  State<ForgotPasswordScreen> createState() => _ForgotPasswordScreenState();
}

class _ForgotPasswordScreenState extends State<ForgotPasswordScreen> {
  final _formKey = GlobalKey<FormState>();
  late final TextEditingController _identifierController;
  final TextEditingController _otpController = TextEditingController();
  final TextEditingController _passwordController = TextEditingController();

  bool _otpSent = false;
  bool _sendingOtp = false;
  bool _updating = false;
  bool _obscurePassword = true;
  String? _devOtpHint;

  @override
  void initState() {
    super.initState();
    _identifierController =
        TextEditingController(text: widget.initialIdentifier ?? '');
  }

  @override
  void dispose() {
    _identifierController.dispose();
    _otpController.dispose();
    _passwordController.dispose();
    super.dispose();
  }

  Future<void> _sendResetOtp() async {
    final identifier = _identifierController.text.trim();
    if (identifier.isEmpty) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text('कृपया अपना पंजीकृत मोबाइल नंबर या ईमेल दर्ज करें।'),
        ),
      );
      return;
    }

    setState(() => _sendingOtp = true);
    final auth = context.read<AuthProvider>();
    final data = await auth.forgotPassword(identifier);
    setState(() => _sendingOtp = false);

    if (!mounted) return;
    if (data != null) {
      setState(() {
        _otpSent = true;
        _devOtpHint = data['dev_otp']?.toString();
      });
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(
            _devOtpHint != null
                ? 'OTP भेजा गया (Demo OTP: $_devOtpHint)'
                : 'OTP आपके पंजीकृत मोबाइल नंबर पर भेजा गया।',
          ),
        ),
      );
    } else {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(auth.errorMessage ?? 'OTP भेजने में समस्या हुई।')),
      );
    }
  }

  Future<void> _resetPassword() async {
    if (!_formKey.currentState!.validate()) return;

    setState(() => _updating = true);
    final auth = context.read<AuthProvider>();
    final ok = await auth.resetPassword(
      _identifierController.text.trim(),
      _otpController.text.trim(),
      _passwordController.text,
    );
    setState(() => _updating = false);

    if (!mounted) return;
    if (ok) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text('पासवर्ड सफलतापूर्वक अपडेट हो गया। कृपया लॉगिन करें।'),
          backgroundColor: AppTheme.success,
        ),
      );
      Navigator.pop(context, _identifierController.text.trim());
    } else {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(auth.errorMessage ?? 'पासवर्ड रीसेट विफल हुआ।')),
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppTheme.background,
      appBar: AppBar(
        backgroundColor: Colors.white,
        foregroundColor: AppTheme.textDark,
        elevation: 0,
        centerTitle: false,
        title: const Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              'पासवर्ड बदलें (Forgot Password)',
              style: TextStyle(
                fontSize: 17,
                fontWeight: FontWeight.bold,
                color: AppTheme.textDark,
              ),
            ),
            Text(
              '2 आसान चरणों में नया पासवर्ड सेट करें',
              style: TextStyle(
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
          padding: const EdgeInsets.all(16),
          child: Form(
            key: _formKey,
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                // 2-Step Indicator Pills
                Row(
                  children: [
                    Expanded(
                      child: _StepPill(
                        step: '1',
                        label: 'OTP भेजें',
                        active: true,
                        done: _otpSent,
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: _StepPill(
                        step: '2',
                        label: 'नया Password',
                        active: _otpSent,
                        done: false,
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 16),

                // Card 1: Mobile / Email
                Container(
                  padding: const EdgeInsets.all(16),
                  decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(18),
                    border: Border.all(color: AppTheme.border),
                  ),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [
                      const Row(
                        children: [
                          Icon(Icons.looks_one_rounded,
                              size: 18, color: AppTheme.primaryDark),
                          SizedBox(width: 6),
                          Text(
                            'मोबाइल / ईमेल डालें',
                            style: TextStyle(
                              fontSize: 15,
                              fontWeight: FontWeight.bold,
                              color: AppTheme.textDark,
                            ),
                          ),
                        ],
                      ),
                      const SizedBox(height: 12),
                      const Row(
                        children: [
                          Icon(Icons.phone_android_rounded,
                              size: 14, color: AppTheme.primaryDark),
                          SizedBox(width: 6),
                          Text(
                            'मोबाइल नंबर / Email',
                            style: TextStyle(
                              fontSize: 12.5,
                              fontWeight: FontWeight.w600,
                              color: AppTheme.textDark,
                            ),
                          ),
                        ],
                      ),
                      const SizedBox(height: 8),
                      TextFormField(
                        controller: _identifierController,
                        decoration: _softDecoration('9876543210'),
                        validator: (v) => (v == null || v.trim().isEmpty)
                            ? 'Mobile or email is required'
                            : null,
                      ),
                      const SizedBox(height: 14),
                      ElevatedButton.icon(
                        onPressed: _sendingOtp ? null : _sendResetOtp,
                        icon: _sendingOtp
                            ? const SizedBox.shrink()
                            : const Icon(Icons.sms_outlined, size: 18),
                        label: _sendingOtp
                            ? const SizedBox(
                                height: 20,
                                width: 20,
                                child: CircularProgressIndicator(
                                    strokeWidth: 2, color: Colors.white),
                              )
                            : const Text(
                                'Send OTP',
                                style: TextStyle(
                                    fontSize: 15, fontWeight: FontWeight.bold),
                              ),
                        style: ElevatedButton.styleFrom(
                          backgroundColor: AppTheme.primaryDark,
                          foregroundColor: Colors.white,
                          elevation: 0,
                          minimumSize: const Size.fromHeight(48),
                          shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(12),
                          ),
                        ),
                      ),
                      if (_devOtpHint != null) ...[
                        const SizedBox(height: 10),
                        Container(
                          padding: const EdgeInsets.symmetric(
                              horizontal: 12, vertical: 8),
                          decoration: BoxDecoration(
                            color: AppTheme.primary.withValues(alpha: 0.08),
                            borderRadius: BorderRadius.circular(10),
                          ),
                          child: Text(
                            'Demo OTP: $_devOtpHint',
                            style: const TextStyle(
                              fontSize: 13,
                              fontWeight: FontWeight.bold,
                              color: AppTheme.primaryDark,
                            ),
                            textAlign: TextAlign.center,
                          ),
                        ),
                      ],
                    ],
                  ),
                ),
                const SizedBox(height: 16),

                // Card 2: OTP & New Password
                Container(
                  padding: const EdgeInsets.all(16),
                  decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(18),
                    border: Border.all(
                      color:
                          _otpSent ? AppTheme.primaryDark : AppTheme.border,
                    ),
                  ),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [
                      const Row(
                        children: [
                          Icon(Icons.looks_two_rounded,
                              size: 18, color: AppTheme.primaryDark),
                          SizedBox(width: 6),
                          Text(
                            'ओटीपी और नया पासवर्ड',
                            style: TextStyle(
                              fontSize: 15,
                              fontWeight: FontWeight.bold,
                              color: AppTheme.textDark,
                            ),
                          ),
                        ],
                      ),
                      const SizedBox(height: 12),
                      const Row(
                        children: [
                          Icon(Icons.pin_outlined,
                              size: 14, color: AppTheme.textMuted),
                          SizedBox(width: 6),
                          Text(
                            'OTP दर्ज करें',
                            style: TextStyle(
                              fontSize: 12.5,
                              fontWeight: FontWeight.w600,
                              color: AppTheme.textDark,
                            ),
                          ),
                        ],
                      ),
                      const SizedBox(height: 8),
                      TextFormField(
                        controller: _otpController,
                        keyboardType: TextInputType.number,
                        maxLength: 6,
                        decoration: _softDecoration('6-अंकों का OTP')
                            .copyWith(counterText: ''),
                        validator: (v) => (v == null || v.trim().length < 4)
                            ? 'Enter valid OTP'
                            : null,
                      ),
                      const SizedBox(height: 14),
                      const Row(
                        children: [
                          Icon(Icons.key_outlined,
                              size: 14, color: AppTheme.textMuted),
                          SizedBox(width: 6),
                          Text(
                            'नया पासवर्ड (New Password)',
                            style: TextStyle(
                              fontSize: 12.5,
                              fontWeight: FontWeight.w600,
                              color: AppTheme.textDark,
                            ),
                          ),
                        ],
                      ),
                      const SizedBox(height: 8),
                      TextFormField(
                        controller: _passwordController,
                        obscureText: _obscurePassword,
                        decoration: _softDecoration('कम से कम 6 अक्षर').copyWith(
                          suffixIcon: IconButton(
                            icon: Icon(
                              _obscurePassword
                                  ? Icons.visibility_off_outlined
                                  : Icons.visibility_outlined,
                              size: 18,
                              color: AppTheme.textMuted,
                            ),
                            onPressed: () => setState(
                                () => _obscurePassword = !_obscurePassword),
                          ),
                        ),
                        validator: (v) => (v == null || v.length < 6)
                            ? 'कम से कम 6 अक्षर डालें'
                            : null,
                      ),
                      const SizedBox(height: 16),
                      ElevatedButton.icon(
                        onPressed: _updating ? null : _resetPassword,
                        icon: _updating
                            ? const SizedBox.shrink()
                            : const Icon(Icons.check_circle_outline_rounded,
                                size: 18),
                        label: _updating
                            ? const SizedBox(
                                height: 20,
                                width: 20,
                                child: CircularProgressIndicator(
                                    strokeWidth: 2, color: Colors.white),
                              )
                            : const Text(
                                'पासवर्ड अपडेट करें (Update)',
                                style: TextStyle(
                                    fontSize: 15, fontWeight: FontWeight.bold),
                              ),
                        style: ElevatedButton.styleFrom(
                          backgroundColor: AppTheme.primaryDark,
                          foregroundColor: Colors.white,
                          elevation: 0,
                          minimumSize: const Size.fromHeight(48),
                          shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(12),
                          ),
                        ),
                      ),
                    ],
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }

  InputDecoration _softDecoration(String hint) {
    return InputDecoration(
      hintText: hint,
      hintStyle: const TextStyle(color: AppTheme.textMuted, fontSize: 13.5),
      filled: true,
      fillColor: const Color(0xFFF3F4F6),
      contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 13),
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

class _StepPill extends StatelessWidget {
  final String step;
  final String label;
  final bool active;
  final bool done;

  const _StepPill({
    required this.step,
    required this.label,
    required this.active,
    required this.done,
  });

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
      decoration: BoxDecoration(
        color: active ? AppTheme.primary.withValues(alpha: 0.1) : Colors.white,
        borderRadius: BorderRadius.circular(20),
        border: Border.all(
          color: active ? AppTheme.primaryDark : AppTheme.border,
        ),
      ),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          CircleAvatar(
            radius: 10,
            backgroundColor: active ? AppTheme.primaryDark : AppTheme.border,
            child: Icon(
              done ? Icons.check : null,
              size: 12,
              color: Colors.white,
            ).letIf(!done, (_) {
              return Text(
                step,
                style: const TextStyle(
                  fontSize: 11,
                  fontWeight: FontWeight.bold,
                  color: Colors.white,
                ),
              );
            }),
          ),
          const SizedBox(width: 6),
          Text(
            label,
            style: TextStyle(
              fontSize: 12.5,
              fontWeight: FontWeight.bold,
              color: active ? AppTheme.primaryDark : AppTheme.textMuted,
            ),
          ),
        ],
      ),
    );
  }
}

extension _WidgetExt on Widget {
  Widget letIf(bool cond, Widget Function(Widget) builder) {
    return cond ? builder(this) : this;
  }
}
