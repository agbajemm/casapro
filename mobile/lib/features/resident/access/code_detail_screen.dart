// A single access code: its QR, digits, window and a revoke action (an access
// action, so it is behind a confirmation step). Revoke voids remaining uses
// immediately (access.md 2.1).
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../api/api_error.dart';
import '../../../design/design.dart';
import '../common/confirm_sheet.dart';
import '../common/formatting.dart';
import '../common/qr_view.dart';
import '../common/resident_page.dart';
import 'access_controller.dart';
import 'access_models.dart';

class CodeDetailScreen extends ConsumerWidget {
  const CodeDetailScreen({required this.codeId, super.key});

  final int codeId;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final AccessState state = ref.watch(accessControllerProvider);
    final AccessCode? code = state.codes.where((AccessCode c) => c.id == codeId).firstOrNull;
    final CasaColors colors = CasaTheme.of(context).colors;

    if (code == null) {
      return const ResidentPage(
        title: 'Visitor code',
        body: Center(child: Text('This code is no longer available.')),
      );
    }

    Future<void> revoke() async {
      final bool ok = await showConfirmSheet(
        context,
        title: 'Revoke this code',
        message: 'The gate will stop accepting ${code.code} right away. This cannot be undone.',
        confirmLabel: 'Revoke code',
        confirmVariant: CasaButtonVariant.destructive,
      );
      if (!ok) return;
      try {
        await ref.read(accessControllerProvider.notifier).revoke(code.id);
        if (context.mounted) Navigator.of(context).pop();
      } on ApiException catch (e) {
        if (context.mounted) {
          ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.message)));
        }
      }
    }

    return ResidentPage(
      title: code.visitorName ?? 'Visitor code',
      body: ListView(
        padding: const EdgeInsets.all(CasaSpace.lg),
        children: <Widget>[
          Center(
            child: Text(
              code.code,
              style: const TextStyle(
                fontFamily: CasaFonts.mono,
                fontSize: 40,
                letterSpacing: 8,
                color: CasaPalette.goldSoft,
              ),
            ),
          ),
          const SizedBox(height: CasaSpace.md),
          Center(child: StatusChip(
            status: code.isActive ? CasaStatus.positive : CasaStatus.neutral,
            label: code.isActive ? 'Active' : _titleCase(code.status),
          )),
          const SizedBox(height: CasaSpace.xl),
          if (code.qrToken != null)
            Center(child: QrView(payload: code.qrToken!, caption: 'Gate can scan this')),
          const SizedBox(height: CasaSpace.xl),
          GlassPanel(
            tier: GlassTier.tier1,
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: <Widget>[
                _row('Type', accessTypeLabel(code.type), colors),
                if (code.unitLabel != null) _row('Unit', code.unitLabel!, colors),
                _row('Uses', code.maxUses == null ? '${code.uses}' : '${code.uses} of ${code.maxUses}', colors),
                if (code.window?.startsAt != null)
                  _row('From', formatLocalDateTime(code.window!.startsAt), colors),
                if (code.window?.endsAt != null)
                  _row('Until', formatLocalDateTime(code.window!.endsAt), colors),
              ],
            ),
          ),
          const SizedBox(height: CasaSpace.xl),
          if (code.isActive)
            CasaButton(
              label: 'Revoke code',
              variant: CasaButtonVariant.destructive,
              icon: Icons.block,
              onPressed: revoke,
            ),
        ],
      ),
    );
  }

  Widget _row(String label, String value, CasaColors colors) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 6),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: <Widget>[
          SizedBox(
            width: 84,
            child: Text(label, style: TextStyle(color: colors.textSecondary, fontSize: CasaTextSizes.caption)),
          ),
          Expanded(
            child: Text(value, style: TextStyle(color: colors.textPrimary, fontSize: CasaTextSizes.bodySmall)),
          ),
        ],
      ),
    );
  }
}

String _titleCase(String s) => s.isEmpty ? s : '${s[0].toUpperCase()}${s.substring(1)}';
