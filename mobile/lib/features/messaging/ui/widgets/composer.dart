// Composer: the blurred tier-2 input bar (SYNTHESIS 2.2: the Composer is one of
// the two surfaces that blur). Carries the @name autocomplete popover (co-members
// only, via the injected search), structured mention tracking, the reply preview,
// an attachment affordance, and the @everyone control which is admin-gated and
// INVISIBLE to non-admins (SYNTHESIS 2.4). Selected mentions are converted to the
// structured `@[id]` body form on send so authorship cannot be spoofed.
import 'dart:async';

import 'package:flutter/material.dart';

import '../../../../design/design.dart';
import '../../models/channel.dart';

/// A picked mention: the co-member id and the display token inserted into text.
class _PickedMention {
  const _PickedMention({required this.userId, required this.display});
  final int userId;
  final String display; // e.g. "@Ada O."
}

class Composer extends StatefulWidget {
  const Composer({
    required this.amChannelAdmin,
    required this.searchMembers,
    required this.onSend,
    this.replyingTo,
    this.onCancelReply,
    this.slowModeSeconds = 0,
    this.enabled = true,
    super.key,
  });

  final bool amChannelAdmin;

  /// Co-member autocomplete (channel-scoped). A non-member 403 upstream never
  /// reaches here (the whole channel is denied first).
  final Future<List<ChannelMember>> Function(String query) searchMembers;

  /// Emits the composed body, the structured mention ids, and the @everyone flag.
  final void Function({required String body, required List<int> mentionIds, required bool everyone})
      onSend;

  /// The message being replied to (author + snippet), shown as a preview.
  final ({String author, String snippet})? replyingTo;
  final VoidCallback? onCancelReply;
  final int slowModeSeconds;
  final bool enabled;

  @override
  State<Composer> createState() => _ComposerState();
}

class _ComposerState extends State<Composer> {
  final TextEditingController _controller = TextEditingController();
  final FocusNode _focus = FocusNode();
  final List<_PickedMention> _picked = <_PickedMention>[];

  List<ChannelMember> _suggestions = <ChannelMember>[];
  bool _everyoneMatch = false;
  String? _activeQuery;
  Timer? _debounce;

  @override
  void dispose() {
    _debounce?.cancel();
    _controller.dispose();
    _focus.dispose();
    super.dispose();
  }

  // The active `@query` fragment ending at the caret, if any.
  String? _activeMentionQuery() {
    final TextEditingValue v = _controller.value;
    final int caret = v.selection.baseOffset;
    if (caret < 0) return null;
    final String upToCaret = v.text.substring(0, caret);
    final int at = upToCaret.lastIndexOf('@');
    if (at == -1) return null;
    final String frag = upToCaret.substring(at + 1);
    // A mention query has no whitespace (spaces close the token).
    if (frag.contains(RegExp(r'\s'))) return null;
    return frag;
  }

  void _onChanged(String _) {
    final String? query = _activeMentionQuery();
    setState(() => _activeQuery = query);
    _debounce?.cancel();
    if (query == null) {
      setState(() {
        _suggestions = <ChannelMember>[];
        _everyoneMatch = false;
      });
      return;
    }
    _debounce = Timer(const Duration(milliseconds: 180), () => _runSearch(query));
  }

  Future<void> _runSearch(String query) async {
    // @everyone is admin-gated AND invisible to non-admins in the composer.
    final bool everyone = widget.amChannelAdmin && 'everyone'.startsWith(query.toLowerCase());
    List<ChannelMember> members = <ChannelMember>[];
    try {
      members = await widget.searchMembers(query);
    } catch (_) {
      members = <ChannelMember>[];
    }
    if (!mounted || _activeMentionQuery() != query) return;
    setState(() {
      _suggestions = members;
      _everyoneMatch = everyone;
    });
  }

  void _insertMention({required String display, required int? userId}) {
    final TextEditingValue v = _controller.value;
    final int caret = v.selection.baseOffset;
    final String upToCaret = v.text.substring(0, caret);
    final int at = upToCaret.lastIndexOf('@');
    if (at == -1) return;
    final String before = v.text.substring(0, at);
    final String after = v.text.substring(caret);
    final String token = '$display ';
    final String next = '$before$token$after';
    _controller.value = TextEditingValue(
      text: next,
      selection: TextSelection.collapsed(offset: (before + token).length),
    );
    if (userId != null) {
      _picked.add(_PickedMention(userId: userId, display: display));
    }
    setState(() {
      _activeQuery = null;
      _suggestions = <ChannelMember>[];
      _everyoneMatch = false;
    });
  }

  void _send() {
    final String raw = _controller.text.trim();
    if (raw.isEmpty) return;

    // Build the structured body: replace each picked "@Display" with "@[id]".
    String body = raw;
    final List<int> ids = <int>[];
    for (final _PickedMention p in _picked) {
      if (body.contains(p.display)) {
        body = body.replaceFirst(p.display, '@[${p.userId}]');
        ids.add(p.userId);
      }
    }
    final bool everyone = widget.amChannelAdmin && body.contains('@everyone');

    widget.onSend(body: body, mentionIds: ids, everyone: everyone);
    _controller.clear();
    _picked.clear();
    setState(() {
      _activeQuery = null;
      _suggestions = <ChannelMember>[];
      _everyoneMatch = false;
    });
  }

