import 'package:flutter/material.dart';

import '../models/job.dart';
import 'dispatch_widgets.dart';

DateTime dispatchLocalTime(DateTime time) =>
    time.toUtc().add(const Duration(hours: 5, minutes: 30));

class DispatchJobRow extends StatelessWidget {
  const DispatchJobRow({super.key, required this.job, required this.onTap});

  final Job job;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final dates = MaterialLocalizations.of(context);
    final schedule = job.scheduledAt;
    final local = schedule == null ? null : dispatchLocalTime(schedule);
    return DispatchRecord(
      child: ListTile(
        contentPadding: const EdgeInsets.symmetric(vertical: 9),
        title: Text(job.clientName, style: theme.textTheme.titleMedium),
        subtitle: Padding(
          padding: const EdgeInsets.only(top: 4),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              if (job.serviceAddress.isNotEmpty) Text(job.serviceAddress),
              const SizedBox(height: 6),
              Wrap(
                spacing: 12,
                runSpacing: 4,
                children: [
                  DispatchJobStatus(job.status),
                  if (local != null)
                    Text(
                      '${dates.formatShortDate(local)} · ${dates.formatTimeOfDay(TimeOfDay.fromDateTime(local))}',
                    )
                  else
                    Text('Job #${job.id}'),
                ],
              ),
            ],
          ),
        ),
        onTap: onTap,
        trailing: const Icon(Icons.chevron_right),
      ),
    );
  }
}
