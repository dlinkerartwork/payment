<?php

namespace App\Exports;

use App\Services\PaymentAnnualRecap;
use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;

class PaymentRekapitulasi implements FromView, WithStyles, WithTitle, ShouldAutoSize
{
    private $tahun;
    private $recap;

    public function __construct($tahun)
    {
        $this->tahun = (int) $tahun;
        $this->recap = (new PaymentAnnualRecap())->build($this->tahun);
    }

    public function styles(Worksheet $sheet)
    {
        $lastRow = 4 + $this->recap['rows']->count();
        $sheet->getStyle('A1:M1')->getAlignment()->applyFromArray([
            'horizontal' => Alignment::HORIZONTAL_CENTER,
            'vertical' => Alignment::VERTICAL_CENTER,
        ]);
        $sheet->getStyle('A1:M' . $lastRow)->getBorders()->getAllBorders()
            ->setBorderStyle(Border::BORDER_THIN);
        $sheet->getStyle('B2:M' . $lastRow)->getNumberFormat()->setFormatCode('#,##0.00');
    }

    public function view(): View
    {
        return view('exports.payment_rekapitulasi',
            array_merge(['tahun' => $this->tahun], $this->recap));
    }

    public function title(): string
    {
        return 'Rekapitulasi';
    }
}
