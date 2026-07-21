// The resident Concierge: SSE-streamed chat with coarse tool activity, a designed
// ai_disabled "Connect CasaPro Intelligence" state (never an error), inline
// throttle handling, and deep-link routing for money-moving intents (routed
// through the F1 router table, never executed in chat).
//
// Motion is calm: the streaming caret blinks only when motion is allowed and
// collapses to a static glyph under reduce-motion. Bubbles are non-blurred
// (SYNTHESIS 2.4). The SSE stream is cancelled when the screen backgrounds or
// closes (SECURITY.md F-mobile 16).
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../design/design.dart';
import '../models/concierge_models.dart';
import '../state/concierge_controller.dart';
import 'concierge_deep_link.dart';

/// Key on the streaming caret's blink animation (present only when motion is
/// allowed). Exposed so tests can assert the reduce-motion collapse precisely.
const Key caretBlinkKey = ValueKey<String>('concierge-caret-blink');

class ConciergeScreen extends ConsumerStatefulWidget {
  const ConciergeScreen({super.key});

  @override
  ConsumerState<ConciergeScreen> createState() => _ConciergeScreenState();
}

class _ConciergeScreenState extends ConsumerState<ConciergeScreen> with WidgetsBindingObserver {
  final TextEditingController _input = TextEditingController();
  final ScrollController _scroll = ScrollController();

  // Captured so it can be used safely in dispose (ref is unsafe once unmounting).
  ConciergeController? _controller;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
    _controller = ref.read(conciergeControllerProvider.notifier);
    WidgetsBinding.instance.addPostFrameCallback((_) {
      _controller?.init();
    });
  }

  @override
  void dispose() {
    WidgetsBinding.instance.removeObserver(this);
    _controller?.cancelStream();
    _input.dispose();
    _scroll.dispose();
    super.dispose();
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (state == AppLifecycleState.paused || state == AppLifecycleState.detached) {
      // Close the SSE stream on background.
      _controller?.cancelStream();
    }
  }

  void _autoScroll() {
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (_scroll.hasClients) {
        _scroll.animateTo(
          _scroll.position.maxScrollExtent,
          duration: CasaDurations.base,
          curve: CasaCurves.easeStandard,
        );
      }
    });
  }

  Future<void> _send() async {
    final String text = _input.text;
    if (text.trim().isEmpty) return;
    _input.clear();
    _autoScroll();
    await ref.read(conciergeControllerProvider.notifier).send(text);
    _autoScroll();
  }

  @override
  Widget build(BuildContext context) {
    final ConciergeState state = ref.watch(conciergeControllerProvider);
    ref.listen<int>(
      conciergeControllerProvider.select((ConciergeState s) => s.messages.length),
      (_, _) => _autoScroll(),
    );

    return Scaffold(
      appBar: AppBar(
        backgroundColor: Colors.transparent,
        title: const Text('Concierge'),
      ),
      extendBodyBehindAppBar: true,
      body: AmbientField(
        child: SafeArea(child: _body(context, state)),
      ),
    );
  }

  Widget _body(BuildContext context, ConciergeState state) {
    switch (state.phase) {
      case ConciergePhase.loading:
        return const Padding(
          padding: EdgeInsets.all(CasaSpace.lg),
          child: SkeletonLines(lines: 4),
        );
      case ConciergePhase.disabled:
        return _ConnectState(status: state.status);
      case ConciergePhase.error:
        return _ErrorState(
          message: state.loadError ?? 'We could not reach the concierge.',
          onRetry: () => ref.read(conciergeControllerProvider.notifier).init(),
        );
      case ConciergePhase.ready:
        return _chat(context, state);
    }
  }

  Widget _chat(BuildContext context, ConciergeState state) {
    return Column(
      children: <Widget>[
        if (state.status.notice != null) _DegradeNotice(notice: state.status.notice!),
        Expanded(
          child: state.messages.isEmpty
              ? const _EmptyChat()
              : ListView.builder(
                  controller: _scroll,
                  padding: const EdgeInsets.all(CasaSpace.lg),
                  itemCount: state.messages.length,
                  itemBuilder: (BuildContext context, int index) =>
                      _MessageBubble(message: state.messages[index]),
                ),
        ),
        if (state.sendError != null) _SendError(message: state.sendError!),
        _Composer(controller: _input, sending: state.sending, onSend: _send),
      ],
    );
  }
}

// ---- Chat bubbles ----------------------------------------------------------

class _MessageBubble extends StatelessWidget {
  const _MessageBubble({required this.message});

  final ChatMessage message;

