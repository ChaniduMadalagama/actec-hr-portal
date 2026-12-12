import '../core/job_location.dart';
import 'package:flutter/material.dart';
import 'package:geolocator/geolocator.dart';
import 'package:url_launcher/url_launcher.dart';
import 'job_photo_picker.dart';
import '../models/job.dart';
import '../services/api_service.dart';
import '../core/theme.dart';
import '../core/dispatch_widgets.dart';
import '../core/navigation_helper.dart';

class JobDetailsScreen extends StatefulWidget {
  final Job job;
  const JobDetailsScreen({super.key, required this.job});

  @override
  State<JobDetailsScreen> createState() => _JobDetailsScreenState();
}

class _JobDetailsScreenState extends State<JobDetailsScreen> {
  late Job _job;
  bool _isLoading = false;
  bool _photosUploadedForCheckout = false;
  String? _statusMessage;
  int? _userId;
  bool _attendanceReady = false;
  String? _timerMessage;
  List<Map<String, dynamic>> _attendance = [];

  List<Map<String, dynamic>> get _members =>
      (_job.team?['members'] as List? ?? [])
          .whereType<Map<String, dynamic>>()
          .toList();

  bool get _isLeader => _members.any((member) {
    final leader = (member['pivot'] as Map?)?['is_leader'];
    return member['id'] == _userId &&
        (leader == true || leader == 1 || leader == '1');
  });

  bool _checkedIn(int id) => _attendance.any(
    (log) => log['technicianId'] == id && log['checkOutTime'] == null,
  );

  bool get _hasCheckedIn => _userId != null && _checkedIn(_userId!);

  bool get _finishedOwnAttendance => _attendance.any(
    (log) => log['technicianId'] == _userId && log['checkOutTime'] != null,
  );

  @override
  void initState() {
    super.initState();
    _job = widget.job;
    if (_job.teamId != null) _refreshAttendance();
  }

  Future<bool> _refreshAttendance() async {
    final details = await ApiService.getJobDetails(_job.id);
    final user = await ApiService.getCachedUser();
    if (!mounted) return false;
    setState(() {
      _attendanceReady = details != null && user != null;
      if (details != null) {
        _job = Job.fromJson(details);
        final timer = details['timer'] as Map?;
        _timerMessage = timer?['actor'] == null
            ? null
            : '${timer?['action']} by ${timer?['actor']}';
        _attendance = (details['timeLogs'] as List? ?? [])
            .whereType<Map<String, dynamic>>()
            .toList();
      }
      _userId = user?.id;
    });
    return _attendanceReady;
  }

