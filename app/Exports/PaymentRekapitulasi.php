<?php

namespace App\Exports;

use App\Models\Customer;
use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use Maatwebsite\Excel\Concerns\WithTitle;

use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Auth;

class PaymentRekapitulasi implements FromView, WithStyles, WithTitle, ShouldAutoSize
{
    private $customer,$tahun;

    function __construct($tahun)
    {
      $this->tahun = $tahun;
      $this->customer = Customer::all();
    }

     public function styles(Worksheet $sheet)
    {

      $sheet->getStyle('A1:M1')->getAlignment()->applyFromArray(
        array('horizontal' => Alignment::HORIZONTAL_CENTER,'vertical'=>Alignment::VERTICAL_CENTER)
      );
      $sheet->getStyle('A2:M'.strval(1+$this->customer->count()))->applyFromArray(
              array('borders' => array(
                    'allBorders' => array(
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => array('argb' => '00000000'),
                    ),
            )
          )
      );

      $sheet->getStyle('A1:M1')->applyFromArray(
              array('borders' => array(
                    'allBorders' => array(
                        'borderStyle' => Border::BORDER_THICK,
                        'color' => array('argb' => '00000000'),
                    ),
            )
          )
      );

      $sheet->getStyle('A'.strval(2+$this->customer->count()).':M'.strval(4+$this->customer->count()))->applyFromArray(
              array('borders' => array(
                    'allBorders' => array(
                        'borderStyle' => Border::BORDER_THICK,
                        'color' => array('argb' => '00000000'),
                    ),
            )
          )
      );


    }

     public function view(): View
     {
         return view('exports.payment_rekapitulasi', [
             'customer' => $this->customer,
             'tahun' => $this->tahun
         ]);
     }

     public function title(): string
    {
        return 'Rekapitulasi';
    }
}
