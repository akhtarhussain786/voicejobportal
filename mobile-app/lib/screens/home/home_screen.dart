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
  final TextEditingController _searchController = TextEditingController();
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

  @override
  void dispose() {
    _searchController.dispose();
    super.dispose();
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
        if (words.trim().isNotEmpty) {
          _searchController.text = words.trim();
        }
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
      backgroundColor: AppTheme.background,
      appBar: AppBar(
        backgroundColor: Colors.white,
        foregroundColor: AppTheme.textDark,
        elevation: 0,
        centerTitle: false,
        title: Row(
          children: [
            Container(
              padding: const EdgeInsets.all(6),
              decoration: BoxDecoration(
                color: AppTheme.primary.withOpacity(0.1),
                borderRadius: BorderRadius.circular(8),
              ),
              child: const Icon(Icons.work_outline_rounded,
                  color: AppTheme.primaryDark, size: 18),
            ),
            const SizedBox(width: 8),
            const Text(
              'रोज़गार वाणी',
              style: TextStyle(
                fontSize: 18,
                fontWeight: FontWeight.bold,
                color: AppTheme.textDark,
              ),
            ),
          ],
        ),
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
        backgroundColor: Colors.white,
        onTap: (index) {
          setState(() => _currentIndex = index);
          if (index == 1) {
            jobProv.fetchMyApplications();
          }
        },
        selectedItemColor: AppTheme.primaryDark,
        unselectedItemColor: AppTheme.textMuted,
        selectedLabelStyle:
            const TextStyle(fontWeight: FontWeight.bold, fontSize: 12.5),
        unselectedLabelStyle: const TextStyle(fontSize: 12),
        items: const [
          BottomNavigationBarItem(
            icon: Icon(Icons.work_outline_rounded, size: 24),
            activeIcon: Icon(Icons.work_rounded, size: 26),
            label: 'नौकरियाँ',
          ),
          BottomNavigationBarItem(
            icon: Icon(Icons.assignment_outlined, size: 24),
            activeIcon: Icon(Icons.assignment_rounded, size: 26),
            label: 'आवेदन',
          ),
          BottomNavigationBarItem(
            icon: Icon(Icons.person_outline_rounded, size: 24),
            activeIcon: Icon(Icons.person_rounded, size: 26),
            label: 'प्रोफ़ाइल',
          ),
        ],
      ),
    );
  }

  Widget _buildJobsTab(JobProvider jobProv, AuthProvider auth) {
    final candidateSkill = auth.currentProfile?.skill;
    final candidateCity = auth.currentProfile?.city;

    return RefreshIndicator(
      onRefresh: () => jobProv.fetchJobs(
        userProfileSkill: candidateSkill,
        userProfileCity: candidateCity,
      ),
      child: CustomScrollView(
        slivers: [
          // Offline Notice Pill Banner
          if (jobProv.isOffline)
            SliverToBoxAdapter(
              child: Container(
                margin: const EdgeInsets.fromLTRB(16, 10, 16, 2),
                padding:
                    const EdgeInsets.symmetric(vertical: 8, horizontal: 14),
                decoration: BoxDecoration(
                  color: const Color(0xFFFFFBEB),
                  borderRadius: BorderRadius.circular(12),
                  border: Border.all(color: const Color(0xFFFDE68A)),
                ),
                child: Row(
                  children: [
                    const Icon(Icons.wifi_off_rounded,
                        color: AppTheme.secondary, size: 18),
                    const SizedBox(width: 8),
                    const Expanded(
                      child: Text(
                        'ऑफ़लाइन मोड — सेव की गई नौकरियाँ दिख रही हैं',
                        style: TextStyle(
                          color: Color(0xFF92400E),
                          fontWeight: FontWeight.w600,
                          fontSize: 12.5,
                        ),
                      ),
                    ),
                    if (jobProv.pendingQueueCount > 0)
                      Container(
                        padding: const EdgeInsets.symmetric(
                            horizontal: 8, vertical: 2),
                        decoration: BoxDecoration(
                          color: AppTheme.secondary,
                          borderRadius: BorderRadius.circular(10),
                        ),
                        child: Text(
                          '${jobProv.pendingQueueCount}',
                          style: const TextStyle(
                              fontSize: 11,
                              fontWeight: FontWeight.bold,
                              color: Colors.white),
                        ),
                      ),
                  ],
                ),
              ),
            ),

          // Rounded Voice + Text Search Bar
          SliverToBoxAdapter(
            child: Padding(
              padding: const EdgeInsets.fromLTRB(16, 12, 16, 8),
              child: Container(
                padding: const EdgeInsets.only(left: 14, right: 6, top: 4, bottom: 4),
                decoration: BoxDecoration(
                  color: Colors.white,
                  borderRadius: BorderRadius.circular(16),
                  border: Border.all(
                    color: _isSearchingByVoice
                        ? AppTheme.secondary
                        : AppTheme.border,
                  ),
                  boxShadow: [
                    BoxShadow(
                      color: Colors.black.withOpacity(0.03),
                      blurRadius: 8,
                      offset: const Offset(0, 2),
                    ),
                  ],
                ),
                child: Row(
                  children: [
                    const Icon(Icons.search_rounded,
                        color: AppTheme.textMuted, size: 22),
                    const SizedBox(width: 8),
                    Expanded(
                      child: TextField(
                        controller: _searchController,
                        textInputAction: TextInputAction.search,
                        onSubmitted: (val) {
                          if (val.trim().isNotEmpty) {
                            jobProv.searchByVoice(
                              val.trim(),
                              userSkill: candidateSkill,
                              userCity: candidateCity,
                            );
                          } else {
                            jobProv.clearVoiceSearch();
                          }
                        },
                        decoration: InputDecoration(
                          hintText: _isSearchingByVoice
                              ? 'सुन रहे हैं... बोलिए...'
                              : 'पटना में ड्राइवर का काम चाहिए',
                          hintStyle: TextStyle(
                            fontSize: 13.5,
                            color: _isSearchingByVoice
                                ? AppTheme.secondary
                                : AppTheme.textMuted,
                          ),
                          border: InputBorder.none,
                          isDense: true,
                        ),
                      ),
                    ),
                    if (_searchController.text.isNotEmpty ||
                        jobProv.activeVoiceSearchQuery != null)
                      IconButton(
                        icon: const Icon(Icons.clear_rounded,
                            size: 18, color: AppTheme.textMuted),
                        onPressed: () {
                          _searchController.clear();
                          jobProv.clearVoiceSearch();
                          setState(() {});
                        },
                      ),
                    GestureDetector(
                      onTap: () => _startVoiceSearch(jobProv, auth),
                      child: Container(
                        width: 40,
                        height: 40,
                        decoration: BoxDecoration(
                          color: _isSearchingByVoice
                              ? AppTheme.error
                              : AppTheme.secondary,
                          shape: BoxShape.circle,
                        ),
                        child: Icon(
                          _isSearchingByVoice
                              ? Icons.graphic_eq_rounded
                              : Icons.mic_rounded,
                          color: Colors.white,
                          size: 20,
                        ),
                      ),
                    ),
                  ],
                ),
              ),
            ),
          ),

          // Jobs List View
          if (jobProv.isLoading)
            const SliverFillRemaining(
              child: Center(
                  child: CircularProgressIndicator(color: AppTheme.primaryDark)),
            )
          else if (jobProv.matchedJobs.isEmpty)
            SliverFillRemaining(
              child: Center(
                child: Column(
                  mainAxisAlignment: MainAxisAlignment.center,
                  children: [
                    const Icon(Icons.search_off_rounded,
                        size: 60, color: Colors.grey),
                    const SizedBox(height: 12),
                    const Text('कोई नौकरी नहीं मिली',
                        style: TextStyle(
                            fontSize: 18, fontWeight: FontWeight.bold)),
                    const SizedBox(height: 6),
                    const Text(
                      'माइक दबाकर किसी और शहर या काम का नाम बोलें',
                      style: TextStyle(color: AppTheme.textMuted),
                    ),
                    const SizedBox(height: 16),
                    ElevatedButton(
                      onPressed: () {
                        _searchController.clear();
                        jobProv.fetchJobs();
                      },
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
                        MaterialPageRoute(
                            builder: (_) => JobDetailScreen(job: job)),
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
