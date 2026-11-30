/// French UI string constants for Tourisme Ivoire.
class AppStrings {
  AppStrings._();

  // App Identity
  static const String appName = 'Tourisme Ivoire';
  static const String appTagline = 'À la découverte de la Côte d\'Ivoire';
  static const String countryName = 'Côte d\'Ivoire';

  // Navigation Tabs
  static const String navHome = 'Accueil';
  static const String navExplore = 'Explorer';
  static const String navMap = 'Carte';
  static const String navFavorites = 'Favoris';
  static const String navProfile = 'Profil';

  // Home & Discovery Sections
  static const String featuredDestinations = 'Destinations phares';
  static const String popularSites = 'Sites touristiques populaires';
  static const String exploreByRegion = 'Explorer par région';
  static const String categories = 'Catégories';
  static const String upcomingEvents = 'Événements à venir';
  static const String activitiesToDo = 'Activités à faire';
  static const String culturalHeritage = 'Patrimoine culturel';
  static const String latestNews = 'Actualités';
  static const String photoGalleries = 'Galeries photos';
  static const String notifications = 'Notifications';

  // Feature Titles
  static const String destinations = 'Destinations';
  static const String touristSites = 'Sites touristiques';
  static const String regions = 'Régions';
  static const String activities = 'Activités';
  static const String events = 'Événements';
  static const String heritage = 'Patrimoine';
  static const String galleries = 'Galeries';
  static const String news = 'Actualités';
  static const String search = 'Rechercher';
  static const String searchHint = 'Rechercher un lieu, une ville, une activité...';

  // Common Actions
  static const String seeAll = 'Voir tout';
  static const String retry = 'Réessayer';
  static const String cancel = 'Annuler';
  static const String confirm = 'Confirmer';
  static const String save = 'Enregistrer';
  static const String delete = 'Supprimer';
  static const String share = 'Partager';
  static const String close = 'Fermer';
  static const String back = 'Retour';
  static const String next = 'Suivant';
  static const String apply = 'Appliquer';
  static const String reset = 'Réinitialiser';
  static const String filter = 'Filtrer';
  static const String sort = 'Trier';
  static const String openMap = 'Voir sur la carte';
  static const String getDirections = 'Itinéraire';
  static const String readMore = 'Lire la suite';
  static const String showLess = 'Voir moins';
  static const String refresh = 'Actualiser';

  // Authentication & Profile
  static const String login = 'Connexion';
  static const String register = 'Créer un compte';
  static const String logout = 'Déconnexion';
  static const String forgotPassword = 'Mot de passe oublié ?';
  static const String resetPassword = 'Réinitialiser le mot de passe';
  static const String email = 'Adresse e-mail';
  static const String password = 'Mot de passe';
  static const String confirmPassword = 'Confirmer le mot de passe';
  static const String fullName = 'Nom complet';
  static const String firstName = 'Prénom';
  static const String lastName = 'Nom';
  static const String phoneNumber = 'Numéro de téléphone';
  static const String editProfile = 'Modifier le profil';
  static const String myFavorites = 'Mes favoris';
  static const String settings = 'Paramètres';
  static const String darkMode = 'Mode sombre';
  static const String sessionExpired = 'Votre session a expiré. Veuillez vous reconnecter.';

  // Connectivity & Status
  static const String offlineBanner = 'Vous êtes hors ligne. Certaines données proviennent du cache.';
  static const String backOnline = 'Connexion Internet rétablie.';
  static const String loading = 'Chargement en cours...';

  // Error Messages
  static const String errorGenericTitle = 'Une erreur est survenue';
  static const String errorGenericMessage =
      'Impossible de charger les données pour le moment. Veuillez réessayer.';
  static const String errorNetworkTitle = 'Pas de connexion Internet';
  static const String errorNetworkMessage =
      'Vérifiez votre connexion Wi-Fi ou données mobiles puis réessayez.';
  static const String errorServerTitle = 'Erreur du serveur';
  static const String errorServerMessage =
      'Le serveur rencontre actuellement des difficultés. Veuillez réessayer plus tard.';
  static const String errorTimeoutMessage =
      'Le délai d\'attente de la requête a été dépassé. Veuillez réessayer.';
  static const String errorUnauthorizedMessage =
      'Accès non autorisé. Veuillez vous connecter pour continuer.';
  static const String errorForbiddenMessage =
      'Vous n\'avez pas les droits nécessaires pour effectuer cette action.';
  static const String errorNotFoundMessage = 'La ressource demandée est introuvable.';
  static const String errorCacheMessage =
      'Impossible d\'accéder aux données locales enregistrées.';

  // Empty States
  static const String emptyDefaultTitle = 'Aucun élément trouvé';
  static const String emptyDefaultMessage =
      'Il n\'y a rien à afficher ici pour le moment.';
  static const String emptySearchTitle = 'Aucun résultat';
  static const String emptySearchMessage =
      'Essayez avec d\'autres mots-clés ou modifiez vos filtres.';
  static const String emptyFavoritesTitle = 'Aucun favori enregistré';
  static const String emptyFavoritesMessage =
      'Ajoutez des destinations, sites touristiques ou événements à vos favoris pour les retrouver facilement.';
  static const String emptyNotificationsTitle = 'Aucune notification';
  static const String emptyNotificationsMessage =
      'Vous êtes à jour ! Aucune nouvelle notification pour le moment.';

  // Validation Messages
  static const String validationRequired = 'Ce champ est obligatoire.';
  static const String validationEmailInvalid = 'Veuillez saisir une adresse e-mail valide.';
  static const String validationPasswordTooShort =
      'Le mot de passe doit contenir au moins 8 caractères.';
  static const String validationPasswordWeak =
      'Le mot de passe doit contenir une majuscule, une minuscule et un chiffre.';
  static const String validationPasswordMismatch =
      'Les mots de passe ne correspondent pas.';
  static const String validationNameInvalid =
      'Veuillez saisir un nom valide (au moins 2 caractères).';
  static const String validationPhoneInvalid =
      'Veuillez saisir un numéro de téléphone ivoirien ou international valide.';
}
