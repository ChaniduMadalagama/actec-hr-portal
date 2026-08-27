import 'dart:async';
import 'package:flutter/material.dart';
import 'package:forui/forui.dart';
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
            DashboardTab(onNavigateToJobs: () {
              setState(() {
                _currentIndex = 1;
              });
            }),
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
        final pos = await Geolocator.getCurrentPosition(locationSettings: const LocationSettings(accuracy: LocationAccuracy.high));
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
      return const FScaffold(
        child: Center(child: CircularProgressIndicator(color: AppTheme.secondaryAccent)),
      );
    }

    final isAdmin = _user?.role == 'admin';

    return Scaffold(
      body: FScaffold(
        footer: FBottomNavigationBar(
          index: _currentIndex,
          onChange: (index) {
            setState(() {
              _currentIndex = index;
            });
          },
          children: isAdmin
              ? const [
                  FBottomNavigationBarItem(
                    icon: Icon(Icons.dashboard),
                    label: Text('Overview'),
                  ),
                  FBottomNavigationBarItem(
                    icon: Icon(Icons.history_toggle_off),
                    label: Text('Time & OT'),
                  ),
                  FBottomNavigationBarItem(
                    icon: Icon(Icons.event_available),
                    label: Text('Leaves'),
                  ),
                  FBottomNavigationBarItem(
                    icon: Icon(Icons.more_horiz),
                    label: Text('More'),
                  ),
                ]
              : const [
                  FBottomNavigationBarItem(
                    icon: Icon(Icons.dashboard),
                    label: Text('Dashboard'),
                  ),
                  FBottomNavigationBarItem(
                    icon: Icon(Icons.assignment),
                    label: Text('Jobs'),
                  ),
                  FBottomNavigationBarItem(
                    icon: Icon(Icons.access_time_filled),
                    label: Text('Time & OT'),
                  ),
                  FBottomNavigationBarItem(
                    icon: Icon(Icons.more_horiz),
                    label: Text('More'),
                  ),
                ],
        ),
        child: SafeArea(
          bottom: false,
          child: IndexedStack(
            index: _currentIndex,
            children: _tabs,
          ),
        ),
      ),
    );
  }
}
