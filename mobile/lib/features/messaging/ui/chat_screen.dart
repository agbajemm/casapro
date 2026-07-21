// ChatScreen: the M14 conversation. A blurred tier-2 header + Composer over a
// non-blurred message list (SYNTHESIS 2.2). Cursor history with an 8s after_id
// delta poll, optimistic send + reconciliation, reactions with the glow bloom,
// swipe-to-reply (critically-damped spring), the 15-min edit window, report, the
// unread divider, and honest offline/denied states. Reduced motion collapses the
// slide-in, bloom, and swipe spring to fades.
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../api/api_error.dart';
import '../../../design/design.dart';
import '../models/channel.dart';
import '../models/message.dart';
import '../models/reactions.dart';
import '../models/results.dart';
import '../state/chat_controller.dart';
import '../state/messaging_providers.dart';
import 'widgets/channel_sheets.dart';
import 'widgets/composer.dart';
import 'widgets/message_bubble.dart';
import 'widgets/reaction_bar.dart';
import 'widgets/reply_swipe.dart';
import 'widgets/unread_divider.dart';

/// Catch-up is surfaced only when the unread count is big.
const int kCatchUpUnreadThreshold = 10;

class ChatScreen extends ConsumerStatefulWidget {
  const ChatScreen({required this.channelId, this.focusMessageId, super.key});

  final int channelId;
  final int? focusMessageId;

  @override
  ConsumerState<ChatScreen> createState() => _ChatScreenState();
}

class _ChatScreenState extends ConsumerState<ChatScreen> with WidgetsBindingObserver {
  final ScrollController _scroll = ScrollController();
  ReplyRef? _replyingTo;
  int _newestAtOpen = 0;
  bool _capturedOpenline = false;

