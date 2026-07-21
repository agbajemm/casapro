// Shared loading / empty / error / offline presentation for resident surfaces.
// Every screen designs all four states (F2 law, SYNTHESIS 2.5): no silent stale
// reads, no full-page spinners (skeletons instead), offline is a designed state.
import 'package:flutter/material.dart';

import '../../../api/api_error.dart';
import '../../../design/design.dart';

/// A centered message block used for empty, error and offline states. Never a
/// dead end: an optional action is offered (retry, primary next step).
class ResidentMessageState extends StatelessWidget {
  const ResidentMessageState({
    required this.icon,
    required this.title,
    required this.message,
    this.actionLabel,
    this.onAction,
    super.key,
  });

  final IconData icon;
  final String title;
  final String message;
  final String? actionLabel;
  final VoidCallback? onAction;

  @override
  Widget build(BuildContext context) {
    final CasaColors colors = CasaTheme.of(context).colors;
    return Center(
      child: Padding(
        padding: const EdgeInsets.all(CasaSpace.xl),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: <Widget>[
            Icon(icon, size: 40, color: colors.textSecondary),
            const SizedBox(height: CasaSpace.md),
            Text(title, textAlign: TextAlign.center, style: Theme.of(context).textTheme.titleLarge),
            const SizedBox(height: CasaSpace.xs),
            Text(
              message,
              textAlign: TextAlign.center,
              style: TextStyle(color: colors.textSecondary, fontSize: CasaTextSizes.bodySmall),
            ),
            if (actionLabel != null && onAction != null) ...<Widget>[
              const SizedBox(height: CasaSpace.lg),
              CasaButton(
                label: actionLabel!,
                variant: CasaButtonVariant.ghost,
                expand: false,
                onPressed: onAction,
              ),
            ],
          ],
        ),
      ),
    );
  }
}

/// Maps a canonical error code to honest resident copy plus an offer to retry.
class ResidentErrorState extends StatelessWidget {
  const ResidentErrorState({required this.code, this.onRetry, super.key});

  final ApiErrorCode code;
  final VoidCallback? onRetry;

  @override
  Widget build(BuildContext context) {
    switch (code) {
      case ApiErrorCode.offline:
        return ResidentMessageState(
          icon: Icons.wifi_off,
          title: 'You are offline',
          message: 'We will load this the moment you reconnect.',
          actionLabel: onRetry == null ? null : 'Try again',
          onAction: onRetry,
        );
      case ApiErrorCode.forbidden:
        return const ResidentMessageState(
          icon: Icons.lock_outline,
          title: 'Not available to you',
          message: 'This belongs to another unit or estate. Switch estate if that is not right.',
        );
      case ApiErrorCode.notFound:
        return ResidentMessageState(
          icon: Icons.search_off,
          title: 'Nothing here',
          message: 'We could not find this. It may have been removed.',
          actionLabel: onRetry == null ? null : 'Try again',
          onAction: onRetry,
        );
      case ApiErrorCode.throttled:
        return ResidentMessageState(
          icon: Icons.hourglass_empty,
          title: 'Slow down a moment',
          message: 'Too many tries in a row. Give it a few seconds and try again.',
          actionLabel: onRetry == null ? null : 'Try again',
          onAction: onRetry,
        );
      default:
        return ResidentMessageState(
          icon: Icons.error_outline,
          title: 'Something went wrong',
          message: 'We could not load this just now. Please try again.',
          actionLabel: onRetry == null ? null : 'Try again',
          onAction: onRetry,
        );
    }
  }
}

/// A stack of skeleton cards for list loading.
class ResidentListSkeleton extends StatelessWidget {
  const ResidentListSkeleton({this.count = 4, this.height = 84, super.key});

  final int count;
  final double height;

  @override
  Widget build(BuildContext context) {
    return ListView.separated(
      padding: const EdgeInsets.all(CasaSpace.lg),
      itemCount: count,
      separatorBuilder: (_, _) => const SizedBox(height: CasaSpace.md),
      itemBuilder: (_, _) => Skeleton(height: height, radius: 16),
    );
  }
}

/// A subtle "last synced / last valid as of" stamp for honest offline reads.
class SyncStamp extends StatelessWidget {
  const SyncStamp({required this.label, this.warn = false, super.key});

  final String label;

  /// When true, renders in caution amber (stale / offline cache).
  final bool warn;

  @override
  Widget build(BuildContext context) {
    final CasaColors colors = CasaTheme.of(context).colors;
    return Row(
      mainAxisSize: MainAxisSize.min,
      children: <Widget>[
        Icon(
          warn ? Icons.schedule : Icons.verified_outlined,
          size: 13,
          color: warn ? CasaPalette.amber : colors.textSecondary,
        ),
        const SizedBox(width: 6),
        Text(
          label,
          style: TextStyle(
            color: warn ? CasaPalette.amber : colors.textSecondary,
            fontSize: CasaTextSizes.caption,
          ),
        ),
      ],
    );
  }
}
