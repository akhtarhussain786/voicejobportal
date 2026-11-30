import 'package:flutter/material.dart';
import '../core/theme/app_theme.dart';

class VoiceMicButton extends StatefulWidget {
  final bool isListening;
  final VoidCallback onTap;
  final double soundLevel;
  final double size;

  const VoiceMicButton({
    super.key,
    required this.isListening,
    required this.onTap,
    this.soundLevel = 0.0,
    this.size = 80.0,
  });

  @override
  State<VoiceMicButton> createState() => _VoiceMicButtonState();
}

class _VoiceMicButtonState extends State<VoiceMicButton> with SingleTickerProviderStateMixin {
  late AnimationController _animController;

  @override
  void initState() {
    super.initState();
    _animController = AnimationController(
      vsync: this,
      duration: const Duration(milliseconds: 900),
    )..repeat(reverse: true);
  }

  @override
  void dispose() {
    _animController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return GestureDetector(
      onTap: widget.onTap,
      child: AnimatedBuilder(
        animation: _animController,
        builder: (context, child) {
          double pulse = widget.isListening ? 1.0 + (_animController.value * 0.15) : 1.0;

          return Transform.scale(
            scale: pulse,
            child: Container(
              width: widget.size,
              height: widget.size,
              decoration: BoxDecoration(
                shape: BoxShape.circle,
                gradient: LinearGradient(
                  colors: widget.isListening
                      ? [const Color(0xFFEF4444), const Color(0xFFDC2626)]
                      : [AppTheme.primaryLight, AppTheme.primary],
                  begin: Alignment.topLeft,
                  end: Alignment.bottomRight,
                ),
                boxShadow: [
                  BoxShadow(
                    color: (widget.isListening ? Colors.red : AppTheme.primary).withOpacity(0.4),
                    blurRadius: widget.isListening ? 20 : 10,
                    spreadRadius: widget.isListening ? 5 : 2,
                  ),
                ],
              ),
              child: Icon(
                widget.isListening ? Icons.mic : Icons.mic_none,
                color: Colors.white,
                size: widget.size * 0.52,
              ),
            ),
          );
        },
      ),
    );
  }
}
