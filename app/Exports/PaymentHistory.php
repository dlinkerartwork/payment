<?php

namespace App\Exports;

use App\Models\Invoice;
use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use Carbon\Carbon;
use Auth;

class PaymentHistory implements FromView, WithStyles, WithTitle, ShouldAutoSize
{
    private $receipts;

    public function __construct($start_date = null, $end_date = null, $petugas = null)
    {
        // The unfiltered export must not try to parse null dates.
        $query = Invoice::with(['customer', 'user']);

        if ($start_date !== null && $start_date !== '' && $end_date !== null && $end_date !== '') {
            $start = $start_date instanceof Carbon ? $start_date : Carbon::parse($start_date);
            $end = $end_date instanceof Carbon ? $end_date : Carbon::parse($end_date);
            $query->whereRaw(
                'COALESCE(received_at, payment_date) >= ? AND COALESCE(received_at, payment_date) <= ?',
                [$start->toDateTimeString(), $end->toDateTimeString()]
            );

            if ((string) $petugas !== '-1' && $petugas !== null && $petugas !== '') {
                $query->where('user_id', $petugas);
            }
        } elseif (!Auth::user()->hasRole('Administrator')) {
            $query->where('user_id', Auth::id());
        }

        $lines = $query->orderBy('id')->get();

        // Group for export only; money is summed from individual stored details.
        // Never group invoices without a receipt number or across customers/users.
        $this->receipts = $lines->groupBy(function ($line) {
            if (!$line->nomor) {
                return 'row:' . $line->id;
            }
            return 'receipt:' . $line->customer_id . ':' . $line->user_id . ':' . $line->nomor;
        });
    }

    public function styles(Worksheet $sheet)
    {
        $lastRow = max(1, 2 + $this->receipts->count());

        $sheet->getStyle('A1:J1')->getAlignment()->applyFromArray([
            'horizontal' => Alignment::HORIZONTAL_CENTER,
            'vertical' => Alignment::VERTICAL_CENTER,
        ]);

        $sheet->getStyle('A1:J' . $lastRow)->applyFromArray([
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['argb' => '00000000'],
                ],
            ],
        ]);

        $sheet->getStyle('A1:J1')->getBorders()->getBottom()->setBorderStyle(Border::BORDER_THICK);
        $sheet->getStyle('G2:H' . $lastRow)->getNumberFormat()->setFormatCode('#,##0.00');
    }

    public function view(): View
    {
        return view('exports.payment_history', [
            'receipts' => $this->receipts,
        ]);
    }

    public function title(): string
    {
        return 'Invoice';
    }
}
