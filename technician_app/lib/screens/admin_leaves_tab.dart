import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import '../services/api_service.dart';
import '../core/theme.dart';
import '../core/dispatch_widgets.dart';

class AdminLeavesTab extends StatefulWidget {
  const AdminLeavesTab({super.key});

  @override
  State<AdminLeavesTab> createState() => _AdminLeavesTabState();
}

class _AdminLeavesTabState extends State<AdminLeavesTab> {
  bool _isLoading = true;
  List<dynamic> _leaves = [];

  @override
  void initState() {
    super.initState();
    _fetchLeaves();
  }

  Future<void> _fetchLeaves() async {
    setState(() => _isLoading = true);
    try {
      final leaves = await ApiService.getAdminLeaves();
      if (mounted) {
        setState(() {
          _leaves = leaves;
          _isLoading = false;
        });
      }
    } catch (e) {
      if (mounted) setState(() => _isLoading = false);
    }
  }

  Color _getStatusColor(String status) {
    switch (status.toLowerCase()) {
      case 'approved':
        return Colors.green;
      case 'rejected':
        return Colors.red;
      case 'pending':
      default:
        return Colors.orange;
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
          child: DispatchHeading('Leave requests'),
        ),
        Expanded(
          child: RefreshIndicator(
            onRefresh: _fetchLeaves,
            backgroundColor: AppTheme.surface,
            color: AppTheme.secondaryAccent,
            child: _leaves.isEmpty
                ? Center(
                    child: Column(
                      mainAxisAlignment: MainAxisAlignment.center,
                      children: [
                        const Icon(
                          Icons.event_available,
                          color: AppTheme.textOutline,
                          size: 48,
                        ),
                        const SizedBox(height: 16),
                        const Text(
                          'No leave applications found',
                          style: TextStyle(color: Colors.white70),
                        ),
                      ],
                    ),
                  )
                : ListView.builder(
                    padding: const EdgeInsets.symmetric(horizontal: 16),
                    itemCount: _leaves.length,
                    itemBuilder: (context, index) {
                      final leave = _leaves[index];
                      final techName = leave['technician'] != null
                          ? leave['technician']['name']
                          : 'Unknown';
                      final leaveType = leave['leaveType'] ?? 'Unknown';
                      final status = leave['status'] ?? 'pending';
                      final statusColor = _getStatusColor(status);

                      String dateRange = '';
                      if (leave['startDate'] != null &&
                          leave['endDate'] != null) {
                        final start = DateTime.parse(leave['startDate']);
                        final end = DateTime.parse(leave['endDate']);
                        if (start.year == end.year &&
                            start.month == end.month &&
                            start.day == end.day) {
                          dateRange = DateFormat('MMM d, yyyy').format(start);
                        } else {
                          dateRange =
                              '${DateFormat('MMM d').format(start)} - ${DateFormat('MMM d, yyyy').format(end)}';
                        }
                      }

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
                                    Expanded(
                                      child: Text(
                                        techName,
                                        style: const TextStyle(
                                          color: Colors.white,
                                          fontSize: 16,
                                          fontWeight: FontWeight.bold,
                                        ),
                                        maxLines: 1,
                                        overflow: TextOverflow.ellipsis,
                                      ),
                                    ),
                                    Container(
                                      padding: const EdgeInsets.symmetric(
                                        horizontal: 8,
                                        vertical: 4,
                                      ),
                                      decoration: BoxDecoration(
                                        color: statusColor.withValues(
                                          alpha: 0.2,
                                        ),
                                        borderRadius: BorderRadius.circular(4),
                                        border: Border.all(
                                          color: statusColor.withValues(
                                            alpha: 0.5,
                                          ),
                                        ),
                                      ),
                                      child: Text(
                                        status.toUpperCase(),
                                        style: TextStyle(
                                          color: statusColor,
                                          fontSize: 10,
                                          fontWeight: FontWeight.bold,
                                        ),
                                      ),
                                    ),
                                  ],
                                ),
                                const SizedBox(height: 8),
                                Row(
                                  children: [
                                    const Icon(
                                      Icons.beach_access,
                                      color: Colors.blueAccent,
                                      size: 14,
                                    ),
                                    const SizedBox(width: 6),
                                    Text(
                                      leaveType,
                                      style: const TextStyle(
                                        color: Colors.blueAccent,
                                        fontSize: 13,
                                        fontWeight: FontWeight.bold,
                                      ),
                                    ),
                                  ],
                                ),
                                const SizedBox(height: 12),
                                const Divider(color: AppTheme.divider),
                                const SizedBox(height: 8),
                                Row(
                                  children: [
                                    const Icon(
                                      Icons.date_range,
                                      color: AppTheme.textOutline,
                                      size: 14,
                                    ),
                                    const SizedBox(width: 6),
                                    Text(
                                      dateRange,
                                      style: const TextStyle(
                                        color: Colors.white70,
                                        fontSize: 13,
                                      ),
                                    ),
                                  ],
                                ),
                                if (leave['reason'] != null &&
                                    leave['reason'].toString().isNotEmpty) ...[
                                  const SizedBox(height: 8),
                                  Row(
                                    crossAxisAlignment:
                                        CrossAxisAlignment.start,
                                    children: [
                                      const Icon(
                                        Icons.notes,
                                        color: AppTheme.textOutline,
                                        size: 14,
                                      ),
                                      const SizedBox(width: 6),
                                      Expanded(
                                        child: Text(
                                          leave['reason'],
                                          style: const TextStyle(
                                            color: AppTheme.textOutline,
                                            fontSize: 12,
                                            fontStyle: FontStyle.italic,
                                          ),
                                        ),
                                      ),
                                    ],
                                  ),
                                ],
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
}