  @override
  Widget build(BuildContext context) {
    final bool isUser = message.role == ChatRole.user;
    return Align(
      alignment: isUser ? Alignment.centerRight : Alignment.centerLeft,
      child: Container(
        constraints: BoxConstraints(maxWidth: MediaQuery.of(context).size.width * 0.82),
        margin: const EdgeInsets.only(bottom: CasaSpace.md),
        child: Column(
          crossAxisAlignment: isUser ? CrossAxisAlignment.end : CrossAxisAlignment.start,
          children: <Widget>[
            if (message.tools.isNotEmpty) _ToolStrip(tools: message.tools),
            _bubble(context, isUser),
            if (message.deepLink != null) ...<Widget>[
              const SizedBox(height: CasaSpace.sm),
              _DeepLinkAction(deepLink: message.deepLink!),
            ],
          ],
        ),
      ),
    );
  }

  Widget _bubble(BuildContext context, bool isUser) {
    final CasaColors colors = CasaTheme.of(context).colors;
    if (isUser) {
      return DecoratedBox(
        decoration: BoxDecoration(
          color: CasaPalette.gold.withValues(alpha: 0.18),
          borderRadius: BorderRadius.circular(18),
          border: Border.all(color: CasaPalette.gold.withValues(alpha: 0.35)),
        ),
        child: Padding(
          padding: const EdgeInsets.symmetric(horizontal: CasaSpace.lg, vertical: CasaSpace.md),
          child: Text(
            message.text,
            style: TextStyle(color: colors.textPrimary, fontSize: CasaTextSizes.bodySmall, height: 1.4),
          ),
        ),
      );
    }
    // Assistant: non-blurred glass tier1 bubble.
    return GlassPanel(
      tier: GlassTier.tier1,
      padding: const EdgeInsets.symmetric(horizontal: CasaSpace.lg, vertical: CasaSpace.md),
      child: _AssistantText(message: message),
    );
  }
}

class _AssistantText extends ConsumerWidget {
  const _AssistantText({required this.message});

  final ChatMessage message;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final CasaColors colors = CasaTheme.of(context).colors;
    final bool reduceMotion = ref.watch(reduceMotionProvider);

    if (message.text.isEmpty && message.streaming) {
      return Row(
        mainAxisSize: MainAxisSize.min,
        children: <Widget>[
          Text(
            'Thinking',
            style: TextStyle(color: colors.textSecondary, fontSize: CasaTextSizes.bodySmall),
          ),
          const SizedBox(width: CasaSpace.xs),
          ConciergeCaret(reduceMotion: reduceMotion),
        ],
      );
    }

    // Finalized turns render as a plain Text (selectable, simple); only a live
    // streaming turn appends the caret via RichText.
    if (!message.streaming) {
      return Text(
        message.text,
        style: TextStyle(color: colors.textPrimary, fontSize: CasaTextSizes.bodySmall, height: 1.4),
      );
    }
    return RichText(
      text: TextSpan(
        style: TextStyle(color: colors.textPrimary, fontSize: CasaTextSizes.bodySmall, height: 1.4),
        children: <InlineSpan>[
          TextSpan(text: message.text),
          WidgetSpan(
            alignment: PlaceholderAlignment.middle,
            child: ConciergeCaret(reduceMotion: reduceMotion),
          ),
        ],
      ),
    );
  }
}

/// The streaming caret. Blinks only when motion is allowed; a static glyph under
/// reduce-motion (SYNTHESIS 1.5: loops and tickers collapse).
class ConciergeCaret extends StatefulWidget {
  const ConciergeCaret({required this.reduceMotion, super.key});

  final bool reduceMotion;

  @override
  State<ConciergeCaret> createState() => ConciergeCaretState();
}

class ConciergeCaretState extends State<ConciergeCaret> with SingleTickerProviderStateMixin {
  late final AnimationController _controller =
      AnimationController(vsync: this, duration: const Duration(milliseconds: 900));

  void _syncMotion() {
    if (widget.reduceMotion) {
      if (_controller.isAnimating) {
        _controller.stop();
        _controller.value = 1;
      }
      return;
    }
    if (!_controller.isAnimating) {
      // Start on the next frame so the ticker does not begin mid-build (which
      // can trip the test clock's elapsed-time assertion).
      WidgetsBinding.instance.addPostFrameCallback((_) {
        if (mounted && !widget.reduceMotion && !_controller.isAnimating) {
          _controller.repeat(reverse: true);
        }
      });
    }
  }

  @override
  void initState() {
    super.initState();
    _syncMotion();
  }

  @override
  void didUpdateWidget(ConciergeCaret oldWidget) {
    super.didUpdateWidget(oldWidget);
    _syncMotion();
  }