  // Cached once so dispose() never touches `ref` (unsafe after deactivation).
  late final ChatController _controller = ref.read(chatControllerProvider(widget.channelId).notifier);

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
    _scroll.addListener(_onScroll);
    WidgetsBinding.instance.addPostFrameCallback((_) => _controller.open());
  }

  @override
  void dispose() {
    WidgetsBinding.instance.removeObserver(this);
    _scroll.removeListener(_onScroll);
    _scroll.dispose();
    _controller.pausePoll();
    super.dispose();
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    // Pause the 8s poll in the background, resume in the foreground.
    if (state == AppLifecycleState.resumed) {
      _controller.resumePoll();
    } else if (state == AppLifecycleState.paused || state == AppLifecycleState.inactive) {
      _controller.pausePoll();
    }
  }

  void _onScroll() {
    if (_scroll.position.pixels <= 120) {
      _controller.loadMore();
    }
  }

  void _autoScrollToBottom() {
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (!_scroll.hasClients) return;
      final double max = _scroll.position.maxScrollExtent;
      // Only stick to the bottom when the user is already near it.
      if (_scroll.position.pixels >= max - 240 || _scroll.position.pixels == 0) {
        _scroll.jumpTo(max);
      }
    });
  }

  @override
  Widget build(BuildContext context) {
    final ChatState state = ref.watch(chatControllerProvider(widget.channelId));
    final bool reduceMotion = ref.watch(reduceMotionProvider);
    final CasaColors colors = CasaTheme.of(context).colors;

    // Capture the newest id at first successful load so only genuine new
    // messages animate in.
    if (!_capturedOpenline && !state.loadingInitial && state.messages.isNotEmpty) {
      _newestAtOpen = state.newestServerId ?? 0;
      _capturedOpenline = true;
    }

    // Surface a dropped-mention notice once.
    if (state.droppedMentionNames.isNotEmpty) {
      WidgetsBinding.instance.addPostFrameCallback((_) {
        if (!mounted) return;
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(
          content: Text(
            'Some mentions were not delivered: ${state.droppedMentionNames.join(', ')}. They are not members of this channel.',
          ),
        ));
        _controller.clearDroppedNotice();
      });
    }

    _autoScrollToBottom();

    return Scaffold(
      body: AmbientField(
        child: SafeArea(
          child: Column(
            children: <Widget>[
              _Header(
                channel: state.channel,
                fallbackTitle: 'Channel',
                onBack: () => context.pop(),
                onMute: state.denied ? null : () => _mute(context, state),
                muted: state.channel?.isMutedAt(DateTime.now()) ?? false,
              ),
              if (state.fromCache && state.lastSyncedAt != null)
                StalenessBanner(cachedAt: state.lastSyncedAt!.toUtc()),
              Expanded(child: _content(context, state, reduceMotion, colors)),
              if (!state.denied)
                Composer(
                  amChannelAdmin: state.amChannelAdmin,
                  slowModeSeconds: state.channel?.slowModeSeconds ?? 0,
                  searchMembers: (String q) =>
                      ref.read(messagingRepositoryProvider).searchMembers(widget.channelId, search: q),
                  replyingTo: _replyingTo == null
                      ? null
                      : (author: _replyingTo!.author, snippet: _replyingTo!.snippet),
                  onCancelReply: () => setState(() => _replyingTo = null),
                  onSend: ({required String body, required List<int> mentionIds, required bool everyone}) {
                    _controller.send(
                      body: body,
                      mentionUserIds: mentionIds,
                      everyone: everyone,
                      replyTo: _replyingTo,
                    );
                    setState(() => _replyingTo = null);
                  },
                ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _content(BuildContext context, ChatState state, bool reduceMotion, CasaColors colors) {
    if (state.denied) {
      return _denied(colors);
    }
    if (state.loadingInitial && state.messages.isEmpty) {
      return ListView(
        padding: const EdgeInsets.all(CasaSpace.lg),
        children: const <Widget>[
          Skeleton(height: 48, radius: 14),
          SizedBox(height: CasaSpace.md),
          Skeleton(height: 64, radius: 14),
          SizedBox(height: CasaSpace.md),
          Skeleton(height: 40, radius: 14),
        ],
      );
    }
    if (state.error == ApiErrorCode.offline && state.messages.isEmpty) {
      return _centered(
        colors: colors,
        icon: Icons.wifi_off,
        title: 'You are offline',
        subtitle: 'We will show this conversation as soon as you reconnect.',
      );
    }
    if (state.isEmpty) {
      return _centered(
        colors: colors,
        icon: Icons.chat_bubble_outline,
        title: 'No messages yet',
        subtitle: 'Say hello to your community.',
      );
    }

    final Map<int, String> names = <int, String>{
      for (final Message m in state.messages) m.sender.userId: m.sender.name,
    };
    String resolve(int id) => names[id] ?? 'member';

    final int myId = ref.read(currentUserIdProvider);
    final List<Message> messages = state.messages;
    final List<Widget> items = <Widget>[];

    for (int i = 0; i < messages.length; i++) {
      final Message m = messages[i];
      final bool crossedBoundary = state.unreadBoundaryId != null &&
          i > 0 &&
          messages[i - 1].id <= state.unreadBoundaryId! &&
          m.id > state.unreadBoundaryId! &&
          !m.isPending;
      if (crossedBoundary) {
        items.add(const UnreadDivider());
      }
      final bool mine = m.sender.userId == myId;
      final bool animateIn = !reduceMotion && (m.isPending || m.id > _newestAtOpen);
      items.add(Align(
        key: ValueKey<int>(m.isPending || m.isFailed ? -m.id : m.id),
        alignment: mine ? Alignment.centerRight : Alignment.centerLeft,
        child: ReplySwipe(
          reduceMotion: reduceMotion,
          onReply: () => _startReply(m),
          child: MessageBubble(
            message: m,
            isMine: mine,
            nameResolver: resolve,
            reduceMotion: reduceMotion,
            animateIn: animateIn,
            onAddReaction: m.isPending || m.isFailed ? null : () => _openReactionPicker(m),
            onToggleReaction: (ReactionEmoji e) => _controller.toggleReaction(m, e),
            onLongPress: () => _openMessageMenu(context, m, mine),
            onRetry: () => _controller.retry(m),
          ),
        ),
      ));
    }

    return ListView(
      controller: _scroll,
      padding: const EdgeInsets.symmetric(vertical: CasaSpace.md),
      children: <Widget>[
        if (state.loadingMore)
          const Padding(
            padding: EdgeInsets.all(CasaSpace.md),
            child: Center(child: SizedBox(height: 18, width: 18, child: CircularProgressIndicator(strokeWidth: 2))),
          ),
        if (state.channel != null && state.channel!.unread >= kCatchUpUnreadThreshold)
          CatchUpCard(unread: state.channel!.unread, onTap: _catchUp),
        ...items,
      ],
    );
  }

  Widget _denied(CasaColors colors) {
    // A membership boundary is a client boundary, not a retry (SECURITY.md
    // F-mobile 7): we state it plainly and offer no "try again".
    return Center(
      child: Padding(
        padding: const EdgeInsets.all(CasaSpace.xl),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: <Widget>[
            Icon(Icons.lock_outline, size: 40, color: colors.textSecondary),
            const SizedBox(height: CasaSpace.md),
            Text('You are not in this channel', style: Theme.of(context).textTheme.titleLarge),
            const SizedBox(height: CasaSpace.xs),
            Text(
              'Only members can read or post here. If you think this is a mistake, ask a channel admin to add you.',
              textAlign: TextAlign.center,
              style: TextStyle(color: colors.textSecondary, fontSize: CasaTextSizes.caption),
            ),
            const SizedBox(height: CasaSpace.lg),
            CasaButton(label: 'Back to community', variant: CasaButtonVariant.ghost, onPressed: () => context.pop()),
          ],
        ),
      ),
    );
  }

  Widget _centered({
    required CasaColors colors,
    required IconData icon,
    required String title,
    required String subtitle,
  }) {
    return Center(
      child: Padding(
        padding: const EdgeInsets.all(CasaSpace.xl),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: <Widget>[
            Icon(icon, size: 40, color: colors.textSecondary),
            const SizedBox(height: CasaSpace.md),
            Text(title, style: Theme.of(context).textTheme.titleLarge),
            const SizedBox(height: CasaSpace.xs),
            Text(
              subtitle,
              textAlign: TextAlign.center,
              style: TextStyle(color: colors.textSecondary, fontSize: CasaTextSizes.caption),
            ),
          ],
        ),
      ),
    );
  }

  // ---- Actions ------------------------------------------------------------

  void _startReply(Message m) {
    if (m.deleted || m.isPending || m.isFailed) return;
    setState(() {
      _replyingTo = ReplyRef(
        id: m.id,
        author: m.sender.name,
        snippet: m.body.length > 120 ? '${m.body.substring(0, 120)}...' : m.body,
      );
    });
  }

  Future<void> _mute(BuildContext context, ChatState state) async {
    final MuteDuration? choice =
        await showMuteSheet(context, currentlyMuted: state.channel?.isMutedAt(DateTime.now()) ?? false);
    if (choice == null) return;
    await _controller.mute(choice);
  }

  Future<void> _openReactionPicker(Message m) async {
    final ReactionEmoji? picked = await showModalBottomSheet<ReactionEmoji>(
      context: context,
      backgroundColor: Colors.transparent,
      builder: (BuildContext context) => SafeArea(
        child: Padding(
          padding: const EdgeInsets.all(CasaSpace.lg),
          child: ReactionPicker(onPick: (ReactionEmoji e) => Navigator.of(context).pop(e)),
        ),
      ),
    );
    if (picked != null) _controller.toggleReaction(m, picked);
  }

  Future<void> _openMessageMenu(BuildContext context, Message m, bool mine) async {
    if (m.deleted) return;
    final CasaColors colors = CasaTheme.of(context).colors;
    final bool canEdit = mine && m.editableAt(DateTime.now()) && !m.isPending && !m.isFailed;
    await showModalBottomSheet<void>(
      context: context,
      backgroundColor: Colors.transparent,
      builder: (BuildContext sheetContext) => SafeArea(
        child: Padding(
          padding: const EdgeInsets.all(CasaSpace.lg),
          child: GlassPanel(
            tier: GlassTier.tier3,
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: <Widget>[
                ListTile(
                  contentPadding: EdgeInsets.zero,
                  leading: Icon(Icons.reply, color: colors.textPrimary),
                  title: Text('Reply', style: TextStyle(color: colors.textPrimary)),
                  onTap: () {
                    Navigator.of(sheetContext).pop();
                    _startReply(m);
                  },
                ),
                ListTile(
                  contentPadding: EdgeInsets.zero,
                  leading: Icon(Icons.add_reaction_outlined, color: colors.textPrimary),
                  title: Text('React', style: TextStyle(color: colors.textPrimary)),
                  onTap: () {
                    Navigator.of(sheetContext).pop();
                    _openReactionPicker(m);
                  },
                ),
                if (canEdit)
                  ListTile(
                    contentPadding: EdgeInsets.zero,
                    leading: Icon(Icons.edit_outlined, color: colors.textPrimary),
                    title: Text('Edit', style: TextStyle(color: colors.textPrimary)),
                    onTap: () {
                      Navigator.of(sheetContext).pop();
                      _editMessage(m);
                    },
                  ),
                if (mine && !m.isPending && !m.isFailed)
                  ListTile(
                    contentPadding: EdgeInsets.zero,
                    leading: const Icon(Icons.delete_outline, color: CasaPalette.coral),
                    title: const Text('Delete', style: TextStyle(color: CasaPalette.coral)),
                    onTap: () {
                      Navigator.of(sheetContext).pop();
                      _controller.deleteMessage(m);
                    },
                  ),
                if (!mine)
                  ListTile(
                    contentPadding: EdgeInsets.zero,
                    leading: const Icon(Icons.flag_outlined, color: CasaPalette.amber),
                    title: const Text('Report', style: TextStyle(color: CasaPalette.amber)),
                    onTap: () {
                      Navigator.of(sheetContext).pop();
                      _reportMessage(m);
                    },
                  ),
              ],
            ),
          ),
        ),
      ),
    );
  }

  Future<void> _editMessage(Message m) async {
    final TextEditingController controller = TextEditingController(text: m.body);
    final String? next = await showDialog<String>(
      context: context,
      builder: (BuildContext dialogContext) => AlertDialog(
        title: const Text('Edit message'),
        content: TextField(controller: controller, maxLines: 5, autofocus: true),
        actions: <Widget>[
          TextButton(onPressed: () => Navigator.of(dialogContext).pop(), child: const Text('Cancel')),
          TextButton(
            onPressed: () => Navigator.of(dialogContext).pop(controller.text),
            child: const Text('Save'),
          ),
        ],
      ),
    );
    controller.dispose();
    if (next == null) return;
    final EditOutcome outcome = await _controller.edit(m, next);
    if (!mounted) return;
    if (outcome == EditOutcome.windowClosed) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('The 15-minute edit window has closed.')),
      );
    } else if (outcome == EditOutcome.failed) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('We could not save your edit. Please try again.')),
      );
    }
  }

  Future<void> _reportMessage(Message m) async {
    final TextEditingController controller = TextEditingController();
    final bool? confirm = await showDialog<bool>(
      context: context,
      builder: (BuildContext dialogContext) => AlertDialog(
        title: const Text('Report message'),
        content: TextField(
          controller: controller,
          maxLines: 3,
          autofocus: true,
          decoration: const InputDecoration(hintText: 'Tell the channel admin what is wrong'),
        ),
        actions: <Widget>[
          TextButton(onPressed: () => Navigator.of(dialogContext).pop(false), child: const Text('Cancel')),
          TextButton(onPressed: () => Navigator.of(dialogContext).pop(true), child: const Text('Report')),
        ],
      ),
    );
    final String reason = controller.text.trim();
    controller.dispose();
    if (confirm != true) return;
    final bool ok = await _controller.report(m, reason.isEmpty ? 'Reported by a member' : reason);
    if (!mounted) return;
    ScaffoldMessenger.of(context).showSnackBar(SnackBar(
      content: Text(ok ? 'Thanks. A channel admin will review this.' : 'We could not send your report.'),
    ));
  }

  Future<void> _catchUp() async {
    showDialog<void>(
      context: context,
      barrierDismissible: false,
      builder: (_) => const Center(child: CircularProgressIndicator()),
    );
    CatchUpResult? result;
    try {
      result = await ref.read(messagingRepositoryProvider).catchUp(widget.channelId);
    } on ApiException {
      result = null;
    } catch (_) {
      result = null;
    }
    if (!mounted) return;
    Navigator.of(context, rootNavigator: true).pop(); // dismiss the spinner
    if (result == null) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Catch me up is unavailable right now.')),
      );
      return;
    }
    final CatchUpResult r = result;
    await showModalBottomSheet<void>(
      context: context,
      backgroundColor: Colors.transparent,
      isScrollControlled: true,
      builder: (BuildContext sheetContext) => _CatchUpSheet(result: r),
    );
  }
}

