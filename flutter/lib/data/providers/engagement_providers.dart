import 'package:flutter/foundation.dart';
import 'package:material_ui/material_ui.dart';
import 'package:tourisme_ivoire/core/storage/secure_storage.dart';
import 'package:tourisme_ivoire/core/network/network_info.dart';

import 'dart:async';

import 'package:tourisme_ivoire/data/repositories/resource_repository.dart';
import 'package:tourisme_ivoire/data/repositories/auth_repository.dart';

class FavoritesProvider extends ChangeNotifier {
  final FavoriteRepository repository;
  FavoritesProvider(this.repository);
  dynamic data;
  bool loading = false;
  Future<void> load() async {
    loading = true;
    notifyListeners();
    try {
      data = await repository.all();
    } finally {
      loading = false;
      notifyListeners();
    }
  }
}

class NotificationsProvider extends ChangeNotifier {
  final NotificationRepository repository;
  NotificationsProvider(this.repository);
  dynamic data;
  bool loading = false;
  Future<void> load() async {
    loading = true;
    notifyListeners();
    try {
      data = await repository.all();
    } finally {
      loading = false;
      notifyListeners();
    }
  }

  Future<void> markAllRead() async {
    await repository.markAllRead();
    await load();
  }
}

class ThemeProvider extends ChangeNotifier {
  ThemeMode mode = ThemeMode.system;
  void setMode(ThemeMode value) {
    mode = value;
    notifyListeners();
  }

  void toggle() {
    mode = mode == ThemeMode.dark ? ThemeMode.light : ThemeMode.dark;
    notifyListeners();
  }
}

class AuthProvider extends ChangeNotifier {
  final AuthRepository repository;
  final SecureStorage storage;
  AuthProvider(this.repository, this.storage);
  bool authenticated = false;
  bool loading = false;
  Future<void> restoreSession() async {
    authenticated = await storage.hasValidSession();
    notifyListeners();
  }

  Future<void> login(String email, String password) async {
    loading = true;
    notifyListeners();
    try {
      await repository.login(email, password);
      authenticated = true;
    } finally {
      loading = false;
      notifyListeners();
    }
  }

  Future<void> logout() async {
    await repository.logout();
    authenticated = false;
    notifyListeners();
  }
}

class ConnectivityProvider extends ChangeNotifier {
  final NetworkInfo network;
  late final StreamSubscription<bool> _subscription;
  bool online = true;
  ConnectivityProvider(this.network) {
    network.isConnected.then((value) {
      online = value;
      notifyListeners();
    });
    _subscription = network.onConnectivityChanged.listen((value) {
      online = value;
      notifyListeners();
    });
  }
  @override
  void dispose() {
    _subscription.cancel();
    super.dispose();
  }
}
