import 'package:flutter/material.dart';
import '../core/theme.dart';
import '../core/dispatch_widgets.dart';
import '../services/api_service.dart';

class TimeLogsScreen extends StatefulWidget {
  const TimeLogsScreen({super.key});

  @override
  State<TimeLogsScreen> createState() => _TimeLogsScreenState();
}

class _TimeLogsScreenState extends State<TimeLogsScreen> {
  bool _isLoading = true;
  List<dynamic> _logs = [];

  @override
  void initState() {
    super.initState();
    _fetchLogs();
  }

  Future<void> _fetchLogs() async {
    setState(() => _isLoading = true);
    final logs = await ApiService.getMyTimeLogs();
    if (mounted) {
      setState(() {
        _logs = logs;
        _isLoading = false;
      });
    }
  }

  String _formatDate(String isoDate) {
    try {
      final dt = DateTime.parse(isoDate).toLocal();
      return '${dt.year}-${dt.month.toString().padLeft(2, '0')}-${dt.day.toString().padLeft(2, '0')}';
    } catch (e) {
      return 'N/A';
    }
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
        Expanded(child: _buildLogs()),
      ],
    );
  }

  Widget _buildLogs() {
    if (_isLoading) {
      return const Center(
        child: CircularProgressIndicator(color: AppTheme.secondaryAccent),
      );
    }

    if (_logs.isEmpty) {
      return Center(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            const Text('No time logs yet.'),
            TextButton(onPressed: _fetchLogs, child: const Text('Refresh')),
          ],
        ),
      );
    }

    return RefreshIndicator(
      onRefresh: _fetchLogs,
      color: AppTheme.secondaryAccent,
      backgroundColor: AppTheme.surface,
      child: ListView.builder(
        padding: const EdgeInsets.all(16),
        itemCount: _logs.length,
        itemBuilder: (context, index) {
          final log = _logs[index];
          final date = log['checkInTime'] != null
              ? _formatDate(log['checkInTime'])
              : 'Active Shift';

          double regVal = 0.0;
          double otVal = 0.0;

          if (log['checkOutTime'] != null) {
            regVal =
                double.tryParse(log['regularHours']?.toString() ?? '0') ?? 0.0;
            otVal = double.tryParse(log['otHours']?.toString() ?? '0') ?? 0.0;
          } else if (log['checkInTime'] != null) {
            try {
              final checkIn = DateTime.parse(log['checkInTime']).toLocal();
              final elapsedMinutes = DateTime.now()
                  .difference(checkIn)
                  .inMinutes;
              final elapsedHours = elapsedMinutes / 60.0;
              final isWeekend =
                  checkIn.weekday == DateTime.saturday ||
                  checkIn.weekday == DateTime.sunday;
              if (isWeekend) {
                regVal = 0.0;
                otVal = elapsedHours;
              } else {
                regVal = elapsedHours > 8.0 ? 8.0 : elapsedHours;
                otVal = elapsedHours > 8.0 ? (elapsedHours - 8.0) : 0.0;
              }
            } catch (_) {}
          }

          final regHours = regVal.toStringAsFixed(1);
          final otHours = otVal.toStringAsFixed(1);
          final hasOt = otVal > 0;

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
                          date,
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
                            color: hasOt
                                ? AppTheme.secondaryAccent.withValues(
                                    alpha: 0.1,
                                  )
                                : AppTheme.divider,
                            borderRadius: BorderRadius.circular(8),
                          ),
                          child: Text(
                            hasOt ? 'OT LOGGED' : 'STANDARD',
                            style: TextStyle(
                              color: hasOt
                                  ? AppTheme.secondaryAccent
                                  : AppTheme.textOutline,
                              fontSize: 10,
                              fontWeight: FontWeight.bold,
                            ),
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 16),
                    Row(
                      children: [
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              const Text(
                                'REGULAR HOURS',
                                style: TextStyle(
                                  color: AppTheme.textOutline,
                                  fontSize: 10,
                                  fontWeight: FontWeight.bold,
                                ),
                              ),
                              const SizedBox(height: 4),
                              Text(
                                '$regHours hrs',
                                style: const TextStyle(
                                  color: Colors.white,
                                  fontSize: 20,
                                  fontWeight: FontWeight.bold,
                                ),
                              ),
                            ],
                          ),
                        ),
                        Container(
                          width: 1,
                          height: 40,
                          color: AppTheme.divider,
                        ),
                        const SizedBox(width: 16),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                'OVERTIME',
                                style: TextStyle(
                                  color: hasOt
                                      ? AppTheme.secondaryAccent
                                      : AppTheme.textOutline,
                                  fontSize: 10,
                                  fontWeight: FontWeight.bold,
                                ),
                              ),
                              const SizedBox(height: 4),
                              Text(
                                '$otHours hrs',
                                style: TextStyle(
                                  color: hasOt
                                      ? AppTheme.secondaryAccent
                                      : Colors.white,
                                  fontSize: 20,
                                  fontWeight: FontWeight.bold,
                                ),
                              ),
                            ],
                          ),
                        ),
                      ],
                    ),
                  ],
                ),
              ),
            ),
          );
        },
      ),
    );
  }
}
