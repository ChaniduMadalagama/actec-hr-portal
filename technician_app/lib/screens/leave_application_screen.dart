import 'package:flutter/material.dart';
import 'package:intl/intl.dart';

import '../core/dispatch_widgets.dart';
import '../core/theme.dart';
import '../services/api_service.dart';

class LeaveApplicationScreen extends StatefulWidget {
  const LeaveApplicationScreen({super.key});

  @override
  State<LeaveApplicationScreen> createState() => _LeaveApplicationScreenState();
}

class _LeaveApplicationScreenState extends State<LeaveApplicationScreen> {
  final _formKey = GlobalKey<FormState>();
  final _reasonController = TextEditingController();
  final _dateFormat = DateFormat.yMMMd();

  String _leaveType = 'annual';
  DateTime? _startDate;
  DateTime? _endDate;
  bool _submitting = false;
  bool _loadingLeaves = true;
  bool _leavesFailed = false;
  List<dynamic> _myLeaves = [];

  @override
  void initState() {
    super.initState();
    _fetchMyLeaves();
  }

  @override
  void dispose() {
    _reasonController.dispose();
    super.dispose();
  }

  Future<void> _fetchMyLeaves() async {
    try {
      final leaves = await ApiService.getMyLeaves(reportErrors: true);
      if (!mounted) return;
      setState(() {
        _myLeaves = leaves;
        _leavesFailed = false;
        _loadingLeaves = false;
      });
    } catch (_) {
      if (!mounted) return;
      setState(() {
        _leavesFailed = true;
        _loadingLeaves = false;
      });
    }
  }

  Future<void> _selectDate(bool isStart) async {
    final now = DateTime.now();
    final initial = isStart ? (_startDate ?? now) : (_endDate ?? _startDate ?? now);
    final picked = await showDatePicker(
      context: context,
      initialDate: initial,
      firstDate: DateTime(now.year, now.month, now.day),
      lastDate: DateTime(2101),
    );
    if (picked == null || !mounted) return;
    setState(() {
      if (isStart) {
        _startDate = picked;
        if (_endDate != null && _endDate!.isBefore(picked)) {
          _endDate = picked;
        }
      } else {
        _endDate = picked;
      }
    });
  }

