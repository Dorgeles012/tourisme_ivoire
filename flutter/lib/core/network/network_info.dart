import 'dart:async';
import 'package:connectivity_plus/connectivity_plus.dart';

/// Contract for checking and observing device network connectivity.
abstract class NetworkInfo {
  /// Returns `true` when the device currently has an active network interface.
  Future<bool> get isConnected;

  /// Returns the raw [ConnectivityResult] of the current interface.
  Future<ConnectivityResult> get currentConnectivity;

  /// Emits `true` when online and `false` when offline whenever connectivity changes.
  Stream<bool> get onConnectivityChanged;
}

/// [NetworkInfo] implementation backed by `connectivity_plus`.
class NetworkInfoImpl implements NetworkInfo {
  final Connectivity _connectivity;

  NetworkInfoImpl({Connectivity? connectivity})
      : _connectivity = connectivity ?? Connectivity();

  @override
  Future<bool> get isConnected async {
    final result = await _connectivity.checkConnectivity();
    return _isOnlineResult(result);
  }

  @override
  Future<ConnectivityResult> get currentConnectivity {
    return _connectivity.checkConnectivity();
  }

  @override
  Stream<bool> get onConnectivityChanged {
    return _connectivity.onConnectivityChanged
        .map(_isOnlineResult)
        .distinct();
  }

  static bool _isOnlineResult(ConnectivityResult result) {
    return result != ConnectivityResult.none;
  }
}
