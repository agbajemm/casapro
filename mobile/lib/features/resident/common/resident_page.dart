// A full-page scaffold for resident sub-screens pushed above the tab shell
// (mint a code, ticket detail, wifi cards, etc). Mirrors NotificationsScreen:
// transparent AppBar over the AmbientField, SafeArea body. Root tab frames do
// NOT use this (the shell already paints the ambient field and header).
import 'package:flutter/material.dart';

import '../../../design/design.dart';
import '../profile/text_scale.dart';

class ResidentPage extends StatelessWidget {
  const ResidentPage({
    required this.title,
    required this.body,
    this.actions,
    this.floatingAction,
    this.bottomBar,
    super.key,
  });

  final String title;
  final Widget body;
  final List<Widget>? actions;
  final Widget? floatingAction;
  final Widget? bottomBar;

  @override
  Widget build(BuildContext context) {
    return ResidentTextScaleScope(
      child: Scaffold(
        appBar: AppBar(
          backgroundColor: Colors.transparent,
          title: Text(title),
          actions: actions,
        ),
        extendBodyBehindAppBar: true,
        floatingActionButton: floatingAction,
        bottomNavigationBar: bottomBar,
        body: AmbientField(
          child: SafeArea(child: body),
        ),
      ),
    );
  }
}
