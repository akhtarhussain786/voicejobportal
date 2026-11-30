import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import '../../core/theme/app_theme.dart';
import '../../models/job_model.dart';
import '../../providers/job_provider.dart';
import '../../widgets/speaker_button.dart';
import '../../widgets/voice_confirmation_dialog.dart';

class JobDetailScreen extends StatelessWidget {
  final JobModel job;

  const JobDetailScreen({super.key, required this.job});

  void _apply(BuildContext context) {
    final jobProv = Provider.of<JobProvider>(context, listen: false);
    showDialog(
      context: context,
      builder: (ctx) => VoiceConfirmationDialog(
        job: job,
        onConfirm: () async {
          Navigator.pop(ctx);
          final success = await jobProv.applyToJob(job);
          if (context.mounted && success) {
            ScaffoldMessenger.of(context).showSnackBar(
              const SnackBar(content: Text('आपका आवेदन सफलतापूर्वक जमा हो गया!')),
            );
          }
        },
        onCancel: () => Navigator.pop(ctx),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('नौकरी का विवरण'),
      ),
      body: SafeArea(
        child: SingleChildScrollView(
          padding: const EdgeInsets.all(20),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            // Title & Read Aloud Action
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
                          fontSize: 24,
                          fontWeight: FontWeight.bold,
                          color: AppTheme.textDark,
                        ),
                      ),
                      const SizedBox(height: 4),
                      Text(
                        job.companyName ?? 'प्रतिष्ठित कंपनी',
                        style: const TextStyle(
                          fontSize: 17,
                          color: AppTheme.primaryDark,
                          fontWeight: FontWeight.w600,
                        ),
                      ),
                    ],
                  ),
                ),
                SpeakerButton(
                  textToSpeak: job.toReadAloudHindi(),
                  size: 34,
                ),
              ],
            ),

            const SizedBox(height: 20),

            // Big Salary Highlight Card
            Container(
              width: double.infinity,
              padding: const EdgeInsets.all(18),
              decoration: BoxDecoration(
                color: AppTheme.primary.withOpacity(0.08),
                borderRadius: BorderRadius.circular(16),
                border: Border.all(color: AppTheme.primary.withOpacity(0.2)),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  const Text('महीने का वेतन:', style: TextStyle(fontSize: 14, color: AppTheme.textMuted)),
                  const SizedBox(height: 2),
                  Text(
                    job.formattedSalary(),
                    style: const TextStyle(
                      fontSize: 24,
                      fontWeight: FontWeight.bold,
                      color: AppTheme.primaryDark,
                    ),
                  ),
                ],
              ),
            ),

            const SizedBox(height: 24),

            // Key Specs Grid
            _buildSpecRow(Icons.location_on_rounded, 'स्थान / शहर', job.city),
            _buildSpecRow(Icons.access_time_rounded, 'काम की पाली', '${job.shift} पाली'),
            _buildSpecRow(Icons.people_rounded, 'कुल खाली पद', '${job.vacancies} पद'),
            _buildSpecRow(
              Icons.star_rounded,
              'अनुभव',
              job.experienceRequired > 0 ? '${job.experienceRequired} साल' : 'अनुभव की ज़रूरत नहीं',
            ),

            const SizedBox(height: 24),

            // Description
            const Text(
              'काम के बारे में विवरण:',
              style: TextStyle(fontSize: 18, fontWeight: FontWeight.bold),
            ),
            const SizedBox(height: 8),
            Container(
              width: double.infinity,
              padding: const EdgeInsets.all(16),
              decoration: BoxDecoration(
                color: Colors.white,
                borderRadius: BorderRadius.circular(12),
                border: Border.all(color: AppTheme.border),
              ),
              child: Text(
                job.description,
                style: const TextStyle(fontSize: 16, height: 1.5, color: AppTheme.textDark),
              ),
            ),

            const SizedBox(height: 80),
          ],
        ),
        ),
      ),
      bottomSheet: Container(
        padding: const EdgeInsets.all(16),
        decoration: BoxDecoration(
          color: Colors.white,
          boxShadow: [
            BoxShadow(color: Colors.black.withOpacity(0.1), blurRadius: 10, offset: const Offset(0, -4)),
          ],
        ),
        child: SafeArea(
          top: false,
          child: ElevatedButton.icon(
            onPressed: () => _apply(context),
            icon: const Icon(Icons.check_circle_outline_rounded, size: 24),
            label: const Text('आवेदन करें (बोलें या दबाएँ)'),
            style: ElevatedButton.styleFrom(
              backgroundColor: AppTheme.primary,
              minimumSize: const Size.fromHeight(56),
            ),
          ),
        ),
      ),
    );
  }

  Widget _buildSpecRow(IconData icon, String label, String value) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 8.0),
      child: Row(
        children: [
          Container(
            padding: const EdgeInsets.all(8),
            decoration: BoxDecoration(
              color: AppTheme.background,
              borderRadius: BorderRadius.circular(10),
              border: Border.all(color: AppTheme.border),
            ),
            child: Icon(icon, size: 20, color: AppTheme.primary),
          ),
          const SizedBox(width: 14),
          Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(label, style: const TextStyle(fontSize: 13, color: AppTheme.textMuted)),
              Text(value, style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w600)),
            ],
          ),
        ],
      ),
    );
  }
}
