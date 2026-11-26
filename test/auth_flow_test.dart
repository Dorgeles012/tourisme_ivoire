import 'dart:async';
import 'dart:convert';
import 'dart:typed_data';

import 'package:dio/dio.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:tourisme_ivoire/main.dart';
import 'package:tourisme_ivoire/services/api_service.dart';

void main() {
  const user = <String, dynamic>{
    'id': 7,
    'nom': 'Voyageur',
    'prenom': 'Test',
    'email': 'voyageur@example.com',
    'role': 'Client',
  };

  test('login saves the token and confirms the user through /me', () async {
    final tokenStore = _MemoryTokenStore();
    final adapter = _AuthAdapter(user: user);
    final api = _createApi(adapter, tokenStore);

    final result = await api.login('voyageur@example.com', 'correct-password');

    expect(result, user);
    expect(tokenStore.token, 'valid-token');
    expect(adapter.currentUserRequests, 1);
    expect(adapter.currentUserAuthorization, 'Bearer valid-token');
  });

  test('invalid credentials do not establish a session', () async {
    final tokenStore = _MemoryTokenStore();
    final adapter = _AuthAdapter(user: user)..rejectLogin = true;
    final api = _createApi(adapter, tokenStore);

    await expectLater(
      api.login('voyageur@example.com', 'wrong-password'),
      throwsA(
        isA<DioException>().having(
          (error) => (error.response?.data as Map)['error']['message'],
          'backend message',
          'Adresse courriel ou mot de passe incorrect.',
        ),
      ),
    );
    expect(tokenStore.token, isNull);
    expect(adapter.currentUserRequests, 0);
  });

  test('offline login reports a network error and keeps no session', () async {
    final tokenStore = _MemoryTokenStore();
    final adapter = _AuthAdapter(user: user)..offline = true;
    final api = _createApi(adapter, tokenStore);

    await expectLater(
      api.login('voyageur@example.com', 'correct-password'),
      throwsA(isA<DioException>()),
    );
    expect(tokenStore.token, isNull);
  });

  test('a token storage failure prevents successful authentication', () async {
    final tokenStore = _MemoryTokenStore()..failSave = true;
    final adapter = _AuthAdapter(user: user);
    final api = _createApi(adapter, tokenStore);

    await expectLater(
      api.login('voyageur@example.com', 'correct-password'),
      throwsA(isA<StateError>()),
    );
    expect(adapter.currentUserRequests, 0);
  });

  test(
    'saved sessions survive API recreation and invalid tokens are cleared',
    () async {
      final tokenStore = _MemoryTokenStore();
      final adapter = _AuthAdapter(user: user);
      await _createApi(
        adapter,
        tokenStore,
      ).login('voyageur@example.com', 'correct-password');

      final restoredApi = _createApi(adapter, tokenStore);
      expect(await restoredApi.hasSession, isTrue);
      expect(await restoredApi.currentUser(), user);

      tokenStore.token = 'expired-token';
      await expectLater(
        restoredApi.currentUser(),
        throwsA(isA<DioException>()),
      );
      expect(await restoredApi.hasSession, isFalse);
    },
  );

  testWidgets('successful login redirects from Profile to the Home tab', (
    tester,
  ) async {
    tester.view.physicalSize = const Size(390, 844);
    tester.view.devicePixelRatio = 1;
    addTearDown(tester.view.resetPhysicalSize);
    addTearDown(tester.view.resetDevicePixelRatio);
    SharedPreferences.setMockInitialValues({'onboarding_complete': true});
    final tokenStore = _MemoryTokenStore();
    final adapter = _AuthAdapter(user: user);
    final api = _createApi(adapter, tokenStore);
    await tester.pumpWidget(TourismeIvoireApp(api: api));
    await tester.pump();
    await tester.pump(const Duration(milliseconds: 16));

    await tester.tap(find.text('Profil').last);
    await tester.pump(const Duration(milliseconds: 250));
    expect(
      tester.widget<NavigationBar>(find.byType(NavigationBar)).selectedIndex,
      3,
    );
    await tester.ensureVisible(find.text('Connexion / Inscription'));
    await tester.pump();
    await tester.tap(find.text('Connexion / Inscription'));
    await tester.pumpAndSettle();

    final fields = find.byType(TextFormField);
    await tester.enterText(fields.at(0), 'voyageur@example.com');
    await tester.enterText(fields.at(1), 'correct-password');
    await tester.tap(find.text('Se connecter'));
    await tester.pump();
    await tester.pump(const Duration(milliseconds: 500));

    expect(adapter.loginRequests, 1);
    expect(tokenStore.token, 'valid-token');
    expect(
      tester.widget<NavigationBar>(find.byType(NavigationBar)).selectedIndex,
      0,
    );
    expect(find.text('TOURISME IVOIRE'), findsOneWidget);
    expect(tester.takeException(), isNull);
  });
}

ApiService _createApi(_AuthAdapter adapter, _MemoryTokenStore tokenStore) =>
    ApiService(
      dio: Dio(BaseOptions(baseUrl: 'https://tourisme.test/'))
        ..httpClientAdapter = adapter,
      tokenStore: tokenStore,
    );

class _MemoryTokenStore implements TokenStore {
  String? token;
  bool failSave = false;

  @override
  Future<void> clearToken() async {
    token = null;
  }

  @override
  Future<String?> readToken() async => token;

  @override
  Future<void> saveToken(String value) async {
    if (failSave) throw StateError('Secure storage unavailable.');
    token = value;
  }
}

class _AuthAdapter implements HttpClientAdapter {
  _AuthAdapter({required this.user});

  final Map<String, dynamic> user;
  bool rejectLogin = false;
  bool offline = false;
  int loginRequests = 0;
  int currentUserRequests = 0;
  String? currentUserAuthorization;

  @override
  Future<ResponseBody> fetch(
    RequestOptions options,
    Stream<Uint8List>? requestStream,
    Future<void>? cancelFuture,
  ) async {
    final path = options.uri.path;
    if (path.endsWith('/api/auth/login')) {
      loginRequests++;
      if (offline) {
        throw DioException(
          requestOptions: options,
          type: DioExceptionType.connectionError,
        );
      }
      if (rejectLogin) {
        return _jsonResponse({
          'error': {
            'code': 'invalid_credentials',
            'message': 'Adresse courriel ou mot de passe incorrect.',
          },
        }, 401);
      }
      return _jsonResponse({'data': user, 'token': 'valid-token'});
    }

    if (path.endsWith('/api/auth/me')) {
      currentUserRequests++;
      currentUserAuthorization = options.headers['Authorization'] as String?;
      if (currentUserAuthorization == 'Bearer valid-token') {
        return _jsonResponse({'data': user});
      }
      return _jsonResponse({
        'error': {
          'code': currentUserAuthorization == null
              ? 'unauthorized'
              : 'invalid_token',
          'message': 'Jeton invalide ou expiré.',
        },
      }, 401);
    }

    if (path.endsWith('/api/content/updates')) {
      return _jsonResponse({
        'data': {'version': '1'},
      });
    }
    if (path.endsWith('/api/destinations')) {
      return _jsonResponse({'data': []});
    }
    return _jsonResponse({'data': []});
  }

  ResponseBody _jsonResponse(Map<String, dynamic> body, [int status = 200]) =>
      ResponseBody.fromString(
        jsonEncode(body),
        status,
        headers: {
          Headers.contentTypeHeader: [Headers.jsonContentType],
        },
      );

  @override
  void close({bool force = false}) {}
}
