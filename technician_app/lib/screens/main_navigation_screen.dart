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

class _MainNavigationScreenState extends State<MainNavigationScreen> {
  int _currentIndex = 0;
  User? _user;
  bool _isLoading = true;
  Timer? _locationTimer;

  late List<Widget> _tabs = [];

  @override
  void initState() {
    super.initState();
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
          if (user?.currentStatus == 'on_duty') {
            _startLocationUpdates();
          }
        }
        _isLoading = false;
      });
    }
  }

  void _startLocationUpdates() {
    _locationTimer = Timer.periodic(const Duration(minutes: 1), (timer) async {
      try {
        final pos = await Geolocator.getCurrentPosition(
          locationSettings: const LocationSettings(
            accuracy: LocationAccuracy.high,
          ),
        );
        await ApiService.updateLocation(pos.latitude, pos.longitude);
      } catch (e) {
        print('Location tracking error: $e');
      }
    });
  }

  @override
  void dispose() {
    _locationTimer?.cancel();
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
            icon: const Icon(Icons.space_dashboard_outlined),
            selectedIcon: const Icon(Icons.space_dashboard),
            label: isAdmin ? 'Overview' : 'Today',
          ),
          if (!isAdmin)
            const NavigationDestination(
              icon: Icon(Icons.assignment_outlined),
              label: 'Jobs',
            ),
          const NavigationDestination(
            icon: Icon(Icons.schedule_outlined),
            label: 'Hours',
          ),
          if (isAdmin)
            const NavigationDestination(
              icon: Icon(Icons.event_available_outlined),
              label: 'Leave',
            ),
          const NavigationDestination(
            icon: Icon(Icons.person_outline),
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
