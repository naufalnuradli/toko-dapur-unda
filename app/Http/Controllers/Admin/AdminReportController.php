<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminReportController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $viewData = $this->resolveReportData($request, paginate: true);

        if ($request->ajax() || $request->boolean('partial')) {
            return response()->json([
                'summaryHtml' => view('admin.reports.partials.summary-cards', $viewData)->render(),
                'tableHtml' => view('admin.reports.partials.transactions-table', $viewData)->render(),
                'periodLabel' => $viewData['periodLabel'],
                'activePeriod' => $viewData['activePeriod'],
                'startDate' => $viewData['startDate'] ?? '',
                'endDate' => $viewData['endDate'] ?? '',
                'pdfUrl' => route('admin.reports.export.pdf', $viewData['exportQuery']),
                'excelUrl' => route('admin.reports.export.excel', $viewData['exportQuery']),
                'csvUrl' => route('admin.reports.export.excel', $viewData['exportQuery']),
            ]);
        }

        return view('admin.reports.index', $viewData);
    }

    public function exportPdf(Request $request): Response
    {
        $data = $this->resolveReportData($request, paginate: false);
        $data['printedAt'] = CarbonImmutable::now('Asia/Jakarta')->locale('id')->translatedFormat('d F Y, H:i').' WIB';

        $pdf = Pdf::loadView('admin.reports.pdf', $data)
            ->setPaper('a4', 'portrait');

        $slug = $this->exportFileSlug($data);

        return $pdf->download("laporan-penjualan-dapur-unda-{$slug}.pdf");
    }

    public function exportExcel(Request $request): StreamedResponse
    {
        $data = $this->resolveReportData($request, paginate: false);
        $printedAt = CarbonImmutable::now('Asia/Jakarta')->locale('id')->translatedFormat('d F Y, H:i').' WIB';
        $slug = $this->exportFileSlug($data);
        $filename = "Laporan-Penjualan-Dapur-Unda-{$slug}.xlsx";

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Laporan Penjualan');

        // Row 1: Main Title (A1:F1 merged)
        $sheet->mergeCells('A1:F1');
        $sheet->setCellValue('A1', 'LAPORAN PENJUALAN - TOKO DAPUR UNDA');
        $sheet->getStyle('A1')->applyFromArray([
            'font' => [
                'bold' => true,
                'size' => 14,
                'color' => ['rgb' => '7F2500'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(28);

        // Row 2: Subtitle (A2:F2 merged)
        $sheet->mergeCells('A2:F2');
        $sheet->setCellValue(
            'A2',
            "Periode: {$data['periodLabel']} | Metode Pembayaran: {$data['paymentMethodFilterLabel']} | Dicetak: {$printedAt}"
        );
        $sheet->getStyle('A2')->applyFromArray([
            'font' => [
                'italic' => true,
                'size' => 10,
                'color' => ['rgb' => '57423B'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ]);
        $sheet->getRowDimension(2)->setRowHeight(20);
        $sheet->getRowDimension(3)->setRowHeight(10);

        // Row 4-5: Summary Box
        $sheet->mergeCells('A4:B4');
        $sheet->mergeCells('D4:E4');
        $sheet->mergeCells('A5:B5');
        $sheet->mergeCells('D5:E5');

        $sheet->setCellValue('A4', 'Total Pendapatan');
        $sheet->setCellValue('C4', 'Jumlah Transaksi');
        $sheet->setCellValue('D4', 'Pembayaran Online');
        $sheet->setCellValue('F4', 'Pembayaran Tunai');

        $sheet->getStyle('A4:F4')->applyFromArray([
            'font' => [
                'bold' => true,
                'size' => 9.5,
                'color' => ['rgb' => '7F2500'],
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'FFF8F6'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => 'EDD2C7'],
                ],
            ],
        ]);
        $sheet->getRowDimension(4)->setRowHeight(20);

        $sheet->setCellValue('A5', (int) $data['totalRevenue']);
        $sheet->setCellValue('C5', (int) $data['transactionCount']);
        $sheet->setCellValue('D5', (int) $data['onlineRevenue']);
        $sheet->setCellValue('F5', (int) $data['cashRevenue']);

        $sheet->getStyle('A5:F5')->applyFromArray([
            'font' => [
                'bold' => true,
                'size' => 11,
                'color' => ['rgb' => '271811'],
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'FFFFFF'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => 'EDD2C7'],
                ],
            ],
        ]);
        $sheet->getStyle('A5')->getNumberFormat()->setFormatCode('"Rp "#,##0');
        $sheet->getStyle('C5')->getNumberFormat()->setFormatCode('#,##0" Transaksi"');
        $sheet->getStyle('D5')->getNumberFormat()->setFormatCode('"Rp "#,##0');
        $sheet->getStyle('F5')->getNumberFormat()->setFormatCode('"Rp "#,##0');
        $sheet->getRowDimension(5)->setRowHeight(24);
        $sheet->getRowDimension(6)->setRowHeight(12);

        // Row 7: Table Header
        $headerRow = 7;
        $sheet->setCellValue("A{$headerRow}", 'No.');
        $sheet->setCellValue("B{$headerRow}", 'No. Pesanan');
        $sheet->setCellValue("C{$headerRow}", 'Tanggal & Waktu');
        $sheet->setCellValue("D{$headerRow}", 'Customer');
        $sheet->setCellValue("E{$headerRow}", 'Metode Bayar');
        $sheet->setCellValue("F{$headerRow}", 'Total');

        $sheet->getStyle("A{$headerRow}:F{$headerRow}")->applyFromArray([
            'font' => [
                'bold' => true,
                'size' => 10.5,
                'color' => ['rgb' => 'FFFFFF'],
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '7F2500'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => '7F2500'],
                ],
            ],
        ]);
        $sheet->getRowDimension($headerRow)->setRowHeight(26);

        // Rows 8+: Transaction Data
        $row = 8;
        if ($data['orders']->isEmpty()) {
            $sheet->mergeCells("A{$row}:F{$row}");
            $sheet->setCellValue("A{$row}", 'Belum ada transaksi pada periode ini.');
            $sheet->getStyle("A{$row}:F{$row}")->applyFromArray([
                'font' => [
                    'italic' => true,
                    'color' => ['rgb' => '705B53'],
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER,
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => ['rgb' => 'EDD2C7'],
                    ],
                ],
            ]);
            $sheet->getRowDimension($row)->setRowHeight(24);
            $row++;
        } else {
            foreach ($data['orders'] as $index => $order) {
                $createdAtWib = $order->created_at->timezone('Asia/Jakarta');
                $orderCode = '#ORD-'.$createdAtWib->format('Ym').'-'.str_pad((string) $order->id, 4, '0', STR_PAD_LEFT);
                $methodLabel = $data['paymentMethodLabels'][$order->payment_method] ?? $order->payment_method;

                $sheet->setCellValue("A{$row}", $index + 1);
                $sheet->setCellValue("B{$row}", $orderCode);
                $sheet->setCellValue("C{$row}", $createdAtWib->format('d/m/Y H:i').' WIB');
                $sheet->setCellValue("D{$row}", $order->customer_name);
                $sheet->setCellValue("E{$row}", $methodLabel);
                $sheet->setCellValue("F{$row}", (int) $order->total_amount);

                $rowFill = $index % 2 === 1 ? 'FFFDFC' : 'FFFFFF';
                $sheet->getStyle("A{$row}:F{$row}")->applyFromArray([
                    'font' => [
                        'size' => 10,
                        'color' => ['rgb' => '271811'],
                    ],
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => $rowFill],
                    ],
                    'alignment' => [
                        'vertical' => Alignment::VERTICAL_CENTER,
                    ],
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => Border::BORDER_THIN,
                            'color' => ['rgb' => 'EDD2C7'],
                        ],
                    ],
                ]);
                $sheet->getStyle("A{$row}:C{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("D{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
                $sheet->getStyle("E{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("F{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                $sheet->getStyle("F{$row}")->getNumberFormat()->setFormatCode('"Rp "#,##0');
                $sheet->getRowDimension($row)->setRowHeight(22);

                $row++;
            }
        }

        // Grand Total Row
        $grandTotalRow = $row;
        $sheet->mergeCells("A{$grandTotalRow}:E{$grandTotalRow}");
        $sheet->setCellValue("A{$grandTotalRow}", 'GRAND TOTAL PENDAPATAN');
        $sheet->setCellValue("F{$grandTotalRow}", (int) $data['totalRevenue']);

        $sheet->getStyle("A{$grandTotalRow}:F{$grandTotalRow}")->applyFromArray([
            'font' => [
                'bold' => true,
                'size' => 11,
                'color' => ['rgb' => '7F2500'],
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'FFF8F6'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_RIGHT,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
            'borders' => [
                'top' => [
                    'borderStyle' => Border::BORDER_MEDIUM,
                    'color' => ['rgb' => '7F2500'],
                ],
                'bottom' => [
                    'borderStyle' => Border::BORDER_MEDIUM,
                    'color' => ['rgb' => '7F2500'],
                ],
                'left' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => 'EDD2C7'],
                ],
                'right' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => 'EDD2C7'],
                ],
                'vertical' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => 'EDD2C7'],
                ],
            ],
        ]);
        $sheet->getStyle("F{$grandTotalRow}")->getNumberFormat()->setFormatCode('"Rp "#,##0');
        $sheet->getRowDimension($grandTotalRow)->setRowHeight(26);

        foreach (range('A', 'F') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        return response()->streamDownload(function () use ($spreadsheet): void {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        return $this->exportExcel($request);
    }

    /**
     * @return array<string, mixed>
     */
    private function resolveReportData(Request $request, bool $paginate): array
    {
        $filters = Validator::make($request->query(), [
            'period' => ['nullable', 'string', 'in:today,7days,month,all,custom'],
            'start_date' => ['nullable', 'date_format:Y-m-d'],
            'end_date' => ['nullable', 'date_format:Y-m-d'],
            'payment_method' => ['nullable', 'string', 'in:online,qris,bri_va,cash'],
        ])->validate();

        $nowWib = CarbonImmutable::now('Asia/Jakarta');
        $appTz = config('app.timezone');

        $rawPeriod = $filters['period'] ?? null;
        $rawStart = $filters['start_date'] ?? null;
        $rawEnd = $filters['end_date'] ?? null;
        $paymentMethod = $filters['payment_method'] ?? null;

        $isCustom = $rawPeriod === 'custom'
            || (($rawPeriod === null || $rawPeriod === '') && ($rawStart !== null || $rawEnd !== null));

        $startBound = null;
        $endBound = null;
        $startDate = null;
        $endDate = null;

        if ($isCustom) {
            $activePeriod = 'custom';
            $startDate = $rawStart;
            $endDate = $rawEnd;

            if ($startDate !== null && $endDate !== null && $startDate > $endDate) {
                [$startDate, $endDate] = [$endDate, $startDate];
            }

            if ($startDate !== null) {
                $startLocal = CarbonImmutable::createFromFormat('!Y-m-d', $startDate, 'Asia/Jakarta');
                $startBound = $startLocal->startOfDay()->setTimezone($appTz);
            }

            if ($endDate !== null) {
                $endLocal = CarbonImmutable::createFromFormat('!Y-m-d', $endDate, 'Asia/Jakarta');
                $endBound = $endLocal->addDay()->startOfDay()->setTimezone($appTz);
            }

            $periodLabel = $this->formatCustomPeriodLabel($startDate, $endDate);
        } else {
            $activePeriod = $rawPeriod ?: 'month';

            if ($activePeriod === 'today') {
                $startLocal = $nowWib->startOfDay();
                $endLocal = $nowWib->addDay()->startOfDay();
                $startBound = $startLocal->setTimezone($appTz);
                $endBound = $endLocal->setTimezone($appTz);
                $startDate = $nowWib->toDateString();
                $endDate = $nowWib->toDateString();
                $periodLabel = 'Hari Ini ('.$nowWib->locale('id')->translatedFormat('d F Y').')';
            } elseif ($activePeriod === '7days') {
                $startLocal = $nowWib->subDays(6)->startOfDay();
                $endLocal = $nowWib->addDay()->startOfDay();
                $startBound = $startLocal->setTimezone($appTz);
                $endBound = $endLocal->setTimezone($appTz);
                $startDate = $startLocal->toDateString();
                $endDate = $nowWib->toDateString();
                $periodLabel = '7 Hari Terakhir ('.$startLocal->locale('id')->translatedFormat('d M').' – '.$nowWib->locale('id')->translatedFormat('d M Y').')';
            } elseif ($activePeriod === 'all') {
                $periodLabel = 'Semua Periode';
            } else {
                $activePeriod = 'month';
                $startLocal = $nowWib->startOfMonth()->startOfDay();
                $endLocal = $nowWib->addMonth()->startOfMonth()->startOfDay();
                $startBound = $startLocal->setTimezone($appTz);
                $endBound = $endLocal->setTimezone($appTz);
                $startDate = $nowWib->startOfMonth()->toDateString();
                $endDate = $nowWib->endOfMonth()->toDateString();
                $periodLabel = 'Bulan Ini ('.$nowWib->locale('id')->translatedFormat('F Y').')';
            }
        }

        $baseQuery = Order::query()
            ->where('order_status', '!=', Order::STATUS_CANCELLED)
            ->where(function ($query): void {
                $query->where('payment_status', Order::PAYMENT_STATUS_PAID)
                    ->orWhere('order_status', Order::STATUS_COMPLETED);
            });

        if ($startBound !== null) {
            $baseQuery->where('created_at', '>=', $startBound);
        }

        if ($endBound !== null) {
            $baseQuery->where('created_at', '<', $endBound);
        }

        if ($paymentMethod === 'online') {
            $baseQuery->whereIn('payment_method', ['qris', 'bri_va']);
        } elseif ($paymentMethod !== null) {
            $baseQuery->where('payment_method', $paymentMethod);
        }

        $summaryRow = (clone $baseQuery)
            ->selectRaw('COALESCE(SUM(total_amount), 0) as total_revenue')
            ->selectRaw('COUNT(*) as transaction_count')
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN payment_method IN (?, ?) THEN total_amount ELSE 0 END), 0) as online_revenue',
                ['qris', 'bri_va'],
            )
            ->selectRaw(
                'COUNT(CASE WHEN payment_method IN (?, ?) THEN 1 END) as online_count',
                ['qris', 'bri_va'],
            )
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN payment_method = ? THEN total_amount ELSE 0 END), 0) as cash_revenue',
                ['cash'],
            )
            ->selectRaw(
                'COUNT(CASE WHEN payment_method = ? THEN 1 END) as cash_count',
                ['cash'],
            )
            ->first();

        $totalRevenue = (int) ($summaryRow->total_revenue ?? 0);
        $transactionCount = (int) ($summaryRow->transaction_count ?? 0);
        $onlineRevenue = (int) ($summaryRow->online_revenue ?? 0);
        $onlineCount = (int) ($summaryRow->online_count ?? 0);
        $cashRevenue = (int) ($summaryRow->cash_revenue ?? 0);
        $cashCount = (int) ($summaryRow->cash_count ?? 0);
        $averageOrderValue = $transactionCount > 0 ? intdiv($totalRevenue, $transactionCount) : 0;

        $ordersQuery = (clone $baseQuery)->with('items.product')->latest();
        $orders = $paginate ? $ordersQuery->paginate(15)->withQueryString() : $ordersQuery->get();

        $exportQuery = [];
        if ($activePeriod === 'custom') {
            $exportQuery['period'] = 'custom';
            if ($startDate !== null) {
                $exportQuery['start_date'] = $startDate;
            }
            if ($endDate !== null) {
                $exportQuery['end_date'] = $endDate;
            }
        } else {
            $exportQuery['period'] = $activePeriod;
        }
        if ($paymentMethod !== null) {
            $exportQuery['payment_method'] = $paymentMethod;
        }

        $filterPaymentOptions = [
            '' => 'Semua Metode Pembayaran',
            'online' => 'Online (QRIS & Transfer BRI)',
            'qris' => 'QRIS',
            'bri_va' => 'Transfer BRI',
            'cash' => 'Tunai di Toko',
        ];

        return [
            'orders' => $orders,
            'activePeriod' => $activePeriod,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'selectedPaymentMethod' => $paymentMethod ?? '',
            'periodLabel' => $periodLabel,
            'paymentMethodFilterLabel' => $filterPaymentOptions[$paymentMethod ?? ''] ?? 'Semua Metode Pembayaran',
            'totalRevenue' => $totalRevenue,
            'transactionCount' => $transactionCount,
            'onlineRevenue' => $onlineRevenue,
            'onlineCount' => $onlineCount,
            'cashRevenue' => $cashRevenue,
            'cashCount' => $cashCount,
            'averageOrderValue' => $averageOrderValue,
            'exportQuery' => $exportQuery,
            'filterPaymentOptions' => $filterPaymentOptions,
            'paymentMethodLabels' => [
                'qris' => 'QRIS',
                'bri_va' => 'Transfer BRI',
                'cash' => 'Tunai di Toko',
            ],
            'paymentStatusLabels' => [
                Order::PAYMENT_STATUS_UNPAID => 'Belum Dibayar',
                Order::PAYMENT_STATUS_PENDING => 'Menunggu Pembayaran',
                Order::PAYMENT_STATUS_PAID => 'Lunas',
                Order::PAYMENT_STATUS_FAILED => 'Gagal',
                Order::PAYMENT_STATUS_EXPIRED => 'Kedaluwarsa',
                Order::PAYMENT_STATUS_REFUNDED => 'Dikembalikan',
            ],
            'orderStatusLabels' => [
                Order::STATUS_AWAITING_PAYMENT => 'Menunggu Pembayaran',
                Order::STATUS_AWAITING_PROCESSING => 'Menunggu Diproses',
                Order::STATUS_PACKAGED => 'Dikemas',
                Order::STATUS_READY_FOR_PICKUP => 'Siap Diambil',
                Order::STATUS_COMPLETED => 'Selesai',
                Order::STATUS_CANCELLED => 'Dibatalkan',
            ],
        ];
    }

    private function formatCustomPeriodLabel(?string $startDate, ?string $endDate): string
    {
        if ($startDate !== null && $endDate !== null) {
            $start = CarbonImmutable::createFromFormat('!Y-m-d', $startDate, 'Asia/Jakarta')->locale('id')->translatedFormat('d M Y');
            $end = CarbonImmutable::createFromFormat('!Y-m-d', $endDate, 'Asia/Jakarta')->locale('id')->translatedFormat('d M Y');

            return $startDate === $endDate ? $start : "{$start} – {$end}";
        }

        if ($startDate !== null) {
            $start = CarbonImmutable::createFromFormat('!Y-m-d', $startDate, 'Asia/Jakarta')->locale('id')->translatedFormat('d M Y');

            return "Mulai {$start}";
        }

        if ($endDate !== null) {
            $end = CarbonImmutable::createFromFormat('!Y-m-d', $endDate, 'Asia/Jakarta')->locale('id')->translatedFormat('d M Y');

            return "Sampai {$end}";
        }

        return 'Rentang Kustom';
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function exportFileSlug(array $data): string
    {
        if ($data['activePeriod'] === 'custom') {
            $start = $data['startDate'] ?? 'awal';
            $end = $data['endDate'] ?? 'akhir';

            return "{$start}-sd-{$end}";
        }

        return match ($data['activePeriod']) {
            'today' => CarbonImmutable::now('Asia/Jakarta')->format('Y-m-d'),
            '7days' => '7-hari-terakhir',
            'all' => 'semua-periode',
            default => CarbonImmutable::now('Asia/Jakarta')->format('Y-m'),
        };
    }
}
