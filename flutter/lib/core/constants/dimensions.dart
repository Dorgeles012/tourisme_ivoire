import 'package:material_ui/material_ui.dart';

/// Spacing, sizing, padding, and border-radius constants.
class AppDimensions {
  AppDimensions._();

  // Spacing scale
  static const double xxs = 2.0;
  static const double xs = 4.0;
  static const double sm = 8.0;
  static const double md = 12.0;
  static const double lg = 16.0;
  static const double xl = 24.0;
  static const double xxl = 32.0;
  static const double xxxl = 48.0;

  // Page & Container Padding
  static const double pagePadding = 16.0;
  static const double pagePaddingLarge = 24.0;
  static const double cardPadding = 12.0;
  static const double cardPaddingLarge = 16.0;
  static const double listItemSpacing = 12.0;
  static const double sectionSpacing = 24.0;

  static const EdgeInsets paddingPage = EdgeInsets.all(pagePadding);
  static const EdgeInsets paddingPageHorizontal = EdgeInsets.symmetric(
    horizontal: pagePadding,
  );
  static const EdgeInsets paddingCard = EdgeInsets.all(cardPadding);
  static const EdgeInsets paddingCardLarge = EdgeInsets.all(cardPaddingLarge);

  // Border Radius
  static const double radiusXs = 4.0;
  static const double radiusSm = 8.0;
  static const double radiusMd = 12.0;
  static const double radiusLg = 16.0;
  static const double radiusXl = 24.0;
  static const double radiusFull = 999.0;

  static final BorderRadius borderRadiusSm = BorderRadius.circular(radiusSm);
  static final BorderRadius borderRadiusMd = BorderRadius.circular(radiusMd);
  static final BorderRadius borderRadiusLg = BorderRadius.circular(radiusLg);
  static final BorderRadius borderRadiusXl = BorderRadius.circular(radiusXl);

  // Component Sizes
  static const double appBarHeight = 56.0;
  static const double bottomNavHeight = 64.0;
  static const double buttonHeight = 48.0;
  static const double buttonHeightSm = 38.0;
  static const double inputHeight = 50.0;
  static const double chipHeight = 36.0;

  // Icon Sizes
  static const double iconXs = 14.0;
  static const double iconSm = 18.0;
  static const double iconMd = 22.0;
  static const double iconLg = 26.0;
  static const double iconXl = 36.0;
  static const double iconEmptyState = 64.0;

  // Elevation
  static const double elevationNone = 0.0;
  static const double elevationSm = 2.0;
  static const double elevationMd = 4.0;
  static const double elevationLg = 8.0;

  // Cards & Media Dimensions
  static const double carouselHeight = 220.0;
  static const double horizontalCardWidth = 220.0;
  static const double horizontalCardHeight = 260.0;
  static const double thumbnailSize = 80.0;
  static const double avatarSizeSm = 36.0;
  static const double avatarSizeMd = 48.0;
  static const double avatarSizeLg = 84.0;

  // Aspect Ratios
  static const double aspectRatio16x9 = 16 / 9;
  static const double aspectRatio4x3 = 4 / 3;
  static const double aspectRatioSquare = 1.0;

  // Responsive Breakpoints
  static const double tabletBreakpoint = 600.0;
  static const double desktopBreakpoint = 1024.0;
}
