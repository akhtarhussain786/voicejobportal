import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import '../../core/theme/app_theme.dart';
import '../../providers/auth_provider.dart';
import '../../providers/onboarding_provider.dart';
import '../../services/tts_service.dart';
import '../home/home_screen.dart';

class VoiceOnboardingScreen extends StatefulWidget {
  const VoiceOnboardingScreen({super.key});

  @override
  State<VoiceOnboardingScreen> createState() => _VoiceOnboardingScreenState();
}

class _VoiceOnboardingScreenState extends State<VoiceOnboardingScreen> {
  final TextEditingController _manualTextController = TextEditingController();
  bool _showInlineTextMode = false;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      final onboarding =
          Provider.of<OnboardingProvider>(context, listen: false);
      // Let the provider refresh the local profile cache on success.
      onboarding.attachAuth(Provider.of<AuthProvider>(context, listen: false));
      onboarding.startVoiceOnboarding();
    });
  }

  @override
  void dispose() {
    _manualTextController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final onboarding = Provider.of<OnboardingProvider>(context);

    if (onboarding.state == OnboardingStepState.completed) {
      WidgetsBinding.instance.addPostFrameCallback((_) {
        Navigator.pushReplacement(
          context,
          MaterialPageRoute(builder: (_) => const HomeScreen()),
        );
      });
    }

    final currentQ = onboarding.currentQuestion;
    final progress =
        (onboarding.currentQuestionIndex + 1) / onboarding.totalQuestions;
    final isFailed = onboarding.state == OnboardingStepState.failed;
    final isProcessing = onboarding.state == OnboardingStepState.processing;
    final isManual = !isFailed &&
        (_showInlineTextMode ||
            onboarding.state == OnboardingStepState.manualFallback);
    final isConfirming =
        !isManual && onboarding.state == OnboardingStepState.confirmingAnswer;
    final isListening =
        !isManual && onboarding.state == OnboardingStepState.listeningAnswer;

    return Scaffold(
      backgroundColor: AppTheme.background,
      body: SafeArea(
        child: Column(
          children: [
            // Clean Header: Back arrow, "3 / 14", Speaker icon + Progress bar
            Container(
              color: Colors.white,
              padding: const EdgeInsets.fromLTRB(8, 8, 8, 12),
              child: Column(
                children: [
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      IconButton(
                        icon: const Icon(Icons.arrow_back_rounded,
                            color: AppTheme.textDark),
                        onPressed: () => Navigator.maybePop(context),
                      ),
                      Text(
                        '${onboarding.currentQuestionIndex + 1} / ${onboarding.totalQuestions}',
                        style: const TextStyle(
                          fontSize: 16,
                          fontWeight: FontWeight.bold,
                          color: AppTheme.textDark,
                        ),
                      ),
                      IconButton(
                        icon: const Icon(Icons.volume_up_rounded,
                            color: AppTheme.primaryDark),
                        tooltip: 'सवाल दोबारा सुनें',
                        onPressed: () =>
                            TtsService().speak(currentQ['questionHi']),
                      ),
                    ],
                  ),
                  Padding(
                    padding: const EdgeInsets.symmetric(horizontal: 16),
                    child: ClipRRect(
                      borderRadius: BorderRadius.circular(4),
                      child: LinearProgressIndicator(
                        value: progress,
                        minHeight: 4,
                        backgroundColor: AppTheme.border,
                        valueColor: const AlwaysStoppedAnimation<Color>(
                            AppTheme.primaryDark),
                      ),
                    ),
                  ),
                ],
              ),
            ),

            // Body Content
            Expanded(
              child: SingleChildScrollView(
                padding:
                    const EdgeInsets.symmetric(horizontal: 20, vertical: 20),
                child: isFailed
                    ? _buildFailedView(onboarding)
                    : isProcessing
                        ? _buildProcessingView()
                        : isConfirming
                            ? _buildConfirmView(onboarding, currentQ)
                            : isManual
                                ? _buildManualFallbackView(onboarding, currentQ)
                                : _buildListeningView(
                                    onboarding, currentQ, isListening),
              ),
            ),
          ],
        ),
      ),
    );
  }

  // Screen 10: Listening / Speaking View
  Widget _buildListeningView(
    OnboardingProvider onboarding,
    Map<String, dynamic> currentQ,
    bool isListening,
  ) {
    return Column(
      children: [
        const SizedBox(height: 12),
        // Question Card
        Container(
          width: double.infinity,
          padding: const EdgeInsets.all(24),
          decoration: BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.circular(22),
            border: Border.all(color: AppTheme.border),
            boxShadow: [
              BoxShadow(
                color: Colors.black.withValues(alpha: 0.03),
                blurRadius: 12,
                offset: const Offset(0, 4),
              ),
            ],
          ),
          child: Column(
            children: [
              InkWell(
                onTap: () => TtsService().speak(currentQ['questionHi']),
                borderRadius: BorderRadius.circular(20),
                child: Container(
                  padding:
                      const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
                  decoration: BoxDecoration(
                    color: AppTheme.primary.withValues(alpha: 0.1),
                    borderRadius: BorderRadius.circular(20),
                  ),
                  child: const Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Icon(Icons.volume_up_rounded,
                          size: 16, color: AppTheme.primaryDark),
                      SizedBox(width: 6),
                      Text(
                        'सवाल सुनें',
                        style: TextStyle(
                          fontSize: 12.5,
                          fontWeight: FontWeight.bold,
                          color: AppTheme.primaryDark,
                        ),
                      ),
                    ],
                  ),
                ),
              ),
              const SizedBox(height: 18),
              Text(
                currentQ['questionHi'],
                style: const TextStyle(
                  fontSize: 22,
                  fontWeight: FontWeight.bold,
                  color: AppTheme.textDark,
                  height: 1.35,
                ),
                textAlign: TextAlign.center,
              ),
              if (currentQ['labelHi'] != null) ...[
                const SizedBox(height: 8),
                Text(
                  currentQ['labelHi'],
                  style: const TextStyle(
                    fontSize: 13.5,
                    color: AppTheme.textMuted,
                  ),
                  textAlign: TextAlign.center,
                ),
              ],
            ],
          ),
        ),

        const SizedBox(height: 32),

        if (onboarding.currentSpokenText.isNotEmpty) ...[
          Text(
            onboarding.currentSpokenText,
            style: const TextStyle(
              fontSize: 24,
              fontWeight: FontWeight.bold,
              color: AppTheme.primaryDark,
            ),
            textAlign: TextAlign.center,
          ),
          const SizedBox(height: 20),
        ],

        // Large Circular Amber Mic
        GestureDetector(
          onTap: () {
            if (isListening) {
              onboarding.finishListeningNowOrRetry();
            } else {
              onboarding.listenForAnswer();
            }
          },
          child: Container(
            width: 84,
            height: 84,
            decoration: BoxDecoration(
              color: AppTheme.secondary,
              shape: BoxShape.circle,
              boxShadow: [
                BoxShadow(
                  color: AppTheme.secondary.withValues(alpha: isListening ? 0.35 : 0.2),
                  blurRadius: isListening ? 24 : 14,
                  spreadRadius: isListening ? 8 : 2,
                ),
              ],
            ),
            child: Icon(
              isListening ? Icons.graphic_eq_rounded : Icons.mic_rounded,
              color: Colors.white,
              size: 38,
            ),
          ),
        ),

        const SizedBox(height: 16),

        // Live waveform bars reacting to the real microphone sound level.
        if (isListening) ...[
          _buildWaveform(onboarding.soundLevel),
          const SizedBox(height: 10),
        ],

        Text(
          onboarding.state == OnboardingStepState.speakingQuestion
              ? 'सवाल बोला जा रहा है...'
              : (isListening
                  ? 'सुन रहे हैं... (Listening)'
                  : 'बोलने के लिए माइक दबाएँ'),
          style: TextStyle(
            fontSize: 15,
            fontWeight: FontWeight.bold,
            color: isListening ? AppTheme.secondary : AppTheme.textMuted,
          ),
        ),

        const SizedBox(height: 36),

        TextButton.icon(
          onPressed: () {
            _manualTextController.clear();
            setState(() => _showInlineTextMode = true);
          },
          icon: const Icon(Icons.keyboard_alt_outlined,
              size: 18, color: AppTheme.textMuted),
          label: const Text(
            'टाइप करके लिखें',
            style: TextStyle(color: AppTheme.textMuted, fontSize: 13.5),
          ),
        ),
      ],
    );
  }

  // Live microphone waveform. speech_to_text reports sound level roughly in
  // the 0..~10 range on Android; we clamp and normalise so bars breathe with
  // the user's voice instead of sitting at fixed heights.
  Widget _buildWaveform(double level) {
    final norm = (level.abs() / 10.0).clamp(0.0, 1.0);
    const baseHeights = [10.0, 16.0, 24.0, 30.0, 24.0, 16.0, 10.0];
    return Row(
      mainAxisAlignment: MainAxisAlignment.center,
      children: List.generate(baseHeights.length, (idx) {
        final base = baseHeights[idx];
        final height = (base * 0.45) + (base * norm * 1.5);
        return AnimatedContainer(
          duration: const Duration(milliseconds: 120),
          curve: Curves.easeOut,
          width: 4,
          height: height.clamp(5.0, 46.0),
          margin: const EdgeInsets.symmetric(horizontal: 2.5),
          decoration: BoxDecoration(
            color: AppTheme.secondary,
            borderRadius: BorderRadius.circular(3),
          ),
        );
      }),
    );
  }

  // Shown while the completed profile is being saved to the server.
  Widget _buildProcessingView() {
    return const Padding(
      padding: EdgeInsets.only(top: 80),
      child: Column(
        children: [
          SizedBox(
            width: 44,
            height: 44,
            child: CircularProgressIndicator(
              strokeWidth: 3,
              valueColor: AlwaysStoppedAnimation<Color>(AppTheme.primaryDark),
            ),
          ),
          SizedBox(height: 24),
          Text(
            'आपका प्रोफाइल तैयार हो रहा है...',
            style: TextStyle(
              fontSize: 17,
              fontWeight: FontWeight.bold,
              color: AppTheme.textDark,
            ),
          ),
        ],
      ),
    );
  }

  // Shown when the final profile save fails; answers are preserved so the
  // user can retry without re-recording everything.
  Widget _buildFailedView(OnboardingProvider onboarding) {
    return Column(
      children: [
        const SizedBox(height: 40),
        Container(
          width: 72,
          height: 72,
          decoration: const BoxDecoration(
            color: Color(0xFFFEE2E2),
            shape: BoxShape.circle,
          ),
          child: const Icon(Icons.cloud_off_rounded,
              color: AppTheme.error, size: 36),
        ),
        const SizedBox(height: 20),
        const Text(
          'प्रोफ़ाइल सेव नहीं हो पाई',
          style: TextStyle(
            fontSize: 20,
            fontWeight: FontWeight.bold,
            color: AppTheme.textDark,
          ),
          textAlign: TextAlign.center,
        ),
        const SizedBox(height: 10),
        Text(
          onboarding.submissionError ??
              'कृपया इंटरनेट जाँचकर दोबारा कोशिश करें।',
          style: const TextStyle(fontSize: 14, color: AppTheme.textMuted),
          textAlign: TextAlign.center,
        ),
        const SizedBox(height: 28),
        ElevatedButton.icon(
          onPressed: () => onboarding.retrySubmission(),
          icon: const Icon(Icons.refresh_rounded, size: 20),
          label: const Text(
            'दोबारा कोशिश करें',
            style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold),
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
      ],
    );
  }

  // Screen 11: Confirmation View ("आपने कहा: X, सही है?")
  Widget _buildConfirmView(
    OnboardingProvider onboarding,
    Map<String, dynamic> currentQ,
  ) {
    return Column(
      children: [
        const SizedBox(height: 36),
        Container(
          width: 64,
          height: 64,
          decoration: BoxDecoration(
            color: AppTheme.primary.withValues(alpha: 0.1),
            shape: BoxShape.circle,
          ),
          child: const Icon(
            Icons.record_voice_over_rounded,
            color: AppTheme.primaryDark,
            size: 30,
          ),
        ),
        const SizedBox(height: 20),
        Container(
          width: double.infinity,
          padding: const EdgeInsets.all(24),
          decoration: BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.circular(22),
            border: Border.all(color: AppTheme.border),
          ),
          child: Column(
            children: [
              const Text(
                'आपका जवाब (Your Answer)',
                style: TextStyle(fontSize: 13, color: AppTheme.textMuted),
              ),
              const SizedBox(height: 12),
              RichText(
                textAlign: TextAlign.center,
                text: TextSpan(
                  style: const TextStyle(
                    fontSize: 22,
                    fontWeight: FontWeight.bold,
                    color: AppTheme.textDark,
                  ),
                  children: [
                    const TextSpan(text: 'आपने कहा: '),
                    TextSpan(
                      text: onboarding.pendingAnswer,
                      style: const TextStyle(color: AppTheme.primaryDark),
                    ),
                    const TextSpan(text: ', सही है?'),
                  ],
                ),
              ),
              const SizedBox(height: 8),
              Text(
                'You said: ${onboarding.pendingAnswer}, is this correct?',
                style: const TextStyle(fontSize: 13, color: AppTheme.textMuted),
                textAlign: TextAlign.center,
              ),
            ],
          ),
        ),
        const SizedBox(height: 24),
        Row(
          children: [
            Expanded(
              child: OutlinedButton.icon(
                onPressed: () {
                  onboarding.askCurrentQuestion();
                },
                icon: const Icon(Icons.close_rounded, color: AppTheme.error),
                label: const Text(
                  'नहीं',
                  style: TextStyle(
                    fontSize: 16,
                    fontWeight: FontWeight.bold,
                    color: AppTheme.textDark,
                  ),
                ),
                style: OutlinedButton.styleFrom(
                  backgroundColor: Colors.white,
                  side: const BorderSide(color: AppTheme.border),
                  minimumSize: const Size.fromHeight(52),
                  shape: RoundedRectangleBorder(
                    borderRadius: BorderRadius.circular(14),
                  ),
                ),
              ),
            ),
            const SizedBox(width: 14),
            Expanded(
              child: ElevatedButton.icon(
                onPressed: () {
                  onboarding
                      .saveCurrentAnswerAndAdvance(onboarding.pendingAnswer);
                },
                icon: const Icon(Icons.check_circle_outline_rounded),
                label: const Text(
                  'हाँ',
                  style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold),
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
            ),
          ],
        ),
        const SizedBox(height: 28),
        const Text(
          'बोलकर या बटन दबाकर चुनें',
          style: TextStyle(fontSize: 12.5, color: AppTheme.textMuted),
        ),
      ],
    );
  }

  // Screen 12: Inline Text Fallback View
  Widget _buildManualFallbackView(
    OnboardingProvider onboarding,
    Map<String, dynamic> currentQ,
  ) {
    return Column(
      children: [
        const SizedBox(height: 12),
        Container(
          width: double.infinity,
          padding: const EdgeInsets.all(14),
          decoration: BoxDecoration(
            color: const Color(0xFFFFFBEB),
            borderRadius: BorderRadius.circular(14),
            border: Border.all(color: const Color(0xFFFDE68A)),
          ),
          child: const Row(
            children: [
              Icon(Icons.info_outline_rounded,
                  color: AppTheme.secondary, size: 20),
              SizedBox(width: 10),
              Expanded(
                child: Text(
                  'आवाज़ साफ़ नहीं आई। कृपया नीचे टाइप करें (Please type your answer).',
                  style: TextStyle(
                    fontSize: 12.5,
                    color: Color(0xFF92400E),
                    fontWeight: FontWeight.w500,
                  ),
                ),
              ),
            ],
          ),
        ),
        const SizedBox(height: 16),
        Container(
          width: double.infinity,
          padding: const EdgeInsets.all(20),
          decoration: BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.circular(20),
            border: Border.all(color: AppTheme.border),
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Text(
                currentQ['questionHi'],
                style: const TextStyle(
                  fontSize: 20,
                  fontWeight: FontWeight.bold,
                  color: AppTheme.textDark,
                ),
              ),
              const SizedBox(height: 16),
              Text(
                currentQ['labelHi'] ?? 'अपना जवाब लिखें',
                style: const TextStyle(
                  fontSize: 13,
                  fontWeight: FontWeight.w600,
                  color: AppTheme.primaryDark,
                ),
              ),
              const SizedBox(height: 8),
              TextField(
                controller: _manualTextController,
                autofocus: true,
                style: const TextStyle(fontSize: 17),
                decoration: InputDecoration(
                  hintText: currentQ['hintHi'] ?? 'यहाँ लिखें...',
                  filled: true,
                  fillColor: AppTheme.background,
                  border: OutlineInputBorder(
                    borderRadius: BorderRadius.circular(12),
                    borderSide:
                        const BorderSide(color: AppTheme.primaryDark, width: 1.5),
                  ),
                  focusedBorder: OutlineInputBorder(
                    borderRadius: BorderRadius.circular(12),
                    borderSide:
                        const BorderSide(color: AppTheme.primaryDark, width: 1.8),
                  ),
                ),
              ),
              const SizedBox(height: 16),
              ElevatedButton.icon(
                onPressed: () {
                  final text = _manualTextController.text.trim();
                  if (text.isNotEmpty) {
                    setState(() => _showInlineTextMode = false);
                    onboarding.submitManualAnswer(text);
                  }
                },
                icon: const Icon(Icons.arrow_forward_rounded, size: 20),
                label: const Text(
                  'आगे बढ़ें',
                  style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold),
                ),
                style: ElevatedButton.styleFrom(
                  backgroundColor: AppTheme.primaryDark,
                  foregroundColor: Colors.white,
                  elevation: 0,
                  minimumSize: const Size.fromHeight(50),
                  shape: RoundedRectangleBorder(
                    borderRadius: BorderRadius.circular(12),
                  ),
                ),
              ),
            ],
          ),
        ),
        const SizedBox(height: 28),
        OutlinedButton.icon(
          onPressed: () {
            setState(() => _showInlineTextMode = false);
            onboarding.askCurrentQuestion();
          },
          icon: const Icon(Icons.mic_rounded, color: AppTheme.secondary),
          label: const Text(
            'फिर से बोलकर कोशिश करें',
            style: TextStyle(
              color: Color(0xFF92400E),
              fontWeight: FontWeight.w600,
            ),
          ),
          style: OutlinedButton.styleFrom(
            backgroundColor: const Color(0xFFFFFBEB),
            side: const BorderSide(color: Color(0xFFFDE68A)),
            shape: RoundedRectangleBorder(
              borderRadius: BorderRadius.circular(24),
            ),
            padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 10),
          ),
        ),
      ],
    );
  }
}
