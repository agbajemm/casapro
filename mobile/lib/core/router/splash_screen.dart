// Splash: shown while bootstrap reads secure storage. The router redirects away
// as soon as the auth phase resolves.
import 'package:flutter/material.dart';

import '../../design/design.dart';

class SplashScreen extends StatelessWidget {
  const SplashScreen({super.key});

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      body: AmbientField(
        child: Center(
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: <Widget>[
              Text('CasaPro', style: Theme.of(context).textTheme.displayMedium),
              const SizedBox(height: CasaSpace.lg),
              const SizedBox(
                width: 24,
                height: 24,
                child: CircularProgressIndicator(strokeWidth: 2, color: CasaPalette.gold),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
