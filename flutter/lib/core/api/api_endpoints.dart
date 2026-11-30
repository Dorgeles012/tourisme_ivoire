/// All REST API v1 endpoint paths for Tourisme Ivoire.
class ApiEndpoints {
  ApiEndpoints._();

  // Authentication
  static const String login = '/auth/login';
  static const String register = '/auth/register';
  static const String logout = '/auth/logout';
  static const String refreshToken = '/auth/refresh';
  static const String me = '/auth/me';
  static const String forgotPassword = '/auth/forgot-password';
  static const String resetPassword = '/auth/reset-password';
  static const String verifyEmail = '/auth/verify-email';
  static const String changePassword = '/auth/change-password';

  // Users & Profile
  static const String users = '/users';
  static const String userProfile = '/users/profile';
  static const String userAvatar = '/users/avatar';
  static String userById(Object id) => '/users/$id';

  // Home & Editorial Content
  static const String dashboard = '/dashboard';
  static const String carousels = '/carousels';
  static const String sections = '/sections';
  static const String contentPlacements = '/content-placements';
  static const String pages = '/pages';
  static String pageBySlug(String slug) => '/pages/$slug';
  static const String settings = '/settings';

  // Destinations
  static const String destinations = '/destinations';
  static const String featuredDestinations = '/destinations/featured';
  static const String popularDestinations = '/destinations/popular';
  static const String nearbyDestinations = '/destinations/nearby';
  static String destinationById(Object idOrSlug) => '/destinations/$idOrSlug';
  static String destinationSites(Object id) => '/destinations/$id/tourist-sites';

  // Tourist Sites
  static const String touristSites = '/tourist-sites';
  static const String featuredTouristSites = '/tourist-sites/featured';
  static const String nearbyTouristSites = '/tourist-sites/nearby';
  static String touristSiteById(Object idOrSlug) => '/tourist-sites/$idOrSlug';
  static String touristSiteReviews(Object id) => '/tourist-sites/$id/reviews';

  // Regions
  static const String regions = '/regions';
  static String regionById(Object idOrSlug) => '/regions/$idOrSlug';
  static String regionDestinations(Object id) => '/regions/$id/destinations';
  static String regionTouristSites(Object id) => '/regions/$id/tourist-sites';

  // Categories
  static const String categories = '/categories';
  static String categoryById(Object idOrSlug) => '/categories/$idOrSlug';

  // Activities
  static const String activities = '/activities';
  static const String featuredActivities = '/activities/featured';
  static String activityById(Object idOrSlug) => '/activities/$idOrSlug';

  // Events
  static const String events = '/events';
  static const String upcomingEvents = '/events/upcoming';
  static String eventById(Object idOrSlug) => '/events/$idOrSlug';

  // Cultural Heritage
  static const String heritage = '/heritage';
  static const String featuredHeritage = '/heritage/featured';
  static String heritageById(Object idOrSlug) => '/heritage/$idOrSlug';

  // Galleries & Media
  static const String galleries = '/galleries';
  static String galleryById(Object idOrSlug) => '/galleries/$idOrSlug';
  static const String media = '/media';
  static String mediaById(Object id) => '/media/$id';

  // News
  static const String news = '/news';
  static const String latestNews = '/news/latest';
  static String newsById(Object idOrSlug) => '/news/$idOrSlug';

  // Favorites
  static const String favorites = '/favorites';
  static const String toggleFavorite = '/favorites/toggle';
  static const String checkFavorite = '/favorites/check';
  static String favoriteById(Object id) => '/favorites/$id';

  // Notifications
  static const String notifications = '/notifications';
  static const String unreadNotificationsCount = '/notifications/unread-count';
  static const String markAllNotificationsRead = '/notifications/read-all';
  static const String registerDeviceToken = '/notifications/device-token';
  static String notificationMarkRead(Object id) => '/notifications/$id/read';
  static String notificationById(Object id) => '/notifications/$id';

  // Search
  static const String search = '/search';
  static const String searchSuggestions = '/search/suggestions';
}
