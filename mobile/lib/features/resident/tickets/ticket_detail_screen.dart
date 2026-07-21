// A single ticket: status, SLA, photos, the comment thread, and (once closed)
// the resident star rating (ops.md TicketPolicy@rate: only in closed state, only
// from the reporting resident).
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../api/api_error.dart';
import '../../../design/design.dart';
import '../common/formatting.dart';
import '../common/resident_page.dart';
import '../common/state_views.dart';
import 'ticket_models.dart';
import 'tickets_controller.dart';

final _ticketDetailProvider = FutureProvider.autoDispose.family<Ticket, int>((ref, int id) {
  return ref.watch(ticketsRepositoryProvider).detail(id);
});

class TicketDetailScreen extends ConsumerStatefulWidget {
  const TicketDetailScreen({required this.ticketId, super.key});

  final int ticketId;

  @override
  ConsumerState<TicketDetailScreen> createState() => _TicketDetailScreenState();
}

class _TicketDetailScreenState extends ConsumerState<TicketDetailScreen> {
  final TextEditingController _comment = TextEditingController();
  bool _busy = false;

  @override
  void dispose() {
    _comment.dispose();
    super.dispose();
  }

  Future<void> _addComment() async {
    if (_comment.text.trim().isEmpty || _busy) return;
    setState(() => _busy = true);
    try {
      await ref.read(ticketsRepositoryProvider).comment(widget.ticketId, _comment.text.trim());
      _comment.clear();
      ref.invalidate(_ticketDetailProvider(widget.ticketId));
    } on ApiException catch (e) {
      if (mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.message)));
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _rate(int stars) async {
    try {
      await ref.read(ticketsRepositoryProvider).rate(widget.ticketId, stars: stars);
      ref.invalidate(_ticketDetailProvider(widget.ticketId));
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(const SnackBar(content: Text('Thanks for the rating.')));
      }
    } on ApiException catch (e) {
      if (mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.message)));
    }
  }

  @override
  Widget build(BuildContext context) {
    final AsyncValue<Ticket> ticket = ref.watch(_ticketDetailProvider(widget.ticketId));
    return ResidentPage(
      title: 'Ticket',
      body: ticket.when(
        loading: () => const Padding(padding: EdgeInsets.all(CasaSpace.lg), child: SkeletonLines(lines: 6)),
        error: (Object e, _) => ResidentErrorState(
          code: e is ApiException ? e.code : ApiErrorCode.unknown,
          onRetry: () => ref.invalidate(_ticketDetailProvider(widget.ticketId)),
        ),
        data: (Ticket t) => _detail(context, t),
      ),
    );
  }

  Widget _detail(BuildContext context, Ticket t) {
    final CasaColors colors = CasaTheme.of(context).colors;
    return ListView(
      padding: const EdgeInsets.all(CasaSpace.lg),
      children: <Widget>[
        Row(
          children: <Widget>[
            Expanded(
              child: Text(t.title ?? ticketCategoryLabel(t.category),
                  style: Theme.of(context).textTheme.headlineMedium),
            ),
            _statusChip(t),
          ],
        ),
        const SizedBox(height: CasaSpace.sm),
        Text(
          ticketCategoryLabel(t.category),
          style: TextStyle(color: colors.textSecondary, fontSize: CasaTextSizes.caption),
        ),
        if (t.description != null) ...<Widget>[
          const SizedBox(height: CasaSpace.md),
          Text(t.description!, style: TextStyle(color: colors.textPrimary, fontSize: CasaTextSizes.bodySmall)),
        ],
        if (t.sla != null) ...<Widget>[
          const SizedBox(height: CasaSpace.lg),
          GlassPanel(
            tier: GlassTier.tier1,
            child: Row(
              children: <Widget>[
                Icon(Icons.timelapse, size: 18, color: colors.textSecondary),
                const SizedBox(width: CasaSpace.sm),
                Expanded(
                  child: Text(
                    t.sla!.resolveBy == null
                        ? 'Response time is being set.'
                        : 'Aiming to resolve by ${formatLocalDateTime(t.sla!.resolveBy)}',
                    style: TextStyle(color: colors.textPrimary, fontSize: CasaTextSizes.caption),
                  ),
                ),
                if (t.sla!.breached) const StatusChip(status: CasaStatus.caution, label: 'Late'),
              ],
            ),
          ),
        ],
        if (t.photoUrls.isNotEmpty) ...<Widget>[
          const SizedBox(height: CasaSpace.lg),
          SizedBox(
            height: 96,
            child: ListView.separated(
              scrollDirection: Axis.horizontal,
              itemCount: t.photoUrls.length,
              separatorBuilder: (_, _) => const SizedBox(width: CasaSpace.sm),
              itemBuilder: (_, int i) => ClipRRect(
                borderRadius: BorderRadius.circular(12),
                child: Image.network(
                  t.photoUrls[i],
                  width: 96,
                  height: 96,
                  fit: BoxFit.cover,
                  errorBuilder: (_, _, _) => Container(width: 96, height: 96, color: colors.fill1),
                ),
              ),
            ),
          ),
        ],
        const SizedBox(height: CasaSpace.xl),
        Text('Updates', style: TextStyle(color: colors.textPrimary, fontWeight: FontWeight.w600)),
        const SizedBox(height: CasaSpace.sm),
        if (t.comments.isEmpty)
          Text('No updates yet.', style: TextStyle(color: colors.textSecondary, fontSize: CasaTextSizes.caption))
        else
          for (final TicketComment c in t.comments) _CommentRow(comment: c),
        if (!t.isClosed) ...<Widget>[
          const SizedBox(height: CasaSpace.lg),
          CasaTextField(label: 'Add an update', controller: _comment),
          const SizedBox(height: CasaSpace.sm),
          CasaButton(
            label: 'Send update',
            variant: CasaButtonVariant.ghost,
            loading: _busy,
            onPressed: _busy ? null : _addComment,
          ),
        ],
        if (t.isClosed && t.rating == null) ...<Widget>[
          const SizedBox(height: CasaSpace.xl),
          Text('How did we do?', style: TextStyle(color: colors.textPrimary, fontWeight: FontWeight.w600)),
          const SizedBox(height: CasaSpace.sm),
          _StarPicker(onRated: _rate),
        ],
        if (t.rating != null) ...<Widget>[
          const SizedBox(height: CasaSpace.lg),
          Row(
            children: <Widget>[
              for (int i = 1; i <= 5; i++)
                Icon(
                  i <= t.rating! ? Icons.star : Icons.star_border,
                  color: CasaPalette.gold,
                  size: 20,
                ),
            ],
          ),
        ],
      ],
    );
  }

  Widget _statusChip(Ticket t) {
    switch (t.status.toLowerCase()) {
      case 'closed':
        return const StatusChip(status: CasaStatus.neutral, label: 'Closed');
      case 'resolved':
        return const StatusChip(status: CasaStatus.positive, label: 'Resolved');
      case 'in_progress':
        return const StatusChip(status: CasaStatus.info, label: 'In progress');
      default:
        return const StatusChip(status: CasaStatus.caution, label: 'Open');
    }
  }
}

