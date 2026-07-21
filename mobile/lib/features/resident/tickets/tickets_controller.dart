// TicketsController: the resident's ticket list plus create. Tickets are not
// cached to disk (SECURITY.md F-mobile 11: only badge/wifi/codes are cacheable);
// offline simply shows the honest offline state.
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../api/api_error.dart';
import '../../../core/config/providers.dart';
import '../common/upload_repository.dart';
import 'ticket_models.dart';
import 'tickets_repository.dart';

final ticketsRepositoryProvider = Provider<TicketsRepository>(
  (Ref ref) => TicketsRepository(ref.watch(apiClientProvider)),
);

final uploadRepositoryProvider = Provider<UploadRepository>(
  (Ref ref) => UploadRepository(ref.watch(apiClientProvider)),
);

class TicketsState {
  const TicketsState({this.tickets = const <Ticket>[], this.loading = false, this.error});

  final List<Ticket> tickets;
  final bool loading;
  final ApiErrorCode? error;

  bool get isEmpty => tickets.isEmpty && !loading && error == null;

  TicketsState copyWith({List<Ticket>? tickets, bool? loading, ApiErrorCode? error, bool clearError = false}) {
    return TicketsState(
      tickets: tickets ?? this.tickets,
      loading: loading ?? this.loading,
      error: clearError ? null : (error ?? this.error),
    );
  }
}

class TicketsController extends Notifier<TicketsState> {
  TicketsRepository get _repo => ref.read(ticketsRepositoryProvider);

  @override
  TicketsState build() => const TicketsState();

  Future<void> load() async {
    if (state.loading) return;
    state = state.copyWith(loading: true, clearError: true);
    try {
      final List<Ticket> tickets = await _repo.myTickets();
      state = state.copyWith(tickets: tickets, loading: false, clearError: true);
    } on ApiException catch (e) {
      state = state.copyWith(loading: false, error: e.code);
    }
  }

  Future<Ticket> create({
    required String category,
    required String priority,
    required String title,
    required String description,
    List<String> photoTokens = const <String>[],
  }) async {
    final Ticket ticket = await _repo.create(
      category: category,
      priority: priority,
      title: title,
      description: description,
      photoTokens: photoTokens,
    );
    state = state.copyWith(tickets: <Ticket>[ticket, ...state.tickets]);
    return ticket;
  }
}

final ticketsControllerProvider =
    NotifierProvider<TicketsController, TicketsState>(TicketsController.new);
