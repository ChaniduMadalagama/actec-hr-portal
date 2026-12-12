import '../core/job_location.dart';
import 'package:flutter/material.dart';
import 'package:forui/forui.dart';
import 'package:url_launcher/url_launcher.dart';
import '../services/api_service.dart';
import '../models/job.dart';
import '../core/theme.dart';
import '../core/dispatch_widgets.dart';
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
      final jobs = await ApiService.getAssignedJobs(includeCompleted: true);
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
      if (_selectedFilter == 'active')
        return status == 'in-route' ||
            status == 'in-progress' ||
            status == 'paused';
      if (_selectedFilter == 'completed') return status == 'completed';
      return true;
    }).toList();
  }

  int _countFor(String filter) {
    if (filter == 'all') return _jobs.length;
    return _jobs.where((job) {
      final status = job.status.toLowerCase();
      if (filter == 'pending') return status == 'pending';
      if (filter == 'active')
        return status == 'in-route' ||
            status == 'in-progress' ||
            status == 'paused';
      if (filter == 'completed') return status == 'completed';
      return false;
    }).length;
  }

  Future<void> _handleStartRoute(Job job) async {
    setState(() => _isActionProcessing = true);
    try {
      if (job.acceptedAt == null) {
        await ApiService.acceptJob(job.id);
        return;
      }
      final position = await captureJobLocation();
      final res = await ApiService.startRoute(job.id, position);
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
        if (mounted)
          _showErrorDialog(res['message'] ?? 'Failed to start route');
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

    final otherMembers = members
        .where((m) => (m['id'] as int) != currentUserId)
        .toList();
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
                borderRadius: BorderRadius.circular(AppTheme.radius),
                side: BorderSide(
                  color: AppTheme.secondaryAccent.withValues(alpha: 0.3),
                ),
              ),
              title: Text(
                title,
                style: const TextStyle(
                  color: Colors.white,
                  fontWeight: FontWeight.bold,
                  fontSize: 16,
                ),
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
                        style: const TextStyle(
                          color: Colors.white,
                          fontSize: 14,
                        ),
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
                  child: const Text(
                    'Cancel',
                    style: TextStyle(color: AppTheme.textOutline),
                  ),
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
                  child: const Text(
                    'Confirm',
                    style: TextStyle(fontWeight: FontWeight.bold),
                  ),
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
      if (!mounted || selectedMembers == null) return;
    }

    setState(() => _isActionProcessing = true);
    try {
      final position = await captureJobLocation();
      final res = await ApiService.checkIn(
        job.id,
        position.latitude,
        position.longitude,
        memberIds: selectedMembers,
      );
      if (res['success']) {
        if (mounted) {
          ScaffoldMessenger.of(context).showSnackBar(
            const SnackBar(
              content: Text('Checked in.'),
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
      if (!mounted || selectedMembers == null) return;
    }

    setState(() => _isActionProcessing = true);
    try {
      final position = await captureJobLocation();
      final res = await ApiService.checkOut(
        job.id,
        position.latitude,
        position.longitude,
        memberIds: selectedMembers,
      );
      if (res['success']) {
        if (mounted) {
          ScaffoldMessenger.of(context).showSnackBar(
            const SnackBar(
              content: Text('Checked out. Hours saved.'),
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

  @override
  Widget build(BuildContext context) {
    return Column(
      children: [
        const Padding(
          padding: EdgeInsets.symmetric(horizontal: AppTheme.gutter),
          child: Align(
            alignment: Alignment.centerLeft,
            child: DispatchHeading('Jobs'),
          ),
        ),
        Padding(
          padding: const EdgeInsets.symmetric(horizontal: AppTheme.gutter),
          child: Align(
            alignment: Alignment.centerLeft,
            child: Wrap(
              spacing: 8,
              children: [
                _buildFilterChip('All', 'all'),
                _buildFilterChip('Pending', 'pending'),
                _buildFilterChip('Active', 'active'),
                _buildFilterChip('Completed', 'completed'),
              ],
            ),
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
                    child: CircularProgressIndicator(
                      color: AppTheme.secondaryAccent,
                    ),
                  )
                : _errorMessage != null
                ? Center(
                    child: Padding(
                      padding: const EdgeInsets.all(24.0),
                      child: Column(
                        mainAxisAlignment: MainAxisAlignment.center,
                        children: [
                          const Icon(
                            Icons.error_outline,
                            size: 60,
                            color: AppTheme.error,
                          ),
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
                      child: Column(
                        children: [
                          DispatchHeading(
                            _selectedFilter == 'all'
                                ? 'No assigned jobs'
                                : 'No $_selectedFilter jobs',
                          ),
                          TextButton(
                            onPressed: _fetchJobs,
                            child: const Text('Refresh'),
                          ),
                        ],
                      ),
                    ),
                  )
                : ListView.builder(
                    physics: const AlwaysScrollableScrollPhysics(),
                    padding: const EdgeInsets.symmetric(
                      horizontal: 16.0,
                      vertical: 8.0,
                    ),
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

    return FilterChip(
      selected: isSelected,
      label: Text('$label ($count)'),
      onSelected: (_) => setState(() => _selectedFilter = filter),
    );
  }

  Widget _buildJobCard(Job job) {
    final status = job.status.toLowerCase();
    final bool inProgress = status == 'in-progress';
    final bool inRoute = status == 'in-route';
    final bool isPending = status == 'pending';
    final bool isCompleted = status == 'completed';

    return DispatchRecord(
      child: Padding(
        padding: const EdgeInsets.fromLTRB(8, 16, 8, 20),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Wrap(
              spacing: 16,
              runSpacing: 8,
              children: [
                DispatchJobStatus(status),
                Text(
                  'Job #${job.id}',
                  style: Theme.of(context).textTheme.bodyMedium,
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
                      padding: const EdgeInsets.symmetric(
                        horizontal: 8,
                        vertical: 2,
                      ),
                      decoration: BoxDecoration(
                        color: job.jobType == 'personal'
                            ? Colors.purple.withValues(alpha: 0.2)
                            : Colors.teal.withValues(alpha: 0.2),
                        borderRadius: BorderRadius.circular(6),
                        border: Border.all(
                          color: job.jobType == 'personal'
                              ? Colors.purple
                              : Colors.teal,
                        ),
                      ),
                      child: Text(
                        job.jobType!.toUpperCase(),
                        style: TextStyle(
                          fontSize: 10,
                          fontWeight: FontWeight.bold,
                          color: job.jobType == 'personal'
                              ? Colors.purpleAccent
                              : Colors.tealAccent,
                        ),
                      ),
                    ),
                  if (job.category != null)
                    Container(
                      padding: const EdgeInsets.symmetric(
                        horizontal: 8,
                        vertical: 2,
                      ),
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
                    style: const TextStyle(
                      color: AppTheme.textOutline,
                      fontSize: 13,
                    ),
                  ),
                ),
                if (job.clientPhone.isNotEmpty)
                  IconButton(
                    icon: const Icon(
                      Icons.call,
                      size: 18,
                      color: Colors.greenAccent,
                    ),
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
                const Icon(
                  Icons.location_on,
                  size: 15,
                  color: AppTheme.textOutline,
                ),
                const SizedBox(width: 6),
                Expanded(
                  child: Text(
                    job.serviceAddress,
                    style: const TextStyle(
                      color: AppTheme.textOutline,
                      fontSize: 13,
                    ),
                    maxLines: 2,
                    overflow: TextOverflow.ellipsis,
                  ),
                ),
                const SizedBox(width: 8),
                IconButton(
                  icon: const Icon(
                    Icons.map_outlined,
                    size: 18,
                    color: AppTheme.secondaryAccent,
                  ),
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
              const Divider(color: AppTheme.divider),
              const SizedBox(height: 8),
              const Text(
                'Service issue',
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
            const Divider(color: AppTheme.divider),
            const SizedBox(height: 12),

            // Embedded Action Buttons
            if (_isActionProcessing)
              const Center(
                child: Padding(
                  padding: EdgeInsets.all(8.0),
                  child: CircularProgressIndicator(
                    color: AppTheme.secondaryAccent,
                  ),
                ),
              )
            else if (isPending) ...[
              SizedBox(
                width: double.infinity,
                child: DispatchButton(
                  label: job.acceptedAt == null ? 'Accept job' : 'Start route',
                  onPressed: () => _handleStartRoute(job),
                ),
              ),
            ] else if (inRoute) ...[
              Row(
                children: [
                  Expanded(
                    child: DispatchButton(
                      label: 'Check in',
                      onPressed: () => _handleCheckIn(job),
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
                    child: DispatchButton(
                      label: 'Check out',
                      onPressed: () => _handleCheckOut(job),
                    ),
                  ),
                  const SizedBox(width: 10),
                  Expanded(
                    child: FButton(
                      variant: FButtonVariant.outline,
                      onPress: () async {
                        await Navigator.of(context).push(
                          MaterialPageRoute(
                            builder: (_) => JobDetailsScreen(job: job),
                          ),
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
                      MaterialPageRoute(
                        builder: (_) => JobDetailsScreen(job: job),
                      ),
                    );
                    _fetchJobs();
                  },
                  child: const Text('View details'),
                ),
              ),
            ],
          ],
        ),
      ),
    );
  }
}
