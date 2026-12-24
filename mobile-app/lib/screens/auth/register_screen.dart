import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import '../../core/theme/app_theme.dart';
import '../../core/utils/voice_form_parser.dart';
import '../../providers/auth_provider.dart';
import '../../widgets/server_settings_dialog.dart';
import '../../widgets/voice_form_fill_card.dart';
import '../home/home_screen.dart';
import '../recruiter/recruiter_home_screen.dart';
import 'login_screen.dart';

class RegisterScreen extends StatefulWidget {
  const RegisterScreen({super.key});

  @override
  State<RegisterScreen> createState() => _RegisterScreenState();
}

class _RegisterScreenState extends State<RegisterScreen> {
  final _formKey = GlobalKey<FormState>();

  final TextEditingController _nameController = TextEditingController();
  final TextEditingController _mobileController = TextEditingController();
  final TextEditingController _emailController = TextEditingController();
  final TextEditingController _passwordController = TextEditingController();
  final TextEditingController _confirmPasswordController =
      TextEditingController();

  // Seeker fields
  final TextEditingController _cityController = TextEditingController();
  final TextEditingController _skillController = TextEditingController();
  final TextEditingController _expController = TextEditingController(text: '0');
  final TextEditingController _salaryController = TextEditingController();

  // Recruiter fields
  final TextEditingController _companyController = TextEditingController();

  String _role = 'seeker';
  bool _isLoading = false;
  bool _obscurePassword = true;
  bool _isDuplicateError = false;
  String? _bannerError;

  static const List<Map<String, dynamic>> _commonSkills = [
    {'name': 'Driver', 'icon': Icons.directions_car_outlined},
    {'name': 'Electrician', 'icon': Icons.electrical_services_outlined},
    {'name': 'Welder', 'icon': Icons.build_outlined},
    {'name': 'Cook', 'icon': Icons.restaurant_outlined},
    {'name': 'Mason', 'icon': Icons.foundation_outlined},
    {'name': 'Security Guard', 'icon': Icons.security_outlined},
    {'name': 'Delivery Executive', 'icon': Icons.local_shipping_outlined},
    {'name': 'Plumber', 'icon': Icons.plumbing_outlined},
  ];

  @override
  void initState() {
    super.initState();
    _role = context.read<AuthProvider>().selectedRole;
  }

  @override
  void dispose() {
    _nameController.dispose();
    _mobileController.dispose();
    _emailController.dispose();
    _passwordController.dispose();
    _confirmPasswordController.dispose();
    _cityController.dispose();
    _skillController.dispose();
    _expController.dispose();
    _salaryController.dispose();
    _companyController.dispose();
    super.dispose();
  }

  Color get _accent =>
      _role == 'recruiter' ? AppTheme.recruiter : AppTheme.primaryDark;

