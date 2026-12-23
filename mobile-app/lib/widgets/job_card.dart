import 'package:flutter/material.dart';
import '../core/theme/app_theme.dart';
import '../models/job_model.dart';
import 'speaker_button.dart';

class JobCard extends StatelessWidget {
  final JobModel job;
  final VoidCallback onTap;
  final VoidCallback onApply;

  const JobCard({
    super.key,
    required this.job,
    required this.onTap,
    required this.onApply,
  });

  @override
  Widget build(BuildContext context) {
    return Container(
      margin: const EdgeInsets.symmetric(horizontal: 16, vertical: 7),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(18),
        border: Border.all(
          color: job.featured
              ? AppTheme.secondary.withValues(alpha: 0.5)
              : AppTheme.border,
          width: job.featured ? 1.4 : 1.0,
        ),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.03),
            blurRadius: 8,
            offset: const Offset(0, 3),
          ),
        ],
      ),
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(18),
        child: Padding(
          padding: const EdgeInsets.all(16),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              // Title + Speaker Button
              Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          job.title,
                          style: const TextStyle(
                            fontSize: 17,
                            fontWeight: FontWeight.bold,
                            color: AppTheme.textDark,
                          ),
                          maxLines: 2,
                          overflow: TextOverflow.ellipsis,
                        ),
                        const SizedBox(height: 4),
                        Row(
                          children: [
                            const Icon(Icons.business_rounded,
                                size: 14, color: AppTheme.textMuted),
                            const SizedBox(width: 5),
                            Expanded(
                              child: Text(
                                job.companyName ?? 'प्रतिष्ठित कंपनी',
                                style: const TextStyle(
                                  fontSize: 13,
                                  color: AppTheme.textMuted,
                                ),
                                maxLines: 1,
                                overflow: TextOverflow.ellipsis,
                              ),
                            ),
                          ],
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(width: 8),
                  SpeakerButton(textToSpeak: job.toReadAloudHindi(), size: 22),
                ],
              ),

              const SizedBox(height: 12),

              // Skill & City Pills
              Wrap(
                spacing: 8,
                runSpacing: 6,
                children: [
                  if (job.categoryName != null && job.categoryName!.isNotEmpty)
                    _buildTag(Icons.work_outline_rounded, job.categoryName!,
                        isPrimary: true),
                  _buildTag(Icons.location_on_outlined, job.city),
                ],
              ),

              const SizedBox(height: 12),

              // Salary Line
              Text(
                '${job.formattedSalary()} / माह',
                style: const TextStyle(
                  fontSize: 15,
                  fontWeight: FontWeight.bold,
                  color: AppTheme.primaryDark,
                ),
              ),

              const SizedBox(height: 12),

              // Full-width Apply Button
              ElevatedButton.icon(
                onPressed: onApply,
                icon: const Icon(Icons.send_rounded, size: 17),
                label: const Text(
                  'Apply करें',
                  style: TextStyle(fontSize: 14.5, fontWeight: FontWeight.bold),
                ),
                style: ElevatedButton.styleFrom(
                  backgroundColor: AppTheme.primaryDark,
                  foregroundColor: Colors.white,
                  elevation: 0,
                  minimumSize: const Size.fromHeight(44),
                  shape: RoundedRectangleBorder(
                    borderRadius: BorderRadius.circular(12),
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildTag(IconData icon, String label, {bool isPrimary = false}) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
      decoration: BoxDecoration(
        color: isPrimary
            ? AppTheme.primary.withValues(alpha: 0.08)
            : const Color(0xFFF3F4F6),
        borderRadius: BorderRadius.circular(8),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Icon(
            icon,
            size: 13,
            color: isPrimary ? AppTheme.primaryDark : AppTheme.textMuted,
          ),
          const SizedBox(width: 5),
          Text(
            label,
            style: TextStyle(
              fontSize: 12,
              fontWeight: FontWeight.w600,
              color: isPrimary ? AppTheme.primaryDark : AppTheme.textDark,
            ),
          ),
        ],
      ),
    );
  }
}