  @override
  void dispose() {
    _controller.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    const Widget glyph = Text('▍', style: TextStyle(color: CasaPalette.goldSoft, fontSize: CasaTextSizes.bodySmall));
    if (widget.reduceMotion) return glyph;
    // Keyed so a test can assert the blink is present only when motion is on
    // (page-route FadeTransitions would otherwise pollute an ancestor search).
    return FadeTransition(key: caretBlinkKey, opacity: _controller, child: glyph);
  }
}

// ---- Tool activity ---------------------------------------------------------

class _ToolStrip extends StatelessWidget {
  const _ToolStrip({required this.tools});

  final List<ToolActivity> tools;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.only(bottom: CasaSpace.xs),
      child: Wrap(
        spacing: CasaSpace.sm,
        runSpacing: CasaSpace.xs,
        children: <Widget>[for (final ToolActivity t in tools) _ToolChip(tool: t)],
      ),
    );
  }
}

class _ToolChip extends StatelessWidget {
  const _ToolChip({required this.tool});

  final ToolActivity tool;

  @override
  Widget build(BuildContext context) {
    final CasaColors colors = CasaTheme.of(context).colors;
    final String pretty = tool.name.replaceAll('_', ' ');
    final bool running = tool.status == 'running';

    return DecoratedBox(
      decoration: BoxDecoration(
        color: colors.fill1,
        borderRadius: BorderRadius.circular(999),
        border: Border.all(color: colors.hairline),
      ),
      child: Padding(
        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
        child: Row(
          mainAxisSize: MainAxisSize.min,
          children: <Widget>[
            if (running)
              const SizedBox(
                width: 12,
                height: 12,
                child: CircularProgressIndicator(strokeWidth: 1.6, color: CasaPalette.goldSoft),
              )
            else if (tool.isError)
              const Icon(Icons.error_outline, size: 13, color: CasaPalette.coral)
            else
              const Icon(Icons.check_circle_outline, size: 13, color: CasaPalette.jade),
            const SizedBox(width: 6),
            Text(
              running ? '$pretty…' : pretty,
              style: TextStyle(color: colors.textSecondary, fontSize: CasaTextSizes.caption, height: 1.0),
            ),
          ],
        ),
      ),
    );
  }
}

// ---- Deep-link action (routes through the F1 router table) -----------------

class _DeepLinkAction extends StatelessWidget {
  const _DeepLinkAction({required this.deepLink});

  final String deepLink;

  @override
  Widget build(BuildContext context) {
    final String? location = conciergeDeepLinkLocation(deepLink);
    if (location == null) return const SizedBox.shrink();
    return CasaButton(
      label: conciergeDeepLinkLabel(deepLink),
      variant: CasaButtonVariant.primary,
      icon: Icons.arrow_forward,
      expand: false,
      onPressed: () => context.go(location),
    );
  }
}

// ---- Connect / degraded / error states -------------------------------------

class _ConnectState extends StatelessWidget {
  const _ConnectState({required this.status});

  final AiStatus status;

