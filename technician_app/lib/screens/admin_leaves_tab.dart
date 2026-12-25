import 'package:flutter/material.dart';
import 'package:intl/intl.dart';

import '../core/dispatch_widgets.dart';
import '../core/theme.dart';
import '../services/api_service.dart';

class AdminLeavesTab extends StatefulWidget {
  const AdminLeavesTab({super.key});

  @override
  State<AdminLeavesTab> createState() => _AdminLeavesTabState();
}

class _AdminLeavesTabState extends State<AdminLeavesTab> {
  var _leaves = <dynamic>[];
  final _reviewing = <int>{};
  bool _loading = true;
  bool _loadFailed = false;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    try {
      final leaves = await ApiService.getAdminLeaves();
      if (!mounted) return;
      setState(() {
        _leaves = leaves;
        _loadFailed = false;
      });
    } catch (_) {
      if (mounted) setState(() => _loadFailed = true);
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _review(int id, String status) async {
    if (_reviewing.contains(id)) return;
    setState(() => _reviewing.add(id));
    try {
      await ApiService.reviewLeave(id, status);
      if (!mounted) return;
      setState(() {
        _leaves = [
          for (final leave in _leaves)
            if (leave['id'] == id)
              {...leave as Map, 'status': status}
            else
              leave,
        ];
      });
    } catch (_) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text('Could not update the request. Try again.'),
        ),
      );
    } finally {
      if (mounted) setState(() => _reviewing.remove(id));
    }
  }

  @override
  Widget build(BuildContext context) {
    if (_loading) return const Center(child: CircularProgressIndicator());

    final theme = Theme.of(context);
    final dateFormat = DateFormat.yMMMd();
    return RefreshIndicator(
      onRefresh: _load,
      child: ListView(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsets.symmetric(horizontal: AppTheme.gutter),
        children: [
          const DispatchHeading('Leave requests'),
          if (_loadFailed)
            Row(
              children: [
                const Expanded(child: Text('Could not load leave requests.')),
                TextButton(onPressed: _load, child: const Text('Retry')),
              ],
            )
          else if (_leaves.isEmpty)
            const Text('No leave requests yet.'),
          for (final leave in _leaves)
            DispatchRecord(
              child: Padding(
                padding: const EdgeInsets.symmetric(vertical: 16),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      leave['user']?['name'] ?? 'Unknown technician',
                      style: theme.textTheme.titleMedium,
                    ),
                    const SizedBox(height: 4),
                    Text(
                      '${(leave['leave_type']?.toString() ?? 'Leave').isNotEmpty ? '${leave['leave_type'].toString()[0].toUpperCase()}${leave['leave_type'].toString().substring(1)}' : 'Leave'} leave · '
                      '${DateTime.tryParse(leave['start_date']?.toString() ?? '') != null ? dateFormat.format(DateTime.parse(leave['start_date'].toString())) : (leave['start_date'] ?? '')}'
                      ' – ${DateTime.tryParse(leave['end_date']?.toString() ?? '') != null ? dateFormat.format(DateTime.parse(leave['end_date'].toString())) : (leave['end_date'] ?? '')}',
                      style: theme.textTheme.bodyMedium,
                    ),
                    const SizedBox(height: 8),
                    DispatchStatus(switch (leave['status']) {
                      'approved' => 'Approved',
                      'rejected' => 'Rejected',
                      _ => 'Pending',
                    }),
                    if (leave['reason'] case final String reason
                        when reason.isNotEmpty) ...[
                      const SizedBox(height: 8),
                      Text(reason),
                    ],
                    if (leave['status'] == 'pending') ...[
                      const SizedBox(height: 8),
                      Wrap(
                        spacing: 8,
                        children: [
                          DispatchButton(
                            label: 'Approve',
                            busy: _reviewing.contains(leave['id']),
                            onPressed: () => _review(leave['id'], 'approved'),
                          ),
                          OutlinedButton(
                            onPressed: _reviewing.contains(leave['id'])
                                ? null
                                : () => _review(leave['id'], 'rejected'),
                            child: const Text('Reject'),
                          ),
                        ],
                      ),
                    ],
                  ],
                ),
              ),
            ),
        ],
      ),
    );
  }
}
