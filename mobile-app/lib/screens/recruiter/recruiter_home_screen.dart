import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:provider/provider.dart';
import '../../core/theme/app_theme.dart';
import '../../models/recruiter_models.dart';
import '../../providers/auth_provider.dart';
import '../../providers/recruiter_provider.dart';
import '../auth/welcome_screen.dart';
import 'post_job_screen.dart';

class RecruiterHomeScreen extends StatefulWidget {
  const RecruiterHomeScreen({super.key});

  @override
  State<RecruiterHomeScreen> createState() => _RecruiterHomeScreenState();
}

class _RecruiterHomeScreenState extends State<RecruiterHomeScreen> {
  int _index = 0;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      context.read<RecruiterProvider>().loadDashboard();
    });
  }

  Future<void> _logout() async {
    final auth = context.read<AuthProvider>();
    final rec = context.read<RecruiterProvider>();
    await auth.logout();
    rec.reset();
    if (!mounted) return;
    Navigator.pushAndRemoveUntil(
      context,
      MaterialPageRoute(builder: (_) => const WelcomeScreen()),
      (_) => false,
    );
  }

  @override
  Widget build(BuildContext context) {
    final prov = context.watch<RecruiterProvider>();

    if (prov.state == RecruiterLoadState.loading ||
        prov.state == RecruiterLoadState.idle) {
      return const Scaffold(
        body: Center(child: CircularProgressIndicator()),
      );
    }

    if (prov.isPending) {
      return _PendingView(onLogout: _logout);
    }

    if (prov.state == RecruiterLoadState.error) {
      return Scaffold(
        appBar: AppBar(
            backgroundColor: AppTheme.recruiter,
            title: const Text('रिक्रूटर पैनल')),
        body: _ErrorView(
          message: prov.error ?? 'कुछ गड़बड़ हुई',
          onRetry: () => prov.loadDashboard(),
          onLogout: _logout,
        ),
      );
    }

    final tabs = [
      const _DashboardTab(),
      const _JobsTab(),
      const _ApplicantsTab(),
      _ProfileTab(onLogout: _logout),
    ];
    const titles = ['डैशबोर्ड', 'मेरी नौकरियाँ', 'उम्मीदवार', 'प्रोफाइल'];

    return Scaffold(
      appBar: AppBar(
        backgroundColor: AppTheme.recruiter,
        title: Text(titles[_index]),
        actions: [
          IconButton(
            tooltip: 'लॉगआउट',
            icon: const Icon(Icons.logout_rounded),
            onPressed: _logout,
          ),
        ],
      ),
      floatingActionButton: _index == 1
          ? FloatingActionButton.extended(
              backgroundColor: AppTheme.recruiter,
              icon: const Icon(Icons.add),
              label: const Text('नई नौकरी'),
              onPressed: () => Navigator.push(
                context,
                MaterialPageRoute(builder: (_) => const PostJobScreen()),
              ),
            )
          : null,
      body: SafeArea(child: IndexedStack(index: _index, children: tabs)),
      bottomNavigationBar: NavigationBar(
        selectedIndex: _index,
        onDestinationSelected: (i) {
          setState(() => _index = i);
          if (i == 2) context.read<RecruiterProvider>().loadApplicants();
        },
        indicatorColor: AppTheme.recruiter.withValues(alpha: 0.15),
        destinations: const [
          NavigationDestination(
              icon: Icon(Icons.dashboard_outlined),
              selectedIcon: Icon(Icons.dashboard),
              label: 'डैशबोर्ड'),
          NavigationDestination(
              icon: Icon(Icons.work_outline),
              selectedIcon: Icon(Icons.work),
              label: 'नौकरियाँ'),
          NavigationDestination(
              icon: Icon(Icons.people_outline),
              selectedIcon: Icon(Icons.people),
              label: 'उम्मीदवार'),
          NavigationDestination(
              icon: Icon(Icons.person_outline),
              selectedIcon: Icon(Icons.person),
              label: 'प्रोफाइल'),
        ],
      ),
    );
  }
}

