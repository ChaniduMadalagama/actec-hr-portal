import 'package:flutter/material.dart';
import 'package:geolocator/geolocator.dart';
import 'package:image_picker/image_picker.dart';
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
  String? _statusMessage;

  @override
  void initState() {
    super.initState();
    _job = widget.job;
  }

  Future<Position?> _getCurrentLocation() async {
    try {
      bool serviceEnabled = await Geolocator.isLocationServiceEnabled();
      if (!serviceEnabled) {
        _showError('Location services are disabled on your device.');
        return null;
      }

      LocationPermission permission = await Geolocator.checkPermission();
      if (permission == LocationPermission.denied) {
        permission = await Geolocator.requestPermission();
        if (permission == LocationPermission.denied) {
          _showError('Location permission was denied.');
          return null;
        }
      }

      if (permission == LocationPermission.deniedForever) {
        _showError(
          'Location permission is permanently denied. Please enable it in system settings.',
        );
        return null;
      }

      return await Geolocator.getCurrentPosition(
        locationSettings: const LocationSettings(
          accuracy: LocationAccuracy.high,
        ),
      );
    } catch (e) {
      _showError('Error retrieving location: $e');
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

  Future<void> _handleAction() async {
    setState(() {
      _isLoading = true;
      _statusMessage = null;
    });

    try {
      if (_job.status.toLowerCase() == 'pending') {
        // Start Route API
        final result = await ApiService.startRoute(_job.id);
        if (result['success']) {
          setState(() {
            _job = Job(
              id: _job.id,
              clientName: _job.clientName,
              clientPhone: _job.clientPhone,
              serviceAddress: _job.serviceAddress,
              latitude: _job.latitude,
              longitude: _job.longitude,
              issueDescription: _job.issueDescription,
              status: 'in-route',
              assignedTo: _job.assignedTo,
              scheduledAt: _job.scheduledAt,
            );
          });
          if (!mounted) return;
          ScaffoldMessenger.of(context).showSnackBar(
            const SnackBar(
              content: Text('Route started successfully!'),
              backgroundColor: Colors.green,
            ),
          );

          // Launch Google Maps navigation automatically
          await NavigationHelper.launchGoogleMaps(
            context,
            latitude: _job.latitude,
            longitude: _job.longitude,
          );
        } else {
          _showError(result['message']);
        }
      } else if (_job.status.toLowerCase() == 'in-route') {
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
        );
        if (result['success']) {
          setState(() {
            _job = Job(
              id: _job.id,
              clientName: _job.clientName,
              clientPhone: _job.clientPhone,
              serviceAddress: _job.serviceAddress,
              latitude: _job.latitude,
              longitude: _job.longitude,
              issueDescription: _job.issueDescription,
              status: 'in-progress',
              assignedTo: _job.assignedTo,
              scheduledAt: _job.scheduledAt,
            );
          });
          if (!mounted) return;
          ScaffoldMessenger.of(context).showSnackBar(
            const SnackBar(
              content: Text('Successfully checked in!'),
              backgroundColor: Colors.green,
            ),
          );
        } else {
          _showError(result['message']);
        }
      } else if (_job.status.toLowerCase() == 'in-progress') {
        // Upload photo and check out
        final picker = ImagePicker();
        final XFile? image = await picker.pickImage(source: ImageSource.camera);
        if (image == null) {
          setState(() => _isLoading = false);
          return;
        }

        setState(() {
          _statusMessage = "Uploading photo...";
        });

        final uploadResult = await ApiService.uploadJobPhoto(
          _job.id,
          image.path,
        );
        if (!uploadResult['success']) {
          _showError(uploadResult['message']);
          setState(() => _isLoading = false);
          return;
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
        );
        if (result['success']) {
          setState(() {
            _job = Job(
              id: _job.id,
              clientName: _job.clientName,
              clientPhone: _job.clientPhone,
              serviceAddress: _job.serviceAddress,
              latitude: _job.latitude,
              longitude: _job.longitude,
              issueDescription: _job.issueDescription,
              status: 'completed',
              assignedTo: _job.assignedTo,
              scheduledAt: _job.scheduledAt,
            );
          });
          if (!mounted) return;
          ScaffoldMessenger.of(context).showSnackBar(
            const SnackBar(
              content: Text('Successfully checked out! Job completed.'),
              backgroundColor: Colors.green,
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
            _job = Job(
              id: _job.id,
              clientName: _job.clientName,
              clientPhone: _job.clientPhone,
              serviceAddress: _job.serviceAddress,
              latitude: _job.latitude,
              longitude: _job.longitude,
              issueDescription: _job.issueDescription,
              status: 'in-progress',
              assignedTo: _job.assignedTo,
              scheduledAt: _job.scheduledAt,
            );
          });
          if (!mounted) return;
          ScaffoldMessenger.of(context).showSnackBar(
            const SnackBar(
              content: Text('Job resumed successfully!'),
              backgroundColor: Colors.green,
            ),
          );
        } else {
          _showError(result['message']);
        }
      }
    } catch (e) {
      _showError('Unexpected error: $e');
    } finally {
      setState(() {
        _isLoading = false;
        _statusMessage = null;
      });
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
          _job = Job(
            id: _job.id,
            clientName: _job.clientName,
            clientPhone: _job.clientPhone,
            serviceAddress: _job.serviceAddress,
            latitude: _job.latitude,
            longitude: _job.longitude,
            issueDescription: _job.issueDescription,
            status: 'paused',
            assignedTo: _job.assignedTo,
            scheduledAt: _job.scheduledAt,
          );
        });
        if (!mounted) return;
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(
            content: Text('Job paused successfully!'),
            backgroundColor: Colors.orange,
          ),
        );
      } else {
        _showError(result['message']);
      }
    } catch (e) {
      _showError('Unexpected error: $e');
    } finally {
      setState(() {
        _isLoading = false;
        _statusMessage = null;
      });
    }
  }

  Widget _buildActionButton() {
    final status = _job.status.toLowerCase();
    final label = switch (status) {
      'pending' => 'Start route',
      'in-route' => 'Check in',
      'in-progress' => 'Complete job and upload photo',
      'paused' => 'Resume job',
      _ => null,
    };

    if (label == null) {
      return const DispatchStatus('Completed', color: AppTheme.secondaryAccent);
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

    if (status == 'in-progress') {
      return Column(
        children: [
          mainButton,
          const SizedBox(height: 16),
          SizedBox(
            height: 56,
            width: double.infinity,
            child: OutlinedButton.icon(
              onPressed: _isLoading ? null : _pauseJob,
              style: OutlinedButton.styleFrom(
                side: const BorderSide(color: Colors.orange),
                foregroundColor: Colors.orange,
              ),
              icon: const Icon(Icons.pause),
              label: const Text('Pause Job'),
            ),
          ),
        ],
      );
    }

    return mainButton;
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppTheme.background,
      appBar: AppBar(
        title: Text('Job #${_job.id}'),
        backgroundColor: AppTheme.surface,
        elevation: 0,
      ),
      body: DispatchScroll(
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            // Customer and site information
            Container(
              padding: const EdgeInsets.all(24),
              decoration: BoxDecoration(
                color: AppTheme.surface.withValues(alpha: 0.6),
                borderRadius: BorderRadius.circular(AppTheme.radius),
                border: Border.all(color: AppTheme.divider),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  DispatchJobStatus(_job.status),
                  if (_job.jobType != null ||
                      _job.category != null ||
                      _job.teamId != null) ...[
                    const SizedBox(height: 12),
                    Wrap(
                      spacing: 8,
                      runSpacing: 8,
                      children: [
                        if (_job.jobType != null)
                          Container(
                            padding: const EdgeInsets.symmetric(
                              horizontal: 8,
                              vertical: 4,
                            ),
                            decoration: BoxDecoration(
                              color: _job.jobType == 'personal'
                                  ? Colors.purple.withValues(alpha: 0.2)
                                  : Colors.teal.withValues(alpha: 0.2),
                              borderRadius: BorderRadius.circular(8),
                              border: Border.all(
                                color: _job.jobType == 'personal'
                                    ? Colors.purple
                                    : Colors.teal,
                              ),
                            ),
                            child: Text(
                              _job.jobType!.toUpperCase(),
                              style: TextStyle(
                                fontSize: 10,
                                fontWeight: FontWeight.bold,
                                color: _job.jobType == 'personal'
                                    ? Colors.purpleAccent
                                    : Colors.tealAccent,
                              ),
                            ),
                          ),
                        if (_job.category != null)
                          Container(
                            padding: const EdgeInsets.symmetric(
                              horizontal: 8,
                              vertical: 4,
                            ),
                            decoration: BoxDecoration(
                              color: AppTheme.secondary.withValues(alpha: 0.2),
                              borderRadius: BorderRadius.circular(8),
                              border: Border.all(color: AppTheme.secondary),
                            ),
                            child: Text(
                              _job.category!.toUpperCase(),
                              style: const TextStyle(
                                fontSize: 10,
                                fontWeight: FontWeight.bold,
                                color: AppTheme.secondaryAccent,
                              ),
                            ),
                          ),
                        if (_job.teamId != null)
                          Container(
                            padding: const EdgeInsets.symmetric(
                              horizontal: 8,
                              vertical: 4,
                            ),
                            decoration: BoxDecoration(
                              color: Colors.pink.withValues(alpha: 0.2),
                              borderRadius: BorderRadius.circular(8),
                              border: Border.all(color: Colors.pink),
                            ),
                            child: const Row(
                              mainAxisSize: MainAxisSize.min,
                              children: [
                                Icon(
                                  Icons.groups,
                                  size: 12,
                                  color: Colors.pinkAccent,
                                ),
                                SizedBox(width: 4),
                                Text(
                                  'TEAM JOB',
                                  style: TextStyle(
                                    fontSize: 10,
                                    fontWeight: FontWeight.bold,
                                    color: Colors.pinkAccent,
                                  ),
                                ),
                              ],
                            ),
                          ),
                      ],
                    ),
                  ],
                  const SizedBox(height: 20),
                  Text(
                    _job.clientName,
                    style: const TextStyle(
                      fontSize: 24,
                      fontWeight: FontWeight.bold,
                      color: Colors.white,
                    ),
                  ),
                  const SizedBox(height: 16),
                  const Divider(color: AppTheme.divider),
                  const SizedBox(height: 16),
                  Row(
                    children: [
                      const Icon(
                        Icons.phone,
                        color: AppTheme.secondaryAccent,
                        size: 20,
                      ),
                      const SizedBox(width: 12),
                      Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          const Text(
                            'Contact',
                            style: TextStyle(
                              fontSize: 10,
                              color: AppTheme.textOutline,
                            ),
                          ),
                          const SizedBox(height: 2),
                          Text(
                            _job.clientPhone,
                            style: const TextStyle(
                              color: Colors.white,
                              fontSize: 16,
                            ),
                          ),
                        ],
                      ),
                    ],
                  ),
                  const SizedBox(height: 16),
                  InkWell(
                    onTap: () => NavigationHelper.launchGoogleMaps(
                      context,
                      latitude: _job.latitude,
                      longitude: _job.longitude,
                    ),
                    borderRadius: BorderRadius.circular(8),
                    child: Padding(
                      padding: const EdgeInsets.symmetric(vertical: 4.0),
                      child: Row(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          const Icon(
                            Icons.location_on,
                            color: AppTheme.secondaryAccent,
                            size: 20,
                          ),
                          const SizedBox(width: 12),
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                const Row(
                                  children: [
                                    Text(
                                      'Service address',
                                      style: TextStyle(
                                        fontSize: 10,
                                        color: AppTheme.textOutline,
                                      ),
                                    ),
                                    SizedBox(width: 8),
                                    Icon(
                                      Icons.directions,
                                      size: 12,
                                      color: AppTheme.secondaryAccent,
                                    ),
                                  ],
                                ),
                                const SizedBox(height: 2),
                                Text(
                                  _job.serviceAddress,
                                  style: const TextStyle(
                                    color: Colors.white,
                                    fontSize: 16,
                                  ),
                                ),
                              ],
                            ),
                          ),
                        ],
                      ),
                    ),
                  ),
                  const SizedBox(height: 16),
                  Row(
                    children: [
                      const Icon(
                        Icons.gps_fixed,
                        color: AppTheme.secondaryAccent,
                        size: 20,
                      ),
                      const SizedBox(width: 12),
                      Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          const Text(
                            'Site coordinates',
                            style: TextStyle(
                              fontSize: 10,
                              color: AppTheme.textOutline,
                            ),
                          ),
                          const SizedBox(height: 2),
                          Text(
                            '${_job.latitude.toStringAsFixed(6)}, ${_job.longitude.toStringAsFixed(6)}',
                            style: const TextStyle(
                              color: Colors.white,
                              fontSize: 16,
                            ),
                          ),
                        ],
                      ),
                    ],
                  ),
                ],
              ),
            ),
            const SizedBox(height: 20),

            // Issue Description Card
            if (_job.issueDescription.isNotEmpty) ...[
              Container(
                padding: const EdgeInsets.all(24),
                decoration: BoxDecoration(
                  color: AppTheme.surface.withValues(alpha: 0.6),
                  borderRadius: BorderRadius.circular(AppTheme.radius),
                  border: Border.all(color: AppTheme.divider),
                ),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    const Text(
                      'Service issue',
                      style: TextStyle(
                        fontSize: 12,
                        fontWeight: FontWeight.bold,
                        color: AppTheme.textOutline,
                        letterSpacing: 1.2,
                      ),
                    ),
                    const SizedBox(height: 12),
                    Text(
                      _job.issueDescription,
                      style: const TextStyle(
                        color: Colors.white70,
                        fontSize: 16,
                        height: 1.4,
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 20),
            ],

            // Geofence Guidelines Warning
            if (_job.status.toLowerCase() == 'in-route' ||
                _job.status.toLowerCase() == 'in-progress')
              Container(
                padding: const EdgeInsets.all(16),
                decoration: BoxDecoration(
                  color: Colors.amber.withValues(alpha: 0.1),
                  borderRadius: BorderRadius.circular(AppTheme.radius),
                  border: Border.all(
                    color: Colors.amber.withValues(alpha: 0.3),
                  ),
                ),
                child: const Row(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Icon(Icons.info_outline, color: Colors.amber, size: 20),
                    SizedBox(width: 12),
                    Expanded(
                      child: Text(
                        'Geofence Policy: You must be physically present at the client address (within 500 meters) to successfully Check In or Check Out.',
                        style: TextStyle(
                          color: Colors.amber,
                          fontSize: 13,
                          height: 1.3,
                        ),
                      ),
                    ),
                  ],
                ),
              ),
            const SizedBox(height: 40),

            // Main Action Trigger
            _buildActionButton(),
          ],
        ),
      ),
    );
  }
}