class _CommentRow extends StatelessWidget {
  const _CommentRow({required this.comment});

  final TicketComment comment;

  @override
  Widget build(BuildContext context) {
    final CasaColors colors = CasaTheme.of(context).colors;
    return Padding(
      padding: const EdgeInsets.only(bottom: CasaSpace.md),
      child: GlassPanel(
        tier: GlassTier.tier1,
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: <Widget>[
            Text(
              <String?>[comment.authorName, formatRelative(comment.createdAt)]
                  .whereType<String>()
                  .join('  •  '),
              style: TextStyle(color: colors.textSecondary, fontSize: CasaTextSizes.caption),
            ),
            const SizedBox(height: 4),
            Text(comment.body, style: TextStyle(color: colors.textPrimary, fontSize: CasaTextSizes.bodySmall)),
          ],
        ),
      ),
    );
  }
}

class _StarPicker extends StatefulWidget {
  const _StarPicker({required this.onRated});

  final ValueChanged<int> onRated;

  @override
  State<_StarPicker> createState() => _StarPickerState();
}

class _StarPickerState extends State<_StarPicker> {
  int _hover = 0;

  @override
  Widget build(BuildContext context) {
    return Row(
      children: <Widget>[
        for (int i = 1; i <= 5; i++)
          IconButton(
            icon: Icon(
              i <= _hover ? Icons.star : Icons.star_border,
              color: CasaPalette.gold,
              size: 28,
            ),
            onPressed: () {
              setState(() => _hover = i);
              widget.onRated(i);
            },
          ),
      ],
    );
  }
}
