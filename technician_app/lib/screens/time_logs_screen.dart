import 'package:flutter/material.dart';
import '../core/theme.dart';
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
    if (_isLoading) {
      return const Center(child: CircularProgressIndicator(color: AppTheme.secondaryAccent));
    }

    if (_logs.isEmpty) {
      return const Center(
        child: Text(
          'No time logs found.',
          style: TextStyle(color: AppTheme.textOutline),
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
          final date = log['checkInTime'] != null ? _formatDate(log['checkInTime']) : 'Active Shift';
          final regHours = log['regularHours'] != null ? num.parse(log['regularHours'].toString()).toStringAsFixed(1) : '0.0';
          final otHours = log['otHours'] != null ? num.parse(log['otHours'].toString()).toStringAsFixed(1) : '0.0';
          final hasOt = log['otHours'] != null && num.parse(log['otHours'].toString()) > 0;

          return Container(
            margin: const EdgeInsets.only(bottom: 16),
            decoration: BoxDecoration(
              color: AppTheme.surface,
              borderRadius: BorderRadius.circular(16),
              border: Border.all(color: hasOt ? AppTheme.secondaryAccent.withOpacity(0.3) : Colors.white10),
              boxShadow: [
                BoxShadow(
                  color: Colors.black.withOpacity(0.2),
                  blurRadius: 10,
                  offset: const Offset(0, 4),
                ),
              ],
            ),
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
                        padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                        decoration: BoxDecoration(
                          color: hasOt ? AppTheme.secondaryAccent.withOpacity(0.1) : Colors.white10,
                          borderRadius: BorderRadius.circular(8),
                        ),
                        child: Text(
                          hasOt ? 'OT LOGGED' : 'STANDARD',
                          style: TextStyle(
                            color: hasOt ? AppTheme.secondaryAccent : AppTheme.textOutline,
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
                              style: TextStyle(color: AppTheme.textOutline, fontSize: 10, fontWeight: FontWeight.bold),
                            ),
                            const SizedBox(height: 4),
                            Text(
                              '$regHours hrs',
                              style: const TextStyle(color: Colors.white, fontSize: 20, fontWeight: FontWeight.bold),
                            ),
                          ],
                        ),
                      ),
                      Container(width: 1, height: 40, color: Colors.white10),
                      const SizedBox(width: 16),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              'OVERTIME',
                              style: TextStyle(
                                color: hasOt ? AppTheme.secondaryAccent : AppTheme.textOutline, 
                                fontSize: 10, 
                                fontWeight: FontWeight.bold
                              ),
                            ),
                            const SizedBox(height: 4),
                            Text(
                              '$otHours hrs',
                              style: TextStyle(
                                color: hasOt ? AppTheme.secondaryAccent : Colors.white, 
                                fontSize: 20, 
                                fontWeight: FontWeight.bold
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
          );
        },
      ),
    );
  }
}
