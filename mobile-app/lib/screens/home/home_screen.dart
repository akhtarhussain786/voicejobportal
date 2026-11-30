import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import 'package:speech_to_text/speech_to_text.dart';
import '../../core/theme/app_theme.dart';
import '../../models/job_model.dart';
import '../../providers/auth_provider.dart';
import '../../providers/job_provider.dart';
import '../../services/stt_service.dart';
import '../../widgets/job_card.dart';
import '../../widgets/language_selector.dart';
import '../../widgets/voice_confirmation_dialog.dart';
import '../applications/applications_screen.dart';
import '../jobs/job_detail_screen.dart';
import '../profile/profile_screen.dart';

class HomeScreen extends StatefulWidget {
  const HomeScreen({super.key});

  @override
  State<HomeScreen> createState() => _HomeScreenState();
}

class _HomeScreenState extends State<HomeScreen> {
  int _currentIndex = 0;
  final SttService _stt = SttService();
  bool _isSearchingByVoice = false;

  @override
  void initState() {
    super.initState();
    _stt.init();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      final auth = Provider.of<AuthProvider>(context, listen: false);
      final jobProv = Provider.of<JobProvider>(context, listen: false);
      jobProv.fetchJobs(
        userProfileSkill: auth.currentProfile?.skill,
        userProfileCity: auth.currentProfile?.city,
      );
    });
  }

  void _startVoiceSearch(JobProvider jobProv, AuthProvider auth) async {
    if (_isSearchingByVoice) {
      await _stt.finishNow();
      if (mounted) setState(() => _isSearchingByVoice = false);
      return;
    }

    setState(() => _isSearchingByVoice = true);

    await _stt.listen(
      listenMode: ListenMode.search,
      listenDuration: const Duration(seconds: 6),
      pauseFor: const Duration(milliseconds: 1000),
      onResult: (words, isFinal) {
        if (!mounted) return;
        if (isFinal) {
          setState(() => _isSearchingByVoice = false);
          if (words.trim().isNotEmpty) {
            jobProv.searchByVoice(
              words.trim(),
              userSkill: auth.currentProfile?.skill,
              userCity: auth.currentProfile?.city,
            );
          }
        }
      },
      onDoneWithoutResult: () {
        if (mounted) setState(() => _isSearchingByVoice = false);
      },
    );
  }

  void _showApplyDialog(JobModel job, JobProvider jobProv) {
    showDialog(
      context: context,
      builder: (ctx) => VoiceConfirmationDialog(
        job: job,
        onConfirm: () async {
          Navigator.pop(ctx);
          await jobProv.applyToJob(job);
        },
        onCancel: () => Navigator.pop(ctx),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final auth = Provider.of<AuthProvider>(context);
    final jobProv = Provider.of<JobProvider>(context);

    final List<Widget> pages = [
      _buildJobsTab(jobProv, auth),
      const ApplicationsScreen(),
      const ProfileScreen(),
    ];

    return Scaffold(
      appBar: AppBar(
        title: const Text('रोज़गार वाणी'),
        actions: const [
          Padding(
            padding: EdgeInsets.only(right: 12.0),
            child: LanguageSelector(),
          ),
        ],
      ),
      body: SafeArea(child: pages[_currentIndex]),
      bottomNavigationBar: BottomNavigationBar(
        currentIndex: _currentIndex,
        onTap: (index) {
          setState(() => _currentIndex = index);
          if (index == 1) {
            jobProv.fetchMyApplications();
          }
        },
        selectedItemColor: AppTheme.primary,
        unselectedItemColor: AppTheme.textMuted,
        selectedLabelStyle: const TextStyle(fontWeight: FontWeight.bold, fontSize: 14),
        unselectedLabelStyle: const TextStyle(fontSize: 13),
        items: const [
          BottomNavigationBarItem(
            icon: Icon(Icons.work_outline_rounded, size: 26),
            activeIcon: Icon(Icons.work_rounded, size: 28),
            label: 'काम खोजें',
          ),
          BottomNavigationBarItem(
            icon: Icon(Icons.assignment_outlined, size: 26),
            activeIcon: Icon(Icons.assignment_rounded, size: 28),
            label: 'मेरे आवेदन',
          ),
          BottomNavigationBarItem(
            icon: Icon(Icons.person_outline_rounded, size: 26),
            activeIcon: Icon(Icons.person_rounded, size: 28),
            label: 'प्रोफाइल',
          ),
        ],
      ),
    );
  }

  Widget _buildJobsTab(JobProvider jobProv, AuthProvider auth) {
    final candidateName = auth.currentProfile?.name ?? 'साथी';
    final candidateSkill = auth.currentProfile?.skill;
    final candidateCity = auth.currentProfile?.city;

    return RefreshIndicator(
      onRefresh: () => jobProv.fetchJobs(
        userProfileSkill: candidateSkill,
        userProfileCity: candidateCity,
      ),
      child: CustomScrollView(
        slivers: [
          // Offline Notice Banner
          if (jobProv.isOffline)
            SliverToBoxAdapter(
              child: Container(
                color: Colors.amber.shade700,
                padding: const EdgeInsets.symmetric(vertical: 8, horizontal: 16),
                child: Row(
                  children: [
                    const Icon(Icons.wifi_off_rounded, color: Colors.white, size: 20),
                    const SizedBox(width: 8),
                    const Expanded(
                      child: Text(
                        'ऑफलाइन मोड: फोन में सहेजी गई नौकरियां दिख रही हैं।',
                        style: TextStyle(color: Colors.white, fontWeight: FontWeight.bold, fontSize: 13),
                      ),
                    ),
                    if (jobProv.pendingQueueCount > 0)
                      Container(
                        padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
                        decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(10)),
                        child: Text(
                          '${jobProv.pendingQueueCount} कतार में',
                          style: const TextStyle(fontSize: 11, fontWeight: FontWeight.bold, color: Colors.black),
                        ),
                      ),
                  ],
                ),
              ),
            ),

          // Welcome Greeting & Voice Search Bar Card
          SliverToBoxAdapter(
            child: Container(
              margin: const EdgeInsets.all(16),
              padding: const EdgeInsets.all(18),
              decoration: BoxDecoration(
                gradient: LinearGradient(
                  colors: [AppTheme.primaryDark, AppTheme.primary],
                  begin: Alignment.topLeft,
                  end: Alignment.bottomRight,
                ),
                borderRadius: BorderRadius.circular(20),
                boxShadow: [
                  BoxShadow(
                    color: AppTheme.primary.withOpacity(0.3),
                    blurRadius: 10,
                    offset: const Offset(0, 4),
                  ),
                ],
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    'नमस्ते, $candidateName जी! 🙏',
                    style: const TextStyle(
                      fontSize: 22,
                      fontWeight: FontWeight.bold,
                      color: Colors.white,
                    ),
                  ),
                  const SizedBox(height: 4),
                  Text(
                    candidateSkill != null
                        ? '$candidateCity में $candidateSkill के लिए उपलब्ध काम:'
                        : 'अपनी मनपसंद नौकरी बोलकर खोजें:',
                    style: const TextStyle(fontSize: 15, color: Colors.white70),
                  ),
                  const SizedBox(height: 16),

                  // Voice Search Touch Bar
                  GestureDetector(
                    onTap: () => _startVoiceSearch(jobProv, auth),
                    child: Container(
                      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
                      decoration: BoxDecoration(
                        color: Colors.white,
                        borderRadius: BorderRadius.circular(30),
                      ),
                      child: Row(
                        children: [
                          Icon(
                            _isSearchingByVoice ? Icons.mic : Icons.mic_none,
                            color: _isSearchingByVoice ? Colors.red : AppTheme.primary,
                            size: 26,
                          ),
                          const SizedBox(width: 10),
                          Expanded(
                            child: Text(
                              _isSearchingByVoice
                                  ? 'सुन रहे हैं... बोलिए...'
                                  : (jobProv.activeVoiceSearchQuery != null
                                      ? 'खोज: "${jobProv.activeVoiceSearchQuery}"'
                                      : 'बोलकर खोजें (जैसे: "पटना में ड्राइवर")'),
                              style: TextStyle(
                                fontSize: 15,
                                color: _isSearchingByVoice ? Colors.red : AppTheme.textDark,
                                fontWeight: FontWeight.w600,
                              ),
                              overflow: TextOverflow.ellipsis,
                            ),
                          ),
                          if (jobProv.activeVoiceSearchQuery != null)
                            IconButton(
                              icon: const Icon(Icons.clear, color: Colors.grey, size: 20),
                              padding: EdgeInsets.zero,
                              constraints: const BoxConstraints(),
                              onPressed: () => jobProv.clearVoiceSearch(),
                            ),
                        ],
                      ),
                    ),
                  ),
                ],
              ),
            ),
          ),

          // Header title for list
          SliverToBoxAdapter(
            child: Padding(
              padding: const EdgeInsets.symmetric(horizontal: 20.0, vertical: 4.0),
              child: Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Text(
                    jobProv.activeVoiceSearchQuery != null
                        ? 'खोज के परिणाम (${jobProv.jobs.length})'
                        : 'आपके हुनर के अनुसार नौकरियां (${jobProv.matchedJobs.length})',
                    style: const TextStyle(
                      fontSize: 18,
                      fontWeight: FontWeight.bold,
                      color: AppTheme.textDark,
                    ),
                  ),
                ],
              ),
            ),
          ),

          // Jobs List View
          if (jobProv.isLoading)
            const SliverFillRemaining(
              child: Center(child: CircularProgressIndicator(color: AppTheme.primary)),
            )
          else if (jobProv.matchedJobs.isEmpty)
            SliverFillRemaining(
              child: Center(
                child: Column(
                  mainAxisAlignment: MainAxisAlignment.center,
                  children: [
                    const Icon(Icons.search_off_rounded, size: 64, color: Colors.grey),
                    const SizedBox(height: 12),
                    const Text('कोई नौकरी नहीं मिली', style: TextStyle(fontSize: 18, fontWeight: FontWeight.bold)),
                    const SizedBox(height: 6),
                    const Text('माइक दबाकर किसी और शहर या काम का नाम बोलें', style: TextStyle(color: Colors.grey)),
                    const SizedBox(height: 16),
                    ElevatedButton(
                      onPressed: () => jobProv.fetchJobs(),
                      child: const Text('सभी नौकरियां देखें'),
                    ),
                  ],
                ),
              ),
            )
          else
            SliverList(
              delegate: SliverChildBuilderDelegate(
                (context, index) {
                  final job = jobProv.matchedJobs[index];
                  return JobCard(
                    job: job,
                    onTap: () {
                      Navigator.push(
                        context,
                        MaterialPageRoute(builder: (_) => JobDetailScreen(job: job)),
                      );
                    },
                    onApply: () => _showApplyDialog(job, jobProv),
                  );
                },
                childCount: jobProv.matchedJobs.length,
              ),
            ),
        ],
      ),
    );
  }
}