// ---------------------------------------------------------------------------
// Dashboard tab
// ---------------------------------------------------------------------------
class _DashboardTab extends StatelessWidget {
  const _DashboardTab();

  @override
  Widget build(BuildContext context) {
    final prov = context.watch<RecruiterProvider>();
    final d = prov.dashboard;
    final name = prov.profile?.company ?? 'कंपनी';

    return RefreshIndicator(
      onRefresh: () => prov.loadDashboard(),
      child: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          Text('नमस्ते, $name 👋',
              style: const TextStyle(
                  fontSize: 22, fontWeight: FontWeight.bold)),
          const SizedBox(height: 4),
          const Text('आपकी भर्ती गतिविधि का सारांश',
              style: TextStyle(color: AppTheme.textMuted, fontSize: 15)),
          const SizedBox(height: 16),
          GridView.count(
            crossAxisCount: 2,
            shrinkWrap: true,
            physics: const NeverScrollableScrollPhysics(),
            childAspectRatio: 1.5,
            mainAxisSpacing: 12,
            crossAxisSpacing: 12,
            children: [
              _StatCard(
                  label: 'सक्रिय नौकरियाँ',
                  value: '${d?.activeJobs ?? 0}',
                  icon: Icons.work,
                  color: AppTheme.success),
              _StatCard(
                  label: 'कुल आवेदक',
                  value: '${d?.totalApplicants ?? 0}',
                  icon: Icons.people,
                  color: AppTheme.accent),
              _StatCard(
                  label: 'शॉर्टलिस्ट',
                  value: '${d?.shortlistedCount ?? 0}',
                  icon: Icons.star,
                  color: AppTheme.secondary),
              _StatCard(
                  label: 'नियुक्त (Hired)',
                  value: '${d?.hiredCount ?? 0}',
                  icon: Icons.verified,
                  color: AppTheme.recruiter),
            ],
          ),
          const SizedBox(height: 20),
          const Text('भर्ती पाइपलाइन',
              style: TextStyle(fontSize: 18, fontWeight: FontWeight.bold)),
          const SizedBox(height: 10),
          _PipelineRow('आवेदित', d?.appliedCount ?? 0, AppTheme.warning),
          _PipelineRow('शॉर्टलिस्ट', d?.shortlistedCount ?? 0, AppTheme.accent),
          _PipelineRow('नियुक्त', d?.hiredCount ?? 0, AppTheme.success),
          _PipelineRow('अस्वीकृत', d?.rejectedCount ?? 0, AppTheme.error),
          const SizedBox(height: 16),
          Container(
            padding: const EdgeInsets.all(16),
            decoration: BoxDecoration(
              color: AppTheme.recruiter.withValues(alpha: 0.08),
              borderRadius: BorderRadius.circular(14),
            ),
            child: Row(
              children: [
                const Icon(Icons.inventory_2_outlined,
                    color: AppTheme.recruiter),
                const SizedBox(width: 12),
                Expanded(
                  child: Text(
                    'कुल ${d?.totalJobs ?? 0} नौकरियाँ · ${d?.activeVacancies ?? 0} खुली रिक्तियाँ',
                    style: const TextStyle(
                        fontWeight: FontWeight.w600, fontSize: 15),
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

class _StatCard extends StatelessWidget {
  final String label;
  final String value;
  final IconData icon;
  final Color color;
  const _StatCard(
      {required this.label,
      required this.value,
      required this.icon,
      required this.color});

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: AppTheme.border),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          Container(
            padding: const EdgeInsets.all(8),
            decoration: BoxDecoration(
                color: color.withValues(alpha: 0.12),
                borderRadius: BorderRadius.circular(10)),
            child: Icon(icon, color: color, size: 22),
          ),
          Text(value,
              style:
                  const TextStyle(fontSize: 26, fontWeight: FontWeight.bold)),
          Text(label,
              style: const TextStyle(
                  color: AppTheme.textMuted, fontSize: 13)),
        ],
      ),
    );
  }
}

class _PipelineRow extends StatelessWidget {
  final String label;
  final int count;
  final Color color;
  const _PipelineRow(this.label, this.count, this.color);

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 6),
      child: Row(
        children: [
          Container(
              width: 12,
              height: 12,
              decoration:
                  BoxDecoration(color: color, shape: BoxShape.circle)),
          const SizedBox(width: 12),
          Expanded(
              child: Text(label,
                  style: const TextStyle(
                      fontSize: 15, fontWeight: FontWeight.w500))),
          Text('$count',
              style:
                  const TextStyle(fontSize: 16, fontWeight: FontWeight.bold)),
        ],
      ),
    );
  }
}

