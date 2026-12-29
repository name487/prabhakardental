<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Services\ReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use OpenSpout\Common\Entity\Cell\NumericCell;
use OpenSpout\Common\Entity\Cell\StringCell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ReportController extends Controller
{
    public function __construct(private ReportService $reports) {}

    public function index(Request $request): View
    {
        [$from, $to] = $this->range($request, today()->subDays(29));

        return view('reports.index', ['reports' => ReportService::REPORTS, 'from' => $from, 'to' => $to, 'data' => $this->reports->analytics($from, $to)]);
    }

    public function show(Request $request, string $report): View|Response|BinaryFileResponse
    {
        abort_unless(array_key_exists($report, ReportService::REPORTS), 404);
        $default = str_starts_with($report, 'monthly') ? today()->startOfYear() : ($report === 'daily-patients' ? today() : today()->startOfMonth());
        [$from, $to] = $this->range($request, $default, $report === 'follow-ups' ? today()->endOfMonth()->startOfDay() : null);
        $data = $this->reports->build($report, $from, $to);
        $undated = in_array($report, ReportService::UNDATED, true);
        $period = $undated ? 'As on '.today()->format('d M Y') : $from->format('d M Y').' to '.$to->format('d M Y');
        $format = $request->input('format');

        if (in_array($format, ['xlsx', 'pdf'], true)) {
            AuditLog::record('exported', "{$data['title']} exported ({$format}), {$period}");
            $name = $report.'-'.$from->format('Ymd').'-'.$to->format('Ymd');

            return $format === 'xlsx' ? $this->excel($data, $period, "{$name}.xlsx")
                : Pdf::loadView('pdf.report', ['report' => $data, 'period' => $period])->setPaper('a4', count($data['columns']) > 6 ? 'landscape' : 'portrait')->download("{$name}.pdf");
        }

        return view('reports.show', ['key' => $report, 'report' => $data, 'from' => $from, 'to' => $to, 'undated' => $undated, 'period' => $period, 'reports' => ReportService::REPORTS]);
    }

    /** @return array{Carbon, Carbon} */
    private function range(Request $request, Carbon $from, ?Carbon $to = null): array
    {
        $data = $request->validate(['from' => ['nullable', 'date'], 'to' => ['nullable', 'date', 'after_or_equal:from']]);

        return [Carbon::parse($data['from'] ?? $from)->startOfDay(), Carbon::parse($data['to'] ?? $to ?? today())->startOfDay()];
    }

    /** @param array<string, mixed> $report */
    private function excel(array $report, string $period, string $name): BinaryFileResponse
    {
        $file = tempnam(sys_get_temp_dir(), 'dcms');
        $bold = (new Style)->setFontBold();
        // Text is always written as text, so a name beginning with "=" cannot run as a formula.
        $row = fn (array $values, ?Style $style = null) => new Row(array_map(
            fn ($value) => is_int($value) || is_float($value) ? new NumericCell($value, $style ?? new Style) : new StringCell((string) $value, $style ?? new Style), $values,
        ));

        $writer = new Writer;
        $writer->openToFile($file);
        $writer->addRow($row([$report['title']], $bold));
        $writer->addRow($row([$period]));
        $writer->addRow($row(['']));
        $writer->addRow($row($report['columns'], $bold));
        foreach ($report['rows'] as $values) {
            $writer->addRow($row($values));
        }
        if ($report['totals']) {
            $writer->addRow($row($report['totals'], $bold));
        }
        $writer->close();

        return response()->download($file, $name, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'])->deleteFileAfterSend();
    }
}
