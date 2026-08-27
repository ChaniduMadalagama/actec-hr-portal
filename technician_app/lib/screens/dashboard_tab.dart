import 'package:flutter/material.dart';
import 'package:forui/forui.dart';
import '../services/api_service.dart';
import '../models/job.dart';
import '../models/user.dart';
import '../core/theme.dart';
import '../core/navigation_helper.dart';
import 'job_details_screen.dart';

class DashboardTab extends StatefulWidget {
  final VoidCallback onNavigateToJobs;
  const DashboardTab({super.key, required this.onNavigateToJobs});

  @override
  State<DashboardTab> createState() => _DashboardTabState();
}

class _DashboardTabState extends State<DashboardTab> {
  User? _user;
  List<Job> _jobs = [];
  List<dynamic> _timeLogs = [];
  bool _isLoading = true;
  bool _isActionProcessing = false;

  @override
  void initState() {
    super.initState();
    _loadData();
  }

  Future<void> _loadData() async {
    setState(() {
      _isLoading = true;
    });

    try {
      final user =
          await ApiService.getProfile() ?? await ApiService.getCachedUser();
      final jobs = await ApiService.getAssignedJobs();
      final logs = await ApiService.getMyTimeLogs();

      if (mounted) {
        setState(() {
          _user = user;
          _jobs = jobs;
          _timeLogs = logs;
          _isLoading = false;
        });
      }
    } catch (e) {
      if (mounted) {
        setState(() {
          _isLoading = false;
        });
      }
    }
  }

  double get _totalOtToday {
    final today = DateTime.now().toIso8601String().split('T')[0];
    double total = 0.0;
    for (var log in _timeLogs) {
      if (log['checkInTime'] != null &&
          log['checkInTime'].toString().startsWith(today)) {
        if (log['otHours'] != null) {
          total += double.tryParse(log['otHours'].toString()) ?? 0.0;
        } else if (log['checkOutTime'] == null) {
          try {
            final checkIn = DateTime.parse(log['checkInTime']).toLocal();
            final elapsedMinutes = DateTime.now().difference(checkIn).inMinutes;
            final elapsedHours = elapsedMinutes / 60.0;
            final isWeekend =
                checkIn.weekday == DateTime.saturday ||
                checkIn.weekday == DateTime.sunday;
            if (isWeekend) {
              total += elapsedHours;
            } else if (elapsedHours > 8.0) {
              total += (elapsedHours - 8.0);
            }
          } catch (_) {}
        }
      }
    }
    return total;
  }

  double get _totalRegToday {
    final today = DateTime.now().toIso8601String().split('T')[0];
    double total = 0.0;
    for (var log in _timeLogs) {
      if (log['checkInTime'] != null &&
          log['checkInTime'].toString().startsWith(today)) {
        if (log['regularHours'] != null) {
          total += double.tryParse(log['regularHours'].toString()) ?? 0.0;
        } else if (log['checkOutTime'] == null) {
          try {
            final checkIn = DateTime.parse(log['checkInTime']).toLocal();
            final elapsedMinutes = DateTime.now().difference(checkIn).inMinutes;
            final elapsedHours = elapsedMinutes / 60.0;
            final isWeekend =
                checkIn.weekday == DateTime.saturday ||
                checkIn.weekday == DateTime.sunday;
            if (!isWeekend) {
              total += (elapsedHours > 8.0 ? 8.0 : elapsedHours);
            }
          } catch (_) {}
        }
      }
    }
    return total;
  }

  Job? get _activeJob {
    final active = _jobs
        .where(
          (j) =>
              j.status.toLowerCase() == 'in-progress' ||
              j.status.toLowerCase() == 'in-route',
        )
        .toList();
    return active.isNotEmpty ? active.first : null;
  }

  Job? get _nextPendingJob {
    final pending = _jobs
        .where((j) => j.status.toLowerCase() == 'pending')
        .toList();
    return pending.isNotEmpty ? pending.first : null;
  }

  Future<void> _handleStartRoute(Job job) async {
    setState(() => _isActionProcessing = true);
    try {
      final res = await ApiService.startRoute(job.id);
      if (res['success']) {
        if (mounted) {
          await NavigationHelper.launchGoogleMaps(
            context,
            latitude: job.latitude,
            longitude: job.longitude,
            address: job.serviceAddress,
          );
        }
      } else {
        if (mounted)
          _showErrorDialog(res['message'] ?? 'Failed to start route');
      }
    } catch (e) {
      if (mounted) _showErrorDialog('Connection error: $e');
    } finally {
      if (mounted) setState(() => _isActionProcessing = false);
      _loadData();
    }
  }

