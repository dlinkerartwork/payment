<?php

namespace App\Exports;

use App\Models\Invoice;
use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use Maatwebsite\Excel\Concerns\WithTitle;

use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Auth;
use Carbon\Carbon;

class PaymentHistory implements FromView, WithStyles, WithTitle, ShouldAutoSize
{
    private $invoice;

    function __construct($start_date=null,$end_date=null,$petugas=null)
    {
      $start_date = Carbon::createFromFormat('Y-m-d H:i:s',$start_date);
      $end_date = Carbon::createFromFormat('Y-m-d H:i:s',$end_date);
      if (!is_null($start_date)) {
        if ($petugas==-1) {
          $this->invoice = Invoice::where('payment_date', '>=',$start_date)->where('payment_date', '<=',$end_date)->get();
        }else {
          $this->invoice = Invoice::where('user_id', $petugas)->where('payment_date', '>=',$start_date)->where('payment_date', '<=',$end_date)->get();
        }
      }else {
        if (Auth::user()->hasRole('Administrator')) {
          $this->invoice = Invoice::all();
        }else {
          $this->invoice = Invoice::where('user_id', Auth::id())->get();
        }
      }


    }

     public function styles(Worksheet $sheet)
    {

      $sheet->getStyle('A1:J1')->getAlignment()->applyFromArray(
        array('horizontal' => Alignment::HORIZONTAL_CENTER,'vertical'=>Alignment::VERTICAL_CENTER)
      );
      $sheet->getStyle('A2:J'.strval(1+$this->invoice->count()))->applyFromArray(
              array('borders' => array(
                    'allBorders' => array(
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => array('argb' => '00000000'),
                    ),
            )
          )
      );

      $sheet->getStyle('A1:J1')->applyFromArray(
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
         return view('exports.payment_history', [
             'invoice' => $this->invoice
         ]);
     }

     public function title(): string
    {
        return 'Invoice';
    }
}
