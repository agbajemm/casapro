// Two-step upload primitive (core.md 3.11, CONVENTIONS.md File uploads). Step 1
// requests a scoped `upload_token`; the consuming mutation references the token.
//
// GAP (docs/qa/REQUESTS.md): the documented `POST /uploads` response returns
// `{upload_token, expires_at, max_bytes}` but not the signed PUT target for
// step 2, and no ticket-photo scope name is published. Photo CAPTURE also needs
// an `image_picker` plugin that is not in the F1 package set. So resident photo
// attach is built end-to-end here but degrades honestly (the picker is disabled
// with a note) until those land. This method is exercised by tests with injected
// bytes and is the seam the picker will feed once available.
import '../../../api/api_client.dart';
import '../../../api/envelope.dart';
import '../../../api/models/json.dart';

class UploadTicket {
  const UploadTicket({required this.uploadToken, this.signedUrl, this.maxBytes});

  final String uploadToken;
  final String? signedUrl;
  final int? maxBytes;

  factory UploadTicket.fromJson(Map<String, dynamic> json) => UploadTicket(
        uploadToken: asString(json['upload_token']),
        signedUrl: json['signed_url'] as String? ?? json['put_url'] as String?,
        maxBytes: asIntOrNull(json['max_bytes']),
      );
}

class UploadRepository {
  UploadRepository(this._client);

  final ApiClient _client;

  /// Requests an upload token for [scope]. NO-TENANT (core.md 3.11), though the
  /// scope binds the eventual file to an estate path server-side.
  Future<UploadTicket> requestUpload({
    required String scope,
    required String filename,
    required String mime,
    required int size,
  }) async {
    final ApiResponse<UploadTicket> res = await _client.post<UploadTicket>(
      '/uploads',
      UploadTicket.fromJson,
      body: <String, dynamic>{
        'scope': scope,
        'filename': filename,
        'mime': mime,
        'size': size,
      },
      noTenant: true,
    );
    return res.data;
  }
}
