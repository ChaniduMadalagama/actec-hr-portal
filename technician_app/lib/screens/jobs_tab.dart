import 'package:flutter/material.dart';

import '../core/dispatch_widgets.dart';
import '../core/dispatch_job_row.dart';
import '../core/theme.dart';
import '../models/job.dart';
import '../services/api_service.dart';
import 'job_details_screen.dart';

enum _JobFilter {
  all('All'),
  pending('Pending'),
  active('Active'),
  completed('Completed');

  const _JobFilter(this.label);
  final String label;

  bool matches(Job job) => switch (this) {
    all => true,
    pending => job.status == 'pending',
    active => const ['in-route', 'in-progress', 'paused'].contains(job.status),
    completed => job.status == 'completed',
  };
}

class JobsTab extends StatefulWidget {
  const JobsTab({super.key});

  @override
  State<JobsTab> createState() => _JobsTabState();
}

class _JobsTabState extends State<JobsTab> {
  List<Job>? _jobs;
  bool _failed = false;
  String _query = '';
  _JobFilter _filter = _JobFilter.all;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    try {
      final jobs = await ApiService.getAssignedJobs(
        includeCompleted: true,
        reportErrors: true,
      );
      if (mounted)
        setState(() {
          _jobs = jobs;
          _failed = false;
        });
    } catch (_) {
      if (mounted) setState(() => _failed = true);
    }
  }

  Future<void> _open(Job job) async {
    await Navigator.of(
      context,
    ).push(MaterialPageRoute(builder: (_) => JobDetailsScreen(job: job)));
    if (mounted) await _load();
  }

  @override
  Widget build(BuildContext context) {
    final jobs =
        _jobs
            ?.where(
              (job) =>
                  _filter.matches(job) &&
                  [
                    job.clientName,
                    job.serviceAddress,
                    job.category ?? '',
                    '${job.id}',
                  ].any((value) => value.toLowerCase().contains(_query)),
            )
            .toList() ??
        [];
    return RefreshIndicator(
      onRefresh: _load,
      child: CustomScrollView(
        physics: const AlwaysScrollableScrollPhysics(),
        slivers: [
          SliverPadding(
            padding: const EdgeInsets.symmetric(horizontal: AppTheme.gutter),
            sliver: SliverToBoxAdapter(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  const DispatchHeading('Jobs'),
                  TextField(
                    onChanged: (value) =>
                        setState(() => _query = value.trim().toLowerCase()),
                    textInputAction: TextInputAction.search,
                    decoration: const InputDecoration(
                      labelText: 'Search jobs',
                      prefixIcon: Icon(Icons.search_outlined),
                      hintText: 'Client, address, or job number',
                    ),
                  ),
                  const SizedBox(height: 12),
                  Wrap(
                    spacing: 8,
                    runSpacing: 4,
                    children: [
                      for (final choice in _JobFilter.values)
                        ChoiceChip(
                          label: Text(choice.label),
                          selected: _filter == choice,
                          onSelected: (_) => setState(() => _filter = choice),
                        ),
                    ],
                  ),
                  const SizedBox(height: 12),
                ],
              ),
            ),
          ),
          if (_failed || _jobs == null || jobs.isEmpty)
            SliverPadding(
              padding: const EdgeInsets.symmetric(horizontal: AppTheme.gutter),
              sliver: SliverToBoxAdapter(
                child: _failed
                    ? DispatchEmptyState(
                        icon: Icons.cloud_off_outlined,
                        title: 'Couldn’t load jobs',
                        description: 'Check your connection and try again.',
                        action: TextButton(
                          onPressed: _load,
                          child: const Text('Try again'),
                        ),
                      )
                    : _jobs == null
                    ? const Padding(
                        padding: EdgeInsets.all(28),
                        child: Center(child: CircularProgressIndicator()),
                      )
                    : DispatchEmptyState(
                        icon: Icons.assignment_outlined,
                        title: _query.isNotEmpty
                            ? 'No matching jobs'
                            : 'No ${_filter == _JobFilter.all ? 'assigned' : _filter.label.toLowerCase()} jobs',
                        description: _query.isNotEmpty
                            ? 'Try a different search or status filter.'
                            : _filter == _JobFilter.all
                            ? 'New jobs will appear here when assigned.'
                            : 'Choose another filter to see more jobs.',
                      ),
              ),
            )
          else
            SliverPadding(
              padding: const EdgeInsets.symmetric(horizontal: AppTheme.gutter),
              sliver: SliverList.builder(
                itemCount: jobs.length,
                itemBuilder: (context, index) {
                  final job = jobs[index];
                  return DispatchJobRow(job: job, onTap: () => _open(job));
                },
              ),
            ),
        ],
      ),
    );
  }
}
