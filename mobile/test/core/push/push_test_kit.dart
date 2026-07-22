// Shared doubles for the F5 push tests: a fake AuthController we can drive
// through phase transitions without a network, a recording AuthRepository so the
// device-lifecycle calls are asserted offline, and a container builder wiring the
// push providers to a FakePushProvider.
import 'package:casapro_app/api/api_client.dart';
import 'package:casapro_app/api/api_config.dart';
import 'package:casapro_app/api/session_source.dart';
import 'package:casapro_app/auth/auth_controller.dart';
import 'package:casapro_app/auth/auth_repository.dart';
import 'package:casapro_app/auth/auth_state.dart';
import 'package:casapro_app/api/models/estate.dart';
import 'package:casapro_app/core/config/providers.dart';
import 'package:casapro_app/core/push/push.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

/// Records every device registration/deletion the push controller performs.
class RecordingAuthRepository extends AuthRepository {
  RecordingAuthRepository()
      : super(ApiClient(
          config: ApiConfig.fromEnvironment(),
          session: () => const AnonymousSession(),
        ));

  final List<String?> registeredTokens = <String?>[];
  final List<int> deletedIds = <int>[];
  int nextId = 88;

  @override
  Future<RegisteredDevice> registerDevice({
    required String platform,
    required String model,
    required String appVersion,
    String? fcmToken,
  }) async {
    registeredTokens.add(fcmToken);
    return RegisteredDevice(id: nextId);
  }

  @override
  Future<void> deleteDevice(int id) async {
    deletedIds.add(id);
  }
}

/// An AuthController whose state we set directly, so a test can simulate login,
/// a bootstrap resume, and logout without any network.
class FakeAuthController extends AuthController {
  @override
  AuthState build() => const AuthState(phase: AuthPhase.unauthenticated);

  EstateMembership _membership(int estateId) => EstateMembership(
        estateId: estateId,
        name: 'Harbor Point Residences',
        slug: 'harbor-point',
        type: 'residential',
      );

  /// A fresh login (unauthenticated -> authenticated), the pre-permission
  /// fallback trigger.
  void loginInto(int estateId, {Set<String> abilities = const <String>{}}) {
    state = AuthState(
      phase: AuthPhase.authenticated,
      token: 'tok-$estateId',
      estateId: estateId,
      estates: <EstateMembership>[_membership(estateId)],
      abilities: abilities,
    );
  }

  /// Multiple estates, for the deep-link estate-switch tests.
  void authenticatedWith({required int active, required List<int> estateIds}) {
    state = AuthState(
      phase: AuthPhase.authenticated,
      token: 'tok',
      estateId: active,
      estates: <EstateMembership>[for (final int id in estateIds) _membership(id)],
    );
  }

  void logoutNow() {
    state = const AuthState(phase: AuthPhase.unauthenticated);
  }

  /// Switches the active estate WITHOUT touching secure storage (the real one
  /// persists; here we only need the in-memory context switch for the router).
  @override
  Future<void> selectEstate(int estateId) async {
    if (!state.estates.any((EstateMembership e) => e.estateId == estateId)) return;
    state = state.copyWith(estateId: estateId);
  }
}

/// Builds a container with the push rail wired to [push] and the fakes above.
({
  ProviderContainer container,
  FakeAuthController auth,
  RecordingAuthRepository repo,
}) buildPushContainer(FakePushProvider push) {
  final RecordingAuthRepository repo = RecordingAuthRepository();
  final ProviderContainer container = ProviderContainer(
    overrides: <dynamic>[
      pushProviderProvider.overrideWithValue(push),
      authRepositoryProvider.overrideWithValue(repo),
      authControllerProvider.overrideWith(FakeAuthController.new),
    ].cast(),
  );
  final FakeAuthController auth =
      container.read(authControllerProvider.notifier) as FakeAuthController;
  return (container: container, auth: auth, repo: repo);
}

/// Lets pending microtasks (the fire-and-forget arm/register futures) settle.
Future<void> settle() async {
  await Future<void>.delayed(Duration.zero);
  await Future<void>.delayed(Duration.zero);
}
