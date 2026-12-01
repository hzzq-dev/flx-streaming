<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

class CspReportController
{
    public function __invoke(Request $request): Response
    {
        $raw = $request->getContent();

        if ($raw === '' || strlen($raw) > 8192) {
            return response()->noContent();
        }

        $decoded = json_decode($raw, true);
        if (! is_array($decoded)) {
            return response()->noContent();
        }

        $report = $decoded['csp-report'] ?? $decoded;
        if (! is_array($report)) {
            return response()->noContent();
        }

        Log::build([
            'driver' => 'daily',
            'path' => storage_path('logs/csp.log'),
            'days' => 14,
        ])->warning('CSP violation', [
            'document_uri' => $report['document-uri'] ?? null,
            'effective_directive' => $report['effective-directive'] ?? null,
            'violated_directive' => $report['violated-directive'] ?? null,
            'blocked_uri' => $report['blocked-uri'] ?? null,
            'source_file' => $report['source-file'] ?? null,
            'line_number' => $report['line-number'] ?? null,
            'ip' => $request->ip(),
        ]);

        return response()->noContent();
    }
}