// ---------------------------------------------------------------------------
// Jobs tab
// ---------------------------------------------------------------------------
class _JobsTab extends StatelessWidget {
  const _JobsTab();

  @override
  Widget build(BuildContext context) {
    final prov = context.watch<RecruiterProvider>();
    final jobs = prov.jobs;

    if (jobs.isEmpty) {
      return _EmptyState(
        icon: Icons.work_off_outlined,
        title: 'अभी कोई नौकरी नहीं',
        subtitle: 'नीचे "नई नौकरी" बटन से पहली नौकरी पोस्ट करें।',
      );
    }

    return RefreshIndicator(
      onRefresh: () => prov.refreshJobs(),
      child: ListView.builder(
        padding: const EdgeInsets.fromLTRB(16, 16, 16, 90),
        itemCount: jobs.length,
        itemBuilder: (_, i) => _JobCard(job: jobs[i]),
      ),
    );
  }
}

class _JobCard extends StatelessWidget {
  final RecruiterJobModel job;
  const _JobCard({required this.job});

  @override
  Widget build(BuildContext context) {
    final prov = context.read<RecruiterProvider>();
    return Container(
      margin: const EdgeInsets.only(bottom: 12),
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: AppTheme.border),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Expanded(
                child: Text(job.title,
                    style: const TextStyle(
                        fontSize: 17, fontWeight: FontWeight.bold)),
              ),
              _StatusPill(status: job.status),
            ],
          ),
          const SizedBox(height: 6),
          Text('${job.categoryName ?? ''} · ${job.city}',
              style: const TextStyle(color: AppTheme.textMuted)),
          const SizedBox(height: 10),
          Row(
            children: [
              _MiniStat(
                  icon: Icons.people_outline,
                  text: '${job.applicantsCount} आवेदक'),
              const SizedBox(width: 16),
              _MiniStat(
                  icon: Icons.event_seat_outlined,
                  text: '${job.vacancies} पद'),
              if (job.salaryMax > 0) ...[
                const SizedBox(width: 16),
                _MiniStat(
                    icon: Icons.currency_rupee,
                    text: '${job.salaryMin}-${job.salaryMax}'),
              ],
            ],
          ),
          const Divider(height: 20),
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              TextButton.icon(
                onPressed: () => Navigator.push(
                  context,
                  MaterialPageRoute(
                      builder: (_) => PostJobScreen(existing: job)),
                ),
                icon: const Icon(Icons.edit_outlined, size: 18),
                label: const Text('संपादित करें'),
              ),
              Row(
                children: [
                  if (job.status == 'active')
                    _iconAction(context, Icons.pause_circle_outline, 'रोकें',
                        () => prov.setJobStatus(job.id, 'paused')),
                  if (job.status == 'paused')
                    _iconAction(context, Icons.play_circle_outline, 'शुरू करें',
                        () => prov.setJobStatus(job.id, 'active')),
                  if (job.status != 'closed')
                    _iconAction(context, Icons.check_circle_outline, 'बंद करें',
                        () => prov.setJobStatus(job.id, 'closed')),
                  _iconAction(context, Icons.delete_outline, 'हटाएँ',
                      () => _confirmDelete(context, prov, job),
                      color: AppTheme.error),
                ],
              ),
            ],
          ),
        ],
      ),
    );
  }

  Widget _iconAction(
      BuildContext context, IconData icon, String tip, VoidCallback onTap,
      {Color? color}) {
    return IconButton(
      icon: Icon(icon, color: color ?? AppTheme.textMuted),
      tooltip: tip,
      onPressed: onTap,
    );
  }

  void _confirmDelete(
      BuildContext context, RecruiterProvider prov, RecruiterJobModel job) {
    showDialog(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('नौकरी हटाएँ?'),
        content: Text('"${job.title}" को स्थायी रूप से हटा दिया जाएगा।'),
        actions: [
          TextButton(
              onPressed: () => Navigator.pop(ctx),
              child: const Text('रद्द करें')),
          ElevatedButton(
            style: ElevatedButton.styleFrom(backgroundColor: AppTheme.error),
            onPressed: () async {
              Navigator.pop(ctx);
              await prov.deleteJob(job.id);
            },
            child: const Text('हटाएँ'),
          ),
        ],
      ),
    );
  }
}