  Future<void> _applyVoiceFields(VoiceFormFields fields) async {
    final Map<String, ({TextEditingController ctrl, String newVal})> candidates = {
      if (fields.name != null) 'Name': (ctrl: _nameController, newVal: fields.name!),
      if (fields.mobile != null)
        'Mobile': (ctrl: _mobileController, newVal: fields.mobile!),
      if (fields.email != null)
        'Email': (ctrl: _emailController, newVal: fields.email!),
      if (_role == 'seeker' && fields.address != null)
        'City / Address': (ctrl: _cityController, newVal: fields.address!),
      if (_role == 'seeker' && fields.skill != null)
        'Skill': (ctrl: _skillController, newVal: fields.skill!),
      if (_role == 'seeker' && fields.experienceYears != null)
        'Experience': (
          ctrl: _expController,
          newVal: fields.experienceYears!.toString()
        ),
      if (_role == 'seeker' && fields.expectedSalary != null)
        'Expected Salary': (
          ctrl: _salaryController,
          newVal: fields.expectedSalary.toString()
        ),
      if (_role == 'recruiter' && fields.company != null)
        'Company': (ctrl: _companyController, newVal: fields.company!),
    };

    final conflicts = <String, ({TextEditingController ctrl, String oldVal, String newVal})>{};
    int autoFilledCount = 0;

    setState(() {
      candidates.forEach((label, entry) {
        final existing = entry.ctrl.text.trim();
        final isDefaultExp = label == 'Experience' && existing == '0';
        if (existing.isEmpty || isDefaultExp) {
          entry.ctrl.text = entry.newVal;
          autoFilledCount++;
        } else if (existing.toLowerCase() != entry.newVal.toLowerCase()) {
          conflicts[label] = (
            ctrl: entry.ctrl,
            oldVal: existing,
            newVal: entry.newVal,
          );
        }
      });
    });

    if (conflicts.isNotEmpty && mounted) {
      final confirm = await showDialog<bool>(
        context: context,
        builder: (ctx) => AlertDialog(
          title: const Text('Update Existing Fields?'),
          content: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              const Text(
                'You already entered values for these fields. Replace them with voice input?',
                style: TextStyle(fontSize: 13.5),
              ),
              const SizedBox(height: 12),
              ...conflicts.entries.map(
                (e) => Padding(
                  padding: const EdgeInsets.only(bottom: 6),
                  child: Text(
                    '• ${e.key}: "${e.value.oldVal}" → "${e.value.newVal}"',
                    style: const TextStyle(
                      fontSize: 13,
                      fontWeight: FontWeight.w600,
                    ),
                  ),
                ),
              ),
            ],
          ),
          actions: [
            TextButton(
              onPressed: () => Navigator.pop(ctx, false),
              child: const Text('Keep Existing'),
            ),
            ElevatedButton(
              onPressed: () => Navigator.pop(ctx, true),
              style: ElevatedButton.styleFrom(
                backgroundColor: _accent,
                foregroundColor: Colors.white,
              ),
              child: const Text('Replace'),
            ),
          ],
        ),
      );