  Future<void> _submitLeave() async {
    if (_submitting || !_formKey.currentState!.validate()) return;
    if (_startDate == null || _endDate == null) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Please select start and end dates.')),
      );
      return;
    }

    setState(() => _submitting = true);
    final result = await ApiService.applyForLeave(
      _leaveType,
      _startDate!.toIso8601String().split('T')[0],
      _endDate!.toIso8601String().split('T')[0],
      _reasonController.text.trim(),
    );
    if (!mounted) return;

    setState(() => _submitting = false);
    if (result['success'] == true) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Leave application submitted.')),
      );
      _reasonController.clear();
      setState(() {
        _startDate = null;
        _endDate = null;
      });
      _fetchMyLeaves();
    } else {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(result['message']?.toString() ?? 'Could not submit leave request.'),
        ),
      );
    }
  }

  String _formatDate(Object? raw) {
    final parsed = DateTime.tryParse(raw?.toString() ?? '');
    return parsed == null ? (raw?.toString() ?? '—') : _dateFormat.format(parsed);
  }

  String _capitalize(String value) =>
      value.isEmpty ? 'Leave' : '${value[0].toUpperCase()}${value.substring(1)}';

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final colors = theme.colorScheme;

    return Scaffold(
      appBar: AppBar(title: const Text('Leave requests')),
      body: RefreshIndicator(
        onRefresh: _fetchMyLeaves,
        child: DispatchScroll(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
          const DispatchHeading(
            'Apply for leave',
            subtitle: 'Submit annual, casual, or medical leave for approval.',
          ),
          Form(
            key: _formKey,
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                DropdownButtonFormField<String>(
                  initialValue: _leaveType,
                  decoration: const InputDecoration(labelText: 'Leave type'),
                  items: const [
                    DropdownMenuItem(value: 'annual', child: Text('Annual leave')),
                    DropdownMenuItem(value: 'casual', child: Text('Casual leave')),
                    DropdownMenuItem(value: 'medical', child: Text('Medical leave')),
                  ],
                  onChanged: (value) {
                    if (value != null) setState(() => _leaveType = value);
                  },
                ),
                const SizedBox(height: 12),
                Row(
                  children: [
                    Expanded(
                      child: OutlinedButton.icon(
                        onPressed: () => _selectDate(true),
                        icon: const Icon(Icons.calendar_today_outlined, size: 18),
                        label: Text(
                          _startDate == null
                              ? 'Start date'
                              : _dateFormat.format(_startDate!),
                        ),
                      ),
                    ),
                    const SizedBox(width: 12),
                    Expanded(
                      child: OutlinedButton.icon(
                        onPressed: () => _selectDate(false),
                        icon: const Icon(Icons.calendar_today_outlined, size: 18),
                        label: Text(
                          _endDate == null
                              ? 'End date'
                              : _dateFormat.format(_endDate!),
                        ),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 12),
                TextFormField(
                  controller: _reasonController,
                  maxLines: 3,
                  decoration: const InputDecoration(
                    labelText: 'Reason',
                    alignLabelWithHint: true,
                  ),
                  validator: (value) => (value == null || value.trim().isEmpty)
                      ? 'Please enter a reason'
                      : null,
                ),
                const SizedBox(height: 16),
                DispatchButton(
                  label: 'Submit request',
                  busy: _submitting,
                  onPressed: _submitLeave,
                ),
              ],
            ),
          ),
          const SizedBox(height: 28),
          const DispatchHeading('Recent requests'),
          if (_loadingLeaves)
            const Padding(
              padding: EdgeInsets.symmetric(vertical: 24),
              child: Center(child: CircularProgressIndicator()),
            )
          else if (_leavesFailed)
            Row(
              children: [
                const Expanded(child: Text('Could not load leave history.')),
                TextButton(onPressed: _fetchMyLeaves, child: const Text('Retry')),
              ],
            )
          else if (_myLeaves.isEmpty)
            const DispatchEmptyState(
              icon: Icons.event_available_outlined,
              title: 'No leave requests yet',
              description: 'Your submitted requests will appear here.',
            )
          else
            for (final leave in _myLeaves)
              DispatchRecord(
                child: Padding(
                  padding: const EdgeInsets.symmetric(vertical: 14),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Row(
                        children: [
                          Expanded(
                            child: Text(
                              '${_capitalize(leave['leave_type']?.toString() ?? 'leave')} leave',
                              style: theme.textTheme.titleMedium,
                            ),
                          ),
                          DispatchStatus(
                            switch (leave['status']?.toString()) {
                              'approved' => 'Approved',
                              'rejected' => 'Rejected',
                              _ => 'Pending',
                            },
                            color: switch (leave['status']?.toString()) {
                              'approved' => AppTheme.success,
                              'rejected' => colors.error,
                              _ => AppTheme.warning,
                            },
                          ),
                        ],
                      ),
                      const SizedBox(height: 4),
                      Text(
                        '${_formatDate(leave['start_date'])} – ${_formatDate(leave['end_date'])}',
                        style: theme.textTheme.bodyMedium?.copyWith(
                          color: colors.onSurfaceVariant,
                        ),
                      ),
                      if ((leave['reason']?.toString() ?? '').isNotEmpty) ...[
                        const SizedBox(height: 6),
                        Text(leave['reason'].toString()),
                      ],
                      if ((leave['admin_notes']?.toString() ?? '').isNotEmpty) ...[
                        const SizedBox(height: 6),
                        Text(
                          'Note: ${leave['admin_notes']}',
                          style: theme.textTheme.bodySmall?.copyWith(
                            color: colors.onSurfaceVariant,
                          ),
                        ),
                      ],
                    ],
                  ),
                ),
              ),
          const SizedBox(height: AppTheme.gutter),
            ],
          ),
        ),
      ),
    );
  }
}