class _MiniStat extends StatelessWidget {
  final IconData icon;
  final String text;
  const _MiniStat({required this.icon, required this.text});

  @override
  Widget build(BuildContext context) {
    return Row(
      mainAxisSize: MainAxisSize.min,
      children: [
        Icon(icon, size: 16, color: AppTheme.textMuted),
        const SizedBox(width: 4),
        Text(text,
            style: const TextStyle(fontSize: 13, color: AppTheme.textDark)),
      ],
    );
  }
}

class _StatusPill extends StatelessWidget {
  final String status;
  const _StatusPill({required this.status});

  static const _labels = {
    'active': 'सक्रिय',
    'paused': 'रुकी',
    'closed': 'बंद',
    'pending': 'समीक्षा में',
    'applied': 'आवेदित',
    'shortlisted': 'शॉर्टलिस्ट',
    'hired': 'नियुक्त',
    'rejected': 'अस्वीकृत',
  };

  @override
  Widget build(BuildContext context) {
    final color = AppTheme.statusColor(status);
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
      decoration: BoxDecoration(
          color: color.withValues(alpha: 0.12),
          borderRadius: BorderRadius.circular(20)),
      child: Text(_labels[status] ?? status,
          style: TextStyle(
              color: color, fontWeight: FontWeight.bold, fontSize: 12)),
    );
  }
}

// ---------------------------------------------------------------------------
// Applicants tab
// ---------------------------------------------------------------------------
class _ApplicantsTab extends StatelessWidget {
  const _ApplicantsTab();

  @override
  Widget build(BuildContext context) {
    final prov = context.watch<RecruiterProvider>();
    final applicants = prov.applicants;

    return RefreshIndicator(
      onRefresh: () => prov.loadApplicants(),
      child: applicants.isEmpty
          ? ListView(
              children: [
                const SizedBox(height: 80),
                _EmptyState(
                  icon: Icons.people_outline,
                  title: 'अभी कोई आवेदक नहीं',
                  subtitle: 'जब उम्मीदवार आपकी नौकरियों पर आवेदन करेंगे, वे यहाँ दिखेंगे।',
                ),
              ],
            )
          : ListView.builder(
              padding: const EdgeInsets.all(16),
              itemCount: applicants.length,
              itemBuilder: (_, i) =>
                  _ApplicantCard(applicant: applicants[i]),
            ),
    );
  }
}

class _ApplicantCard extends StatelessWidget {
  final ApplicantModel applicant;
  const _ApplicantCard({required this.applicant});

