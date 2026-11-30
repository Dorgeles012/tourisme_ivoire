import 'package:material_ui/material_ui.dart';

/// Color palette for Tourisme Ivoire inspired by Côte d'Ivoire's colors.
class AppColors {
  AppColors._();

  // Brand Primary & Secondary (Ivorian identity)
  static const Color primaryOrange = Color(0xFFE67E22);
  static const Color primaryOrangeLight = Color(0xFFF39C12);
  static const Color primaryOrangeDark = Color(0xFFD35400);
  static const Color primaryOrangeSurface = Color(0xFFFEF3E7);

  static const Color primaryGreen = Color(0xFF27AE60);
  static const Color primaryGreenLight = Color(0xFF2ECC71);
  static const Color primaryGreenDark = Color(0xFF1E8449);
  static const Color primaryGreenSurface = Color(0xFFEAF9F0);

  // Neutral Colors
  static const Color white = Color(0xFFFFFFFF);
  static const Color black = Color(0xFF000000);
  static const Color dark = Color(0xFF1A1D21);
  static const Color darkVariant = Color(0xFF252A30);
  static const Color grey50 = Color(0xFFFAFAFA);
  static const Color grey100 = Color(0xFFF4F6F8);
  static const Color grey200 = Color(0xFFE5E9EE);
  static const Color grey300 = Color(0xFFD0D7DE);
  static const Color grey400 = Color(0xFF9AA4B2);
  static const Color grey500 = Color(0xFF6E7781);
  static const Color grey600 = Color(0xFF4A5568);
  static const Color grey700 = Color(0xFF333B44);
  static const Color grey800 = Color(0xFF21262D);
  static const Color grey900 = Color(0xFF121518);

  // Light Mode Surfaces & Backgrounds
  static const Color backgroundLight = Color(0xFFF8F9FA);
  static const Color surfaceLight = Color(0xFFFFFFFF);
  static const Color cardLight = Color(0xFFFFFFFF);
  static const Color inputFillLight = Color(0xFFF3F5F7);

  // Dark Mode Surfaces & Backgrounds
  static const Color backgroundDark = Color(0xFF101316);
  static const Color surfaceDark = Color(0xFF1A1E24);
  static const Color cardDark = Color(0xFF22272E);
  static const Color inputFillDark = Color(0xFF282E36);

  // Text Colors (Light Mode)
  static const Color textPrimaryLight = Color(0xFF1A1D21);
  static const Color textSecondaryLight = Color(0xFF5A6572);
  static const Color textHintLight = Color(0xFF9AA4B2);

  // Text Colors (Dark Mode)
  static const Color textPrimaryDark = Color(0xFFF4F6F8);
  static const Color textSecondaryDark = Color(0xFFAAB4C0);
  static const Color textHintDark = Color(0xFF6E7781);

  // Text on Colored Surfaces
  static const Color textOnPrimary = Color(0xFFFFFFFF);
  static const Color textOnSecondary = Color(0xFFFFFFFF);

  // Semantic & Status Colors
  static const Color success = Color(0xFF27AE60);
  static const Color successLight = Color(0xFFE8F8EF);
  static const Color warning = Color(0xFFF39C12);
  static const Color warningLight = Color(0xFFFEF5E7);
  static const Color error = Color(0xFFE74C3C);
  static const Color errorLight = Color(0xFFFDECEA);
  static const Color info = Color(0xFF2980B9);
  static const Color infoLight = Color(0xFFEAF4FB);

  // Borders & Dividers
  static const Color borderLight = Color(0xFFE2E6EC);
  static const Color borderDark = Color(0xFF303741);
  static const Color dividerLight = Color(0xFFECEFF3);
  static const Color dividerDark = Color(0xFF2A3038);

  // Shimmer Colors
  static const Color shimmerBaseLight = Color(0xFFE6E9ED);
  static const Color shimmerHighlightLight = Color(0xFFF5F7F9);
  static const Color shimmerBaseDark = Color(0xFF262B33);
  static const Color shimmerHighlightDark = Color(0xFF323842);

  // Overlays & Shadows
  static const Color overlayDark = Color(0x8A000000);
  static const Color shadowLight = Color(0x14000000);
  static const Color shadowDark = Color(0x3D000000);

  // Gradients
  static const LinearGradient primaryGradient = LinearGradient(
    begin: Alignment.topLeft,
    end: Alignment.bottomRight,
    colors: [primaryOrange, primaryOrangeDark],
  );

  static const LinearGradient natureGradient = LinearGradient(
    begin: Alignment.topLeft,
    end: Alignment.bottomRight,
    colors: [primaryGreen, primaryGreenDark],
  );

  static const LinearGradient ivoryAccentGradient = LinearGradient(
    begin: Alignment.centerLeft,
    end: Alignment.centerRight,
    colors: [primaryOrange, primaryGreen],
  );

  static const LinearGradient imageOverlayGradient = LinearGradient(
    begin: Alignment.topCenter,
    end: Alignment.bottomCenter,
    colors: [
      Color(0x00000000),
      Color(0x33000000),
      Color(0xB3000000),
    ],
  );
}
