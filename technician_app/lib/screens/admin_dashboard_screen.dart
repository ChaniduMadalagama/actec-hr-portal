import 'dart:async';
import 'package:flutter/material.dart';
import 'package:url_launcher/url_launcher.dart';
import '../services/api_service.dart';
import '../core/theme.dart';
import '../core/dispatch_widgets.dart';
import '../models/job.dart';

class AdminDashboardTab extends StatefulWidget {
  const AdminDashboardTab({super.key});

  @override
  State<AdminDashboardTab> createState() => _AdminDashboardTabState();
}

class _AdminDashboardTabState extends State<AdminDashboardTab> {
  bool _isLoading = true;
  bool _loadFailed = false;
  bool _fetching = false;
  Timer? _refreshTimer;
  List<dynamic> _technicians = [];
  List<Job> _activeJobs = [];
  int _segmentedValue = 0; // 0: Live Map, 1: Ongoing Jobs

  @override
  void initState() {
    super.initState();
    _fetchData();
    _refreshTimer = Timer.periodic(
      const Duration(minutes: 1),
      (_) => _fetchData(),
    );
  }

  Future<void> _fetchData() async {
    if (_fetching) return;
    _fetching = true;
    try {
      final techs = await ApiService.getAdminTechnicians(reportErrors: true);
      final jobsData = await ApiService.getAdminJobs(status: 'active');

      final jobs = jobsData
          .map((j) => Job.fromJson(j as Map<String, dynamic>))
          .toList();

      if (mounted) {
        setState(() {
          _technicians = techs;
          _activeJobs = jobs;
          _loadFailed = false;
          _isLoading = false;
        });
      }
    } catch (e) {
      if (mounted) {
        setState(() {
          _loadFailed = true;
          _isLoading = false;
        });
      }
    } finally {
      _fetching = false;
    }
  }

  @override
  void dispose() {
    _refreshTimer?.cancel();
    super.dispose();
  }

  Future<void> _openMap(double lat, double lng) async {
    final url = Uri.parse(
      'https://www.google.com/maps/search/?api=1&query=$lat,$lng',
    );
    if (await canLaunchUrl(url)) {
      await launchUrl(url);
    } else {
      if (!mounted) return;
      ScaffoldMessenger.of(
        context,
      ).showSnackBar(const SnackBar(content: Text('Could not open maps.')));
    }
  }

  @override
  Widget build(BuildContext context) {
    if (_isLoading) {
      return const Center(
        child: CircularProgressIndicator(color: AppTheme.secondaryAccent),
      );
    }

    if (_loadFailed && _technicians.isEmpty && _activeJobs.isEmpty) {
      return Padding(
        padding: const EdgeInsets.symmetric(horizontal: AppTheme.gutter),
        child: DispatchEmptyState(
          icon: Icons.cloud_off_outlined,
          title: 'Could not load overview',
          description: 'Check your connection and try again.',
          action: OutlinedButton(
            onPressed: () {
              setState(() => _isLoading = true);
              _fetchData();
            },
            child: const Text('Retry'),
          ),
        ),
      );
    }

    return Column(
      children: [
        const Padding(
          padding: EdgeInsets.symmetric(horizontal: AppTheme.gutter),
          child: Align(
            alignment: Alignment.centerLeft,
            child: DispatchHeading('Overview'),
          ),
        ),
        Padding(
          padding: const EdgeInsets.fromLTRB(
            AppTheme.gutter,
            0,
            AppTheme.gutter,
            16,
          ),
          child: SegmentedButton<int>(
            segments: const [
              ButtonSegment(value: 0, label: Text('Technicians')),
              ButtonSegment(value: 1, label: Text('Ongoing jobs')),
            ],
            selected: {_segmentedValue},
            onSelectionChanged: (selection) =>
                setState(() => _segmentedValue = selection.single),
          ),
        ),
        Expanded(
          child: RefreshIndicator(
            onRefresh: _fetchData,
            backgroundColor: AppTheme.surface,
            color: AppTheme.secondaryAccent,
            child: _segmentedValue == 0
                ? _buildTechnicians()
                : _buildOngoingJobsTab(),
          ),
        ),
      ],
    );
  }

