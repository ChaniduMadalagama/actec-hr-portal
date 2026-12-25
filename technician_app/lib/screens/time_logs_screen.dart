import 'package:flutter/material.dart';

import '../core/dispatch_widgets.dart';
import '../core/theme.dart';
import '../services/api_service.dart';

class TimeLogsScreen extends StatefulWidget {
  const TimeLogsScreen({super.key});

  @override
  State<TimeLogsScreen> createState() => _TimeLogsScreenState();
}

class _TimeLogsScreenState extends State<TimeLogsScreen> {
  late Future<(List<dynamic>, Map<String, dynamic>?)> _hours;

  @override
  void initState() {
    super.initState();
    _hours = _loadHours();
  }

  Future<(List<dynamic>, Map<String, dynamic>?)> _loadHours() async {
    final logs = ApiService.getMyTimeLogs(reportErrors: true);
    final summary = ApiService.getOvertimeSummary();
    return (await logs, await summary);
  }

  Future<void> _refresh() async {
    final hours = _loadHours();
    setState(() => _hours = hours);
    await hours;
  }

  String _hoursText(Object? value) {
    final hours = double.tryParse(value?.toString() ?? '');
    return hours == null ? '—' : '${hours.toStringAsFixed(2)} h';
  }

  @override
  Widget build(BuildContext context) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        const Padding(
          padding: EdgeInsets.symmetric(horizontal: AppTheme.gutter),
          child: DispatchHeading('Hours'),
        ),
        Expanded(
          child: FutureBuilder(
            future: _hours,
            builder: (context, snapshot) {
              if (snapshot.hasError) {
                return Padding(
                  padding: const EdgeInsets.symmetric(horizontal: AppTheme.gutter),
                  child: DispatchEmptyState(
                    icon: Icons.cloud_off_outlined,
                    title: 'Could not load time logs',
                    description: 'Check your connection and try again.',
                    action: OutlinedButton(
                      onPressed: _refresh,
                      child: const Text('Retry'),
                    ),
                  ),
                );
              }
              final data = snapshot.data;
              if (data == null &&
                  snapshot.connectionState != ConnectionState.done) {
                return const Center(child: CircularProgressIndicator());
              }

              final logs = data?.$1 ?? [];
              final summary = data?.$2;
              return RefreshIndicator(
                onRefresh: _refresh,
                child: ListView.builder(
                  physics: const AlwaysScrollableScrollPhysics(),
                  padding: const EdgeInsets.all(AppTheme.gutter),
                  itemCount: logs.isEmpty ? 3 : logs.length + 2,
                  itemBuilder: (context, index) => switch (index) {
                    0 => _weeklySummary(summary),
                    1 => const DispatchHeading('Time logs'),
                    _ when logs.isEmpty => const Text(
                      'No time logs to display.',
                    ),
                    _ => _logRecord(logs[index - 2]),
                  },
                ),
              );
            },
          ),
        ),
      ],
    );
  }

  Widget _weeklySummary(Map<String, dynamic>? summary) => Padding(
    padding: const EdgeInsets.only(bottom: 16),
    child: DecoratedBox(
      decoration: BoxDecoration(
        color: Theme.of(context).colorScheme.surface,
        border: Border.all(color: Theme.of(context).dividerColor),
        borderRadius: BorderRadius.circular(AppTheme.radius),
      ),
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              'Weekly overtime',
              style: Theme.of(context).textTheme.titleMedium,
            ),
            const SizedBox(height: 8),
            if (summary == null)
              TextButton(
                onPressed: _refresh,
                child: const Text('Retry weekly totals'),
              )
            else ...[
              Text(
                '${_displayDate(summary['weekStart'])} – ${_displayDate(summary['weekEnd'])}',
              ),
              const SizedBox(height: 12),
              Wrap(
                spacing: 24,
                runSpacing: 8,
                children: [
                  _metric('Credited OT', summary['creditedHours']),
                  _metric('Remaining', summary['remainingHours']),
                  _metric('Weekly cap', summary['capHours']),
                ],
              ),
            ],
            const SizedBox(height: 8),
            const Text(
              'Weeks run Monday to Sunday in Sri Lanka. Weekend and Poya work qualifies for overtime.',
            ),
          ],
        ),
      ),
    ),
  );

  String _displayDate(Object? value) {
    final date = DateTime.tryParse(value?.toString() ?? '');
    return date == null
        ? '—'
        : MaterialLocalizations.of(context).formatShortDate(date);
  }

  Widget _metric(String label, Object? value) => Column(
    crossAxisAlignment: CrossAxisAlignment.start,
    children: [
      Text(label, style: Theme.of(context).textTheme.bodySmall),
      Text(_hoursText(value), style: Theme.of(context).textTheme.titleMedium),
    ],
  );

  Widget _logRecord(Map<String, dynamic> log) {
    final checkIn = DateTime.tryParse(log['checkInTime']?.toString() ?? '');
    final date = checkIn
        ?.toUtc()
        .add(const Duration(hours: 5, minutes: 30))
        .toIso8601String()
        .split('T')
        .first;
    final pending = log['checkOutTime'] == null;
    final capped = double.tryParse(log['cappedOtHours']?.toString() ?? '') ?? 0;
    final poya = double.tryParse(log['poyaHours']?.toString() ?? '') ?? 0;
    final notes = [
      if (capped > 0) '${_hoursText(capped)} excluded by the automatic cap',
      if (poya > 0) '${_hoursText(poya)} worked on Poya',
      if (log['isManualOverride'] == true) 'Credited OT adjusted by an admin',
    ];

    return Padding(
      padding: const EdgeInsets.only(bottom: 12),
      child: DispatchRecord(
        child: Padding(
          padding: const EdgeInsets.all(16),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                'Job #${log['jobId']}${date == null ? '' : ' · $date'}',
                style: Theme.of(context).textTheme.titleMedium,
              ),
              const SizedBox(height: 8),
              if (pending)
                const Text('Hours are calculated at checkout.')
              else
                Wrap(
                  spacing: 24,
                  runSpacing: 8,
                  children: [
                    _metric('Worked', log['totalHours']),
                    _metric('Regular', log['regularHours']),
                    _metric('Credited OT', log['otHours']),
                  ],
                ),
              if (notes.isNotEmpty) ...[
                const SizedBox(height: 8),
                for (final note in notes) Text(note),
              ],
            ],
          ),
        ),
      ),
    );
  }
}
