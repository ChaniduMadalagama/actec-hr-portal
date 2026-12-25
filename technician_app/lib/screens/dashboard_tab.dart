import 'package:flutter/material.dart';

import '../core/dispatch_widgets.dart';
import '../core/dispatch_job_row.dart';
import '../core/theme.dart';
import '../models/job.dart';
import '../models/user.dart';
import '../services/api_service.dart';
import 'job_details_screen.dart';

class DashboardTab extends StatefulWidget {
  const DashboardTab({super.key, required this.onNavigateToJobs});

  final VoidCallback onNavigateToJobs;

  @override
  State<DashboardTab> createState() => _DashboardTabState();
}

class _DashboardTabState extends State<DashboardTab> {
  User? _user;
  List<Job> _jobs = [];
  List<dynamic> _timeLogs = [];
  bool _loading = true;
  bool _failed = false;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    try {
      final (assigned, timeLogs, profile) = await (
        ApiService.getAssignedJobs(reportErrors: true),
        ApiService.getMyTimeLogs(reportErrors: true),
        ApiService.getProfile(),
      ).wait;
      final user = profile ?? await ApiService.getCachedUser();
      if (!mounted) return;
      setState(() {
        _user = user;
        _jobs = assigned;
        _timeLogs = timeLogs;
        _failed = false;
        _loading = false;
      });
    } catch (_) {
      if (mounted) {
        setState(() {
          _failed = true;
          _loading = false;
        });
      }
    }
  }

  double _hours(String key) {
    final today = DateUtils.dateOnly(dispatchLocalTime(DateTime.now()));
    return _timeLogs.fold<double>(0, (total, log) {
      final checkout = DateTime.tryParse(log['checkOutTime']?.toString() ?? '');
      if (checkout == null ||
          !DateUtils.isSameDay(dispatchLocalTime(checkout), today)) {
        return total;
      }
      return total + (double.tryParse(log[key]?.toString() ?? '') ?? 0);
    });
  }

  Future<void> _openJob(Job job) async {
    await Navigator.of(
      context,
    ).push(MaterialPageRoute(builder: (_) => JobDetailsScreen(job: job)));
    if (mounted) await _load();
  }

  @override
  Widget build(BuildContext context) {
    if (_loading) return const Center(child: CircularProgressIndicator());
    final theme = Theme.of(context);
    final dates = MaterialLocalizations.of(context);
    final current = _jobs
        .where(
          (job) =>
              const ['in-route', 'in-progress', 'paused'].contains(job.status),
        )
        .firstOrNull;
    final next =
        current ?? _jobs.where((job) => job.status == 'pending').firstOrNull;
    final onDuty = _user?.currentStatus == 'on_duty';

    final queue = _jobs.where((job) => job.id != next?.id).toList();
    return RefreshIndicator(
      onRefresh: _load,
      child: ListView(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsets.fromLTRB(
          AppTheme.gutter,
          16,
          AppTheme.gutter,
          28,
        ),
        children: [
          Row(
            children: [
              const Expanded(child: DispatchBrand()),
              if (_user != null)
                DispatchStatus(
                  onDuty ? 'On duty' : 'Off duty',
                  color: onDuty ? AppTheme.success : null,
                ),
            ],
          ),
          const SizedBox(height: 22),
          Semantics(
            header: true,
            child: Text('Today', style: theme.textTheme.headlineLarge),
          ),
          Text(
            dates.formatFullDate(dispatchLocalTime(DateTime.now())),
            style: theme.textTheme.bodyMedium?.copyWith(
              color: theme.colorScheme.onSurfaceVariant,
            ),
          ),
          const SizedBox(height: 16),
          if (_failed)
            DispatchEmptyState(
              icon: Icons.cloud_off_outlined,
              title: 'Couldn’t load your jobs',
              description: 'Check your connection and refresh.',
              action: TextButton(
                onPressed: _load,
                child: const Text('Try again'),
              ),
            )
          else if (next == null)
            const DispatchEmptyState(
              icon: Icons.assignment_outlined,
              title: 'No open jobs',
              description: 'New assignments will appear here.',
            )
          else
            _featuredJob(next, current != null),
          const SizedBox(height: 20),
          Wrap(
            spacing: 16,
            runSpacing: 0,
            crossAxisAlignment: WrapCrossAlignment.center,
            children: [
              Text('Job queue', style: theme.textTheme.titleLarge),
              TextButton(
                onPressed: widget.onNavigateToJobs,
                child: const Text('View all jobs'),
              ),
            ],
          ),
          for (final job in queue.take(2))
            DispatchJobRow(job: job, onTap: () => _openJob(job)),
          if (queue.isEmpty)
            Text('No other assignments', style: theme.textTheme.bodySmall),
          const SizedBox(height: 24),
          Text('Completed hours today', style: theme.textTheme.titleMedium),
          const SizedBox(height: 10),
          Wrap(
            spacing: 32,
            runSpacing: 12,
            children: [
              _metric(context, 'Regular', _hours('regularHours')),
              _metric(context, 'Credited overtime', _hours('otHours')),
            ],
          ),
        ],
      ),
    );
  }

  Widget _featuredJob(Job job, bool active) {
    final theme = Theme.of(context);
    final dates = MaterialLocalizations.of(context);
    final step = switch (job.status) {
      'en-route' || 'in-route' => 'En route',
      'in-progress' => 'In progress',
      'paused' => 'Paused',
      _ => 'Pending',
    };
    final scheduled = job.scheduledAt;
    return DecoratedBox(
      decoration: BoxDecoration(
        color: AppTheme.routeSurface,
        borderRadius: BorderRadius.circular(12),
      ),
      child: Padding(
        padding: const EdgeInsets.all(18),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Wrap(
              spacing: 14,
              runSpacing: 6,
              children: [
                Text(
                  active ? 'Current job' : 'Next job',
                  style: theme.textTheme.labelLarge?.copyWith(
                    color: AppTheme.onRouteSurface,
                  ),
                ),
                Text(
                  step,
                  style: theme.textTheme.bodyMedium?.copyWith(
                    color: AppTheme.routeMuted,
                  ),
                ),
              ],
            ),
            const SizedBox(height: 14),
            Text(
              job.clientName,
              style: theme.textTheme.headlineSmall?.copyWith(
                color: AppTheme.onRouteSurface,
              ),
            ),
            if (job.serviceAddress.isNotEmpty) ...[
              const SizedBox(height: 6),
              Text(
                job.serviceAddress,
                style: theme.textTheme.bodyMedium?.copyWith(
                  color: AppTheme.routeMuted,
                ),
              ),
            ],
            if (scheduled != null) ...[
              const SizedBox(height: 10),
              Text(
                '${dates.formatShortDate(dispatchLocalTime(scheduled))} · ${dates.formatTimeOfDay(TimeOfDay.fromDateTime(dispatchLocalTime(scheduled)))}',
                style: theme.textTheme.bodySmall?.copyWith(
                  color: AppTheme.routeMuted,
                ),
              ),
            ],
            const SizedBox(height: 16),
            FilledButton.icon(
              onPressed: () => _openJob(job),
              style: FilledButton.styleFrom(
                backgroundColor: AppTheme.routeAction,
                foregroundColor: AppTheme.routeSurface,
              ),
              icon: const Icon(Icons.arrow_forward),
              label: const Text('Open job'),
            ),
          ],
        ),
      ),
    );
  }

  Widget _metric(BuildContext context, String label, double value) => Column(
    crossAxisAlignment: CrossAxisAlignment.start,
    children: [
      Text(
        '${value.toStringAsFixed(1)} h',
        style: Theme.of(context).textTheme.titleLarge,
      ),
      Text(label),
    ],
  );
}
