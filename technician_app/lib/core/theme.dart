import 'package:flutter/material.dart';

abstract final class AppTheme {
  static const background = Color(0xFFF6F7F3);
  static const surface = Color(0xFFFFFFFF);
  static const primaryContainer = Color(0xFFDDEDE7);
  static const secondaryAccent = Color(0xFF176451);
  static const secondary = Color(0xFF285F55);
  static const error = Color(0xFFA32E3D);
  static const textOnSurface = Color(0xFF172D28);
  static const textOutline = Color(0xFF506560);
  static const divider = Color(0xFFD6E0DA);
  static const primary = background;
  static const success = Color(0xFF216550);
  static const warning = Color(0xFF80510D);

  static const routeSurface = Color(0xFF153B33);
  static const onRouteSurface = Color(0xFFF8FFFC);
  static const routeMuted = Color(0xFFC5DFD5);
  static const routeAction = Color(0xFFDEF5E7);

  static const gutter = 20.0;
  static const radius = 8.0;
  static const contentWidth = 680.0;

  static final lightTheme = ThemeData(
    colorScheme: const ColorScheme.light(
      primary: secondaryAccent,
      onPrimary: Colors.white,
      secondary: secondaryAccent,
      secondaryContainer: primaryContainer,
      onSecondaryContainer: secondaryAccent,
      surface: surface,
      onSurface: textOnSurface,
      onSurfaceVariant: textOutline,
      outline: textOutline,
      outlineVariant: divider,
      error: error,
      onError: Colors.white,
      errorContainer: Color(0xFFFBEAEC),
      onErrorContainer: error,
    ),
    splashFactory: InkRipple.splashFactory,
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
    dialogTheme: const DialogThemeData(
      backgroundColor: surface,
      elevation: 0,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.all(Radius.circular(12)),
      ),
    ),
    outlinedButtonTheme: OutlinedButtonThemeData(
      style: OutlinedButton.styleFrom(
        minimumSize: const Size(48, 48),
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(radius),
        ),
      ),
    ),
    navigationBarTheme: const NavigationBarThemeData(
      height: 66,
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
