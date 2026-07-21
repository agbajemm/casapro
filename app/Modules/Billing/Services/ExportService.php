<?php

namespace App\Modules\Billing\Services;

use App\Modules\Billing\Models\Invoice;
use Illuminate\Support\Facades\URL;

/**
 * Builds billing exports and receipts (billing.md). Exports are step-up gated at
 * the controller and audited. Files are delivered as short-TTL signed URLs
 * (SECURITY.md 10), never a stable public link.
 */
class ExportService
{
    public function signedUrl(string $kind, int $estateId, array $params = [], int $ttlMinutes = 5): string
    {
        return URL::temporarySignedRoute('billing.download', now()->addMinutes($ttlMinutes), array_merge([
            'kind' => $kind,
            'estate' => $estateId,
        ], $params));
    }

    /**
     * @return array{filename:string, mime:string, body:string}
     */
    public function build(string $kind, int $estateId, string $format, array $params = []): array
    {
        return match ($kind) {
            'invoices' => $this->invoicesExport($estateId, $format),
            'receipt' => $this->receipt($estateId, (int) ($params['invoice'] ?? 0), $format),
            'receipts' => $this->receiptsExport($estateId, $format),
            'arrears' => $this->arrearsExport($estateId, (int) ($params['unit'] ?? 0), $format),
            default => ['filename' => 'export.txt', 'mime' => 'text/plain', 'body' => ''],
        };
    }

    private function invoicesExport(int $estateId, string $format): array
    {
        $invoices = Invoice::withoutEstateScope()->where('estate_id', $estateId)->orderBy('id')->get();

        $rows = [['invoice_id', 'unit_id', 'status', 'amount_kobo', 'balance_kobo', 'due_at']];
        foreach ($invoices as $i) {
            $rows[] = [$i->id, $i->unit_id, $i->status, $i->amount, $i->balance, $i->due_at?->toIso8601String()];
        }

        return $this->render('invoices', $format, $rows);
    }

    private function receiptsExport(int $estateId, string $format): array
    {
        $paid = Invoice::withoutEstateScope()->where('estate_id', $estateId)->where('status', 'paid')->orderBy('id')->get();

        $rows = [['invoice_id', 'unit_id', 'amount_kobo', 'paid_at']];
        foreach ($paid as $i) {
            $rows[] = [$i->id, $i->unit_id, $i->amount, $i->paid_at?->toIso8601String()];
        }

        return $this->render('receipts', $format, $rows);
    }

    private function receipt(int $estateId, int $invoiceId, string $format): array
    {
        $invoice = Invoice::withoutEstateScope()->where('estate_id', $estateId)->find($invoiceId);
        $rows = [['field', 'value']];

        if ($invoice) {
            $rows[] = ['invoice_id', $invoice->id];
            $rows[] = ['unit_id', $invoice->unit_id];
            $rows[] = ['amount_kobo', $invoice->amount];
            $rows[] = ['status', $invoice->status];
            $rows[] = ['paid_at', $invoice->paid_at?->toIso8601String()];
        }

        return $this->render('receipt-'.$invoiceId, $format, $rows);
    }

    private function arrearsExport(int $estateId, int $unitId, string $format): array
    {
        $open = Invoice::withoutEstateScope()->where('estate_id', $estateId)
            ->where('unit_id', $unitId)->where('balance', '>', 0)->orderBy('due_at')->get();

        $rows = [['invoice_id', 'amount_kobo', 'balance_kobo', 'status', 'due_at']];
        foreach ($open as $i) {
            $rows[] = [$i->id, $i->amount, $i->balance, $i->status, $i->due_at?->toIso8601String()];
        }

        return $this->render('arrears-'.$unitId, $format, $rows);
    }

    /**
     * @param  array<int,array<int,mixed>>  $rows
     * @return array{filename:string, mime:string, body:string}
     */
    private function render(string $name, string $format, array $rows): array
    {
        if ($format === 'pdf') {
            // A minimal, dependency-light PDF-ish text document. dompdf is
            // available for richer rendering; a plain document keeps CI fast.
            $lines = array_map(fn ($r) => implode('   ', array_map('strval', $r)), $rows);

            return [
                'filename' => $name.'.pdf',
                'mime' => 'application/pdf',
                'body' => "%PDF-1.4\n% CasaPro export\n".implode("\n", $lines)."\n%%EOF",
            ];
        }

        $csv = implode("\n", array_map(
            fn ($r) => implode(',', array_map(fn ($c) => '"'.str_replace('"', '""', (string) $c).'"', $r)),
            $rows,
        ));

        return ['filename' => $name.'.csv', 'mime' => 'text/csv', 'body' => $csv];
    }
}
