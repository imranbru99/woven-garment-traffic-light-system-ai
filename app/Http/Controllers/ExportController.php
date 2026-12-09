<?php

namespace App\Http\Controllers;

use App\Models\Operator;
use App\Services\QrCodeService;
use App\Services\Reports\ExcelExportService;
use App\Services\Reports\ParetoReportService;
use App\Services\Reports\PerformanceReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ExportController extends Controller
{
    public function dailySummaryPdf(
        Request $request,
        PerformanceReportService $performance,
        ParetoReportService $pareto,
    ): Response {
        $user = $request->user();
        abort_unless($user && $user->can('reports.export'), 403);

        $factoryId = (int) ($user->factory_id ?: $request->integer('factory_id'));
        abort_unless($user->canAccessFactory($factoryId), 403);

        $from = (string) $request->query('from', now()->subDays(6)->toDateString());
        $to = (string) $request->query('to', now()->toDateString());

        $pdf = Pdf::loadView('pdf.daily-summary', [
            'factory' => $user->garmentFactory,
            'fromDate' => $from,
            'toDate' => $to,
            'lines' => $performance->linePerformance($factoryId, $from, $to),
            'operators' => $performance->operatorPerformance($factoryId, $from, $to, 15),
            'pareto' => $pareto->topDefects($factoryId, $from, $to),
        ])->setPaper('a4', 'landscape');

        return $pdf->download("tls-summary-{$from}-to-{$to}.pdf");
    }

    public function dailySummaryExcel(
        Request $request,
        PerformanceReportService $performance,
        ExcelExportService $excel,
    ): BinaryFileResponse {
        $user = $request->user();
        abort_unless($user && $user->can('reports.export'), 403);

        $factoryId = (int) ($user->factory_id ?: $request->integer('factory_id'));
        abort_unless($user->canAccessFactory($factoryId), 403);

        $from = (string) $request->query('from', now()->subDays(6)->toDateString());
        $to = (string) $request->query('to', now()->toDateString());

        $lines = $performance->linePerformance($factoryId, $from, $to);

        $rows = $lines->map(fn (array $r): array => [
            $r['line_code'],
            $r['line_name'],
            $r['floor_name'],
            $r['green_count'],
            $r['yellow_count'],
            $r['red_count'],
            $r['endline_checked'],
            $r['dhu'],
            $r['rft_pct'],
            $r['target_qty'],
            $r['actual_qty'],
            $r['efficiency_pct'],
            $r['downtime_minutes'],
        ])->all();

        $path = $excel->createXlsx(
            ['Line Code', 'Line Name', 'Floor', 'Green', 'Yellow', 'Red', 'Endline Checked', 'DHU', 'RFT %', 'Target', 'Actual', 'Efficiency %', 'Downtime (min)'],
            $rows,
            "tls-line-summary-{$from}-{$to}"
        );

        return response()->download($path, "tls-line-summary-{$from}-to-{$to}.xlsx")->deleteFileAfterSend(true);
    }

    public function buyerAuditPdf(
        Request $request,
        int $buyerId,
        PerformanceReportService $performance,
    ): Response {
        $user = $request->user();
        abort_unless($user && $user->can('reports.export'), 403);

        $factoryId = (int) ($user->factory_id ?: $request->integer('factory_id'));
        abort_unless($user->canAccessFactory($factoryId), 403);

        $from = (string) $request->query('from', now()->subDays(29)->toDateString());
        $to = (string) $request->query('to', now()->toDateString());

        $pack = $performance->buyerAuditPack($factoryId, $buyerId, $from, $to);

        $pdf = Pdf::loadView('pdf.buyer-audit', $pack)->setPaper('a4', 'portrait');

        return $pdf->download("buyer-audit-{$pack['buyer']->code}-{$from}-to-{$to}.pdf");
    }

    public function operatorQrCard(Request $request, Operator $operator, QrCodeService $qrCode): Response
    {
        $user = $request->user();
        abort_unless($user && $user->canAccessFactory((int) $operator->factory_id), 403);

        $pdf = Pdf::loadView('pdf.operator-qr-card', [
            'operator' => $operator->load(['defaultLine', 'garmentFactory']),
            'qrDataUri' => $qrCode->svgDataUri($operator->qr_token, 6),
        ])->setPaper([0, 0, 260, 380], 'portrait');

        return $pdf->stream("operator-qr-{$operator->employee_code}.pdf");
    }
}
