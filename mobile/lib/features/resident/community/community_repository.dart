// Community repository (community.md 2). Tenant-scoped. A second vote from the
// same unit under one_per_unit returns `409 conflict`, surfaced honestly.
import '../../../api/api_client.dart';
import '../../../api/envelope.dart';
import 'community_models.dart';

class CommunityRepository {
  CommunityRepository(this._client);

  final ApiClient _client;

  Future<List<Announcement>> announcements() async {
    final ApiListResponse<Announcement> res =
        await _client.getList<Announcement>('/announcements', Announcement.fromJson);
    return res.data;
  }

  Future<List<Poll>> polls() async {
    final ApiListResponse<Poll> res = await _client.getList<Poll>('/polls', Poll.fromJson);
    return res.data;
  }

  Future<Poll> vote(int pollId, int optionId) async {
    final ApiResponse<Poll> res = await _client.post<Poll>(
      '/polls/$pollId/vote',
      Poll.fromJson,
      body: <String, dynamic>{'option_id': optionId},
    );
    return res.data;
  }

  Future<Poll> results(int pollId) async {
    final ApiResponse<Poll> res =
        await _client.getObject<Poll>('/polls/$pollId/results', Poll.fromJson);
    return res.data;
  }
}