  @override
  Widget build(BuildContext context) {
    final CasaColors colors = CasaTheme.of(context).colors;
    final bool deferred = status.availability == AiAvailability.deferred;
    return Center(
      child: SingleChildScrollView(
        padding: const EdgeInsets.all(CasaSpace.xl),
        child: GlassPanel(
          tier: GlassTier.tier3,
          textHeavy: true,
          padding: const EdgeInsets.all(CasaSpace.xl),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: <Widget>[
              const Icon(Icons.auto_awesome, size: 40, color: CasaPalette.gold),
              const SizedBox(height: CasaSpace.md),
              Text(
                deferred ? 'Queued for later' : 'Connect CasaPro Intelligence',
                textAlign: TextAlign.center,
                style: Theme.of(context).textTheme.titleLarge,
              ),
              const SizedBox(height: CasaSpace.sm),
              Text(
                status.message ??
                    (deferred
                        ? 'The concierge is queued for the overnight batch. Check back soon.'
                        : 'AI features are not switched on for your estate yet. Your manager can enable them.'),
                textAlign: TextAlign.center,
                style: TextStyle(color: colors.textSecondary, fontSize: CasaTextSizes.bodySmall),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _DegradeNotice extends StatelessWidget {
  const _DegradeNotice({required this.notice});

  final String notice;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.fromLTRB(CasaSpace.lg, CasaSpace.md, CasaSpace.lg, 0),
      child: Row(
        children: <Widget>[
          const Icon(Icons.bolt, size: 16, color: CasaPalette.amber),
          const SizedBox(width: CasaSpace.xs),
          Expanded(
            child: Text(
              notice,
              style: const TextStyle(color: CasaPalette.amber, fontSize: CasaTextSizes.caption),
            ),
          ),
        ],
      ),
    );
  }
}

class _EmptyChat extends StatelessWidget {
  const _EmptyChat();

  @override
  Widget build(BuildContext context) {
    final CasaColors colors = CasaTheme.of(context).colors;
    return Center(
      child: Padding(
        padding: const EdgeInsets.all(CasaSpace.xl),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: <Widget>[
            const Icon(Icons.auto_awesome, size: 36, color: CasaPalette.gold),
            const SizedBox(height: CasaSpace.md),
            Text('Ask your concierge', style: Theme.of(context).textTheme.titleLarge),
            const SizedBox(height: CasaSpace.xs),
            Text(
              'Try "What is my balance?" or "Create a one-day code for my electrician tomorrow."',
              textAlign: TextAlign.center,
              style: TextStyle(color: colors.textSecondary, fontSize: CasaTextSizes.caption),
            ),
          ],
        ),
      ),
    );
  }
}

class _ErrorState extends StatelessWidget {
  const _ErrorState({required this.message, required this.onRetry});

  final String message;
  final VoidCallback onRetry;

  @override
  Widget build(BuildContext context) {
    final CasaColors colors = CasaTheme.of(context).colors;
    return Center(
      child: Padding(
        padding: const EdgeInsets.all(CasaSpace.xl),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: <Widget>[
            Icon(Icons.error_outline, size: 40, color: colors.textSecondary),
            const SizedBox(height: CasaSpace.md),
            Text('Concierge unavailable', style: Theme.of(context).textTheme.titleLarge),
            const SizedBox(height: CasaSpace.xs),
            Text(
              message,
              textAlign: TextAlign.center,
              style: TextStyle(color: colors.textSecondary, fontSize: CasaTextSizes.caption),
            ),
            const SizedBox(height: CasaSpace.lg),
            CasaButton(label: 'Try again', variant: CasaButtonVariant.ghost, expand: false, onPressed: onRetry),
          ],
        ),
      ),
    );
  }
}

class _SendError extends StatelessWidget {
  const _SendError({required this.message});

  final String message;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.fromLTRB(CasaSpace.lg, 0, CasaSpace.lg, CasaSpace.sm),
      child: Row(
        children: <Widget>[
          const Icon(Icons.info_outline, size: 16, color: CasaPalette.amber),
          const SizedBox(width: CasaSpace.xs),
          Expanded(
            child: Text(
              message,
              style: const TextStyle(color: CasaPalette.amber, fontSize: CasaTextSizes.caption),
            ),
          ),
        ],
      ),
    );
  }
}

// ---- Composer --------------------------------------------------------------

class _Composer extends StatelessWidget {
  const _Composer({required this.controller, required this.sending, required this.onSend});

  final TextEditingController controller;
  final bool sending;
  final Future<void> Function() onSend;

  @override
  Widget build(BuildContext context) {
    final CasaColors colors = CasaTheme.of(context).colors;
    return Padding(
      padding: const EdgeInsets.all(CasaSpace.md),
      child: GlassPanel(
        tier: GlassTier.tier2,
        padding: const EdgeInsets.symmetric(horizontal: CasaSpace.md, vertical: CasaSpace.sm),
        child: Row(
          crossAxisAlignment: CrossAxisAlignment.end,
          children: <Widget>[
            Expanded(
              child: TextField(
                controller: controller,
                minLines: 1,
                maxLines: 4,
                enabled: !sending,
                textInputAction: TextInputAction.send,
                onSubmitted: (_) => onSend(),
                style: TextStyle(color: colors.textPrimary, fontSize: CasaTextSizes.bodySmall),
                decoration: InputDecoration(
                  hintText: 'Message your concierge',
                  hintStyle: TextStyle(color: colors.textSecondary),
                  border: InputBorder.none,
                  isCollapsed: true,
                  contentPadding: const EdgeInsets.symmetric(vertical: CasaSpace.sm),
                ),
              ),
            ),
            const SizedBox(width: CasaSpace.sm),
            _SendButton(sending: sending, onSend: onSend),
          ],
        ),
      ),
    );
  }
}

class _SendButton extends StatelessWidget {
  const _SendButton({required this.sending, required this.onSend});

  final bool sending;
  final Future<void> Function() onSend;

  @override
  Widget build(BuildContext context) {
    return Semantics(
      button: true,
      label: 'Send',
      child: InkWell(
        borderRadius: BorderRadius.circular(999),
        onTap: sending ? null : onSend,
        child: Container(
          width: 44,
          height: 44,
          decoration: const BoxDecoration(color: CasaPalette.gold, shape: BoxShape.circle),
          child: sending
              ? const Padding(
                  padding: EdgeInsets.all(12),
                  child: CircularProgressIndicator(strokeWidth: 2, color: CasaPalette.ink),
                )
              : const Icon(Icons.arrow_upward, color: CasaPalette.ink, size: 20),
        ),
      ),
    );
  }
}