class _Header extends StatelessWidget {
  const _Header({
    required this.channel,
    required this.fallbackTitle,
    required this.onBack,
    required this.onMute,
    required this.muted,
  });

  final Channel? channel;
  final String fallbackTitle;
  final VoidCallback onBack;
  final VoidCallback? onMute;
  final bool muted;

  @override
  Widget build(BuildContext context) {
    final CasaColors colors = CasaTheme.of(context).colors;
    return Padding(
      padding: const EdgeInsets.fromLTRB(CasaSpace.md, CasaSpace.sm, CasaSpace.md, CasaSpace.sm),
      child: GlassPanel(
        tier: GlassTier.tier2,
        liveBlur: true,
        padding: const EdgeInsets.symmetric(horizontal: CasaSpace.sm, vertical: CasaSpace.xs),
        child: Row(
          children: <Widget>[
            IconButton(
              icon: Icon(Icons.arrow_back, color: colors.textPrimary),
              onPressed: onBack,
            ),
            Expanded(
              child: Row(
                children: <Widget>[
                  Flexible(
                    child: Text(
                      channel?.name ?? fallbackTitle,
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: Theme.of(context).textTheme.titleMedium,
                    ),
                  ),
                  if (channel?.official == true) ...<Widget>[
                    const SizedBox(width: 6),
                    const Icon(Icons.verified, size: 16, color: CasaPalette.gold),
                  ],
                ],
              ),
            ),
            if (onMute != null)
              IconButton(
                icon: Icon(
                  muted ? Icons.notifications_off : Icons.notifications_none,
                  color: colors.textPrimary,
                ),
                tooltip: muted ? 'Muted' : 'Mute',
                onPressed: onMute,
              ),
          ],
        ),
      ),
    );
  }
}

