import 'package:flutter/material.dart';
import '../services/api_service.dart';
import '../core/theme.dart';
import '../core/dispatch_widgets.dart';
import 'main_navigation_screen.dart';

class LoginScreen extends StatefulWidget {
  const LoginScreen({super.key});

  @override
  State<LoginScreen> createState() => _LoginScreenState();
}

class _LoginScreenState extends State<LoginScreen> {
  final _formKey = GlobalKey<FormState>();
  final _usernameController = TextEditingController();
  final _passwordController = TextEditingController();
  final _serverUrlController = TextEditingController();

  bool _isLoading = false;
  bool _obscurePassword = true;
  bool _showServerConfig = false;
  String? _error;

  @override
  void initState() {
    super.initState();
    ApiService.baseUrl.then((url) {
      if (mounted) _serverUrlController.text = url;
    });
  }

  Future<void> _saveServerUrl(String url) async {
    final trimmed = url.trim();
    if (trimmed.isEmpty) return;
    await ApiService.setBaseUrl(trimmed);
    _serverUrlController.text = trimmed;
    if (!mounted) return;
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(content: Text('Server URL set to $trimmed')),
    );
  }

  Future<void> _handleLogin() async {
    if (_isLoading || !_formKey.currentState!.validate()) return;

    setState(() {
      _isLoading = true;
      _error = null;
    });

    final result = await ApiService.login(
      _usernameController.text.trim(),
      _passwordController.text,
    );

    if (!mounted) return;

    setState(() {
      _isLoading = false;
    });

    if (result['success']) {
      // Navigate to main navigation screen
      Navigator.of(context).pushReplacement(
        MaterialPageRoute(builder: (_) => const MainNavigationScreen()),
      );
    } else {
      setState(() => _error = result['message'] ?? 'Sign-in failed');
    }
  }

  @override
  void dispose() {
    _usernameController.dispose();
    _passwordController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final colors = theme.colorScheme;
    return Scaffold(
      body: SafeArea(
        child: LayoutBuilder(
          builder: (context, constraints) => SingleChildScrollView(
            keyboardDismissBehavior: ScrollViewKeyboardDismissBehavior.onDrag,
            padding: const EdgeInsets.symmetric(
              horizontal: AppTheme.gutter,
              vertical: 24,
            ),
            child: ConstrainedBox(
              constraints: BoxConstraints(
                minHeight: (constraints.maxHeight - 48).clamp(
                  0.0,
                  double.infinity,
                ),
              ),
              child: Center(
                child: ConstrainedBox(
                  constraints: const BoxConstraints(maxWidth: 400),
                  child: AutofillGroup(
                    child: Form(
                      key: _formKey,
                      child: Column(
                        mainAxisSize: MainAxisSize.min,
                        crossAxisAlignment: CrossAxisAlignment.stretch,
                        children: [
                          const DispatchBrand(),
                          const SizedBox(height: 44),
                          Semantics(
                            header: true,
                            child: Text(
                              'Sign in',
                              style: theme.textTheme.headlineLarge,
                            ),
                          ),
                          const SizedBox(height: 8),
                          Text(
                            'Use the credentials from your dispatch team.',
                            style: theme.textTheme.bodyLarge?.copyWith(
                              color: colors.onSurfaceVariant,
                            ),
                          ),
                          const SizedBox(height: 32),
                          TextFormField(
                            controller: _usernameController,
                            autofillHints: const [AutofillHints.username],
                            autocorrect: false,
                            textInputAction: TextInputAction.next,
                            decoration: const InputDecoration(
                              labelText: 'Username',
                            ),
                            validator: (value) =>
                                value == null || value.trim().isEmpty
                                ? 'Enter your username'
                                : null,
                          ),
                          const SizedBox(height: 16),
                          TextFormField(
                            controller: _passwordController,
                            autofillHints: const [AutofillHints.password],
                            obscureText: _obscurePassword,
                            textInputAction: TextInputAction.done,
                            onFieldSubmitted: (_) => _handleLogin(),
                            validator: (value) => value == null || value.isEmpty
                                ? 'Enter your password'
                                : null,
                            decoration: InputDecoration(
                              labelText: 'Password',
                              suffixIcon: IconButton(
                                tooltip: _obscurePassword
                                    ? 'Show password'
                                    : 'Hide password',
                                onPressed: () => setState(
                                  () => _obscurePassword = !_obscurePassword,
                                ),
                                icon: Icon(
                                  _obscurePassword
                                      ? Icons.visibility_outlined
                                      : Icons.visibility_off_outlined,
                                ),
                              ),
                            ),
                          ),
                          if (_error case final message?) ...[
                            const SizedBox(height: 12),
                            Semantics(
                              liveRegion: true,
                              child: Text(
                                message,
                                style: TextStyle(color: colors.error),
                              ),
                            ),
                          ],
                          const SizedBox(height: 24),
                          DispatchButton(
                            label: 'Sign in',
                            busy: _isLoading,
                            onPressed: _handleLogin,
                          ),
                          const SizedBox(height: 16),
                          Align(
                            alignment: Alignment.centerLeft,
                            child: TextButton.icon(
                              onPressed: () => setState(
                                () => _showServerConfig = !_showServerConfig,
                              ),
                              icon: const Icon(
                                Icons.settings_ethernet_outlined,
                                size: 18,
                              ),
                              label: Text(
                                _showServerConfig
                                    ? 'Hide server settings'
                                    : 'Server connection',
                              ),
                            ),
                          ),
                          if (_showServerConfig) ...[
                            const SizedBox(height: 8),
                            TextField(
                              controller: _serverUrlController,
                              keyboardType: TextInputType.url,
                              autocorrect: false,
                              decoration: const InputDecoration(
                                labelText: 'API base URL',
                              ),
                            ),
                            const SizedBox(height: 8),
                            Wrap(
                              spacing: 8,
                              runSpacing: 8,
                              children: [
                                OutlinedButton(
                                  onPressed: () => _saveServerUrl(
                                    'http://10.0.2.2:8000/api/v1',
                                  ),
                                  child: const Text('Use emulator (10.0.2.2)'),
                                ),
                                OutlinedButton(
                                  onPressed: () => _saveServerUrl(
                                    _serverUrlController.text,
                                  ),
                                  child: const Text('Save URL'),
                                ),
                              ],
                            ),
                          ],
                        ],
                      ),
                    ),
                  ),
                ),
              ),
            ),
          ),
        ),
      ),
    );
  }
}
