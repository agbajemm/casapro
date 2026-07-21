// Estate membership DTO for the switcher (core.md 3.8 GET /me/estates).
import 'json.dart';

class EstateBranding {
  const EstateBranding({this.accentHex, this.logoUrl});

  final String? accentHex;
  final String? logoUrl;

  factory EstateBranding.fromJson(Map<String, dynamic> json) => EstateBranding(
        accentHex: json['accent_hex'] as String?,
        logoUrl: json['logo_url'] as String?,
      );
}

class EstateMembership {
  const EstateMembership({
    required this.estateId,
    required this.name,
    required this.slug,
    required this.type,
    this.roles = const <String>[],
    this.branding,
  });

  final int estateId;
  final String name;
  final String slug;
  final String type;
  final List<String> roles;
  final EstateBranding? branding;

  factory EstateMembership.fromJson(Map<String, dynamic> json) => EstateMembership(
        estateId: asInt(json['estate_id']),
        name: asString(json['name']),
        slug: asString(json['slug']),
        type: asString(json['type']),
        roles: <String>[
          for (final Object? r in (json['roles'] as List? ?? const <Object?>[])) '$r',
        ],
        branding: json['branding'] is Map ? EstateBranding.fromJson(asMap(json['branding'])) : null,
      );
}