  @override
  Widget build(BuildContext context) {
    return Container(
      margin: const EdgeInsets.only(bottom: 12),
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: AppTheme.border),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              CircleAvatar(
                backgroundColor: AppTheme.recruiter.withValues(alpha: 0.12),
                child: Text(
                  applicant.name.isNotEmpty ? applicant.name[0] : '?',
                  style: const TextStyle(
                      color: AppTheme.recruiter, fontWeight: FontWeight.bold),
                ),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(applicant.name,
                        style: const TextStyle(
                            fontSize: 16, fontWeight: FontWeight.bold)),
                    Text('${applicant.skill ?? ''} · ${applicant.jobTitle}',
                        style: const TextStyle(
                            color: AppTheme.textMuted, fontSize: 13)),
                  ],
                ),
              ),
              _StatusPill(status: applicant.status),
            ],
          ),
          const SizedBox(height: 10),
          Wrap(
            spacing: 14,
            runSpacing: 4,
            children: [
              _MiniStat(
                  icon: Icons.work_history_outlined,
                  text: '${applicant.experienceYears} वर्ष'),
              if (applicant.city != null)
                _MiniStat(
                    icon: Icons.location_on_outlined, text: applicant.city!),
              if (applicant.expectedSalary != null)
                _MiniStat(
                    icon: Icons.currency_rupee,
                    text: '${applicant.expectedSalary}'),
            ],
          ),
          const Divider(height: 20),
          Row(
            children: [
              Expanded(
                child: OutlinedButton.icon(
                  onPressed: () => _showDetail(context),
                  icon: const Icon(Icons.visibility_outlined, size: 18),
                  label: const Text('पूरा विवरण'),
                ),
              ),
              const SizedBox(width: 10),
              Expanded(
                child: ElevatedButton.icon(
                  style: ElevatedButton.styleFrom(
                      backgroundColor: AppTheme.recruiter),
                  onPressed: () => _showActions(context),
                  icon: const Icon(Icons.manage_accounts_outlined, size: 18),
                  label: const Text('स्थिति बदलें'),
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }

  void _showDetail(BuildContext context) {
    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      shape: const RoundedRectangleBorder(
          borderRadius: BorderRadius.vertical(top: Radius.circular(20))),
      builder: (_) => DraggableScrollableSheet(
        expand: false,
        initialChildSize: 0.6,
        maxChildSize: 0.9,
        builder: (_, controller) => ListView(
          controller: controller,
          padding: const EdgeInsets.all(20),
          children: [
            Center(
              child: Container(
                width: 40,
                height: 4,
                decoration: BoxDecoration(
                    color: AppTheme.border,
                    borderRadius: BorderRadius.circular(2)),
              ),
            ),
            const SizedBox(height: 16),
            Text(applicant.name,
                style: const TextStyle(
                    fontSize: 22, fontWeight: FontWeight.bold)),
            Text('${applicant.skill ?? ''} — ${applicant.jobTitle}',
                style: const TextStyle(color: AppTheme.textMuted)),
            const SizedBox(height: 16),
            _detailRow('मोबाइल', applicant.mobile ?? '—', context,
                copyable: true),
            _detailRow('उम्र', applicant.age?.toString() ?? '—', context),
            _detailRow('लिंग', applicant.gender ?? '—', context),
            _detailRow(
                'अनुभव', '${applicant.experienceYears} वर्ष', context),
            _detailRow('शहर',
                '${applicant.city ?? ''} ${applicant.district ?? ''}', context),
            _detailRow('अपेक्षित वेतन',
                applicant.expectedSalary?.toString() ?? '—', context),
            _detailRow('उपलब्धता', applicant.availability ?? '—', context),
            _detailRow('शिक्षा', applicant.education ?? '—', context),
            _detailRow('पिछला नियोक्ता', applicant.prevEmployer ?? '—', context),
            _detailRow(
                'वाहन/औज़ार', applicant.hasVehicleTools ?? '—', context),
          ],
        ),
      ),
    );
  }

  Widget _detailRow(String label, String value, BuildContext context,
      {bool copyable = false}) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 8),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          SizedBox(
              width: 120,
              child: Text(label,
                  style: const TextStyle(
                      color: AppTheme.textMuted, fontSize: 14))),
          Expanded(
            child: Text(value,
                style: const TextStyle(
                    fontSize: 15, fontWeight: FontWeight.w600)),
          ),
          if (copyable && value != '—')
            IconButton(
              padding: EdgeInsets.zero,
              constraints: const BoxConstraints(),
              icon: const Icon(Icons.copy, size: 18, color: AppTheme.recruiter),
              onPressed: () {
                Clipboard.setData(ClipboardData(text: value));
                ScaffoldMessenger.of(context).showSnackBar(
                  const SnackBar(content: Text('नंबर कॉपी हो गया')),
                );
              },
            ),
        ],
      ),
    );
  }

  void _showActions(BuildContext context) {
    final prov = context.read<RecruiterProvider>();
    showModalBottomSheet(
      context: context,
      shape: const RoundedRectangleBorder(
          borderRadius: BorderRadius.vertical(top: Radius.circular(20))),
      builder: (ctx) => SafeArea(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            const Padding(
              padding: EdgeInsets.all(16),
              child: Text('उम्मीदवार की स्थिति चुनें',
                  style: TextStyle(fontSize: 18, fontWeight: FontWeight.bold)),
            ),
            _action(ctx, prov, 'shortlisted', 'शॉर्टलिस्ट करें',
                Icons.star_outline, AppTheme.accent),
            _action(ctx, prov, 'hired', 'नियुक्त करें (Hire)',
                Icons.verified_outlined, AppTheme.success),
            _action(ctx, prov, 'rejected', 'अस्वीकार करें',
                Icons.cancel_outlined, AppTheme.error),
            _action(ctx, prov, 'applied', 'वापस "आवेदित" करें',
                Icons.undo, AppTheme.textMuted),
            const SizedBox(height: 10),
          ],
        ),
      ),
    );
  }

  Widget _action(BuildContext ctx, RecruiterProvider prov, String status,
      String label, IconData icon, Color color) {
    return ListTile(
      leading: Icon(icon, color: color),
      title: Text(label, style: const TextStyle(fontWeight: FontWeight.w600)),
      onTap: () async {
        Navigator.pop(ctx);
        final ok = await prov.setApplicantStatus(applicant.applicationId, status);
        if (ctx.mounted) {
          ScaffoldMessenger.of(ctx).showSnackBar(
            SnackBar(content: Text(ok ? 'स्थिति अपडेट हुई' : 'अपडेट विफल')),
          );
        }
      },
    );
  }
}

