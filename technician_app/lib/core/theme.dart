import 'package:flutter/material.dart';

abstract final class AppTheme {
  static const background = Color(0xFF101413);
  static const surface = Color(0xFF1A211E);
  static const primaryContainer = Color(0xFF283631);
  static const secondaryAccent = Color(0xFFA9E5CC);
  static const secondary = Color(0xFF255746);
  static const error = Color(0xFF842D39);
  static const textOnSurface = Color(0xFFF0F5F2);
  static const textOutline = Color(0xFFABBAB2);
  static const divider = Color(0xFF3B4942);
  static const primary = background;

  static const gutter = 24.0;
  static const radius = 8.0;
  static const contentWidth = 680.0;

  static final darkTheme = ThemeData(
    colorScheme: const ColorScheme.dark(
      primary: secondaryAccent,
      onPrimary: background,
      secondary: secondaryAccent,
      secondaryContainer: primaryContainer,
      onSecondaryContainer: textOnSurface,
      surface: surface,
      onSurface: textOnSurface,
      onSurfaceVariant: textOutline,
      outline: textOutline,
      outlineVariant: divider,
      error: Color(0xFFFFB5BA),
      onError: Color(0xFF441019),
      errorContainer: error,
      onErrorContainer: Colors.white,
    ),
    scaffoldBackgroundColor: background,
    dividerColor: divider,
    textTheme: const TextTheme(
      headlineLarge: TextStyle(
        fontSize: 36,
        height: 1.13,
        fontWeight: FontWeight.w700,
        letterSpacing: -1.2,
      ),
      headlineSmall: TextStyle(
        fontSize: 26,
        height: 1.2,
        fontWeight: FontWeight.w700,
        letterSpacing: -.4,
      ),
      titleLarge: TextStyle(
        fontSize: 20,
        height: 1.25,
        fontWeight: FontWeight.w700,
      ),
      titleMedium: TextStyle(
        fontSize: 16,
        height: 1.35,
        fontWeight: FontWeight.w600,
      ),
      bodyLarge: TextStyle(fontSize: 16, height: 1.45),
      bodyMedium: TextStyle(fontSize: 14, height: 1.45),
      labelLarge: TextStyle(
        fontSize: 14,
        height: 1.35,
        fontWeight: FontWeight.w600,
      ),
    ),
    appBarTheme: const AppBarTheme(
      backgroundColor: background,
      scrolledUnderElevation: 0,
      centerTitle: false,
    ),
    cardTheme: const CardThemeData(
      elevation: 0,
      margin: EdgeInsets.zero,
      color: surface,
    ),
    inputDecorationTheme: InputDecorationTheme(
      filled: true,
      fillColor: surface,
      contentPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 16),
      border: _inputBorder(textOutline),
      enabledBorder: _inputBorder(divider),
      focusedBorder: _inputBorder(secondaryAccent, width: 2),
    ),
    filledButtonTheme: FilledButtonThemeData(
      style: FilledButton.styleFrom(
        minimumSize: const Size(48, 52),
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(radius),
        ),
      ),
    ),
    navigationBarTheme: const NavigationBarThemeData(
      backgroundColor: surface,
      indicatorColor: primaryContainer,
      elevation: 0,
    ),
  );

  static OutlineInputBorder _inputBorder(Color color, {double width = 1}) =>
      OutlineInputBorder(
        borderRadius: BorderRadius.circular(radius),
        borderSide: BorderSide(color: color, width: width),
      );
}