      if (confirm == true && mounted) {
        setState(() {
          conflicts.forEach((_, item) {
            item.ctrl.text = item.newVal;
            autoFilledCount++;
          });
        });
      }
    }

    if (autoFilledCount > 0 && mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text('$autoFilledCount फ़ील्ड आवाज़ से भर दिए गए! कृपया जांच लें।'),
          backgroundColor: AppTheme.primaryDark,
        ),
      );
    }
  }

  Future<void> _submit() async {
    setState(() {
      _bannerError = null;
      _isDuplicateError = false;
    });

    if (!_formKey.currentState!.validate()) return;

    final auth = context.read<AuthProvider>();
    auth.selectedRole = _role;

    final payload = <String, dynamic>{
      'role': _role,
      'name': _nameController.text.trim(),
      'mobile': _mobileController.text.trim(),
      'password': _passwordController.text,
    };

    final email = _emailController.text.trim();
    if (email.isNotEmpty) {
      payload['email'] = email;
    }

    if (_role == 'seeker') {
      payload['city'] = _cityController.text.trim();
      payload['district'] = _cityController.text.trim();
      payload['skill'] = _skillController.text.trim();
      payload['experience_years'] =
          double.tryParse(_expController.text.trim()) ?? 0;
      final salary = int.tryParse(_salaryController.text.trim());
      if (salary != null && salary > 0) {
        payload['expected_salary'] = salary;
      }
    } else {
      payload['company'] = _companyController.text.trim();
    }

    setState(() => _isLoading = true);
    final success = await auth.registerUser(payload);
    setState(() => _isLoading = false);

    if (!mounted) return;
    if (success) {
      if (auth.isRecruiter) {
        Navigator.pushAndRemoveUntil(
          context,
          MaterialPageRoute(builder: (_) => const RecruiterHomeScreen()),
          (_) => false,
        );
      } else {
        Navigator.pushAndRemoveUntil(
          context,
          MaterialPageRoute(builder: (_) => const HomeScreen()),
          (_) => false,
        );
      }
    } else {
      setState(() {
        _bannerError =
            auth.errorMessage ?? 'Registration failed. Please try again.';
        _isDuplicateError = auth.errorCode == 'DUPLICATE_ACCOUNT';
      });
    }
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
              'नया खाता बनाएँ (Register)',
              style: TextStyle(
                fontSize: 18,
                fontWeight: FontWeight.bold,
                color: AppTheme.textDark,
              ),
            ),
            Text(
              _role == 'recruiter'
                  ? 'Recruiter Profile'
                  : 'Job Seeker Profile',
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
            tooltip: 'Server Settings',
            onPressed: () => showServerSettingsDialog(context),
          ),
        ],
      ),
      body: SafeArea(
        child: SingleChildScrollView(
          padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 10),
          child: Form(
            key: _formKey,
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                // Role Switcher
                Container(
                  padding: const EdgeInsets.all(4),
                  decoration: BoxDecoration(
                    color: const Color(0xFFF3F4F6),
                    borderRadius: BorderRadius.circular(14),
                  ),
                  child: Row(
                    children: [
                      Expanded(
                        child: _RolePill(
                          icon: Icons.person_search_rounded,
                          label: 'नौकरी चाहिए',
                          color: AppTheme.primaryDark,
                          selected: _role == 'seeker',
                          onTap: () => setState(() => _role = 'seeker'),
                        ),
                      ),
                      Expanded(
                        child: _RolePill(
                          icon: Icons.business_center_rounded,
                          label: 'भर्ती करनी है',
                          color: AppTheme.recruiter,
                          selected: _role == 'recruiter',
                          onTap: () => setState(() => _role = 'recruiter'),
                        ),
                      ),
                    ],
                  ),
                ),
                const SizedBox(height: 16),

                // Smart Voice Auto-Fill Card
                VoiceFormFillCard(
                  accentColor: _accent,
                  onFieldsExtracted: _applyVoiceFields,
                ),
                const SizedBox(height: 18),

                if (_bannerError != null) ...[
                  Container(
                    padding: const EdgeInsets.all(14),
                    decoration: BoxDecoration(
                      color: AppTheme.error.withValues(alpha: 0.08),
                      borderRadius: BorderRadius.circular(12),
                      border:
                          Border.all(color: AppTheme.error.withValues(alpha: 0.4)),
                    ),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Row(
                          children: [
                            const Icon(Icons.error_outline,
                                color: AppTheme.error, size: 20),
                            const SizedBox(width: 8),
                            Expanded(
                              child: Text(
                                _bannerError!,
                                style: const TextStyle(
                                  color: AppTheme.error,
                                  fontWeight: FontWeight.w600,
                                ),
                              ),
                            ),
                          ],
                        ),
                        if (_isDuplicateError) ...[
                          const SizedBox(height: 10),
                          SizedBox(
                            width: double.infinity,
                            child: OutlinedButton.icon(
                              onPressed: () {
                                Navigator.pushReplacement(
                                  context,
                                  MaterialPageRoute(
                                    builder: (_) => LoginScreen(
                                      initialIdentifier:
                                          _mobileController.text.trim(),
                                    ),
                                  ),
                                );
                              },
                              icon: const Icon(Icons.login_rounded, size: 18),
                              label: const Text('Go to Login'),
                              style: OutlinedButton.styleFrom(
                                foregroundColor: AppTheme.primaryDark,
                                side: const BorderSide(
                                    color: AppTheme.primaryDark),
                              ),
                            ),
                          ),
                        ],
                      ],
                    ),
                  ),
                  const SizedBox(height: 16),
                ],

                // Full Name
                _FormLabel(
                  icon: Icons.person_outline_rounded,
                  text: _role == 'recruiter'
                      ? 'संपर्क व्यक्ति (Contact Person)'
                      : 'पूरा नाम (Full Name)',
                  accent: _accent,
                ),
                const SizedBox(height: 6),
                TextFormField(
                  controller: _nameController,
                  textCapitalization: TextCapitalization.words,
                  decoration: _softDecoration('जैसे: रमेश कुमार'),
                  validator: (v) => (v == null || v.trim().length < 2)
                      ? 'Please enter your full name'
                      : null,
                ),
                const SizedBox(height: 14),

                // Mobile Number
                _FormLabel(
                  icon: Icons.phone_android_rounded,
                  text: 'मोबाइल नंबर (Mobile)',
                  accent: _accent,
                ),
                const SizedBox(height: 6),
                TextFormField(
                  controller: _mobileController,
                  keyboardType: TextInputType.phone,
                  maxLength: 10,
                  decoration: _softDecoration('9876543210').copyWith(
                    counterText: '',
                    prefixText: '+91 ',
                  ),
                  validator: (v) {
                    final clean = (v ?? '').replaceAll(RegExp(r'\D'), '');
                    if (clean.length != 10) {
                      return 'Enter a valid 10-digit mobile number';
                    }
                    return null;
                  },
                ),
                const SizedBox(height: 14),

                // Email (Optional)
                _FormLabel(
                  icon: Icons.email_outlined,
                  text: 'ईमेल (Email - Optional)',
                  accent: _accent,
                ),
                const SizedBox(height: 6),
                TextFormField(
                  controller: _emailController,
                  keyboardType: TextInputType.emailAddress,
                  decoration: _softDecoration('optional@email.com'),
                  validator: (v) {
                    final val = (v ?? '').trim();
                    if (val.isNotEmpty &&
                        !RegExp(r'^[^@\s]+@[^@\s]+\.[^@\s]+$').hasMatch(val)) {
                      return 'Enter a valid email address';
                    }
                    return null;
                  },
                ),
                const SizedBox(height: 14),

                // Password & Confirm 2-column row
                Row(
                  children: [
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          _FormLabel(
                            icon: Icons.lock_outline_rounded,
                            text: 'Password',
                            accent: _accent,
                          ),
                          const SizedBox(height: 6),
                          TextFormField(
                            controller: _passwordController,
                            obscureText: _obscurePassword,
                            decoration: _softDecoration('••••••').copyWith(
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
                                ? 'Min 6 chars'
                                : null,
                          ),
                        ],
                      ),
                    ),
                    const SizedBox(width: 12),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          _FormLabel(
                            icon: Icons.lock_outline_rounded,
                            text: 'Confirm',
                            accent: _accent,
                          ),
                          const SizedBox(height: 6),
                          TextFormField(
                            controller: _confirmPasswordController,
                            obscureText: _obscurePassword,
                            decoration: _softDecoration('••••••'),
                            validator: (v) => v != _passwordController.text
                                ? 'Mismatch'
                                : null,
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 14),

                if (_role == 'recruiter') ...[
                  _FormLabel(
                    icon: Icons.business_rounded,
                    text: 'कंपनी / दुकान का नाम (Company Name)',
                    accent: _accent,
                  ),
                  const SizedBox(height: 6),
                  TextFormField(
                    controller: _companyController,
                    textCapitalization: TextCapitalization.words,
                    decoration: _softDecoration('Company / Shop Name'),
                    validator: (v) => (v == null || v.trim().length < 2)
                        ? 'Please enter your company name'
                        : null,
                  ),
                  const SizedBox(height: 14),
                ] else ...[
                  // City
                  _FormLabel(
                    icon: Icons.location_on_outlined,
                    text: 'शहर (City)',
                    accent: _accent,
                  ),
                  const SizedBox(height: 6),
                  TextFormField(
                    controller: _cityController,
                    textCapitalization: TextCapitalization.words,
                    decoration: _softDecoration('जैसे: पटना, लखनऊ, दिल्ली'),
                    validator: (v) => (v == null || v.trim().length < 2)
                        ? 'Please enter your city'
                        : null,
                  ),
                  const SizedBox(height: 14),

                  // Skill
                  _FormLabel(
                    icon: Icons.handyman_outlined,
                    text: 'हुनर / काम चुनें (Skill)',
                    accent: _accent,
                  ),
                  const SizedBox(height: 6),
                  TextFormField(
                    controller: _skillController,
                    textCapitalization: TextCapitalization.words,
                    decoration: _softDecoration('Driver, Electrician, Cook...'),
                    validator: (v) => (v == null || v.trim().length < 2)
                        ? 'Please enter or select your skill'
                        : null,
                  ),
                  const SizedBox(height: 10),
                  Wrap(
                    spacing: 8,
                    runSpacing: 8,
                    children: _commonSkills.map((item) {
                      final name = item['name'] as String;
                      final icon = item['icon'] as IconData;
                      final isSelected =
                          _skillController.text.trim().toLowerCase() ==
                              name.toLowerCase();
                      return InkWell(
                        onTap: () =>
                            setState(() => _skillController.text = name),
                        borderRadius: BorderRadius.circular(20),
                        child: Container(
                          padding: const EdgeInsets.symmetric(
                              horizontal: 12, vertical: 7),
                          decoration: BoxDecoration(
                            color: isSelected
                                ? AppTheme.primary.withValues(alpha: 0.1)
                                : Colors.white,
                            borderRadius: BorderRadius.circular(20),
                            border: Border.all(
                              color: isSelected
                                  ? AppTheme.primaryDark
                                  : AppTheme.border,
                            ),
                          ),
                          child: Row(
                            mainAxisSize: MainAxisSize.min,
                            children: [
                              Icon(
                                icon,
                                size: 14,
                                color: isSelected
                                    ? AppTheme.primaryDark
                                    : AppTheme.textMuted,
                              ),
                              const SizedBox(width: 5),
                              Text(
                                name,
                                style: TextStyle(
                                  fontSize: 12,
                                  fontWeight: FontWeight.w600,
                                  color: isSelected
                                      ? AppTheme.primaryDark
                                      : AppTheme.textDark,
                                ),
                              ),
                            ],
                          ),
                        ),
                      );
                    }).toList(),
                  ),
                  const SizedBox(height: 14),

                  // Experience & Expected Salary
                  Row(
                    children: [
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            _FormLabel(
                              icon: Icons.timeline_rounded,
                              text: 'अनुभव (Years)',
                              accent: _accent,
                            ),
                            const SizedBox(height: 6),
                            TextFormField(
                              controller: _expController,
                              keyboardType:
                                  const TextInputType.numberWithOptions(
                                      decimal: true),
                              decoration: _softDecoration('2'),
                            ),
                          ],
                        ),
                      ),
                      const SizedBox(width: 12),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            _FormLabel(
                              icon: Icons.currency_rupee_rounded,
                              text: 'वेतन (Salary ₹)',
                              accent: _accent,
                            ),
                            const SizedBox(height: 6),
                            TextFormField(
                              controller: _salaryController,
                              keyboardType: TextInputType.number,
                              decoration: _softDecoration('15000'),
                            ),
                          ],
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 18),
                ],

                ElevatedButton.icon(
                  onPressed: _isLoading ? null : _submit,
                  icon: _isLoading
                      ? const SizedBox.shrink()
                      : const Icon(Icons.person_add_alt_1_rounded, size: 20),
                  label: _isLoading
                      ? const SizedBox(
                          height: 22,
                          width: 22,
                          child: CircularProgressIndicator(
                              strokeWidth: 2.5, color: Colors.white),
                        )
                      : const Text(
                          'प्रोफ़ाइल बनाएँ (Create Profile)',
                          style: TextStyle(
                            fontSize: 16,
                            fontWeight: FontWeight.bold,
                          ),
                        ),
                  style: ElevatedButton.styleFrom(
                    backgroundColor: _accent,
                    foregroundColor: Colors.white,
                    elevation: 0,
                    minimumSize: const Size.fromHeight(54),
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(14),
                    ),
                  ),
                ),
                const SizedBox(height: 12),

                Row(
                  mainAxisAlignment: MainAxisAlignment.center,
                  children: [
                    const Text(
                      'Already have a profile? ',
                      style: TextStyle(color: AppTheme.textMuted, fontSize: 13),
                    ),
                    TextButton(
                      onPressed: () {
                        Navigator.pushReplacement(
                          context,
                          MaterialPageRoute(
                            builder: (_) => const LoginScreen(),
                          ),
                        );
                      },
                      child: const Text(
                        'Login',
                        style: TextStyle(fontWeight: FontWeight.bold),
                      ),
                    ),
                  ],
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
      contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
      border: OutlineInputBorder(
        borderRadius: BorderRadius.circular(12),
        borderSide: BorderSide.none,
      ),
      focusedBorder: OutlineInputBorder(
        borderRadius: BorderRadius.circular(12),
        borderSide: BorderSide(color: _accent, width: 1.5),
      ),
    );
  }
}

class _FormLabel extends StatelessWidget {
  final IconData icon;
  final String text;
  final Color accent;
  const _FormLabel(
      {required this.icon, required this.text, required this.accent});

  @override
  Widget build(BuildContext context) {
    return Row(
      children: [
        Icon(icon, size: 15, color: accent),
        const SizedBox(width: 6),
        Flexible(
          child: Text(
            text,
            style: const TextStyle(
              fontSize: 13,
              fontWeight: FontWeight.w600,
              color: AppTheme.textDark,
            ),
          ),
        ),
      ],
    );
  }
}

class _RolePill extends StatelessWidget {
  final IconData icon;
  final String label;
  final Color color;
  final bool selected;
  final VoidCallback onTap;

  const _RolePill({
    required this.icon,
    required this.label,
    required this.color,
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
          color: selected ? color : Colors.transparent,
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
