import 'dart:async';
import 'package:flutter/material.dart';
import 'package:geolocator/geolocator.dart';
import '../core/theme.dart';
import '../models/user.dart';
import '../services/api_service.dart';
import 'dashboard_tab.dart';
import 'admin_dashboard_screen.dart';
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

  String _getAppBarTitle() {
    switch (_currentIndex) {
      case 0:
        return 'LogiFlow Dispatch';
      case 1:
        return 'Dispatch Orders';
      case 2:
        return 'Time & OT';
      case 3:
        return 'System & Settings';
      default:
        return 'LogiFlow';
    }
  }

  @override
  Widget build(BuildContext context) {
    if (_isLoading) {
      return const Scaffold(
        backgroundColor: AppTheme.background,
        body: Center(child: CircularProgressIndicator(color: AppTheme.secondaryAccent)),
      );
    }

    final isAdmin = _user?.role == 'admin';

    return Scaffold(
      backgroundColor: AppTheme.background,
      appBar: AppBar(
        title: Text(
          _getAppBarTitle(),
          style: const TextStyle(letterSpacing: 1.2, fontWeight: FontWeight.bold),
        ),
        backgroundColor: AppTheme.surface,
        elevation: 0,
        centerTitle: false,
      ),
      body: IndexedStack(
        index: _currentIndex,
        children: _tabs,
      ),
      bottomNavigationBar: Container(
        decoration: const BoxDecoration(
          border: Border(
            top: BorderSide(color: Colors.white10, width: 1),
          ),
        ),
        child: BottomNavigationBar(
          currentIndex: _currentIndex,
          onTap: (index) {
            setState(() {
              _currentIndex = index;
            });
          },
          backgroundColor: AppTheme.surface,
          selectedItemColor: AppTheme.secondaryAccent,
          unselectedItemColor: AppTheme.textOutline,
          selectedLabelStyle: const TextStyle(fontWeight: FontWeight.bold, fontSize: 12),
          unselectedLabelStyle: const TextStyle(fontSize: 12),
          type: BottomNavigationBarType.fixed,
          items: isAdmin
              ? const [
                  BottomNavigationBarItem(
                    icon: Icon(Icons.dashboard_outlined),
                    activeIcon: Icon(Icons.dashboard),
                    label: 'Live Map',
                  ),
                  BottomNavigationBarItem(
                    icon: Icon(Icons.more_horiz_outlined),
                    activeIcon: Icon(Icons.more_horiz),
                    label: 'More',
                  ),
                ]
              : const [
                  BottomNavigationBarItem(
                    icon: Icon(Icons.dashboard_outlined),
                    activeIcon: Icon(Icons.dashboard),
                    label: 'Dashboard',
                  ),
                  BottomNavigationBarItem(
                    icon: Icon(Icons.assignment_outlined),
                    activeIcon: Icon(Icons.assignment),
                    label: 'Jobs',
                  ),
                  BottomNavigationBarItem(
                    icon: Icon(Icons.access_time_outlined),
                    activeIcon: Icon(Icons.access_time_filled),
                    label: 'Time & OT',
                  ),
                  BottomNavigationBarItem(
                    icon: Icon(Icons.more_horiz_outlined),
                    activeIcon: Icon(Icons.more_horiz),
                    label: 'More',
                  ),
                ],
        ),
      ),
    );
  }
}
