// Community: announcements feed and polls with voting, in one calm scroll.
// Empty states designed (community.md 6). A poll shows tallies once the resident
// has voted or the poll is closed; a duplicate vote surfaces the 409 honestly.
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../api/api_error.dart';
import '../../../core/config/providers.dart';
import '../../../design/design.dart';
import '../common/formatting.dart';
import '../common/resident_page.dart';
import '../common/state_views.dart';
import 'community_models.dart';
import 'community_repository.dart';

final communityRepositoryProvider = Provider<CommunityRepository>(
  (Ref ref) => CommunityRepository(ref.watch(apiClientProvider)),
);

final announcementsProvider = FutureProvider.autoDispose<List<Announcement>>((ref) {
  return ref.watch(communityRepositoryProvider).announcements();
});

final pollsProvider = FutureProvider.autoDispose<List<Poll>>((ref) {
  return ref.watch(communityRepositoryProvider).polls();
});

class CommunityScreen extends ConsumerWidget {
  const CommunityScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final AsyncValue<List<Announcement>> feed = ref.watch(announcementsProvider);
    final AsyncValue<List<Poll>> polls = ref.watch(pollsProvider);

    return ResidentPage(
      title: 'Community',
      body: RefreshIndicator(
        onRefresh: () async {
          ref.invalidate(announcementsProvider);
          ref.invalidate(pollsProvider);
        },
        child: ListView(
          padding: const EdgeInsets.all(CasaSpace.lg),
          children: <Widget>[
            _SectionHeader(label: 'Announcements'),
            const SizedBox(height: CasaSpace.sm),
            _announcements(context, ref, feed),
            const SizedBox(height: CasaSpace.xl),
            _SectionHeader(label: 'Polls'),
            const SizedBox(height: CasaSpace.sm),
            _polls(context, ref, polls),
          ],
        ),
      ),
    );
  }

  Widget _announcements(BuildContext context, WidgetRef ref, AsyncValue<List<Announcement>> feed) {
    return feed.when(
      loading: () => const SkeletonLines(lines: 4),
      error: (Object e, _) => ResidentErrorState(
        code: e is ApiException ? e.code : ApiErrorCode.unknown,
        onRetry: () => ref.invalidate(announcementsProvider),
      ),
      data: (List<Announcement> list) {
        if (list.isEmpty) {
          return _emptyBlock(context, Icons.campaign_outlined, 'Estate announcements will appear here.');
        }
        return Column(
          children: <Widget>[
            for (final Announcement a in list) ...<Widget>[
              _AnnouncementCard(announcement: a),
              const SizedBox(height: CasaSpace.md),
            ],
          ],
        );
      },
    );
  }

  Widget _polls(BuildContext context, WidgetRef ref, AsyncValue<List<Poll>> polls) {
    return polls.when(
      loading: () => const SkeletonLines(lines: 4),
      error: (Object e, _) => ResidentErrorState(
        code: e is ApiException ? e.code : ApiErrorCode.unknown,
        onRetry: () => ref.invalidate(pollsProvider),
      ),
      data: (List<Poll> list) {
        if (list.isEmpty) {
          return _emptyBlock(context, Icons.how_to_vote_outlined, 'When the estate opens a vote, it appears here.');
        }
        return Column(
          children: <Widget>[
            for (final Poll p in list) ...<Widget>[
              _PollCard(poll: p),
              const SizedBox(height: CasaSpace.md),
            ],
          ],
        );
      },
    );
  }

  Widget _emptyBlock(BuildContext context, IconData icon, String message) {
    final CasaColors colors = CasaTheme.of(context).colors;
    return GlassPanel(
      tier: GlassTier.tier1,
      child: Row(
        children: <Widget>[
          Icon(icon, color: colors.textSecondary, size: 20),
          const SizedBox(width: CasaSpace.md),
          Expanded(
            child: Text(message, style: TextStyle(color: colors.textSecondary, fontSize: CasaTextSizes.bodySmall)),
          ),
        ],
      ),
    );
  }
}

class _SectionHeader extends StatelessWidget {
  const _SectionHeader({required this.label});

  final String label;

  @override
  Widget build(BuildContext context) {
    return Align(
      alignment: Alignment.centerLeft,
      child: Text(label, style: Theme.of(context).textTheme.titleLarge),
    );
  }
}

class _AnnouncementCard extends StatelessWidget {
  const _AnnouncementCard({required this.announcement});

  final Announcement announcement;