  Future<List<int>?> _selectTeamAttendance({required bool checkout}) async {
    if (!_isLeader) return [];
    final candidates = _members
        .where(
          (member) =>
              member['id'] != _userId &&
              _checkedIn(member['id'] as int) == checkout,
        )
        .toList();
    final selected = <int>{};
    return showDialog<List<int>>(
      context: context,
      builder: (context) => StatefulBuilder(
        builder: (context, update) => AlertDialog(
          title: Text(
            checkout ? 'Confirm team checkout' : 'Confirm team check-in',
          ),
          content: SingleChildScrollView(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                const Text(
                  'Your attendance will be updated. Select any teammates to include.',
                ),
                for (final member in candidates)
                  CheckboxListTile(
                    contentPadding: EdgeInsets.zero,
                    title: Text(member['name']?.toString() ?? 'Technician'),
                    value: selected.contains(member['id']),
                    onChanged: (checked) => update(() {
                      final id = member['id'] as int;
                      if (checked == true) {
                        selected.add(id);
                      } else {
                        selected.remove(id);
                      }
                    }),
                  ),
              ],
            ),
          ),
          actions: [
            TextButton(
              onPressed: () => Navigator.pop(context),
              child: const Text('Back'),
            ),
            TextButton(
              onPressed: () => Navigator.pop(context, selected.toList()),
              child: Text(selected.isEmpty ? 'Only me' : 'Confirm'),
            ),
          ],
        ),
      ),
    );
  }

  Future<Position?> _getCurrentLocation() async {
    try {
      return await captureJobLocation();
    } catch (e) {
      if (mounted) _showError('Could not get your location: $e');
      return null;
    }
  }

  void _showError(String message) {
    showDialog(
      context: context,
      builder: (context) => AlertDialog(
        title: const Row(
          children: [
            Icon(Icons.warning_amber_rounded, color: AppTheme.error),
            SizedBox(width: 8),
            Text('Action Failed'),
          ],
        ),
        content: Text(message),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(context),
            child: const Text(
              'OK',
              style: TextStyle(color: AppTheme.secondaryAccent),
            ),
          ),
        ],
      ),
    );
  }

  Future<void> _handleAction({bool includePhotos = true}) async {
    setState(() {
      _isLoading = true;
      _statusMessage = null;
    });

    try {
      if (_job.status.toLowerCase() == 'pending') {
        if (_job.acceptedAt == null) {
          await ApiService.acceptJob(_job.id);
          if (mounted) {
            setState(
              () =>
                  _job = _job.withStatus('pending', acceptedAt: DateTime.now()),
            );
          }
          return;
        }
        // Start Route API
        final position = await _getCurrentLocation();
        if (position == null) return;
        final result = await ApiService.startRoute(_job.id, position);
        if (result['success']) {
          setState(() {
            _job = _job.withStatus('in-route');
          });
          if (!mounted) return;
          ScaffoldMessenger.of(context).showSnackBar(
            const SnackBar(
              content: Text('Route started successfully!'),
              backgroundColor: AppTheme.success,
            ),
          );

          // Launch Google Maps navigation automatically
          await NavigationHelper.launchGoogleMaps(
            context,
            latitude: _job.latitude,
            longitude: _job.longitude,
            address: _job.serviceAddress,
          );
        } else {
          _showError(result['message']);
        }
      } else if (_job.status == 'in-route' ||
          (_job.teamId != null &&
              _job.status == 'in-progress' &&
              !_hasCheckedIn)) {
        final members = await _selectTeamAttendance(checkout: false);
        if (members == null || !mounted) return;
        // Get GPS
        setState(() {
          _statusMessage = "Acquiring GPS location...";
        });
        final position = await _getCurrentLocation();
        if (position == null) {
          setState(() => _isLoading = false);
          return;
        }

        // Check In API
        setState(() {
          _statusMessage = "Sending check-in logs...";
        });
        final result = await ApiService.checkIn(
          _job.id,
          position.latitude,
          position.longitude,
          memberIds: members,
        );
        if (result['success']) {
          if (!mounted) return;
          if (_job.teamId != null) {
            await _refreshAttendance();
          } else {
            setState(() => _job = _job.withStatus('in-progress'));
          }
          if (!mounted) return;
          ScaffoldMessenger.of(context).showSnackBar(
            const SnackBar(
              content: Text('Successfully checked in!'),
              backgroundColor: AppTheme.success,
            ),
          );
        } else {
          _showError(result['message']);
        }
      } else if (_job.status.toLowerCase() == 'in-progress') {
        final members = await _selectTeamAttendance(checkout: true);
        if (members == null || !mounted) return;
        if (includePhotos && !_photosUploadedForCheckout) {
          final photos = await _selectJobPhotos();
          if (photos == null || !mounted) return;
          setState(() => _statusMessage = 'Uploading photos…');
          if (!await _sendJobPhotos(photos) || !mounted) return;
          _photosUploadedForCheckout = true;
        }

        // Check Out API
        setState(() {
          _statusMessage = "Sending checkout logs...";
        });

        final position = await _getCurrentLocation();
        if (position == null) {
          setState(() => _isLoading = false);
          return;
        }

        final result = await ApiService.checkOut(
          _job.id,
          position.latitude,
          position.longitude,
          memberIds: members,
        );
        if (result['success']) {
          if (!mounted) return;
          if (_job.teamId != null) {
            await _refreshAttendance();
          } else {
            setState(() => _job = _job.withStatus('completed'));
          }
          if (!mounted) return;
          ScaffoldMessenger.of(context).showSnackBar(
            const SnackBar(
              content: Text('Checked out successfully.'),
              backgroundColor: AppTheme.success,
            ),
          );
        } else {
          _showError(result['message']);
        }
      } else if (_job.status.toLowerCase() == 'paused') {
        setState(() {
          _statusMessage = "Acquiring GPS location...";
        });
        final position = await _getCurrentLocation();
        if (position == null) {
          setState(() => _isLoading = false);
          return;
        }

        setState(() {
          _statusMessage = "Resuming job...";
        });
        final result = await ApiService.resumeJob(
          _job.id,
          position.latitude,
          position.longitude,
        );
        if (result['success']) {
          setState(() {
            _job = _job.withStatus('in-progress');
          });
          if (_job.teamId != null) await _refreshAttendance();
          if (!mounted) return;
          ScaffoldMessenger.of(context).showSnackBar(
            const SnackBar(
              content: Text('Job resumed successfully!'),
              backgroundColor: AppTheme.success,
            ),
          );
        } else {
          _showError(result['message']);
        }
      }
    } catch (e) {
      _showError('Unexpected error: $e');
    } finally {
      if (mounted) {
        setState(() {
          _isLoading = false;
          _statusMessage = null;
        });
      }
    }
  }

  Future<void> _pauseJob() async {
    setState(() {
      _isLoading = true;
      _statusMessage = "Acquiring GPS location...";
    });

    try {
      final position = await _getCurrentLocation();
      if (position == null) {
        setState(() => _isLoading = false);
        return;
      }

      setState(() {
        _statusMessage = "Pausing job...";
      });
      final result = await ApiService.pauseJob(
        _job.id,
        position.latitude,
        position.longitude,
      );
      if (result['success']) {
        setState(() {
          _job = _job.withStatus('paused');
        });
        if (!mounted) return;
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(
            content: Text('Job paused successfully!'),
            backgroundColor: AppTheme.warning,
          ),
        );
      } else {
        _showError(result['message']);
      }
    } catch (e) {
      _showError('Unexpected error: $e');
    } finally {
      if (mounted) {
        setState(() {
          _isLoading = false;
          _statusMessage = null;
        });
      }
    }
  }

  Future<List<String>?> _selectJobPhotos() {
    return Navigator.of(context).push<List<String>>(
      MaterialPageRoute(builder: (_) => const JobPhotoPicker()),
    );
  }

  Future<bool> _sendJobPhotos(List<String> photos) async {
    final result = await ApiService.uploadJobPhotos(_job.id, photos);
    if (!mounted) return false;
    if (result['success'] == true) return true;
    _showError(result['message'] ?? 'Could not upload the photos.');
    return false;
  }

  Future<void> _uploadCompletionPhoto() async {
    if (_isLoading) return;
    setState(() => _isLoading = true);
    try {
      final photos = await _selectJobPhotos();
      if (photos == null ||
          !mounted ||
          !await _sendJobPhotos(photos) ||
          !mounted)
        return;
      ScaffoldMessenger.of(
        context,
      ).showSnackBar(const SnackBar(content: Text('Job photos uploaded.')));
    } finally {
      if (mounted) setState(() => _isLoading = false);
    }
  }

  Widget _buildActionButton() {
    final status = _job.status.toLowerCase();
    if (_job.teamId != null && !_attendanceReady) {
      return DispatchButton(
        label: 'Load team attendance',
        onPressed: _refreshAttendance,
      );
    }
    if (_job.teamId != null &&
        _finishedOwnAttendance &&
        !_hasCheckedIn &&
        status != 'completed') {
      return const Text('Checked out. This job is still open for the team.');
    }
    if (_job.teamId != null &&
        status == 'paused' &&
        (!_isLeader || !_hasCheckedIn)) {
      return const Text('The team leader controls the shared job timer.');
    }
    final label = switch (status) {
      'pending' => _job.acceptedAt == null ? 'Accept job' : 'Start route',
      'in-route' => 'Check in',
      'in-progress' when _job.teamId != null && !_hasCheckedIn => 'Check in',
      'in-progress' => 'Check out and upload photos',
      'paused' => 'Resume job',
      _ => null,
    };

    if (label == null && status != 'completed') return const SizedBox.shrink();
    if (label == null) {
      return DispatchButton(
        label: 'Upload job photos',
        busy: _isLoading,
        onPressed: _uploadCompletionPhoto,
      );
    }

    final mainButton = SizedBox(
      width: double.infinity,
      child: DispatchButton(
        label: label,
        busy: _isLoading,
        busyLabel: _statusMessage,
        onPressed: _handleAction,
      ),
    );

    if (status != 'in-progress' || (_job.teamId != null && !_hasCheckedIn)) {
      return mainButton;
    }

    return Column(
      mainAxisSize: MainAxisSize.min,
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        mainButton,
        const SizedBox(height: 8),
        Wrap(
          spacing: 12,
          runSpacing: 4,
          children: [
            TextButton(
              onPressed: _isLoading
                  ? null
                  : () => _handleAction(includePhotos: false),
              child: const Text('Check out only'),
            ),
            if (_job.teamId == null || _isLeader)
              TextButton.icon(
                onPressed: _isLoading ? null : _pauseJob,
                icon: const Icon(Icons.pause_outlined),
                label: const Text('Pause job'),
              ),
          ],
        ),
      ],
    );
  }

  Future<void> _callClient() async {
    try {
      if (await launchUrl(Uri(scheme: 'tel', path: _job.clientPhone))) return;
    } catch (_) {
      // The device may not have a dialer.
    }
    if (mounted) _showError('Could not open the phone dialer.');
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final site = _job.serviceAddress;
    final hasPin = _job.latitude != 0 || _job.longitude != 0;
    final material = MaterialLocalizations.of(context);
    final scheduled = _job.scheduledAt?.toUtc().add(
      const Duration(hours: 5, minutes: 30),
    );
    return Scaffold(
      appBar: AppBar(title: Text('Job #${_job.id}')),
      bottomNavigationBar: _job.status == 'cancelled'
          ? null
          : DecoratedBox(
              decoration: BoxDecoration(
                color: theme.colorScheme.surface,
                border: Border(top: BorderSide(color: theme.dividerColor)),
              ),
              child: SafeArea(
                top: false,
                child: Padding(
                  padding: const EdgeInsets.fromLTRB(
                    AppTheme.gutter,
                    10,
                    AppTheme.gutter,
                    10,
                  ),
                  child: Align(
                    alignment: Alignment.center,
                    heightFactor: 1,
                    child: ConstrainedBox(
                      constraints: const BoxConstraints(
                        maxWidth: AppTheme.contentWidth,
                      ),
                      child: SizedBox(
                        width: double.infinity,
                        child: _buildActionButton(),
                      ),
                    ),
                  ),
                ),
              ),
            ),
      body: DispatchScroll(
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            DispatchJobStatus(_job.status),
            const SizedBox(height: 10),
            Text(_job.clientName, style: theme.textTheme.headlineSmall),
            if (site.isNotEmpty) ...[
              const SizedBox(height: 6),
              Text(site, style: theme.textTheme.bodyLarge),
            ],
            if (scheduled != null) ...[
              const SizedBox(height: 8),
              Text(
                '${material.formatShortDate(scheduled)} · ${material.formatTimeOfDay(TimeOfDay.fromDateTime(scheduled))} Sri Lanka time',
              ),
            ],
            const SizedBox(height: 12),
            Wrap(
              spacing: 12,
              runSpacing: 8,
              children: [
                if (hasPin || site.isNotEmpty)
                  OutlinedButton.icon(
                    onPressed: () => NavigationHelper.launchGoogleMaps(
                      context,
                      latitude: _job.latitude,
                      longitude: _job.longitude,
                      address: site,
                    ),
                    icon: const Icon(Icons.directions_outlined),
                    label: const Text('Directions'),
                  ),
                if (_job.clientPhone.isNotEmpty)
                  OutlinedButton.icon(
                    onPressed: _callClient,
                    icon: const Icon(Icons.call_outlined),
                    label: const Text('Call client'),
                  ),
              ],
            ),
            const SizedBox(height: 16),
            const Divider(),
            const DispatchHeading('Service details'),
            if (_job.issueDescription.isNotEmpty) Text(_job.issueDescription),
            if (_job.category != null ||
                _job.jobType != null ||
                _job.team != null) ...[
              const SizedBox(height: 8),
              Wrap(
                spacing: 14,
                runSpacing: 6,
                children: [
                  if (_job.category case final category?) Text(category),
                  if (_job.jobType case final type?)
                    Text(
                      type == 'personal'
                          ? 'Personal'
                          : type == 'subcontract'
                          ? 'Subcontract'
                          : type,
                    ),
                  if (_job.team?['name'] case final String team) Text(team),
                ],
              ),
            ],
            if (hasPin && _job.status != 'completed') ...[
              const SizedBox(height: 12),
              Text(
                'Check in and out within 500 m of the service site.',
                style: theme.textTheme.bodySmall?.copyWith(
                  color: theme.colorScheme.onSurfaceVariant,
                ),
              ),
            ],
            if (_job.teamId != null &&
                _attendanceReady &&
                _members.isNotEmpty) ...[
              const DispatchHeading('Team attendance'),
              if (_timerMessage != null) Text(_timerMessage!),
              for (final member in _members)
                DispatchRecord(
                  child: ListTile(
                    contentPadding: EdgeInsets.zero,
                    title: Text(member['name']?.toString() ?? 'Technician'),
                    subtitle: Text(
                      _checkedIn(member['id'] as int)
                          ? 'Checked in'
                          : _attendance.any(
                              (log) => log['technicianId'] == member['id'],
                            )
                          ? 'Checked out'
                          : 'Awaiting check-in',
                    ),
                  ),
                ),
            ],
          ],
        ),
      ),
    );
  }
}