  Future<List<int>?> _selectTeamMembers(Job job, String title) async {
    final members = (job.team?['members'] as List<dynamic>?) ?? [];
    if (members.isEmpty || _user == null) return [];

    final otherMembers = members
        .where((m) => (m['id'] as int) != _user!.id)
        .toList();
    if (otherMembers.isEmpty) return [];

    final selectedMap = <int, bool>{
      for (var m in otherMembers) (m['id'] as int): true,
    };

    return showDialog<List<int>>(
      context: context,
      builder: (dialogContext) {
        return StatefulBuilder(
          builder: (context, setDialogState) {
            return AlertDialog(
              backgroundColor: AppTheme.surface,
              shape: RoundedRectangleBorder(
                borderRadius: BorderRadius.circular(16),
                side: BorderSide(
                  color: AppTheme.secondaryAccent.withValues(alpha: 0.3),
                ),
              ),
              title: Text(
                title,
                style: const TextStyle(
                  color: Colors.white,
                  fontWeight: FontWeight.bold,
                  fontSize: 16,
                ),
              ),
              content: Column(
                mainAxisSize: MainAxisSize.min,
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  const Text(
                    'Select team members on-site to check in/out with you:',
                    style: TextStyle(color: AppTheme.textOutline, fontSize: 12),
                  ),
                  const SizedBox(height: 12),
                  ...otherMembers.map((m) {
                    final id = m['id'] as int;
                    final name = m['name'] as String? ?? 'Member #$id';
                    final isSelected = selectedMap[id] ?? false;

                    return CheckboxListTile(
                      value: isSelected,
                      title: Text(
                        name,
                        style: const TextStyle(
                          color: Colors.white,
                          fontSize: 14,
                        ),
                      ),
                      activeColor: AppTheme.secondaryAccent,
                      checkColor: Colors.black,
                      contentPadding: EdgeInsets.zero,
                      onChanged: (val) {
                        setDialogState(() {
                          selectedMap[id] = val ?? false;
                        });
                      },
                    );
                  }),
                ],
              ),
              actions: [
                TextButton(
                  onPressed: () => Navigator.pop(dialogContext, null),
                  child: const Text(
                    'Cancel',
                    style: TextStyle(color: AppTheme.textOutline),
                  ),
                ),
                ElevatedButton(
                  style: ElevatedButton.styleFrom(
                    backgroundColor: AppTheme.secondaryAccent,
                    foregroundColor: Colors.black,
                  ),
                  onPressed: () {
                    final selectedIds = selectedMap.entries
                        .where((e) => e.value)
                        .map((e) => e.key)
                        .toList();
                    Navigator.pop(dialogContext, selectedIds);
                  },
                  child: const Text(
                    'Confirm',
                    style: TextStyle(fontWeight: FontWeight.bold),
                  ),
                ),
              ],
            );
          },
        );
      },
    );
  }

  Future<void> _handleCheckIn(Job job) async {
    List<int>? selectedMembers;
    final members = (job.team?['members'] as List<dynamic>?) ?? [];
    if (members.isNotEmpty) {
      selectedMembers = await _selectTeamMembers(job, 'Team Check In');
      if (selectedMembers == null) return;
    }

    setState(() => _isActionProcessing = true);
    try {
      final res = await ApiService.checkIn(
        job.id,
        0.0,
        0.0,
        memberIds: selectedMembers,
      );
      if (res['success']) {
        if (mounted) {
          ScaffoldMessenger.of(context).showSnackBar(
            const SnackBar(
              content: Text(
                'Successfully logged into job session (Checked In)!',
              ),
              backgroundColor: Colors.green,
            ),
          );
        }
      } else {
        if (mounted) _showErrorDialog(res['message'] ?? 'Failed to check in');
      }
    } catch (e) {
      if (mounted) _showErrorDialog('Check-in error: $e');
    } finally {
      if (mounted) setState(() => _isActionProcessing = false);
      _loadData();
    }
  }

  Future<void> _handleCheckOut(Job job) async {
    List<int>? selectedMembers;
    final members = (job.team?['members'] as List<dynamic>?) ?? [];
    if (members.isNotEmpty) {
      selectedMembers = await _selectTeamMembers(job, 'Team Check Out');
      if (selectedMembers == null) return;
    }

    setState(() => _isActionProcessing = true);
    try {
      final res = await ApiService.checkOut(
        job.id,
        0.0,
        0.0,
        memberIds: selectedMembers,
      );
      if (res['success']) {
        if (mounted) {
          ScaffoldMessenger.of(context).showSnackBar(
            const SnackBar(
              content: Text(
                'Successfully logged out of job session (Checked Out)! OT Calculated.',
              ),
              backgroundColor: Colors.green,
            ),
          );
        }
      } else {
        if (mounted) _showErrorDialog(res['message'] ?? 'Failed to check out');
      }
    } catch (e) {
      if (mounted) _showErrorDialog('Check-out error: $e');
    } finally {
      if (mounted) setState(() => _isActionProcessing = false);
      _loadData();
    }
  }

  void _showErrorDialog(String message) {
    showFDialog(
      context: context,
      builder: (context, style, animation) => FDialog(
        style: style,
        animation: animation,
        title: const Text('Action Error'),
        body: Text(message),
        actions: [
          FButton(
            onPress: () => Navigator.pop(context),
            child: const Text('OK'),
          ),
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    if (_isLoading) {
      return const Center(
        child: CircularProgressIndicator(color: AppTheme.secondaryAccent),
      );
    }

    final targetJob = _activeJob ?? _nextPendingJob;

    return RefreshIndicator(
      onRefresh: _loadData,
      color: AppTheme.secondaryAccent,
      backgroundColor: AppTheme.surface,
      child: SingleChildScrollView(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsets.all(20.0),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            // Technician Greeting & Duty Header
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      'FIELD DISPATCH TERMINAL',
                      style: TextStyle(
                        fontSize: 10,
                        fontWeight: FontWeight.bold,
                        letterSpacing: 1.5,
                        color: AppTheme.textOutline,
                      ),
                    ),
                    const SizedBox(height: 4),
                    Text(
                      _user?.name ?? 'Technician',
                      style: const TextStyle(
                        fontSize: 22,
                        fontWeight: FontWeight.bold,
                        color: Colors.white,
                      ),
                    ),
                  ],
                ),
                Container(
                  padding: const EdgeInsets.symmetric(
                    horizontal: 10,
                    vertical: 5,
                  ),
                  decoration: BoxDecoration(
                    color: (_user?.currentStatus == 'on_duty')
                        ? Colors.green.withValues(alpha: 0.15)
                        : Colors.grey.withValues(alpha: 0.15),
                    borderRadius: BorderRadius.circular(20),
                    border: Border.all(
                      color: (_user?.currentStatus == 'on_duty')
                          ? Colors.green
                          : Colors.grey,
                    ),
                  ),
                  child: Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Container(
                        width: 8,
                        height: 8,
                        decoration: BoxDecoration(
                          shape: BoxShape.circle,
                          color: (_user?.currentStatus == 'on_duty')
                              ? Colors.green
                              : Colors.grey,
                        ),
                      ),
                      const SizedBox(width: 6),
                      Text(
                        (_user?.currentStatus == 'on_duty')
                            ? 'ON DUTY'
                            : 'OFF DUTY',
                        style: TextStyle(
                          color: (_user?.currentStatus == 'on_duty')
                              ? Colors.green
                              : Colors.grey,
                          fontSize: 10,
                          fontWeight: FontWeight.bold,
                        ),
                      ),
                    ],
                  ),
                ),
              ],
            ),
            const SizedBox(height: 20),

            // OT & Shift Metrics Bar
            Row(
              children: [
                Expanded(
                  child: _buildMetricCard(
                    'TOTAL OT TODAY',
                    '${_totalOtToday.toStringAsFixed(1)} hrs',
                    Icons.more_time,
                    AppTheme.secondaryAccent,
                    isAccent: true,
                  ),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: _buildMetricCard(
                    'REGULAR HOURS',
                    '${_totalRegToday.toStringAsFixed(1)} hrs',
                    Icons.schedule,
                    Colors.white70,
                  ),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: _buildMetricCard(
                    'ASSIGNED',
                    '${_jobs.length}',
                    Icons.assignment_turned_in_outlined,
                    Colors.blueAccent,
                  ),
                ),
              ],
            ),
            const SizedBox(height: 24),

            // Primary Hero Action Terminal Card
            const Text(
              'ACTIVE DISPATCH CONTROL',
              style: TextStyle(
                fontSize: 12,
                fontWeight: FontWeight.bold,
                letterSpacing: 1.5,
                color: AppTheme.textOutline,
              ),
            ),
            const SizedBox(height: 12),

            if (targetJob != null)
              _buildHeroJobCard(targetJob)
            else
              _buildEmptyStateCard(),

            const SizedBox(height: 24),

            // Assigned Jobs Queue Overview
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                const Text(
                  'ASSIGNED JOBS QUEUE',
                  style: TextStyle(
                    fontSize: 12,
                    fontWeight: FontWeight.bold,
                    letterSpacing: 1.5,
                    color: AppTheme.textOutline,
                  ),
                ),
                GestureDetector(
                  onTap: widget.onNavigateToJobs,
                  child: const Text(
                    'View All',
                    style: TextStyle(
                      fontSize: 12,
                      fontWeight: FontWeight.bold,
                      color: AppTheme.secondaryAccent,
                    ),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 12),

            if (_jobs.isEmpty)
              const Text(
                'No assigned jobs found.',
                style: TextStyle(color: AppTheme.textOutline),
              )
            else
              ..._jobs.take(3).map((job) => _buildJobQueueTile(job)),
          ],
        ),
      ),
    );
  }

  Widget _buildMetricCard(
    String title,
    String value,
    IconData icon,
    Color color, {
    bool isAccent = false,
  }) {
    return FCard.raw(
      child: Container(
        padding: const EdgeInsets.all(12),
        decoration: isAccent
            ? BoxDecoration(
                color: AppTheme.secondary.withValues(alpha: 0.15),
                borderRadius: BorderRadius.circular(12),
                border: Border.all(
                  color: AppTheme.secondaryAccent.withValues(alpha: 0.4),
                ),
              )
            : null,
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Icon(icon, color: color, size: 18),
            const SizedBox(height: 8),
            Text(
              value,
              style: TextStyle(
                fontSize: 16,
                fontWeight: FontWeight.bold,
                color: isAccent ? AppTheme.secondaryAccent : Colors.white,
              ),
            ),
            const SizedBox(height: 2),
            Text(
              title,
              style: const TextStyle(
                fontSize: 9,
                fontWeight: FontWeight.bold,
                color: AppTheme.textOutline,
              ),
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildHeroJobCard(Job job) {
    final status = job.status.toLowerCase();
    final bool inProgress = status == 'in-progress';
    final bool inRoute = status == 'in-route';
    final bool isPending = status == 'pending';

    final statusColor = inProgress
        ? Colors.green
        : inRoute
        ? Colors.orange
        : Colors.blue;

    final statusLabel = inProgress
        ? 'LOGGED IN (IN PROGRESS)'
        : inRoute
        ? 'EN ROUTE'
        : 'PENDING DISPATCH';

    return FCard.raw(
      child: Container(
        padding: const EdgeInsets.all(20),
        decoration: BoxDecoration(
          borderRadius: BorderRadius.circular(16),
          border: Border.all(
            color: statusColor.withValues(alpha: 0.4),
            width: 1.5,
          ),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Container(
                  padding: const EdgeInsets.symmetric(
                    horizontal: 10,
                    vertical: 4,
                  ),
                  decoration: BoxDecoration(
                    color: statusColor.withValues(alpha: 0.15),
                    borderRadius: BorderRadius.circular(8),
                    border: Border.all(
                      color: statusColor.withValues(alpha: 0.4),
                    ),
                  ),
                  child: Text(
                    statusLabel,
                    style: TextStyle(
                      fontSize: 10,
                      fontWeight: FontWeight.bold,
                      color: statusColor,
                    ),
                  ),
                ),
                Text(
                  '#JOB-${job.id}',
                  style: const TextStyle(
                    fontSize: 14,
                    fontWeight: FontWeight.bold,
                    color: AppTheme.secondaryAccent,
                  ),
                ),
              ],
            ),
            const SizedBox(height: 16),

            Text(
              job.clientName,
              style: const TextStyle(
                fontSize: 20,
                fontWeight: FontWeight.bold,
                color: Colors.white,
              ),
            ),
            const SizedBox(height: 6),

            Row(
              children: [
                const Icon(
                  Icons.location_on,
                  size: 16,
                  color: AppTheme.textOutline,
                ),
                const SizedBox(width: 6),
                Expanded(
                  child: Text(
                    job.serviceAddress,
                    style: const TextStyle(
                      color: AppTheme.textOutline,
                      fontSize: 13,
                    ),
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                  ),
                ),
              ],
            ),
            const SizedBox(height: 16),
            const Divider(color: Colors.white10),
            const SizedBox(height: 12),

            // Job Control Actions Hub
            if (_isActionProcessing)
              const Center(
                child: Padding(
                  padding: EdgeInsets.all(12.0),
                  child: CircularProgressIndicator(
                    color: AppTheme.secondaryAccent,
                  ),
                ),
              )
            else if (isPending) ...[
              SizedBox(
                width: double.infinity,
                child: FButton(
                  prefix: const Icon(Icons.directions_car, size: 18),
                  onPress: () => _handleStartRoute(job),
                  child: const Text('Start Route Navigation'),
                ),
              ),
            ] else if (inRoute) ...[
              Column(
                children: [
                  SizedBox(
                    width: double.infinity,
                    child: FButton(
                      prefix: const Icon(Icons.login, size: 18),
                      onPress: () => _handleCheckIn(job),
                      child: const Text('Check In (Log Into Job)'),
                    ),
                  ),
                  const SizedBox(height: 10),
                  SizedBox(
                    width: double.infinity,
                    child: FButton(
                      variant: FButtonVariant.outline,
                      prefix: const Icon(Icons.map, size: 18),
                      onPress: () => NavigationHelper.launchGoogleMaps(
                        context,
                        latitude: job.latitude,
                        longitude: job.longitude,
                        address: job.serviceAddress,
                      ),
                      child: const Text('Open Google Maps'),
                    ),
                  ),
                ],
              ),
            ] else if (inProgress) ...[
              Column(
                children: [
                  SizedBox(
                    width: double.infinity,
                    child: FButton(
                      variant: FButtonVariant.destructive,
                      prefix: const Icon(Icons.logout, size: 18),
                      onPress: () => _handleCheckOut(job),
                      child: const Text('Check Out (Log Out & Save OT)'),
                    ),
                  ),
                  const SizedBox(height: 10),
                  SizedBox(
                    width: double.infinity,
                    child: FButton(
                      variant: FButtonVariant.outline,
                      onPress: () async {
                        await Navigator.of(context).push(
                          MaterialPageRoute(
                            builder: (_) => JobDetailsScreen(job: job),
                          ),
                        );
                        _loadData();
                      },
                      child: const Text('Open Job Terminal Details'),
                    ),
                  ),
                ],
              ),
            ],
          ],
        ),
      ),
    );
  }

  Widget _buildJobQueueTile(Job job) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 12),
      child: InkWell(
        onTap: () async {
          await Navigator.of(
            context,
          ).push(MaterialPageRoute(builder: (_) => JobDetailsScreen(job: job)));
          _loadData();
        },
        borderRadius: BorderRadius.circular(12),
        child: FCard.raw(
          child: Padding(
            padding: const EdgeInsets.all(16),
            child: Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        '#JOB-${job.id} · ${job.clientName}',
                        style: const TextStyle(
                          color: Colors.white,
                          fontWeight: FontWeight.bold,
                          fontSize: 15,
                        ),
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                      ),
                      const SizedBox(height: 4),
                      Text(
                        job.serviceAddress,
                        style: const TextStyle(
                          color: AppTheme.textOutline,
                          fontSize: 12,
                        ),
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                      ),
                    ],
                  ),
                ),
                const SizedBox(width: 12),
                Icon(
                  Icons.chevron_right,
                  color: AppTheme.textOutline,
                  size: 20,
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }

  Widget _buildEmptyStateCard() {
    return FCard.raw(
      child: Padding(
        padding: const EdgeInsets.all(24),
        child: Column(
          children: [
            const Icon(
              Icons.check_circle_outline,
              color: AppTheme.secondaryAccent,
              size: 48,
            ),
            const SizedBox(height: 12),
            const Text(
              'No Active Shifts',
              style: TextStyle(
                color: Colors.white,
                fontSize: 18,
                fontWeight: FontWeight.bold,
              ),
            ),
            const SizedBox(height: 6),
            const Text(
              'You have no jobs currently in progress or en route.',
              style: TextStyle(color: AppTheme.textOutline, fontSize: 13),
              textAlign: TextAlign.center,
            ),
            const SizedBox(height: 16),
            FButton(
              variant: FButtonVariant.outline,
              onPress: widget.onNavigateToJobs,
              child: const Text('Browse Assigned Jobs'),
            ),
          ],
        ),
      ),
    );
  }
}
