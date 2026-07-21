// The resident's maintenance tickets: list with status, category and SLA, and a
// single primary action (Report an issue) that opens the create flow.
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../design/design.dart';
import '../common/formatting.dart';
import '../common/resident_page.dart';
import '../common/state_views.dart';
import 'create_ticket_screen.dart';
import 'ticket_detail_screen.dart';
import 'ticket_models.dart';
import 'tickets_controller.dart';

class TicketsScreen extends ConsumerStatefulWidget {
  const TicketsScreen({super.key});

  @override
  ConsumerState<TicketsScreen> createState() => _TicketsScreenState();
}

class _TicketsScreenState extends ConsumerState<TicketsScreen> {
  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      ref.read(ticketsControllerProvider.notifier).load();
    });
  }

  Future<void> _openCreate() async {
    await Navigator.of(context).push<void>(
      MaterialPageRoute<void>(builder: (_) => const CreateTicketScreen()),
    );
  }

  @override
  Widget build(BuildContext context) {
    final TicketsState state = ref.watch(ticketsControllerProvider);
    return ResidentPage(
      title: 'Report an issue',
      floatingAction: FloatingActionButton.extended(
        onPressed: _openCreate,
        backgroundColor: CasaPalette.gold,
        foregroundColor: CasaPalette.ink,
        icon: const Icon(Icons.add),
        label: const Text('New ticket'),
      ),
      body: _body(state),
    );
  }

  Widget _body(TicketsState state) {
    if (state.loading && state.tickets.isEmpty) return const ResidentListSkeleton();
    if (state.error != null && state.tickets.isEmpty) {
      return ResidentErrorState(
        code: state.error!,
        onRetry: () => ref.read(ticketsControllerProvider.notifier).load(),
      );
    }
    if (state.isEmpty) {
      return ResidentMessageState(
        icon: Icons.build_circle_outlined,
        title: 'No open issues',
        message: 'Report a maintenance issue and track it here through to resolution.',
        actionLabel: 'Report an issue',
        onAction: _openCreate,
      );
    }
    return RefreshIndicator(
      onRefresh: () => ref.read(ticketsControllerProvider.notifier).load(),
      child: ListView.separated(
        padding: const EdgeInsets.fromLTRB(CasaSpace.lg, CasaSpace.sm, CasaSpace.lg, 96),
        itemCount: state.tickets.length,
        separatorBuilder: (_, _) => const SizedBox(height: CasaSpace.md),
        itemBuilder: (BuildContext context, int index) {
          final Ticket t = state.tickets[index];
          return _TicketTile(
            ticket: t,
            onTap: () => Navigator.of(context).push<void>(
              MaterialPageRoute<void>(builder: (_) => TicketDetailScreen(ticketId: t.id)),
            ),
          );
        },
      ),
    );
  }
}

class _TicketTile extends StatelessWidget {
  const _TicketTile({required this.ticket, required this.onTap});

  final Ticket ticket;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final CasaColors colors = CasaTheme.of(context).colors;
    return GlassPanel(
      tier: GlassTier.tier1,
      onTap: onTap,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: <Widget>[
          Row(
            children: <Widget>[
              Expanded(
                child: Text(
                  ticket.title ?? ticketCategoryLabel(ticket.category),
                  style: TextStyle(color: colors.textPrimary, fontWeight: FontWeight.w600),
                ),
              ),
              _statusChip(ticket),
            ],
          ),
          const SizedBox(height: 4),
          Text(
            <String?>[
              ticketCategoryLabel(ticket.category),
              if (ticket.createdAt != null) 'Opened ${formatRelative(ticket.createdAt)}',
            ].whereType<String>().join('  •  '),
            style: TextStyle(color: colors.textSecondary, fontSize: CasaTextSizes.caption),
          ),
          if (ticket.sla?.breached ?? false) ...<Widget>[
            const SizedBox(height: CasaSpace.sm),
            const StatusChip(status: CasaStatus.caution, label: 'SLA breached'),
          ],
        ],
      ),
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