// ---------------------------------------------------------------------------
// Profile tab
// ---------------------------------------------------------------------------
class _ProfileTab extends StatelessWidget {
  final VoidCallback onLogout;
  const _ProfileTab({required this.onLogout});

  @override
  Widget build(BuildContext context) {
    final p = context.watch<RecruiterProvider>().profile;
    return ListView(
      padding: const EdgeInsets.all(20),
      children: [
        const SizedBox(height: 12),
        Center(
          child: CircleAvatar(
            radius: 42,
            backgroundColor: AppTheme.recruiter.withValues(alpha: 0.12),
            child: const Icon(Icons.business,
                size: 42, color: AppTheme.recruiter),
          ),
        ),
        const SizedBox(height: 12),
        Center(
          child: Text(p?.company ?? 'कंपनी',
              style:
                  const TextStyle(fontSize: 22, fontWeight: FontWeight.bold)),
        ),
        Center(
          child: Container(
            margin: const EdgeInsets.only(top: 6),
            padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 4),
            decoration: BoxDecoration(
                color: AppTheme.success.withValues(alpha: 0.12),
                borderRadius: BorderRadius.circular(20)),
            child: const Text('सत्यापित रिक्रूटर',
                style: TextStyle(
                    color: AppTheme.success, fontWeight: FontWeight.bold)),
          ),
        ),
        const SizedBox(height: 24),
        _infoTile(Icons.person_outline, 'संपर्क व्यक्ति', p?.contactPerson),
        _infoTile(Icons.phone_outlined, 'मोबाइल', p?.mobile),
        _infoTile(Icons.email_outlined, 'ईमेल', p?.email),
        const SizedBox(height: 24),
        OutlinedButton.icon(
          style: OutlinedButton.styleFrom(
            foregroundColor: AppTheme.error,
            side: const BorderSide(color: AppTheme.error),
            minimumSize: const Size.fromHeight(52),
          ),
          onPressed: onLogout,
          icon: const Icon(Icons.logout),
          label: const Text('लॉगआउट'),
        ),
      ],
    );
  }

  Widget _infoTile(IconData icon, String label, String? value) {
    return Container(
      margin: const EdgeInsets.only(bottom: 10),
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: AppTheme.border),
      ),
      child: Row(
        children: [
          Icon(icon, color: AppTheme.recruiter),
          const SizedBox(width: 14),
          Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(label,
                  style: const TextStyle(
                      color: AppTheme.textMuted, fontSize: 13)),
              Text(value == null || value.isEmpty ? '—' : value,
                  style: const TextStyle(
                      fontSize: 16, fontWeight: FontWeight.w600)),
            ],
          ),
        ],
      ),
    );
  }
}

