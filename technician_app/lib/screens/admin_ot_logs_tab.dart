import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import '../services/api_service.dart';
import '../core/theme.dart';
import '../core/dispatch_widgets.dart';

class AdminOtLogsTab extends StatefulWidget {
  const AdminOtLogsTab({super.key});

  @override
  State<AdminOtLogsTab> createState() => _AdminOtLogsTabState();
}

class _AdminOtLogsTabState extends State<AdminOtLogsTab> {
  bool _isLoading = true;
  bool _loadFailed = false;
  List<Map<String, dynamic>> _technicianSummaries = [];

  @override
  void initState() {
    super.initState();
    _fetchOTData();
  }

  DateTime _colomboDate(DateTime dt) =>
      dt.toUtc().add(const Duration(hours: 5, minutes: 30));

  Future<void> _fetchOTData() async {
    try {
      final logs = await ApiService.getAdminTimeLogs(reportErrors: true);
      final todayStr = DateFormat('yyyy-MM-dd').format(_colomboDate(DateTime.now()));
      final Map<int, Map<String, dynamic>> summaryMap = {};

      for (final log in logs) {
        if (log['technician'] == null) continue;

        final rawCheckIn = (log['checkInTime'] ?? log['checkIn'])?.toString();
        final parsedCheckIn = rawCheckIn != null ? DateTime.tryParse(rawCheckIn) : null;
        if (parsedCheckIn == null) continue;

        final logDateStr = DateFormat('yyyy-MM-dd').format(_colomboDate(parsedCheckIn));
        if (logDateStr != todayStr) continue;

        final techId = log['technician']['id'] as int;
        final techName = log['technician']['name']?.toString() ?? 'Unknown';
        final techUsername = log['technician']['username']?.toString() ?? 'unknown';

        final ot = double.tryParse(log['otHours']?.toString() ?? '0') ?? 0.0;
        final reg = double.tryParse(log['regularHours']?.toString() ?? '0') ?? 0.0;
        final total = double.tryParse(log['totalHours']?.toString() ?? '0') ?? (ot + reg);

        summaryMap.putIfAbsent(techId, () => {
          'id': techId,
          'name': techName,
          'username': techUsername,
          'totalOt': 0.0,
          'totalReg': 0.0,
          'totalWorked': 0.0,
          'activeCount': 0,
        });

        summaryMap[techId]!['totalOt'] += ot;
        summaryMap[techId]!['totalReg'] += reg;
        summaryMap[techId]!['totalWorked'] += total;
        if (log['checkOutTime'] == null) {
          summaryMap[techId]!['activeCount'] += 1;
        }
      }

      if (!mounted) return;
      setState(() {
        _technicianSummaries = summaryMap.values.toList()
          ..sort((a, b) => (b['totalOt'] as double).compareTo(a['totalOt'] as double));
        _loadFailed = false;
        _isLoading = false;
      });
    } catch (_) {
      if (!mounted) return;
      setState(() {
        _loadFailed = true;
        _isLoading = false;
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    if (_isLoading) {
      return const Center(
        child: CircularProgressIndicator(color: AppTheme.secondaryAccent),
      );
    }

    final theme = Theme.of(context);
    final colors = theme.colorScheme;

    return RefreshIndicator(
      onRefresh: _fetchOTData,
      backgroundColor: colors.surface,
      color: colors.primary,
      child: ListView(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsets.symmetric(horizontal: AppTheme.gutter),
        children: [
          DispatchHeading(
            'Hours today',
            subtitle: DateFormat('EEEE, MMM d').format(_colomboDate(DateTime.now())),
          ),
          if (_loadFailed)
            DispatchEmptyState(
              icon: Icons.cloud_off_outlined,
              title: 'Could not load hours',
              description: 'Check your connection and try again.',
              action: OutlinedButton(
                onPressed: () {
                  setState(() => _isLoading = true);
                  _fetchOTData();
                },
                child: const Text('Retry'),
              ),
            )
          else if (_technicianSummaries.isEmpty)
            const DispatchEmptyState(
              icon: Icons.history_toggle_off,
              title: 'No logs recorded today',
              description: 'Pull down to refresh once technicians check in.',
            )
          else
            for (final summary in _technicianSummaries)
              DispatchRecord(
                child: Padding(
                  padding: const EdgeInsets.symmetric(vertical: 16),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Row(
                        children: [
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(
                                  summary['name'] as String,
                                  style: theme.textTheme.titleMedium,
                                ),
                                Text(
                                  '@${summary['username']}',
                                  style: theme.textTheme.bodySmall?.copyWith(
                                    color: colors.onSurfaceVariant,
                                  ),
                                ),
                              ],
                            ),
                          ),
                          if ((summary['totalOt'] as double) > 0)
                            DispatchStatus('OT Active', color: colors.primary)
                          else if ((summary['activeCount'] as int) > 0)
                            DispatchStatus('On shift', color: AppTheme.success),
                        ],
                      ),
                      const SizedBox(height: 12),
                      Wrap(
                        spacing: 24,
                        runSpacing: 8,
                        children: [
                          _metric(
                            theme,
                            'Regular',
                            '${(summary['totalReg'] as double).toStringAsFixed(2)} h',
                            colors.onSurface,
                          ),
                          _metric(
                            theme,
                            'Credited OT',
                            '${(summary['totalOt'] as double).toStringAsFixed(2)} h',
                            (summary['totalOt'] as double) > 0
                                ? colors.primary
                                : colors.onSurfaceVariant,
                          ),
                          _metric(
                            theme,
                            'Total worked',
                            '${(summary['totalWorked'] as double).toStringAsFixed(2)} h',
                            colors.onSurface,
                          ),
                        ],
                      ),
                    ],
                  ),
                ),
              ),
        ],
      ),
    );
  }

  Widget _metric(ThemeData theme, String label, String value, Color valueColor) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          label,
          style: theme.textTheme.bodySmall?.copyWith(
            color: theme.colorScheme.onSurfaceVariant,
          ),
        ),
        Text(
          value,
          style: theme.textTheme.titleMedium?.copyWith(
            color: valueColor,
            fontWeight: FontWeight.w700,
          ),
        ),
      ],
    );
  }
}