  @override
  Widget build(BuildContext context) {
    final CasaColors colors = CasaTheme.of(context).colors;
    return GlassPanel(
      tier: GlassTier.tier1,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: <Widget>[
          Text(announcement.title, style: TextStyle(color: colors.textPrimary, fontWeight: FontWeight.w700)),
          if (announcement.body != null) ...<Widget>[
            const SizedBox(height: 4),
            Text(announcement.body!, style: TextStyle(color: colors.textPrimary, fontSize: CasaTextSizes.bodySmall)),
          ],
          const SizedBox(height: CasaSpace.sm),
          Text(
            <String?>[announcement.authorName, formatRelative(announcement.postedAt)]
                .whereType<String>()
                .join('  •  '),
            style: TextStyle(color: colors.textSecondary, fontSize: CasaTextSizes.caption),
          ),
        ],
      ),
    );
  }
}

class _PollCard extends ConsumerStatefulWidget {
  const _PollCard({required this.poll});

  final Poll poll;

  @override
  ConsumerState<_PollCard> createState() => _PollCardState();
}

class _PollCardState extends ConsumerState<_PollCard> {
  late Poll _poll = widget.poll;
  bool _busy = false;
  String? _message;

  bool get _showResults => _poll.hasVoted || _poll.isClosed;

  Future<void> _vote(int optionId) async {
    if (_busy || _poll.hasVoted || _poll.isClosed) return;
    setState(() {
      _busy = true;
      _message = null;
    });
    try {
      final Poll updated = await ref.read(communityRepositoryProvider).vote(_poll.id, optionId);
      setState(() {
        _poll = updated;
        _busy = false;
      });
    } on ApiException catch (e) {
      setState(() {
        _busy = false;
        _message = e.code == ApiErrorCode.conflict
            ? (e.message.isNotEmpty ? e.message : 'This unit has already voted.')
            : e.message;
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    final CasaColors colors = CasaTheme.of(context).colors;
    return GlassPanel(
      tier: GlassTier.tier1,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: <Widget>[
          Text(_poll.question, style: TextStyle(color: colors.textPrimary, fontWeight: FontWeight.w700)),
          if (_poll.closesAt != null) ...<Widget>[
            const SizedBox(height: 4),
            Text(
              _poll.isClosed ? 'Closed' : 'Closes ${formatLocalDateTime(_poll.closesAt)}',
              style: TextStyle(color: colors.textSecondary, fontSize: CasaTextSizes.caption),
            ),
          ],
          const SizedBox(height: CasaSpace.md),
          for (final PollOption option in _poll.options)
            _OptionRow(
              option: option,
              total: _poll.totalVotes,
              showResults: _showResults,
              busy: _busy,
              onVote: () => _vote(option.id),
              colors: colors,
            ),
          if (_showResults) ...<Widget>[
            const SizedBox(height: CasaSpace.sm),
            Row(
              children: <Widget>[
                if (_poll.certified)
                  const StatusChip(status: CasaStatus.positive, label: 'Certified')
                else
                  const StatusChip(status: CasaStatus.info, label: 'Live results'),
                const SizedBox(width: CasaSpace.sm),
                Text('${_poll.totalVotes} votes',
                    style: TextStyle(color: colors.textSecondary, fontSize: CasaTextSizes.caption)),
              ],
            ),
          ],
          if (_message != null) ...<Widget>[
            const SizedBox(height: CasaSpace.sm),
            Text(_message!, style: const TextStyle(color: CasaPalette.amber, fontSize: CasaTextSizes.caption)),
          ],
        ],
      ),
    );
  }
}

class _OptionRow extends StatelessWidget {
  const _OptionRow({
    required this.option,
    required this.total,
    required this.showResults,
    required this.busy,
    required this.onVote,
    required this.colors,
  });

  final PollOption option;
  final int total;
  final bool showResults;
  final bool busy;
  final VoidCallback onVote;
  final CasaColors colors;

  @override
  Widget build(BuildContext context) {
    final double fraction = total == 0 ? 0 : option.votes / total;
    return Padding(
      padding: const EdgeInsets.only(bottom: CasaSpace.sm),
      child: showResults
          ? Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: <Widget>[
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: <Widget>[
                    Text(option.label, style: TextStyle(color: colors.textPrimary, fontSize: CasaTextSizes.bodySmall)),
                    Text('${(fraction * 100).round()}%',
                        style: TextStyle(color: colors.textSecondary, fontSize: CasaTextSizes.caption)),
                  ],
                ),
                const SizedBox(height: 4),
                ClipRRect(
                  borderRadius: BorderRadius.circular(999),
                  child: LinearProgressIndicator(
                    value: fraction,
                    minHeight: 6,
                    backgroundColor: colors.fill1,
                    valueColor: const AlwaysStoppedAnimation<Color>(CasaPalette.jade),
                  ),
                ),
              ],
            )
          : CasaButton(
              label: option.label,
              variant: CasaButtonVariant.ghost,
              onPressed: busy ? null : onVote,
            ),
    );
  }
}
