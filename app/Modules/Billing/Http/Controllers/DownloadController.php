<?php

namespace App\Modules\Billing\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Billing\Services\ExportService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Serves the short-TTL signed billing exports and receipts (SECURITY.md 10). The
 * signature (verified by the `signed` middleware) is the authorization; files are
 * delivered as attachments with nosniff.
 */
class DownloadController extends Controller
{
    public function show(Request $request, ExportService $exports): Response
    {
        $kind = (string) $request->query('kind', 'invoices');
        $estateId = (int) $request->query('estate');
        $format = $request->query('format') === 'pdf' ? 'pdf' : 'csv';

        $file = $exports->build($kind, $estateId, $format, $request->query());

        return response($file['body'], 200, [
            'Content-Type' => $file['mime'],
            'Content-Disposition' => 'attachment; filename="'.$file['filename'].'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
