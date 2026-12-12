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
  List<Map<String, dynamic>> _technicianSummaries = [];

  @override
  void initState() {
    super.initState();
    _fetchOTData();
  }

  Future<void> _fetchOTData() async {
    setState(() => _isLoading = true);
    try {
      final logs = await ApiService.getAdminTimeLogs();

      final todayStr = DateFormat('yyyy-MM-dd').format(DateTime.now());

      final Map<int, Map<String, dynamic>> summaryMap = {};

      for (var log in logs) {
        if (log['technician'] == null) continue;

        // Filter by today's logs (simple string prefix check)
        final checkInStr = log['checkIn']?.toString() ?? '';
        if (!checkInStr.startsWith(todayStr)) continue;

        final techId = log['technician']['id'];
        final techName = log['technician']['name'] ?? 'Unknown';
        final techUsername = log['technician']['username'] ?? 'unknown';

        final ot = double.tryParse(log['otHours']?.toString() ?? '0') ?? 0.0;
        final reg =
            double.tryParse(log['regularHours']?.toString() ?? '0') ?? 0.0;

        if (!summaryMap.containsKey(techId)) {
          summaryMap[techId] = {
            'id': techId,
            'name': techName,
            'username': techUsername,
            'totalOt': 0.0,
            'totalReg': 0.0,
          };
        }

        summaryMap[techId]!['totalOt'] += ot;
        summaryMap[techId]!['totalReg'] += reg;
      }

      if (mounted) {
        setState(() {
          _technicianSummaries = summaryMap.values.toList();
          // Sort by highest OT first
          _technicianSummaries.sort(
            (a, b) =>
                (b['totalOt'] as double).compareTo(a['totalOt'] as double),
          );
          _isLoading = false;
        });
      }
    } catch (e) {
      print('Error parsing OT data: $e');
      if (mounted) setState(() => _isLoading = false);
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
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Padding(
          padding: const EdgeInsets.symmetric(horizontal: AppTheme.gutter),
          child: DispatchHeading(
            "Hours today",
            subtitle: DateFormat("EEEE, MMM d").format(DateTime.now()),
          ),
        ),
        Expanded(
          child: RefreshIndicator(
            onRefresh: _fetchOTData,
            backgroundColor: AppTheme.surface,
            color: AppTheme.secondaryAccent,
            child: _technicianSummaries.isEmpty
                ? Center(
                    child: Column(
                      mainAxisAlignment: MainAxisAlignment.center,
                      children: [
                        const Icon(
                          Icons.history_toggle_off,
                          color: AppTheme.textOutline,
                          size: 48,
                        ),
                        const SizedBox(height: 16),
                        const Text(
                          'No logs recorded today',
                          style: TextStyle(color: AppTheme.textOutline),
                        ),
                      ],
                    ),
                  )
                : ListView.builder(
                    padding: const EdgeInsets.symmetric(horizontal: 16),
                    itemCount: _technicianSummaries.length,
                    itemBuilder: (context, index) {
                      final summary = _technicianSummaries[index];
                      final double totalOt = summary['totalOt'];
                      final double totalReg = summary['totalReg'];

                      return Padding(
                        padding: const EdgeInsets.only(bottom: 16),
                        child: DispatchRecord(
                          child: Padding(
                            padding: const EdgeInsets.all(16),
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Row(
                                  mainAxisAlignment:
                                      MainAxisAlignment.spaceBetween,
                                  children: [
                                    Text(
                                      summary['name'],
                                      style: const TextStyle(
                                        color: AppTheme.textOnSurface,
                                        fontSize: 16,
                                        fontWeight: FontWeight.bold,
                                      ),
                                    ),
                                    if (totalOt > 0)
                                      Container(
                                        padding: const EdgeInsets.symmetric(
                                          horizontal: 8,
                                          vertical: 4,
                                        ),
                                        decoration: BoxDecoration(
                                          color: AppTheme.secondaryAccent
                                              .withValues(alpha: 0.2),
                                          borderRadius: BorderRadius.circular(
                                            AppTheme.radius,
                                          ),
                                        ),
                                        child: Text(
                                          'OT ACTIVE',
                                          style: const TextStyle(
                                            color: AppTheme.secondaryAccent,
                                            fontSize: 10,
                                            fontWeight: FontWeight.bold,
                                          ),
                                        ),
                                      ),
                                  ],
                                ),
                                const SizedBox(height: 4),
                                Text(
                                  '@${summary['username']}',
                                  style: const TextStyle(
                                    color: AppTheme.textOutline,
                                    fontSize: 13,
                                  ),
                                ),
                                const SizedBox(height: 16),
                                const Divider(color: AppTheme.divider),
                                const SizedBox(height: 12),
                                Row(
                                  mainAxisAlignment:
                                      MainAxisAlignment.spaceAround,
                                  children: [
                                    _buildHourMetric(
                                      icon: Icons.work_outline,
                                      label: 'Regular Hrs',
                                      value: totalReg.toStringAsFixed(1),
                                      color: AppTheme.secondaryAccent,
                                    ),
                                    Container(
                                      height: 40,
                                      width: 1,
                                      color: AppTheme.divider,
                                    ),
                                    _buildHourMetric(
                                      icon: Icons.more_time,
                                      label: 'OT Hrs',
                                      value: totalOt.toStringAsFixed(1),
                                      color: totalOt > 0
                                          ? AppTheme.secondaryAccent
                                          : Colors.grey,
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
          ),
        ),
      ],
    );
  }

  Widget _buildHourMetric({
    required IconData icon,
    required String label,
    required String value,
    required Color color,
  }) {
    return Column(
      children: [
        Row(
          children: [
            Icon(icon, size: 16, color: color),
            const SizedBox(width: 6),
            Text(
              label,
              style: const TextStyle(color: AppTheme.textOutline, fontSize: 12),
            ),
          ],
        ),
        const SizedBox(height: 4),
        Text(
          value,
          style: TextStyle(
            color: color,
            fontSize: 20,
            fontWeight: FontWeight.bold,
          ),
        ),
      ],
    );
  }
}
