import 'package:flutter/material.dart';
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

  @override
  void initState() {
    super.initState();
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
    if (_isLoading) return const Center(child: CircularProgressIndicator());
    final theme = Theme.of(context);
    final user = _user;
    return ListView(
      padding: const EdgeInsets.symmetric(horizontal: AppTheme.gutter),
      children: [
        const DispatchHeading('Account'),
        if (user != null) ...[
          Text(user.name, style: theme.textTheme.titleLarge),
          if (user.email.isNotEmpty) Text(user.email),
          Text(
            '@${user.username} · ${user.role == 'admin' ? 'Administrator' : 'Technician'}',
          ),
          const SizedBox(height: 8),
          DispatchStatus(
            user.currentStatus == 'on_duty' ? 'On duty' : 'Off duty',
          ),
        ],
        const SizedBox(height: 20),
        const Divider(),
        _destination(
          icon: Icons.lock_outline,
          title: 'Change password',
          screen: const change_password_screen.ChangePasswordScreen(),
        ),
        if (user?.role != 'admin') ...[
          _destination(
            icon: Icons.event_note_outlined,
            title: 'Leave requests',
            screen: const leave_application_screen.LeaveApplicationScreen(),
          ),
          DispatchRecord(
            child: ListTile(
              contentPadding: EdgeInsets.zero,
              leading: const Icon(Icons.schedule_outlined),
              title: const Text('Weekly overtime limit'),
              subtitle: Text(
                '${user?.maxOtHours?.clamp(0, 40).toStringAsFixed(0) ?? '40'} hours',
              ),
            ),
          ),
        ],
        ExpansionTile(
          tilePadding: EdgeInsets.zero,
          leading: const Icon(Icons.settings_ethernet_outlined),
          title: const Text('Server connection'),
          childrenPadding: const EdgeInsets.only(bottom: 16),
          expandedCrossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            TextField(
              controller: _serverUrlController,
              keyboardType: TextInputType.url,
              autocorrect: false,
              decoration: const InputDecoration(labelText: 'Server URL'),
            ),
            const SizedBox(height: 10),
            OutlinedButton(
              onPressed: _saveServerUrl,
              child: const Text('Save server URL'),
            ),
          ],
        ),
        const SizedBox(height: 12),
        Align(
          alignment: Alignment.centerLeft,
          child: TextButton.icon(
            onPressed: _logout,
            style: TextButton.styleFrom(
              foregroundColor: theme.colorScheme.error,
            ),
            icon: const Icon(Icons.logout_outlined),
            label: const Text('Sign out'),
          ),
        ),
        const SizedBox(height: 24),
      ],
    );
  }

  Widget _destination({
    required IconData icon,
    required String title,
    required Widget screen,
  }) => DispatchRecord(
    child: ListTile(
      contentPadding: EdgeInsets.zero,
      leading: Icon(icon),
      title: Text(title),
      trailing: const Icon(Icons.chevron_right),
      onTap: () =>
          Navigator.of(context).push(MaterialPageRoute(builder: (_) => screen)),
    ),
  );
}
