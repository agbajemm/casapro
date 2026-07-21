// Route locations. F5 extends this table for deep links; F2 fills the tab
// frames. F1 owns the shell scaffold and the auth/notification routes.
abstract final class AppRoutes {
  const AppRoutes._();

  static const String splash = '/';
  static const String login = '/login';
  static const String otp = '/otp';
  static const String stepUp = '/step-up';

  // Resident shell tabs (Home, Pay, Badge, More).
  static const String home = '/home';
  static const String pay = '/pay';
  static const String badge = '/badge';
  static const String more = '/more';

  static const String notifications = '/notifications';
}
