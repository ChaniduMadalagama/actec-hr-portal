import 'package:flutter/material.dart';
import 'package:forui/forui.dart';
import 'screens/splash_screen.dart';
import 'core/theme.dart';

void main() {
  WidgetsFlutterBinding.ensureInitialized();
  runApp(const TechnicianApp());
}

class TechnicianApp extends StatelessWidget {
  const TechnicianApp({super.key});

  @override
  Widget build(BuildContext context) {
    final theme = FThemes.zinc.light.touch;
    return MaterialApp(
      title: 'LogiFlow Dispatch',
      debugShowCheckedModeBanner: false,
      theme: AppTheme.lightTheme,
      builder: (context, child) => FTheme(
        data: theme,
        child: FToaster(child: FTooltipGroup(child: child!)),
      ),
      home: const SplashScreen(),
    );
  }
}
