import 'package:flutter/material.dart';
import 'package:forui/forui.dart';
import 'package:url_launcher/url_launcher.dart';
import '../services/api_service.dart';
import '../models/job.dart';
import '../core/theme.dart';
import '../core/navigation_helper.dart';
import 'job_details_screen.dart';

class JobsTab extends StatefulWidget {
  const JobsTab({super.key});

  @override
  State<JobsTab> createState() => _JobsTabState();
}

class _JobsTabState extends State<JobsTab> {
  List<Job> _jobs = [];
  bool _isLoading = true;
  bool _isActionProcessing = false;
  String? _errorMessage;
  String _selectedFilter = 'all'; // 'all', 'pending', 'active', 'completed'

  @override
  void initState() {
    super.initState();
    _fetchJobs();
  }

  Future<void> _fetchJobs() async {
    setState(() {
      _isLoading = true;
      _errorMessage = null;
    });

    try {
      final jobs = await ApiService.getAssignedJobs();
      if (mounted) {
        setState(() {
          _jobs = jobs;
          _isLoading = false;
        });
      }
    } catch (e) {
      if (mounted) {
        setState(() {
          _errorMessage = 'Failed to load jobs: $e';
          _isLoading = false;
        });
      }
    }
  }

  List<Job> get _filteredJobs {
    if (_selectedFilter == 'all') return _jobs;
    return _jobs.where((job) {
      final status = job.status.toLowerCase();
      if (_selectedFilter == 'pending') return status == 'pending';
      if (_selectedFilter == 'active') return status == 'in-route' || status == 'in-progress';
      if (_selectedFilter == 'completed') return status == 'completed';
      return true;
    }).toList();
  }

  int _countFor(String filter) {
    if (filter == 'all') return _jobs.length;
    return _jobs.where((job) {
      final status = job.status.toLowerCase();
      if (filter == 'pending') return status == 'pending';
      if (filter == 'active') return status == 'in-route' || status == 'in-progress';
      if (filter == 'completed') return status == 'completed';
      return false;
    }).length;
  }

  Future<void> _handleStartRoute(Job job) async {
    setState(() => _isActionProcessing = true);
    try {
      final res = await ApiService.startRoute(job.id);
      if (res['success']) {
        if (mounted) {
          await NavigationHelper.launchGoogleMaps(
            context,
            latitude: job.latitude,
            longitude: job.longitude,
            address: job.serviceAddress,
          );
        }
      } else {
        if (mounted) _showErrorDialog(res['message'] ?? 'Failed to start route');
      }
    } catch (e) {
      if (mounted) _showErrorDialog('Connection error: $e');
    } finally {
      if (mounted) setState(() => _isActionProcessing = false);
      _fetchJobs();
    }
  }

