import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import '../../core/theme/app_theme.dart';
import '../../providers/auth_provider.dart';
import '../../services/storage_service.dart';
import '../../services/tts_service.dart';
import '../../widgets/speaker_button.dart';
import '../auth/welcome_screen.dart';
import '../onboarding/voice_onboarding_screen.dart';

class ProfileScreen extends StatefulWidget {
  const ProfileScreen({super.key});

  @override
  State<ProfileScreen> createState() => _ProfileScreenState();
}

class _ProfileScreenState extends State<ProfileScreen> {
  late double _voiceSpeed;

  @override
  void initState() {
    super.initState();
    _voiceSpeed = StorageService.getVoiceSpeed();
  }

  @override
  Widget build(BuildContext context) {
    final auth = Provider.of<AuthProvider>(context);
    final profile = auth.currentProfile;

    return SafeArea(
      child: SingleChildScrollView(
        padding: const EdgeInsets.all(20),
      child: Column(
        children: [
          // Candidate Avatar & Name Card
          Container(
            width: double.infinity,
            padding: const EdgeInsets.all(20),
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.circular(20),
              border: Border.all(color: AppTheme.border),
            ),
            child: Column(
              children: [
                CircleAvatar(
                  radius: 40,
                  backgroundColor: AppTheme.primary.withValues(alpha: 0.15),
                  child: Text(
                    (profile?.name?.isNotEmpty ?? false)
                        ? profile!.name![0].toUpperCase()
                        : 'क',
                    style: const TextStyle(
                      fontSize: 32,
                      fontWeight: FontWeight.bold,
                      color: AppTheme.primary,
                    ),
                  ),
                ),
                const SizedBox(height: 12),
                Text(
                  profile?.name ?? 'उम्मीदवार',
                  style: const TextStyle(
                    fontSize: 22,
                    fontWeight: FontWeight.bold,
                    color: AppTheme.textDark,
                  ),
                ),
                const SizedBox(height: 4),
                Text(
                  profile?.mobile ?? auth.currentUser?.mobile ?? '',
                  style: const TextStyle(fontSize: 15, color: AppTheme.textMuted),
                ),
                const SizedBox(height: 14),

                // Read Profile Aloud Button
                if (profile != null)
                  SpeakerButton(
                    textToSpeak: profile.toReadAloudHindi(),
                    size: 32,
                  ),
              ],
            ),
          ),

          const SizedBox(height: 20),

          // Voice Edit Profile Action
          ElevatedButton.icon(
            onPressed: () {
              Navigator.push(
                context,
                MaterialPageRoute(builder: (_) => const VoiceOnboardingScreen()),
              );
            },
            icon: const Icon(Icons.mic_rounded),
            label: const Text('आवाज़ से प्रोफाइल बदलें (Edit Profile)'),
            style: ElevatedButton.styleFrom(
              backgroundColor: AppTheme.secondary,
            ),
          ),

          const SizedBox(height: 24),

          // Profile Details List
          Container(
            padding: const EdgeInsets.all(16),
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.circular(16),
              border: Border.all(color: AppTheme.border),
            ),
            child: Column(
              children: [
                _buildInfoTile('काम / हुनर', profile?.skill ?? 'निर्धारित नहीं'),
                _buildInfoTile('अनुभव', '${profile?.experienceYears ?? 0} साल'),
                _buildInfoTile('शहर / गाँव', profile?.city ?? 'बिहार'),
                _buildInfoTile('ज़िला', profile?.district ?? 'बिहार'),
                _buildInfoTile(
                  'इच्छित वेतन',
                  profile?.expectedSalary != null ? '₹${profile!.expectedSalary} / माह' : 'वार्तालाप',
                ),
                _buildInfoTile('पढ़ाई', profile?.education ?? 'सामान्य'),
                _buildInfoTile('गाड़ी / औज़ार', profile?.hasVehicleTools ?? 'नहीं'),
              ],
            ),
          ),

          const SizedBox(height: 24),

          // Voice Speech Speed Setting
          Container(
            padding: const EdgeInsets.all(16),
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.circular(16),
              border: Border.all(color: AppTheme.border),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Text(
                  'आवाज़ बोलने की गति (Speech Speed)',
                  style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold),
                ),
                const SizedBox(height: 8),
                Row(
                  children: [
                    const Text('धीमी'),
                    Expanded(
                      child: Slider(
                        value: _voiceSpeed,
                        min: 0.3,
                        max: 0.7,
                        activeColor: AppTheme.primary,
                        onChanged: (val) {
                          setState(() => _voiceSpeed = val);
                        },
                        onChangeEnd: (val) async {
                          await StorageService.saveVoiceSpeed(val);
                          await TtsService().init();
                          TtsService().speak('आवाज़ की गति ऐसी होगी।');
                        },
                      ),
                    ),
                    const Text('तेज़'),
                  ],
                ),
              ],
            ),
          ),

          const SizedBox(height: 24),

          // Logout Button
          OutlinedButton.icon(
            onPressed: () async {
              await auth.logout();
              if (context.mounted) {
                Navigator.pushAndRemoveUntil(
                  context,
                  MaterialPageRoute(builder: (_) => const WelcomeScreen()),
                  (route) => false,
                );
              }
            },
            icon: const Icon(Icons.logout_rounded, color: Colors.red),
            label: const Text('लॉगआउट (Sign Out)', style: TextStyle(color: Colors.red)),
            style: OutlinedButton.styleFrom(
              side: const BorderSide(color: Colors.red),
              minimumSize: const Size.fromHeight(50),
              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
            ),
          ),

          const SizedBox(height: 30),
        ],
      ),
      ),
    );
  }

  Widget _buildInfoTile(String label, String value) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 8.0),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          Text(label, style: const TextStyle(fontSize: 15, color: AppTheme.textMuted)),
          Text(value, style: const TextStyle(fontSize: 15, fontWeight: FontWeight.bold)),
        ],
      ),
    );
  }
}
