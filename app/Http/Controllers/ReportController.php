<?php

namespace App\Http\Controllers;

use App\Services\ReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(private readonly ReportService $reports)
    {
    }

    /** GET /api/staff/reports/{code}  (r1 | r2 | r3) */
    public function show(Request $request, string $code): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Report loaded.',
            'data' => $this->reports->run($code, $this->filters($request)),
        ]);
    }

    /** GET /api/staff/reports/{code}/export  → CSV */
    public function export(Request $request, string $code): StreamedResponse
    {
        $report = $this->reports->run($code, $this->filters($request));
        $filename = 'report-' . $report['code'] . '-' . now()->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($report) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM ដើម្បីឱ្យ Excel អានអក្សរខ្មែរត្រូវ

            fputcsv($out, array_map(fn ($c) => $this->csvCell($c['label']), $report['columns']));
            foreach ($report['rows'] as $row) {
                fputcsv($out, array_map(fn ($c) => $this->csvCell($row[$c['key']] ?? ''), $report['columns']));
            }
            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'no-store',
        ]);
    }

    private function filters(Request $request): array
    {
        return [
            'lang' => $request->query('lang') === 'km' ? 'km' : 'en',
            'threshold' => $request->query('threshold'),
        ];
    }

    /** ការពារ CSV injection ក្នុង Excel (ក្រឡាចាប់ផ្តើមដោយ = + - @) */
    private function csvCell(mixed $value): mixed
    {
        if (is_string($value) && $value !== '' && in_array($value[0], ['=', '+', '-', '@'], true)) {
            return "'" . $value;
        }

        return $value;
    }
}