  Future<List<int>?> _selectTeamMembers(Job job, String title) async {
    final members = (job.team?['members'] as List<dynamic>?) ?? [];
    if (members.isEmpty) return [];

    final currentUser = await ApiService.getCachedUser();
    final currentUserId = currentUser?.id ?? 0;

    final otherMembers = members.where((m) => (m['id'] as int) != currentUserId).toList();
    if (otherMembers.isEmpty) return [];

    final selectedMap = <int, bool>{
      for (var m in otherMembers) (m['id'] as int): true,
    };

    return showDialog<List<int>>(
      context: context,
      builder: (dialogContext) {
        return StatefulBuilder(
          builder: (context, setDialogState) {
            return AlertDialog(
              backgroundColor: AppTheme.surface,
              shape: RoundedRectangleBorder(
                borderRadius: BorderRadius.circular(16),
                side: BorderSide(color: AppTheme.secondaryAccent.withValues(alpha: 0.3)),
              ),
              title: Text(
                title,
                style: const TextStyle(color: Colors.white, fontWeight: FontWeight.bold, fontSize: 16),
              ),
              content: Column(
                mainAxisSize: MainAxisSize.min,
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  const Text(
                    'Select team members on-site to check in/out with you:',
                    style: TextStyle(color: AppTheme.textOutline, fontSize: 12),
                  ),
                  const SizedBox(height: 12),
                  ...otherMembers.map((m) {
                    final id = m['id'] as int;
                    final name = m['name'] as String? ?? 'Member #$id';
                    final isSelected = selectedMap[id] ?? false;

                    return CheckboxListTile(
                      value: isSelected,
                      title: Text(
                        name,
                        style: const TextStyle(color: Colors.white, fontSize: 14),
                      ),
                      activeColor: AppTheme.secondaryAccent,
                      checkColor: Colors.black,
                      contentPadding: EdgeInsets.zero,
                      onChanged: (val) {
                        setDialogState(() {
                          selectedMap[id] = val ?? false;
                        });
                      },
                    );
                  }),
                ],
              ),
              actions: [
                TextButton(
                  onPressed: () => Navigator.pop(dialogContext, null),
                  child: const Text('Cancel', style: TextStyle(color: AppTheme.textOutline)),
                ),
                ElevatedButton(
                  style: ElevatedButton.styleFrom(
                    backgroundColor: AppTheme.secondaryAccent,
                    foregroundColor: Colors.black,
                  ),
                  onPressed: () {
                    final selectedIds = selectedMap.entries
                        .where((e) => e.value)
                        .map((e) => e.key)
                        .toList();
                    Navigator.pop(dialogContext, selectedIds);
                  },
                  child: const Text('Confirm', style: TextStyle(fontWeight: FontWeight.bold)),
                ),
              ],
            );
          },
        );
      },
    );
  }

  Future<void> _handleCheckIn(Job job) async {
    List<int>? selectedMembers;
    final members = (job.team?['members'] as List<dynamic>?) ?? [];
    if (members.isNotEmpty) {
      selectedMembers = await _selectTeamMembers(job, 'Team Check In');
      if (selectedMembers == null) return;
    }

    setState(() => _isActionProcessing = true);
    try {
      final res = await ApiService.checkIn(job.id, 0.0, 0.0, memberIds: selectedMembers);
      if (res['success']) {
        if (mounted) {
          ScaffoldMessenger.of(context).showSnackBar(
            const SnackBar(
              content: Text('Successfully checked into job session!'),
              backgroundColor: Colors.green,
            ),
          );
        }
      } else {
        if (mounted) _showErrorDialog(res['message'] ?? 'Failed to check in');
      }
    } catch (e) {
      if (mounted) _showErrorDialog('Check-in error: $e');
    } finally {
      if (mounted) setState(() => _isActionProcessing = false);
      _fetchJobs();
    }
  }

  Future<void> _handleCheckOut(Job job) async {
    List<int>? selectedMembers;
    final members = (job.team?['members'] as List<dynamic>?) ?? [];
    if (members.isNotEmpty) {
      selectedMembers = await _selectTeamMembers(job, 'Team Check Out');
      if (selectedMembers == null) return;
    }

    setState(() => _isActionProcessing = true);
    try {
      final res = await ApiService.checkOut(job.id, 0.0, 0.0, memberIds: selectedMembers);
      if (res['success']) {
        if (mounted) {
          ScaffoldMessenger.of(context).showSnackBar(
            const SnackBar(
              content: Text('Successfully checked out of job session! OT Finalized.'),
              backgroundColor: Colors.green,
            ),
          );
        }
      } else {
        if (mounted) _showErrorDialog(res['message'] ?? 'Failed to check out');
      }
    } catch (e) {
      if (mounted) _showErrorDialog('Check-out error: $e');
    } finally {
      if (mounted) setState(() => _isActionProcessing = false);
      _fetchJobs();
    }
  }

  Future<void> _makePhoneCall(String phoneNumber) async {
    final uri = Uri.parse('tel:$phoneNumber');
    if (await canLaunchUrl(uri)) {
      await launchUrl(uri);
    }
  }

  void _showErrorDialog(String message) {
    showFDialog(
      context: context,
      builder: (context, style, animation) => FDialog(
        style: style,
        animation: animation,
        title: const Text('Error'),
        body: Text(message),
        actions: [
          FButton(
            onPress: () => Navigator.pop(context),
            child: const Text('OK'),
          ),
        ],
      ),
    );
  }

  Color _getStatusColor(String status) {
    switch (status.toLowerCase()) {
      case 'pending':
        return Colors.blue;
      case 'in-route':
        return Colors.orange;
      case 'in-progress':
        return Colors.green;
      case 'completed':
        return Colors.grey;
      default:
        return Colors.white;
    }
  }

  @override
  Widget build(BuildContext context) {
    return Column(
      children: [
        // Segmented Filter Bar
        SingleChildScrollView(
          scrollDirection: Axis.horizontal,
          padding: const EdgeInsets.symmetric(horizontal: 16.0, vertical: 12.0),
          child: Row(
            children: [
              _buildFilterChip('All', 'all'),
              const SizedBox(width: 8),
              _buildFilterChip('Pending', 'pending'),
              const SizedBox(width: 8),
              _buildFilterChip('Active', 'active'),
              const SizedBox(width: 8),
              _buildFilterChip('Completed', 'completed'),
            ],
          ),
        ),

        // Main List View
        Expanded(
          child: RefreshIndicator(
            onRefresh: _fetchJobs,
            color: AppTheme.secondaryAccent,
            backgroundColor: AppTheme.surface,
            child: _isLoading
                ? const Center(
                    child: CircularProgressIndicator(color: AppTheme.secondaryAccent),
                  )
                : _errorMessage != null
                    ? Center(
                        child: Padding(
                          padding: const EdgeInsets.all(24.0),
                          child: Column(
                            mainAxisAlignment: MainAxisAlignment.center,
                            children: [
                              const Icon(Icons.error_outline, size: 60, color: AppTheme.error),
                              const SizedBox(height: 16),
                              Text(_errorMessage!, textAlign: TextAlign.center),
                              const SizedBox(height: 24),
                              FButton(
                                onPress: _fetchJobs,
                                child: const Text('Try Again'),
                              ),
                            ],
                          ),
                        ),
                      )
                    : _filteredJobs.isEmpty
                        ? Center(
                            child: SingleChildScrollView(
                              physics: const AlwaysScrollableScrollPhysics(),
                              padding: const EdgeInsets.all(24.0),
                              child: FCard.raw(
                                child: Container(
                                  padding: const EdgeInsets.all(28.0),
                                  decoration: BoxDecoration(
                                    color: AppTheme.surface,
                                    borderRadius: BorderRadius.circular(20),
                                    border: Border.all(
                                      color: AppTheme.secondaryAccent.withValues(alpha: 0.2),
                                      width: 1.2,
                                    ),
                                  ),
                                  child: Column(
                                    mainAxisSize: MainAxisSize.min,
                                    children: [
                                      Container(
                                        width: 72,
                                        height: 72,
                                        decoration: BoxDecoration(
                                          shape: BoxShape.circle,
                                          color: AppTheme.secondaryAccent.withValues(alpha: 0.1),
                                          border: Border.all(
                                            color: AppTheme.secondaryAccent.withValues(alpha: 0.3),
                                          ),
                                        ),
                                        child: const Icon(
                                          Icons.assignment_outlined,
                                          size: 36,
                                          color: AppTheme.secondaryAccent,
                                        ),
                                      ),
                                      const SizedBox(height: 20),
                                      Text(
                                        _selectedFilter == 'all'
                                            ? 'No Assigned Orders'
                                            : 'No ${_selectedFilter[0].toUpperCase()}${_selectedFilter.substring(1)} Orders',
                                        style: const TextStyle(
                                          fontSize: 18,
                                          fontWeight: FontWeight.bold,
                                          color: Colors.white,
                                        ),
                                      ),
                                      const SizedBox(height: 8),
                                      Text(
                                        'There are currently no ${_selectedFilter == 'all' ? '' : _selectedFilter} jobs in your dispatch queue.',
                                        textAlign: TextAlign.center,
                                        style: const TextStyle(
                                          color: AppTheme.textOutline,
                                          fontSize: 13,
                                          height: 1.4,
                                        ),
                                      ),
                                      const SizedBox(height: 24),
                                      FButton(
                                        variant: FButtonVariant.outline,
                                        prefix: const Icon(Icons.refresh, size: 18),
                                        onPress: _fetchJobs,
                                        child: const Text('Refresh Dispatch Feed'),
                                      ),
                                    ],
                                  ),
                                ),
                              ),
                            ),
                          )
                        : ListView.builder(
                            physics: const AlwaysScrollableScrollPhysics(),
                            padding: const EdgeInsets.symmetric(horizontal: 16.0, vertical: 8.0),
                            itemCount: _filteredJobs.length,
                            itemBuilder: (context, index) {
                              final job = _filteredJobs[index];
                              return _buildJobCard(job);
                            },
                          ),
          ),
        ),
      ],
    );
  }

  Widget _buildFilterChip(String label, String filter) {
    final isSelected = _selectedFilter == filter;
    final count = _countFor(filter);

    return FButton(
      variant: isSelected ? FButtonVariant.primary : FButtonVariant.outline,
      size: FButtonSizeVariant.sm,
      onPress: () {
        setState(() {
          _selectedFilter = filter;
        });
      },
      child: Text('$label ($count)'),
    );
  }

  Widget _buildJobCard(Job job) {
    final status = job.status.toLowerCase();
    final bool inProgress = status == 'in-progress';
    final bool inRoute = status == 'in-route';
    final bool isPending = status == 'pending';
    final bool isCompleted = status == 'completed';

    final Color statusColor = _getStatusColor(job.status);

    return Padding(
      padding: const EdgeInsets.only(bottom: 16.0),
      child: FCard.raw(
        child: Container(
          padding: const EdgeInsets.all(18.0),
          decoration: BoxDecoration(
            borderRadius: BorderRadius.circular(16),
            border: Border.all(
              color: statusColor.withValues(alpha: isCompleted ? 0.15 : 0.35),
              width: 1.2,
            ),
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              // Card Header: ID & Status Badge
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Text(
                    '#JOB-${job.id}',
                    style: const TextStyle(
                      fontSize: 14,
                      fontWeight: FontWeight.bold,
                      color: AppTheme.secondaryAccent,
                    ),
                  ),
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                    decoration: BoxDecoration(
                      color: statusColor.withValues(alpha: 0.15),
                      borderRadius: BorderRadius.circular(8),
                      border: Border.all(color: statusColor.withValues(alpha: 0.4)),
                    ),
                    child: Text(
                      job.status.toUpperCase(),
                      style: TextStyle(
                        fontSize: 10,
                        fontWeight: FontWeight.bold,
                        color: statusColor,
                      ),
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 10),

              // Category & Job Type Badges
              if (job.jobType != null || job.category != null) ...[
                Wrap(
                  spacing: 8,
                  runSpacing: 8,
                  children: [
                    if (job.jobType != null)
                      Container(
                        padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
                        decoration: BoxDecoration(
                          color: job.jobType == 'personal'
                              ? Colors.purple.withValues(alpha: 0.2)
                              : Colors.teal.withValues(alpha: 0.2),
                          borderRadius: BorderRadius.circular(6),
                          border: Border.all(
                            color: job.jobType == 'personal' ? Colors.purple : Colors.teal,
                          ),
                        ),
                        child: Text(
                          job.jobType!.toUpperCase(),
                          style: TextStyle(
                            fontSize: 10,
                            fontWeight: FontWeight.bold,
                            color: job.jobType == 'personal' ? Colors.purpleAccent : Colors.tealAccent,
                          ),
                        ),
                      ),
                    if (job.category != null)
                      Container(
                        padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
                        decoration: BoxDecoration(
                          color: AppTheme.secondary.withValues(alpha: 0.2),
                          borderRadius: BorderRadius.circular(6),
                          border: Border.all(color: AppTheme.secondary),
                        ),
                        child: Text(
                          job.category!.toUpperCase(),
                          style: const TextStyle(
                            fontSize: 10,
                            fontWeight: FontWeight.bold,
                            color: AppTheme.secondaryAccent,
                          ),
                        ),
                      ),
                  ],
                ),
                const SizedBox(height: 12),
              ],

              // Client Name
              Text(
                job.clientName,
                style: const TextStyle(
                  fontSize: 18,
                  fontWeight: FontWeight.bold,
                  color: Colors.white,
                ),
              ),
              const SizedBox(height: 8),

              // Client Phone & Address Actions
              Row(
                children: [
                  const Icon(Icons.phone, size: 15, color: AppTheme.textOutline),
                  const SizedBox(width: 6),
                  Expanded(
                    child: Text(
                      job.clientPhone,
                      style: const TextStyle(color: AppTheme.textOutline, fontSize: 13),
                    ),
                  ),
                  if (job.clientPhone.isNotEmpty)
                    IconButton(
                      icon: const Icon(Icons.call, size: 18, color: Colors.greenAccent),
                      padding: EdgeInsets.zero,
                      constraints: const BoxConstraints(),
                      onPressed: () => _makePhoneCall(job.clientPhone),
                    ),
                ],
              ),
              const SizedBox(height: 6),

              Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  const Icon(Icons.location_on, size: 15, color: AppTheme.textOutline),
                  const SizedBox(width: 6),
                  Expanded(
                    child: Text(
                      job.serviceAddress,
                      style: const TextStyle(color: AppTheme.textOutline, fontSize: 13),
                      maxLines: 2,
                      overflow: TextOverflow.ellipsis,
                    ),
                  ),
                  const SizedBox(width: 8),
                  IconButton(
                    icon: const Icon(Icons.map_outlined, size: 18, color: AppTheme.secondaryAccent),
                    padding: EdgeInsets.zero,
                    constraints: const BoxConstraints(),
                    onPressed: () => NavigationHelper.launchGoogleMaps(
                      context,
                      latitude: job.latitude,
                      longitude: job.longitude,
                      address: job.serviceAddress,
                    ),
                  ),
                ],
              ),

              // Issue Description
              if (job.issueDescription.isNotEmpty) ...[
                const SizedBox(height: 12),
                const Divider(color: Colors.white10),
                const SizedBox(height: 8),
                const Text(
                  'ISSUE DESCRIPTION:',
                  style: TextStyle(
                    fontSize: 10,
                    fontWeight: FontWeight.bold,
                    color: AppTheme.textOutline,
                  ),
                ),
                const SizedBox(height: 4),
                Text(
                  job.issueDescription,
                  style: const TextStyle(color: Colors.white70, fontSize: 13),
                ),
              ],

              const SizedBox(height: 16),
              const Divider(color: Colors.white10),
              const SizedBox(height: 12),

              // Embedded Action Buttons
              if (_isActionProcessing)
                const Center(
                  child: Padding(
                    padding: EdgeInsets.all(8.0),
                    child: CircularProgressIndicator(color: AppTheme.secondaryAccent),
                  ),
                )
              else if (isPending) ...[
                SizedBox(
                  width: double.infinity,
                  child: FButton(
                    prefix: const Icon(Icons.directions_car, size: 16),
                    onPress: () => _handleStartRoute(job),
                    child: const Text('Start Route Navigation'),
                  ),
                ),
              ] else if (inRoute) ...[
                Row(
                  children: [
                    Expanded(
                      child: FButton(
                        prefix: const Icon(Icons.login, size: 16),
                        onPress: () => _handleCheckIn(job),
                        child: const Text('Check In'),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: FButton(
                        variant: FButtonVariant.outline,
                        prefix: const Icon(Icons.map, size: 16),
                        onPress: () => NavigationHelper.launchGoogleMaps(
                          context,
                          latitude: job.latitude,
                          longitude: job.longitude,
                          address: job.serviceAddress,
                        ),
                        child: const Text('Maps'),
                      ),
                    ),
                  ],
                ),
              ] else if (inProgress) ...[
                Row(
                  children: [
                    Expanded(
                      child: FButton(
                        variant: FButtonVariant.destructive,
                        prefix: const Icon(Icons.logout, size: 16),
                        onPress: () => _handleCheckOut(job),
                        child: const Text('Check Out'),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: FButton(
                        variant: FButtonVariant.outline,
                        onPress: () async {
                          await Navigator.of(context).push(
                            MaterialPageRoute(builder: (_) => JobDetailsScreen(job: job)),
                          );
                          _fetchJobs();
                        },
                        child: const Text('Details'),
                      ),
                    ),
                  ],
                ),
              ] else if (isCompleted) ...[
                SizedBox(
                  width: double.infinity,
                  child: FButton(
                    variant: FButtonVariant.outline,
                    onPress: () async {
                      await Navigator.of(context).push(
                        MaterialPageRoute(builder: (_) => JobDetailsScreen(job: job)),
                      );
                      _fetchJobs();
                    },
                    child: const Text('View Completed Details'),
                  ),
                ),
              ],
            ],
          ),
        ),
      ),
    );
  }
}
