import 'dart:async';
import 'package:flutter/material.dart';
import 'package:forui/forui.dart';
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
      final techs = await ApiService.getAdminTechnicians();
      final jobsData = await ApiService.getAdminJobs(status: 'active');

      final jobs = jobsData
          .map((j) => Job.fromJson(j as Map<String, dynamic>))
          .toList();

      if (mounted) {
        setState(() {
          _technicians = techs;
          _activeJobs = jobs;
          _isLoading = false;
        });
      }
    } catch (e) {
      if (mounted) setState(() => _isLoading = false);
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
                ? _buildLiveMapTab()
                : _buildOngoingJobsTab(),
          ),
        ),
      ],
    );
  }

  Widget _buildLiveMapTab() {
    if (_technicians.isEmpty) {
      return const Center(
        child: Text(
          'No technicians found',
          style: TextStyle(color: AppTheme.textOutline),
        ),
      );
    }

    return ListView.builder(
      padding: const EdgeInsets.symmetric(horizontal: 16),
      itemCount: _technicians.length,
      itemBuilder: (context, index) {
        final tech = _technicians[index];
        final bool isOnDuty = tech['currentStatus'] == 'on_duty';
        final lastSeen = DateTime.tryParse(
          tech['lastSeenAt']?.toString() ?? '',
        );
        final online =
            lastSeen != null &&
            DateTime.now().difference(lastSeen) < const Duration(minutes: 3);
        final lastLat = tech['lastLat'];
        final lastLng = tech['lastLng'];
        final lastUpdated = tech['lastLocationUpdatedAt'];

        return Padding(
          padding: const EdgeInsets.only(bottom: 16),
          child: DispatchRecord(
            child: Padding(
              padding: const EdgeInsets.all(16),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      Text(
                        tech['name'] ?? 'Unknown',
                        style: const TextStyle(
                          color: Colors.white,
                          fontSize: 16,
                          fontWeight: FontWeight.bold,
                        ),
                      ),
                      Container(
                        padding: const EdgeInsets.symmetric(
                          horizontal: 8,
                          vertical: 4,
                        ),
                        decoration: BoxDecoration(
                          color: isOnDuty
                              ? Colors.green.withValues(alpha: 0.2)
                              : Colors.grey.withValues(alpha: 0.2),
                          borderRadius: BorderRadius.circular(8),
                          border: Border.all(
                            color: isOnDuty
                                ? Colors.green.withValues(alpha: 0.5)
                                : Colors.grey.withValues(alpha: 0.5),
                          ),
                        ),
                        child: Text(
                          isOnDuty ? 'ON DUTY' : 'OFF DUTY',
                          style: TextStyle(
                            color: isOnDuty ? Colors.greenAccent : Colors.grey,
                            fontSize: 10,
                            fontWeight: FontWeight.bold,
                          ),
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 8),
                  DispatchStatus(online ? 'Online' : 'Offline'),
                  const SizedBox(height: 4),
                  Text(
                    '@${tech['username']}',
                    style: const TextStyle(
                      color: AppTheme.textOutline,
                      fontSize: 13,
                    ),
                  ),
                  const SizedBox(height: 12),
                  const Divider(color: AppTheme.divider),
                  const SizedBox(height: 8),
                  if (lastLat != null &&
                      lastLng != null &&
                      lastUpdated != null) ...[
                    Row(
                      children: [
                        const Icon(
                          Icons.location_on,
                          color: AppTheme.secondaryAccent,
                          size: 16,
                        ),
                        const SizedBox(width: 8),
                        Expanded(
                          child: Text(
                            'Last Seen: ${DateTime.parse(lastUpdated).toLocal().toString().split('.')[0]}',
                            style: const TextStyle(
                              color: Colors.white70,
                              fontSize: 12,
                            ),
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 12),
                    SizedBox(
                      width: double.infinity,
                      child: FButton(
                        variant: FButtonVariant.outline,
                        onPress: () => _openMap(
                          double.parse(lastLat.toString()),
                          double.parse(lastLng.toString()),
                        ),
                        prefix: const Icon(Icons.map, size: 16),
                        child: const Text('View on Map'),
                      ),
                    ),
                  ] else ...[
                    const Row(
                      children: [
                        Icon(Icons.location_off, color: Colors.grey, size: 16),
                        SizedBox(width: 8),
                        Text(
                          'No location data available',
                          style: TextStyle(
                            color: AppTheme.textOutline,
                            fontSize: 12,
                            fontStyle: FontStyle.italic,
                          ),
                        ),
                      ],
                    ),
                  ],
                ],
              ),
            ),
          ),
        );
      },
    );
  }

  Widget _buildOngoingJobsTab() {
    if (_activeJobs.isEmpty) {
      return Center(
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            const Icon(
              Icons.check_circle_outline,
              color: AppTheme.textOutline,
              size: 48,
            ),
            const SizedBox(height: 16),
            const Text(
              'No ongoing jobs',
              style: TextStyle(color: Colors.white70),
            ),
          ],
        ),
      );
    }

    return ListView.builder(
      padding: const EdgeInsets.symmetric(horizontal: 16),
      itemCount: _activeJobs.length,
      itemBuilder: (context, index) {
        final job = _activeJobs[index];
        final String jobType = job.jobType ?? 'UNKNOWN';
        final bool isSubcontract = jobType == 'SUBCONTRACT';

        return Padding(
          padding: const EdgeInsets.only(bottom: 16),
          child: DispatchRecord(
            child: Padding(
              padding: const EdgeInsets.all(16),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      Container(
                        padding: const EdgeInsets.symmetric(
                          horizontal: 8,
                          vertical: 4,
                        ),
                        decoration: BoxDecoration(
                          color: isSubcontract
                              ? Colors.deepPurple.withValues(alpha: 0.2)
                              : AppTheme.secondaryAccent.withValues(alpha: 0.2),
                          borderRadius: BorderRadius.circular(4),
                          border: Border.all(
                            color: isSubcontract
                                ? Colors.deepPurpleAccent.withValues(alpha: 0.5)
                                : AppTheme.secondaryAccent.withValues(
                                    alpha: 0.5,
                                  ),
                          ),
                        ),
                        child: Text(
                          jobType,
                          style: TextStyle(
                            color: isSubcontract
                                ? Colors.deepPurpleAccent
                                : AppTheme.secondaryAccent,
                            fontSize: 10,
                            fontWeight: FontWeight.bold,
                            letterSpacing: 0.5,
                          ),
                        ),
                      ),
                      Container(
                        padding: const EdgeInsets.symmetric(
                          horizontal: 8,
                          vertical: 4,
                        ),
                        decoration: BoxDecoration(
                          color: Colors.blue.withValues(alpha: 0.2),
                          borderRadius: BorderRadius.circular(4),
                          border: Border.all(
                            color: Colors.blue.withValues(alpha: 0.5),
                          ),
                        ),
                        child: Text(
                          job.status.toUpperCase(),
                          style: const TextStyle(
                            color: Colors.blueAccent,
                            fontSize: 10,
                            fontWeight: FontWeight.bold,
                          ),
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 12),
                  Text(
                    job.clientName.isEmpty ? 'Unknown Client' : job.clientName,
                    style: const TextStyle(
                      color: Colors.white,
                      fontSize: 16,
                      fontWeight: FontWeight.bold,
                    ),
                  ),
                  const SizedBox(height: 4),
                  Row(
                    children: [
                      const Icon(
                        Icons.location_on,
                        color: AppTheme.textOutline,
                        size: 14,
                      ),
                      const SizedBox(width: 4),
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
                  const SizedBox(height: 12),
                  const Divider(color: AppTheme.divider),
                  const SizedBox(height: 8),
                  if (job.team != null) ...[
                    Row(
                      children: [
                        const Icon(
                          Icons.group,
                          color: Colors.white70,
                          size: 16,
                        ),
                        const SizedBox(width: 8),
                        Text(
                          'Team: ${job.team!['name'] ?? 'Unknown'}',
                          style: const TextStyle(
                            color: Colors.white,
                            fontWeight: FontWeight.bold,
                            fontSize: 13,
                          ),
                        ),
                      ],
                    ),
                    if (job.team!['members'] != null &&
                        (job.team!['members'] as List).isNotEmpty) ...[
                      const SizedBox(height: 8),
                      Wrap(
                        spacing: 8,
                        runSpacing: 8,
                        children: (job.team!['members'] as List).map((member) {
                          final isLeader =
                              member['id'] == job.team!['leader_id'];
                          return Container(
                            padding: const EdgeInsets.symmetric(
                              horizontal: 8,
                              vertical: 4,
                            ),
                            decoration: BoxDecoration(
                              color: AppTheme.surface,
                              borderRadius: BorderRadius.circular(
                                AppTheme.radius,
                              ),
                              border: Border.all(
                                color: isLeader
                                    ? AppTheme.secondaryAccent
                                    : AppTheme.divider,
                              ),
                            ),
                            child: Row(
                              mainAxisSize: MainAxisSize.min,
                              children: [
                                if (isLeader) ...[
                                  const Icon(
                                    Icons.star,
                                    color: AppTheme.secondaryAccent,
                                    size: 12,
                                  ),
                                  const SizedBox(width: 4),
                                ],
                                Text(
                                  member['name'] ?? 'Unknown',
                                  style: TextStyle(
                                    color: isLeader
                                        ? Colors.white
                                        : Colors.white70,
                                    fontSize: 11,
                                    fontWeight: isLeader
                                        ? FontWeight.bold
                                        : FontWeight.normal,
                                  ),
                                ),
                              ],
                            ),
                          );
                        }).toList(),
                      ),
                    ],
                  ] else ...[
                    const Text(
                      'No team assigned',
                      style: TextStyle(
                        color: AppTheme.textOutline,
                        fontSize: 13,
                        fontStyle: FontStyle.italic,
                      ),
                    ),
                  ],
                ],
              ),
            ),
          ),
        );
      },
    );
  }
}
