import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import '../../core/constants/app_strings.dart';
import '../../core/theme/app_theme.dart';
import '../../providers/onboarding_provider.dart';
import '../../widgets/speaker_button.dart';
import '../../widgets/voice_mic_button.dart';
import '../home/home_screen.dart';

class VoiceOnboardingScreen extends StatefulWidget {
  const VoiceOnboardingScreen({super.key});

  @override
  State<VoiceOnboardingScreen> createState() => _VoiceOnboardingScreenState();
}

class _VoiceOnboardingScreenState extends State<VoiceOnboardingScreen> {
  final TextEditingController _manualTextController = TextEditingController();

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      final onboarding = Provider.of<OnboardingProvider>(context, listen: false);
      onboarding.startVoiceOnboarding();
    });
  }

  void _showManualInputModal(OnboardingProvider onboarding) {
    _manualTextController.clear();
    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(24)),
      ),
      builder: (ctx) {
        return SafeArea(
          top: false,
          child: Padding(
            padding: EdgeInsets.only(
              left: 24,
              right: 24,
              top: 24,
              bottom: MediaQuery.of(ctx).viewInsets.bottom + 24,
            ),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  onboarding.currentQuestion['labelHi'],
                  style: const TextStyle(fontSize: 20, fontWeight: FontWeight.bold),
                ),
                const SizedBox(height: 8),
                Text(
                  onboarding.currentQuestion['questionHi'],
                  style: const TextStyle(fontSize: 16, color: AppTheme.textMuted),
                ),
                const SizedBox(height: 16),
                TextField(
                  controller: _manualTextController,
                  autofocus: true,
                  style: const TextStyle(fontSize: 18),
                  decoration: InputDecoration(
                    hintText: onboarding.currentQuestion['hintHi'],
                    border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
                  ),
                ),
                const SizedBox(height: 20),
                ElevatedButton(
                  onPressed: () {
                    final text = _manualTextController.text.trim();
                    if (text.isNotEmpty) {
                      Navigator.pop(ctx);
                      onboarding.submitManualAnswer(text);
                    }
                  },
                  child: const Text('जवाब सुरक्षित करें'),
                ),
              ],
            ),
          ),
        );
      },
    );
  }

  @override
  void dispose() {
    _manualTextController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final onboarding = Provider.of<OnboardingProvider>(context);

    // If onboarding is finished, navigate to HomeScreen
    if (onboarding.state == OnboardingStepState.completed) {
      WidgetsBinding.instance.addPostFrameCallback((_) {
        Navigator.pushReplacement(
          context,
          MaterialPageRoute(builder: (_) => const HomeScreen()),
        );
      });
    }

    final currentQ = onboarding.currentQuestion;
    final progress = (onboarding.currentQuestionIndex + 1) / onboarding.totalQuestions;

    return Scaffold(
      backgroundColor: Colors.white,
      appBar: AppBar(
        title: const Text('बोलकर प्रोफाइल बनाएँ'),
        actions: [
          TextButton.icon(
            onPressed: () => _showManualInputModal(onboarding),
            icon: const Icon(Icons.keyboard_alt_outlined, color: Colors.white),
            label: const Text('लिखें', style: TextStyle(color: Colors.white)),
          ),
        ],
      ),
      body: SafeArea(
        child: Padding(
          padding: const EdgeInsets.symmetric(horizontal: 24.0, vertical: 16.0),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.center,
            children: [
              // Progress Bar
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Text(
                    'सवाल ${onboarding.currentQuestionIndex + 1} / ${onboarding.totalQuestions}',
                    style: const TextStyle(
                      fontSize: 15,
                      fontWeight: FontWeight.bold,
                      color: AppTheme.primary,
                    ),
                  ),
                  Text(
                    currentQ['labelHi'],
                    style: const TextStyle(fontSize: 14, color: AppTheme.textMuted),
                  ),
                ],
              ),
              const SizedBox(height: 8),
              ClipRRect(
                borderRadius: BorderRadius.circular(6),
                child: LinearProgressIndicator(
                  value: progress,
                  minHeight: 8,
                  backgroundColor: AppTheme.border,
                  valueColor: const AlwaysStoppedAnimation<Color>(AppTheme.primary),
                ),
              ),

              const SizedBox(height: 36),

              // Question Card with TTS replay button
              Container(
                width: double.infinity,
                padding: const EdgeInsets.all(20),
                decoration: BoxDecoration(
                  color: AppTheme.primary.withOpacity(0.08),
                  borderRadius: BorderRadius.circular(20),
                  border: Border.all(color: AppTheme.primary.withOpacity(0.2)),
                ),
                child: Row(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Expanded(
                      child: Text(
                        currentQ['questionHi'],
                        style: const TextStyle(
                          fontSize: 24,
                          fontWeight: FontWeight.bold,
                          color: AppTheme.textDark,
                          height: 1.35,
                        ),
                      ),
                    ),
                    const SizedBox(width: 12),
                    SpeakerButton(
                      textToSpeak: currentQ['questionHi'],
                      size: 32,
                    ),
                  ],
                ),
              ),

              const SizedBox(height: 24),

              // Live Spoken Text Display in Very Large Font
              Expanded(
                child: Center(
                  child: Column(
                    mainAxisAlignment: MainAxisAlignment.center,
                    children: [
                      if (onboarding.state == OnboardingStepState.speakingQuestion) ...[
                        const Icon(Icons.volume_up_rounded, size: 48, color: AppTheme.primary),
                        const SizedBox(height: 12),
                        const Text(
                          AppStrings.speaking,
                          style: TextStyle(fontSize: 18, color: AppTheme.textMuted),
                        ),
                      ] else if (onboarding.state == OnboardingStepState.listeningAnswer) ...[
                        const Text(
                          AppStrings.listening,
                          style: TextStyle(
                            fontSize: 18,
                            color: Colors.red,
                            fontWeight: FontWeight.bold,
                          ),
                        ),
                        const SizedBox(height: 16),
                        Text(
                          onboarding.currentSpokenText.isNotEmpty
                              ? onboarding.currentSpokenText
                              : '...',
                          style: const TextStyle(
                            fontSize: 28,
                            fontWeight: FontWeight.bold,
                            color: AppTheme.textDark,
                          ),
                          textAlign: TextAlign.center,
                        ),
                      ] else if (onboarding.state == OnboardingStepState.confirmingAnswer) ...[
                        Container(
                          padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
                          decoration: BoxDecoration(
                            color: AppTheme.secondary.withOpacity(0.12),
                            borderRadius: BorderRadius.circular(16),
                          ),
                          child: Column(
                            children: [
                              Text(
                                'आपने कहा: "${onboarding.pendingAnswer}"',
                                style: const TextStyle(
                                  fontSize: 22,
                                  fontWeight: FontWeight.bold,
                                  color: AppTheme.textDark,
                                ),
                                textAlign: TextAlign.center,
                              ),
                              const SizedBox(height: 8),
                              const Text(
                                'क्या यह सही है? बोलिए "हाँ" या "नहीं"',
                                style: TextStyle(
                                  fontSize: 16,
                                  fontWeight: FontWeight.w600,
                                  color: AppTheme.secondary,
                                ),
                              ),
                            ],
                          ),
                        ),
                      ] else if (onboarding.state == OnboardingStepState.manualFallback) ...[
                        const Text(
                          'बोलने में समस्या? यहाँ लिखकर जवाब दें:',
                          style: TextStyle(fontSize: 16, color: AppTheme.textMuted),
                        ),
                        const SizedBox(height: 12),
                        ElevatedButton.icon(
                          onPressed: () => _showManualInputModal(onboarding),
                          icon: const Icon(Icons.edit_note_rounded),
                          label: const Text('लिखकर जवाब दर्ज करें'),
                        ),
                      ],
                    ],
                  ),
                ),
              ),

              // Central Voice Mic Button
              VoiceMicButton(
                isListening: onboarding.state == OnboardingStepState.listeningAnswer,
                soundLevel: onboarding.soundLevel,
                size: 96,
                onTap: () {
                  if (onboarding.state == OnboardingStepState.listeningAnswer) {
                    onboarding.finishListeningNowOrRetry();
                  } else {
                    onboarding.listenForAnswer();
                  }
                },
              ),

              const SizedBox(height: 14),

              Text(
                onboarding.state == OnboardingStepState.listeningAnswer
                    ? (onboarding.currentSpokenText.trim().isNotEmpty
                        ? 'जवाब भेजने के लिए माइक दबाएँ'
                        : 'सुन रहे हैं... बोलिए')
                    : 'बोलने के लिए माइक दबाएँ',
                style: const TextStyle(fontSize: 15, color: AppTheme.textMuted),
              ),

              const SizedBox(height: 20),

              // Confirmation Quick Action Buttons ("हाँ" / "नहीं" taps as voice alternative)
              if (onboarding.state == OnboardingStepState.confirmingAnswer)
                Row(
                  mainAxisAlignment: MainAxisAlignment.center,
                  children: [
                    ElevatedButton.icon(
                      onPressed: () {
                        onboarding.saveCurrentAnswerAndAdvance(onboarding.pendingAnswer);
                      },
                      icon: const Icon(Icons.check_circle_rounded),
                      label: const Text('हाँ, सही है'),
                      style: ElevatedButton.styleFrom(
                        backgroundColor: AppTheme.primary,
                        minimumSize: const Size(140, 50),
                      ),
                    ),
                    const SizedBox(width: 16),
                    OutlinedButton.icon(
                      onPressed: () {
                        onboarding.askCurrentQuestion();
                      },
                      icon: const Icon(Icons.refresh_rounded),
                      label: const Text('नहीं, दोबारा बोलें'),
                      style: OutlinedButton.styleFrom(
                        minimumSize: const Size(140, 50),
                        side: const BorderSide(color: Colors.red),
                        foregroundColor: Colors.red,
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
}
