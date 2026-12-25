import 'dart:async';
import 'package:flutter/material.dart';
import 'package:geolocator/geolocator.dart';
import '../core/theme.dart';
import '../models/user.dart';
import '../services/api_service.dart';
import 'dashboard_tab.dart';
import 'admin_dashboard_screen.dart';
import 'admin_ot_logs_tab.dart';
import 'admin_leaves_tab.dart';
import 'jobs_tab.dart';
import 'more_tab.dart';
import 'time_logs_screen.dart';

class MainNavigationScreen extends StatefulWidget {
  const MainNavigationScreen({super.key});

  @override
  State<MainNavigationScreen> createState() => _MainNavigationScreenState();
}

class _MainNavigationScreenState extends State<MainNavigationScreen>
    with WidgetsBindingObserver {
  int _currentIndex = 0;
  User? _user;
  bool _isLoading = true;
  Timer? _locationTimer;
  bool _updatingActivity = false;

  late List<Widget> _tabs = [];

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
    _initApp();
  }

  Future<void> _initApp() async {
    final user = await ApiService.getCachedUser();
    if (mounted) {
      setState(() {
        _user = user;
        if (user?.role == 'admin') {
          _tabs = [
            const AdminDashboardTab(),
            const AdminOtLogsTab(),
            const AdminLeavesTab(),
            const MoreTab(),
          ];
        } else {
          _tabs = [
            DashboardTab(
              onNavigateToJobs: () {
                setState(() {
                  _currentIndex = 1;
                });
              },
            ),
            const JobsTab(),
            const TimeLogsScreen(),
            const MoreTab(),
          ];
        }
        _isLoading = false;
      });
      if (user?.role == 'technician') _startActivityUpdates();
    }
  }

  void _startActivityUpdates() {
    _locationTimer?.cancel();
    unawaited(_reportActivity());
    _locationTimer = Timer.periodic(
      const Duration(minutes: 1),
      (_) => unawaited(_reportActivity()),
    );
  }

  Future<void> _reportActivity() async {
    if (_updatingActivity) return;
    _updatingActivity = true;
    try {
      final isOnDuty = await ApiService.updateLocation();
      if (!mounted || _locationTimer == null || !isOnDuty) return;
      if (!await Geolocator.isLocationServiceEnabled()) return;
      final permission = await Geolocator.checkPermission();
      if (permission != LocationPermission.always &&
          permission != LocationPermission.whileInUse)
        return;
      final position = await Geolocator.getCurrentPosition(
        locationSettings: const LocationSettings(
          accuracy: LocationAccuracy.high,
          timeLimit: Duration(seconds: 15),
        ),
      );
      if (!mounted || _locationTimer == null) return;
      await ApiService.updateLocation(
        latitude: position.latitude,
        longitude: position.longitude,
      );
    } catch (error) {
      debugPrint('Technician activity update failed: $error');
    } finally {
      _updatingActivity = false;
    }
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (_user?.role != 'technician') return;
    if (state == AppLifecycleState.resumed) {
      _startActivityUpdates();
    } else {
      _locationTimer?.cancel();
      _locationTimer = null;
    }
  }

  @override
  void dispose() {
    WidgetsBinding.instance.removeObserver(this);
    _locationTimer?.cancel();
    _locationTimer = null;
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    if (_isLoading) {
      return const Scaffold(body: Center(child: CircularProgressIndicator()));
    }
    final isAdmin = _user?.role == 'admin';
    return Scaffold(
      bottomNavigationBar: NavigationBar(
        selectedIndex: _currentIndex,
        onDestinationSelected: (index) => setState(() => _currentIndex = index),
        destinations: [
          NavigationDestination(
            icon: Icon(
              isAdmin ? Icons.space_dashboard_outlined : Icons.today_outlined,
            ),
            selectedIcon: Icon(isAdmin ? Icons.space_dashboard : Icons.today),
            label: isAdmin ? 'Overview' : 'Today',
          ),
          if (!isAdmin)
            const NavigationDestination(
              icon: Icon(Icons.assignment_outlined),
              selectedIcon: Icon(Icons.assignment),
              label: 'Jobs',
            ),
          const NavigationDestination(
            icon: Icon(Icons.schedule_outlined),
            selectedIcon: Icon(Icons.schedule),
            label: 'Hours',
          ),
          if (isAdmin)
            const NavigationDestination(
              icon: Icon(Icons.event_available_outlined),
              selectedIcon: Icon(Icons.event_available),
              label: 'Leave',
            ),
          const NavigationDestination(
            icon: Icon(Icons.person_outline),
            selectedIcon: Icon(Icons.person),
            label: 'Account',
          ),
        ],
      ),
      body: SafeArea(
        bottom: false,
        child: Center(
          child: ConstrainedBox(
            constraints: const BoxConstraints(maxWidth: AppTheme.contentWidth),
            child: IndexedStack(index: _currentIndex, children: _tabs),
          ),
        ),
      ),
    );
  }
}