class _CatchUpSheet extends StatelessWidget {
  const _CatchUpSheet({required this.result});

  final CatchUpResult result;

  @override
  Widget build(BuildContext context) {
    final CasaColors colors = CasaTheme.of(context).colors;
    return SafeArea(
      child: Padding(
        padding: const EdgeInsets.all(CasaSpace.lg),
        child: GlassPanel(
          tier: GlassTier.tier3,
          textHeavy: true,
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: <Widget>[
              Row(
                children: <Widget>[
                  Icon(result.aiDisabled ? Icons.auto_awesome_outlined : Icons.auto_awesome,
                      color: CasaPalette.goldSoft),
                  const SizedBox(width: CasaSpace.sm),
                  Text(
                    result.aiDisabled ? 'Connect CasaPro Intelligence' : 'Catch me up',
                    style: Theme.of(context).textTheme.titleLarge,
                  ),
                ],
              ),
              const SizedBox(height: CasaSpace.md),
              Text(
                result.aiDisabled ? result.message : (result.summary ?? result.message),
                style: TextStyle(
                  fontFamily: CasaFonts.sans,
                  fontSize: CasaTextSizes.bodySmall,
                  color: colors.textPrimary,
                  height: 1.4,
                ),
              ),
              const SizedBox(height: CasaSpace.lg),
              CasaButton(
                label: 'Close',
                variant: CasaButtonVariant.ghost,
                onPressed: () => Navigator.of(context).pop(),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
