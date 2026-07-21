// Tickets repository (ops.md 2 Tickets). Tenant-scoped (X-Estate-Id). Photos are
// attached by prior upload tokens (two-step upload, CONVENTIONS.md).
import '../../../api/api_client.dart';
import '../../../api/envelope.dart';
import 'ticket_models.dart';

class TicketsRepository {
  TicketsRepository(this._client);

  final ApiClient _client;

  /// The resident's own tickets (ops.md TicketPolicy@viewOwn).
  Future<List<Ticket>> myTickets() async {
    final ApiListResponse<Ticket> res =
        await _client.getList<Ticket>('/me/tickets', Ticket.fromJson);
    return res.data;
  }

  Future<Ticket> detail(int id) async {
    final ApiResponse<Ticket> res =
        await _client.getObject<Ticket>('/tickets/$id', Ticket.fromJson);
    return res.data;
  }

  /// Create a ticket (ops.md 3). [photoTokens] are prior `upload_token`s.
  Future<Ticket> create({
    required String category,
    required String priority,
    required String title,
    required String description,
    List<String> photoTokens = const <String>[],
  }) async {
    final ApiResponse<Ticket> res = await _client.post<Ticket>(
      '/tickets',
      Ticket.fromJson,
      body: <String, dynamic>{
        'category': category,
        'priority': priority,
        'title': title,
        'description': description,
        if (photoTokens.isNotEmpty) 'photos': photoTokens,
      },
    );
    return res.data;
  }

  Future<Ticket> comment(int id, String body, {List<String> photoTokens = const <String>[]}) async {
    final ApiResponse<Ticket> res = await _client.post<Ticket>(
      '/tickets/$id/comments',
      Ticket.fromJson,
      body: <String, dynamic>{
        'body': body,
        if (photoTokens.isNotEmpty) 'photos': photoTokens,
      },
    );
    return res.data;
  }

  /// Rate a closed ticket (ops.md 2 Tickets: stars 1 to 5 + note).
  Future<void> rate(int id, {required int stars, String? note}) async {
    await _client.postVoid(
      '/tickets/$id/rating',
      body: <String, dynamic>{'stars': stars, if (note != null && note.isNotEmpty) 'note': note},
    );
  }
}
