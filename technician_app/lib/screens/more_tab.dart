import 'package:flutter/material.dart';
import 'package:forui/forui.dart';
import '../services/api_service.dart';
import '../models/user.dart';
import '../core/theme.dart';
import '../core/dispatch_widgets.dart';
import 'login_screen.dart';
import 'change_password_screen.dart' as change_password_screen;
import 'leave_application_screen.dart' as leave_application_screen;

class MoreTab extends StatefulWidget {
  const MoreTab({super.key});

  @override
  State<MoreTab> createState() => _MoreTabState();
}

class _MoreTabState extends State<MoreTab> {
  User? _user;
  bool _isLoading = true;
  final _serverUrlController = TextEditingController();
  late final FTextFieldControl _urlControl;

  @override
  void initState() {
    super.initState();
    _urlControl = FTextFieldControl.managed(controller: _serverUrlController);
    _loadProfile();
  }

  Future<void> _loadProfile() async {
    final user =
        await ApiService.getProfile() ?? await ApiService.getCachedUser();
    final currentBaseUrl = await ApiService.baseUrl;
    if (mounted) {
      setState(() {
        _user = user;
        _serverUrlController.text = currentBaseUrl;
        _isLoading = false;
      });
    }
  }

  Future<void> _saveServerUrl() async {
    final cleanUrl = _serverUrlController.text.trim();
    if (cleanUrl.isEmpty) return;

    await ApiService.setBaseUrl(cleanUrl);
    if (!mounted) return;

    ScaffoldMessenger.of(context).showSnackBar(
      const SnackBar(
        content: Text('API Server URL updated successfully!'),
        backgroundColor: Colors.green,
        behavior: SnackBarBehavior.floating,
      ),
    );
  }

  Future<void> _logout() async {
    await ApiService.logout();
    if (!mounted) return;

    Navigator.of(context).pushAndRemoveUntil(
      MaterialPageRoute(builder: (_) => const LoginScreen()),
      (route) => false,
    );
  }

  @override
  void dispose() {
    _serverUrlController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    if (_isLoading) {
      return const Center(
        child: CircularProgressIndicator(color: AppTheme.secondaryAccent),
      );
    }

    final bool isOnDuty = _user?.currentStatus == 'on_duty';

    return SingleChildScrollView(
      padding: const EdgeInsets.symmetric(horizontal: AppTheme.gutter),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const DispatchHeading('Account'),
          DispatchRecord(
            child: Padding(
              padding: const EdgeInsets.only(bottom: 20),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    _user?.name ?? 'Technician',
                    style: Theme.of(context).textTheme.titleLarge,
                  ),
                  const SizedBox(height: 4),
                  if (_user case final user?)
                    Text(
                      '@${user.username}',
                      style: Theme.of(context).textTheme.bodyMedium,
                    ),
                  const SizedBox(height: 8),
                  Wrap(
                    spacing: 16,
                    runSpacing: 8,
                    children: [
                      Text(
                        _user?.role == 'admin' ? 'Administrator' : 'Technician',
                      ),
                      DispatchStatus(
                        isOnDuty ? 'On duty' : 'Off duty',
                        color: isOnDuty ? AppTheme.secondaryAccent : null,
                      ),
                    ],
                  ),
                ],
              ),
            ),
          ),
          const SizedBox(height: 24),

          // Quick Actions Grid
          const Text(
            'QUICK ACTIONS',
            style: TextStyle(
              fontSize: 11,
              fontWeight: FontWeight.bold,
              letterSpacing: 1.5,
              color: AppTheme.textOutline,
            ),
          ),
          const SizedBox(height: 12),
          Row(
            children: [
              Expanded(
                child: FButton(
                  variant: FButtonVariant.outline,
                  prefix: const Icon(Icons.lock_outline, size: 16),
                  onPress: () {
                    Navigator.push(
                      context,
                      MaterialPageRoute(
                        builder: (context) =>
                            const change_password_screen.ChangePasswordScreen(),
                      ),
                    );
                  },
                  child: const Text(
                    'Password',
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                  ),
                ),
              ),
              const SizedBox(width: 10),
              Expanded(
                child: FButton(
                  variant: FButtonVariant.outline,
                  prefix: const Icon(Icons.event_note_outlined, size: 16),
                  onPress: () {
                    Navigator.push(
                      context,
                      MaterialPageRoute(
                        builder: (context) =>
                            const leave_application_screen.LeaveApplicationScreen(),
                      ),
                    );
                  },
                  child: const Text(
                    'Apply Leave',
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 24),

          // Account Details Section
          const Text(
            'ACCOUNT INFORMATION',
            style: TextStyle(
              fontSize: 11,
              fontWeight: FontWeight.bold,
              letterSpacing: 1.5,
              color: AppTheme.textOutline,
            ),
          ),
          const SizedBox(height: 12),
          _buildInfoTile(
            icon: Icons.email_outlined,
            label: 'Email Address',
            value: _user?.email ?? 'N/A',
          ),
          _buildInfoTile(
            icon: Icons.badge_outlined,
            label: 'System Username',
            value: '@${_user?.username ?? 'N/A'}',
          ),
          _buildInfoTile(
            icon: Icons.access_time_filled_outlined,
            label: 'Max Overtime Limit',
            value: '${_user?.maxOtHours?.toStringAsFixed(0) ?? "40"} hrs/week',
          ),
          const SizedBox(height: 24),

          // Network & API Configuration Card
          const Text(
            'SYSTEM & NETWORK CONFIGURATION',
            style: TextStyle(
              fontSize: 11,
              fontWeight: FontWeight.bold,
              letterSpacing: 1.5,
              color: AppTheme.textOutline,
            ),
          ),
          const SizedBox(height: 12),
          DispatchRecord(
            child: Container(
              padding: const EdgeInsets.all(20),
              decoration: BoxDecoration(
                borderRadius: BorderRadius.circular(AppTheme.radius),
                border: Border.all(color: AppTheme.divider),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  const Text(
                    'API Endpoint Base URL',
                    style: TextStyle(
                      color: Colors.white,
                      fontWeight: FontWeight.bold,
                      fontSize: 14,
                    ),
                  ),
                  const SizedBox(height: 4),
                  const Text(
                    'Configure target API host address for staging or local network environments.',
                    style: TextStyle(color: AppTheme.textOutline, fontSize: 12),
                  ),
                  const SizedBox(height: 16),
                  FTextField(
                    control: _urlControl,
                    label: const Text('Server URL'),
                    hint: 'http://192.168.1.22:8000/api/v1',
                  ),
                  const SizedBox(height: 16),
                  SizedBox(
                    width: double.infinity,
                    child: FButton(
                      variant: FButtonVariant.outline,
                      prefix: const Icon(Icons.save_outlined, size: 16),
                      onPress: _saveServerUrl,
                      child: const Text('Save server URL'),
                    ),
                  ),
                ],
              ),
            ),
          ),
          const SizedBox(height: 32),

          // Logout Action Button
          SizedBox(
            width: double.infinity,
            child: FButton(
              variant: FButtonVariant.destructive,
              prefix: const Icon(Icons.logout, color: AppTheme.error, size: 18),
              onPress: _logout,
              child: const Text('Sign out'),
            ),
          ),
          const SizedBox(height: 24),
        ],
      ),
    );
  }

  Widget _buildInfoTile({
    required IconData icon,
    required String label,
    required String value,
  }) {
    return DispatchRecord(
      child: ListTile(
        contentPadding: EdgeInsets.zero,
        leading: Icon(icon, color: AppTheme.textOutline),
        title: Text(label),
        subtitle: Text(value),
      ),
    );
  }
}
