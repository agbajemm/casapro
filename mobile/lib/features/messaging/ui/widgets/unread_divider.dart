// UnreadDivider: the "new messages" line drawn above the first message newer
// than the last-read pointer (messaging.md read state). A quiet gold hairline
// with a centered label, never a loud banner.
import 'package:flutter/material.dart';

import '../../../../design/design.dart';

class UnreadDivider extends StatelessWidget {
  const UnreadDivider({super.key});

  @override
  Widget build(BuildContext context) {
    final CasaColors colors = CasaTheme.of(context).colors;
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: CasaSpace.md),
      child: Row(
        children: <Widget>[
          Expanded(child: Divider(color: CasaPalette.goldSoft.withValues(alpha: 0.4), height: 1)),
          Padding(
            padding: const EdgeInsets.symmetric(horizontal: CasaSpace.md),
            child: Text(
              'New messages',
              style: TextStyle(
                fontFamily: CasaFonts.sans,
                fontSize: CasaTextSizes.caption,
                fontWeight: FontWeight.w700,
                color: colors.textSecondary,
              ),
            ),
          ),
          Expanded(child: Divider(color: CasaPalette.goldSoft.withValues(alpha: 0.4), height: 1)),
        ],
      ),
    );
  }
}