// ---------------------------------------------------------------------------
// Shared sub-views
// ---------------------------------------------------------------------------
class _PendingView extends StatelessWidget {
  final VoidCallback onLogout;
  const _PendingView({required this.onLogout});

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      body: SafeArea(
        child: Padding(
          padding: const EdgeInsets.all(28),
          child: Column(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              Container(
                padding: const EdgeInsets.all(24),
                decoration: BoxDecoration(
                    color: AppTheme.warning.withValues(alpha: 0.12),
                    shape: BoxShape.circle),
                child: const Icon(Icons.hourglass_top_rounded,
                    size: 64, color: AppTheme.warning),
              ),
              const SizedBox(height: 24),
              const Text('सत्यापन लंबित है',
                  style: TextStyle(
                      fontSize: 24, fontWeight: FontWeight.bold)),
              const SizedBox(height: 12),
              const Text(
                'आपका रिक्रूटर खाता एडमिन टीम द्वारा समीक्षा में है। स्वीकृति मिलते ही आप नौकरियाँ पोस्ट कर पाएँगे।',
                textAlign: TextAlign.center,
                style: TextStyle(fontSize: 16, color: AppTheme.textMuted),
              ),
              const SizedBox(height: 28),
              ElevatedButton.icon(
                style: ElevatedButton.styleFrom(
                    backgroundColor: AppTheme.recruiter),
                onPressed: () =>
                    context.read<RecruiterProvider>().loadDashboard(),
                icon: const Icon(Icons.refresh),
                label: const Text('फिर से जाँचें'),
              ),
              TextButton(onPressed: onLogout, child: const Text('लॉगआउट')),
            ],
          ),
        ),
      ),
    );
  }
}

class _ErrorView extends StatelessWidget {
  final String message;
  final VoidCallback onRetry;
  final VoidCallback onLogout;
  const _ErrorView(
      {required this.message, required this.onRetry, required this.onLogout});

  @override
  Widget build(BuildContext context) {
    return Center(
      child: Padding(
        padding: const EdgeInsets.all(28),
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            const Icon(Icons.cloud_off_rounded,
                size: 56, color: AppTheme.textMuted),
            const SizedBox(height: 16),
            Text(message,
                textAlign: TextAlign.center,
                style: const TextStyle(fontSize: 16)),
            const SizedBox(height: 20),
            ElevatedButton.icon(
              onPressed: onRetry,
              icon: const Icon(Icons.refresh),
              label: const Text('पुनः प्रयास करें'),
            ),
            TextButton(onPressed: onLogout, child: const Text('लॉगआउट')),
          ],
        ),
      ),
    );
  }
}

class _EmptyState extends StatelessWidget {
  final IconData icon;
  final String title;
  final String subtitle;
  const _EmptyState(
      {required this.icon, required this.title, required this.subtitle});

  @override
  Widget build(BuildContext context) {
    return Center(
      child: Padding(
        padding: const EdgeInsets.all(28),
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Icon(icon, size: 64, color: AppTheme.border),
            const SizedBox(height: 16),
            Text(title,
                style: const TextStyle(
                    fontSize: 18, fontWeight: FontWeight.bold)),
            const SizedBox(height: 8),
            Text(subtitle,
                textAlign: TextAlign.center,
                style: const TextStyle(color: AppTheme.textMuted)),
          ],
        ),
      ),
    );
  }
}