  @override
  Widget build(BuildContext context) {
    final CasaColors colors = CasaTheme.of(context).colors;
    final bool showPopover = _activeQuery != null && (_suggestions.isNotEmpty || _everyoneMatch);

    return Column(
      mainAxisSize: MainAxisSize.min,
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: <Widget>[
        if (showPopover) _popover(colors),
        GlassPanel(
          tier: GlassTier.tier2,
          liveBlur: true,
          padding: const EdgeInsets.fromLTRB(CasaSpace.md, CasaSpace.sm, CasaSpace.md, CasaSpace.sm),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: <Widget>[
              if (widget.replyingTo != null) _replyPreview(colors),
              Row(
                crossAxisAlignment: CrossAxisAlignment.end,
                children: <Widget>[
                  IconButton(
                    icon: Icon(Icons.add_photo_alternate_outlined, color: colors.textSecondary),
                    tooltip: 'Attach',
                    onPressed: widget.enabled ? _onAttach : null,
                  ),
                  Expanded(
                    child: TextField(
                      controller: _controller,
                      focusNode: _focus,
                      enabled: widget.enabled,
                      minLines: 1,
                      maxLines: 5,
                      maxLength: 4000,
                      onChanged: _onChanged,
                      textInputAction: TextInputAction.newline,
                      style: TextStyle(
                        fontFamily: CasaFonts.sans,
                        fontSize: CasaTextSizes.bodySmall,
                        color: colors.textPrimary,
                      ),
                      decoration: InputDecoration(
                        counterText: '',
                        isDense: true,
                        border: InputBorder.none,
                        hintText: widget.slowModeSeconds > 0
                            ? 'Slow mode on. Write a message'
                            : 'Write a message',
                        hintStyle: TextStyle(color: colors.textSecondary),
                      ),
                    ),
                  ),
                  _SendButton(enabled: widget.enabled, onTap: _send),
                ],
              ),
            ],
          ),
        ),
      ],
    );
  }

  void _onAttach() {
    // Attachments ride the existing two-step upload pipeline (CONVENTIONS File
    // uploads). The uploader token flow is not part of the F4 text surface; this
    // affordance is present and honestly disabled until the uploader lands.
    ScaffoldMessenger.of(context).showSnackBar(
      const SnackBar(content: Text('Photo and file sharing is coming soon.')),
    );
  }

  Widget _popover(CasaColors colors) {
    return Padding(
      padding: const EdgeInsets.only(bottom: CasaSpace.sm),
      child: GlassPanel(
        tier: GlassTier.tier2,
        padding: const EdgeInsets.symmetric(vertical: CasaSpace.xs),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: <Widget>[
            if (_everyoneMatch)
              _MentionRow(
                title: '@everyone',
                subtitle: 'Notify everyone in this channel',
                icon: Icons.campaign_outlined,
                onTap: () => _insertMention(display: '@everyone', userId: null),
              ),
            for (final ChannelMember member in _suggestions)
              _MentionRow(
                title: member.name,
                subtitle: member.unit == null ? 'Member' : 'Unit ${member.unit}',
                icon: Icons.person_outline,
                onTap: () => _insertMention(display: '@${member.name}', userId: member.userId),
              ),
          ],
        ),
      ),
    );
  }

  Widget _replyPreview(CasaColors colors) {
    return Container(
      margin: const EdgeInsets.only(bottom: CasaSpace.xs),
      padding: const EdgeInsets.symmetric(horizontal: CasaSpace.sm, vertical: CasaSpace.xs),
      decoration: BoxDecoration(
        color: colors.fillInset,
        borderRadius: BorderRadius.circular(10),
        border: Border(left: BorderSide(color: CasaPalette.goldSoft.withValues(alpha: 0.6), width: 3)),
      ),
      child: Row(
        children: <Widget>[
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              mainAxisSize: MainAxisSize.min,
              children: <Widget>[
                Text(
                  'Replying to ${widget.replyingTo!.author}',
                  style: TextStyle(
                    fontSize: CasaTextSizes.caption,
                    fontWeight: FontWeight.w700,
                    color: colors.textSecondary,
                  ),
                ),
                Text(
                  widget.replyingTo!.snippet,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: TextStyle(fontSize: CasaTextSizes.caption, color: colors.textSecondary),
                ),
              ],
            ),
          ),
          IconButton(
            icon: Icon(Icons.close, size: 18, color: colors.textSecondary),
            onPressed: widget.onCancelReply,
          ),
        ],
      ),
    );
  }
}

class _MentionRow extends StatelessWidget {
  const _MentionRow({required this.title, required this.subtitle, required this.icon, required this.onTap});

  final String title;
  final String subtitle;
  final IconData icon;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final CasaColors colors = CasaTheme.of(context).colors;
    return InkWell(
      onTap: onTap,
      child: Padding(
        padding: const EdgeInsets.symmetric(horizontal: CasaSpace.md, vertical: CasaSpace.sm),
        child: Row(
          children: <Widget>[
            Icon(icon, size: 18, color: colors.textSecondary),
            const SizedBox(width: CasaSpace.sm),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                mainAxisSize: MainAxisSize.min,
                children: <Widget>[
                  Text(
                    title,
                    style: TextStyle(
                      fontFamily: CasaFonts.sans,
                      fontSize: CasaTextSizes.bodySmall,
                      fontWeight: FontWeight.w600,
                      color: colors.textPrimary,
                    ),
                  ),
                  Text(
                    subtitle,
                    style: TextStyle(fontSize: CasaTextSizes.caption, color: colors.textSecondary),
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _SendButton extends StatelessWidget {
  const _SendButton({required this.enabled, required this.onTap});

  final bool enabled;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.only(left: CasaSpace.xs, bottom: 2),
      child: Material(
        color: enabled ? CasaPalette.gold : CasaPalette.gold.withValues(alpha: 0.4),
        shape: const CircleBorder(),
        child: InkWell(
          customBorder: const CircleBorder(),
          onTap: enabled ? onTap : null,
          child: const Padding(
            padding: EdgeInsets.all(9),
            child: Icon(Icons.send_rounded, size: 20, color: CasaPalette.ink),
          ),
        ),
      ),
    );
  }
}
