import 'package:flutter/material.dart';
import 'package:forui/forui.dart';
import '../services/api_service.dart';
import '../models/user.dart';
import '../core/theme.dart';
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
      padding: const EdgeInsets.symmetric(horizontal: 20.0, vertical: 16.0),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          // Profile Card Header
          SizedBox(
            width: double.infinity,
            child: FCard.raw(
              child: Container(
                padding: const EdgeInsets.all(24.0),
                decoration: BoxDecoration(
                  borderRadius: BorderRadius.circular(20),
                  border: Border.all(
                    color: AppTheme.secondaryAccent.withValues(alpha: 0.25),
                    width: 1.2,
                  ),
                ),
                child: Column(
                  children: [
                    // Avatar Ring
                    Container(
                      width: 80,
                      height: 80,
                      decoration: BoxDecoration(
                        shape: BoxShape.circle,
                        color: AppTheme.secondaryAccent.withValues(alpha: 0.1),
                        border: Border.all(
                          color: AppTheme.secondaryAccent.withValues(
                            alpha: 0.4,
                          ),
                          width: 2,
                        ),
                      ),
                      child: const Icon(
                        Icons.person_outline,
                        size: 44,
                        color: AppTheme.secondaryAccent,
                      ),
                    ),
                    const SizedBox(height: 16),

                    // User Name
                    Text(
                      _user?.name ?? 'Technician Name',
                      style: const TextStyle(
                        fontSize: 22,
                        fontWeight: FontWeight.bold,
                        color: Colors.white,
                      ),
                    ),
                    const SizedBox(height: 4),
                    Text(
                      '@${_user?.username ?? 'username'}',
                      style: const TextStyle(
                        fontSize: 14,
                        color: AppTheme.textOutline,
                      ),
                    ),
                    const SizedBox(height: 14),

                    // Badges Row
                    Row(
                      mainAxisAlignment: MainAxisAlignment.center,
                      children: [
                        Container(
                          padding: const EdgeInsets.symmetric(
                            horizontal: 12,
                            vertical: 4,
                          ),
                          decoration: BoxDecoration(
                            color: AppTheme.secondary.withValues(alpha: 0.2),
                            borderRadius: BorderRadius.circular(20),
                            border: Border.all(color: AppTheme.secondary),
                          ),
                          child: Text(
                            (_user?.role ?? 'Technician').toUpperCase(),
                            style: const TextStyle(
                              fontSize: 11,
                              fontWeight: FontWeight.bold,
                              color: AppTheme.secondaryAccent,
                            ),
                          ),
                        ),
                        const SizedBox(width: 10),
                        Container(
                          padding: const EdgeInsets.symmetric(
                            horizontal: 10,
                            vertical: 4,
                          ),
                          decoration: BoxDecoration(
                            color: (isOnDuty ? Colors.green : Colors.grey)
                                .withValues(alpha: 0.15),
                            borderRadius: BorderRadius.circular(20),
                            border: Border.all(
                              color: (isOnDuty ? Colors.green : Colors.grey)
                                  .withValues(alpha: 0.4),
                            ),
                          ),
                          child: Row(
                            mainAxisSize: MainAxisSize.min,
                            children: [
                              Container(
                                width: 7,
                                height: 7,
                                decoration: BoxDecoration(
                                  shape: BoxShape.circle,
                                  color: isOnDuty
                                      ? Colors.greenAccent
                                      : Colors.grey,
                                ),
                              ),
                              const SizedBox(width: 6),
                              Text(
                                isOnDuty ? 'ON DUTY' : 'OFF DUTY',
                                style: TextStyle(
                                  fontSize: 11,
                                  fontWeight: FontWeight.bold,
                                  color: isOnDuty
                                      ? Colors.greenAccent
                                      : Colors.grey,
                                ),
                              ),
                            ],
                          ),
                        ),
                      ],
                    ),
                  ],
                ),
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
          FCard.raw(
            child: Container(
              padding: const EdgeInsets.all(20),
              decoration: BoxDecoration(
                borderRadius: BorderRadius.circular(16),
                border: Border.all(color: Colors.white10),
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
                      child: const Text('Save Server Configuration'),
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
              child: const Text('Terminate Session (Logout)'),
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
    return Padding(
      padding: const EdgeInsets.only(bottom: 10),
      child: FCard.raw(
        child: Container(
          padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
          decoration: BoxDecoration(
            borderRadius: BorderRadius.circular(12),
            border: Border.all(color: Colors.white10),
          ),
          child: Row(
            children: [
              Icon(icon, size: 18, color: AppTheme.secondaryAccent),
              const SizedBox(width: 12),
              Text(
                label,
                style: const TextStyle(
                  color: AppTheme.textOutline,
                  fontSize: 13,
                ),
              ),
              const Spacer(),
              Text(
                value,
                style: const TextStyle(
                  color: Colors.white,
                  fontWeight: FontWeight.bold,
                  fontSize: 13,
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
