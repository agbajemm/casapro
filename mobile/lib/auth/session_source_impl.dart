// RiverpodSessionSource: bridges the API client to auth state. It reads the
// current token / estate id / abilities from the auth controller (lazily, at
// request time) and, on an unrecoverable 401, tells the controller to log out.
//
// F1 has no silent refresh (Sanctum tokens are not refresh-token based), so
// [reArm] returns false and the client surfaces `unauthenticated`; the auth
// layer wipes state and the router sends the user back to login.
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../api/session_source.dart';
import '../core/config/providers.dart';
import 'auth_state.dart';

class RiverpodSessionSource implements SessionSource {
  RiverpodSessionSource(this._ref);

  final Ref _ref;

  AuthState get _state => _ref.read(authControllerProvider);

  @override
  String? get token => _state.token;

  @override
  int? get estateId => _state.estateId;

  @override
  Set<String> get abilities => _state.abilities;

  @override
  Future<bool> reArm() async => false;

  @override
  Future<void> onUnauthenticated() async {
    await _ref.read(authControllerProvider.notifier).forceLogout();
  }
}
