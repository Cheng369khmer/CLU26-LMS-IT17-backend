<?php

namespace App\Http\Controllers;

use App\Services\ReportService;
use Illuminate\Http\Request;
use Spatie\Browsershot\Browsershot;

class ReportController extends Controller
{
    public function __construct(private ReportService $reports) {}

    public function categories()
    {
        return response()->json($this->reports->categories());
    }

    public function show(Request $request, string $code)
    {
        return response()->json($this->reports->build($code, $this->params($request)));
    }

    public function csv(Request $request, string $code)
    {
        $report = $this->reports->build($code, $this->params($request));

        return response()->streamDownload(function () use ($report) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM so Excel reads Khmer correctly
            $put = fn (array $line) => fputcsv($out, array_map($this->safe(...), $line), ',', '"', '');

            $put(['No.', ...array_column($report['columns'], 'label')]);
            foreach ($report['rows'] as $i => $row) {
                $put([$i + 1, ...array_map(fn ($c) => $row[$c['key']], $report['columns'])]);
            }
            fclose($out);
        }, "$code.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function pdf(Request $request, string $code)
    {
        $report = $this->reports->build($code, $this->params($request));

        $pdf = Browsershot::html(view('reports.pdf', compact('report'))->render())
            ->format('A4')
            ->landscape($code !== 'r2')
            ->margins(12, 10, 12, 10)
            ->showBackground()
            ->pdf();

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "attachment; filename=\"$code.pdf\"",
        ]);
    }

    private function params(Request $request): array
    {
        return $request->validate([
            'lang' => 'nullable|in:en,km',
            'threshold' => 'nullable|integer|min:0|max:1000',
            'q' => 'nullable|string|max:100',
            'category_id' => 'nullable|integer',
            'sort' => 'nullable|string|max:30',
            'dir' => 'nullable|in:asc,desc',
        ]);
    }

    /** Stops spreadsheet formula injection. */
    private function safe(mixed $v): string
    {
        $v = (string) $v;

        return preg_match('/^[=+\-@\t\r]/', $v) ? "'" . $v : $v;
    }
}