  Widget _buildTechnicians() {
    return ListView.builder(
      physics: const AlwaysScrollableScrollPhysics(),
      padding: const EdgeInsets.symmetric(horizontal: AppTheme.gutter),
      itemCount: _technicians.isEmpty ? 1 : _technicians.length,
      itemBuilder: (context, index) {
        if (_technicians.isEmpty) {
          return const DispatchEmptyState(
            icon: Icons.people_outline,
            title: 'No technicians to display',
            description: 'Pull down to refresh the list.',
          );
        }
        final theme = Theme.of(context);
        final tech = _technicians[index];
        final onDuty = tech['currentStatus'] == 'on_duty';
        final seen = DateTime.tryParse(tech['lastSeenAt']?.toString() ?? '');
        final online =
            seen != null &&
            DateTime.now().difference(seen) < const Duration(minutes: 3);
        final lat = double.tryParse(tech['lastLat']?.toString() ?? '');
        final lng = double.tryParse(tech['lastLng']?.toString() ?? '');
        final reported = DateTime.tryParse(
          tech['lastLocationUpdatedAt']?.toString() ?? '',
        )?.toLocal();
        final dates = MaterialLocalizations.of(context);
        return DispatchRecord(
          child: Padding(
            padding: const EdgeInsets.symmetric(vertical: 14),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  tech['name']?.toString() ?? 'Technician',
                  style: theme.textTheme.titleMedium,
                ),
                const SizedBox(height: 4),
                if (tech['username'] case final String username)
                  Text('@$username'),
                const SizedBox(height: 8),
                Wrap(
                  spacing: 14,
                  runSpacing: 6,
                  children: [
                    DispatchStatus(
                      onDuty ? 'On duty' : 'Off duty',
                      color: onDuty ? AppTheme.success : null,
                    ),
                    Text(online ? 'Online' : 'Offline'),
                  ],
                ),
                const SizedBox(height: 8),
                Text(
                  reported == null
                      ? 'No location reported'
                      : 'Last location · ${dates.formatShortDate(reported)} at ${dates.formatTimeOfDay(TimeOfDay.fromDateTime(reported))}',
                  style: theme.textTheme.bodySmall,
                ),
                if (lat != null && lng != null)
                  TextButton.icon(
                    onPressed: () => _openMap(lat, lng),
                    icon: const Icon(Icons.location_on_outlined),
                    label: const Text('View location'),
                  ),
              ],
            ),
          ),
        );
      },
    );
  }

  Widget _buildOngoingJobsTab() {
    return ListView.builder(
      physics: const AlwaysScrollableScrollPhysics(),
      padding: const EdgeInsets.symmetric(horizontal: AppTheme.gutter),
      itemCount: _activeJobs.isEmpty ? 1 : _activeJobs.length,
      itemBuilder: (context, index) {
        if (_activeJobs.isEmpty) {
          return const DispatchEmptyState(
            icon: Icons.assignment_outlined,
            title: 'No ongoing jobs',
            description: 'En route, in-progress and paused jobs appear here.',
          );
        }
        final job = _activeJobs[index];
        final theme = Theme.of(context);
        final team = job.team;
        final members = team?['members'] as List? ?? [];
        return DispatchRecord(
          child: Padding(
            padding: const EdgeInsets.symmetric(vertical: 14),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Wrap(
                  spacing: 12,
                  runSpacing: 6,
                  children: [
                    DispatchJobStatus(job.status),
                    Text('Job #${job.id}'),
                  ],
                ),
                const SizedBox(height: 6),
                Text(
                  job.clientName.isEmpty ? 'Unknown client' : job.clientName,
                  style: theme.textTheme.titleMedium,
                ),
                if (job.serviceAddress.isNotEmpty) Text(job.serviceAddress),
                const SizedBox(height: 6),
                if (job.jobType case final type?)
                  Text(
                    type == 'subcontract'
                        ? 'Subcontract'
                        : type == 'personal'
                        ? 'Personal'
                        : type,
                  ),
                Text(
                  team == null
                      ? 'No team assigned'
                      : 'Team: ${team['name'] ?? 'Unknown'}',
                ),
                for (final member in members)
                  Text(
                    '${member['name'] ?? 'Technician'}${member['id'] == team?['leader_id'] ? ' · Lead' : ''}',
                  ),
              ],
            ),
          ),
        );
      },
    );
  }
}
