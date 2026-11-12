<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\BaseController;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Helpers\Helper;
use App\Models\Layanan;
use App\Models\Langganan;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Setting;
use Carbon\Carbon;
use Mike42\Escpos\PrintConnectors\NetworkPrintConnector;
use Mike42\Escpos\Printer;
use Mike42\Escpos\EscposImage;
use Mike42\Escpos\PrintConnectors\FilePrintConnector;
use Mike42\Escpos\ImagickEscposImage;
use Auth;
use Illuminate\Support\Str;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use laravelcollective\remote;
use Illuminate\Support\Facades\DB;

class GeneralController extends BaseController
{
	public function getCustomer(Request $request)
	{

		if (!$request->id) {
		return $this->responseSuccess([]);
		}
		
		$customer = Customer::find($request->id);
		
		$langganan = \App\Models\Langganan::with(['customer','layanan'])
		->where('customer_id',$request->id)
		->orderby('id','ASC')
		->get(); 
		
		$data=array(
			'no_identitas'=>$customer->no_identitas,
			'nama'=>$customer->nama,
			'alias'=>$customer->alias,
			'alamat'=>$customer->alamat,
			'hp'=>$customer->hp,
		);
		$sudah_bayar = 0;
		foreach($langganan as $lgn) {
			$first_day = Carbon::now()->startOfMonth();
			$last_day = Carbon::now()->endOfMonth();
			
			$invoice = Invoice::where('customer_id', $request->id)
			->where('langganan_id', '=',$lgn->id)
			->where('payment_date', '>=',$first_day)
			->where('payment_date', '<=',$last_day)
			->orderby('langganan_id','ASC')
			->get();
			if(count($invoice)>0){
				$sudah_bayar = 0;
				foreach ($invoice as $key) {
					$sudah_bayar += $key->bayar;
				}
			}else{
				$sudah_bayar = 0;
			}
			//$data['sudah_bayar']=number_format($sudah_bayar,0,".",",");
			
			$data['layanan'][]=array(
				'lgn_id'=>$lgn->id,
				'layanan_id'=>$lgn->layanan->id,
				'nama_layanan'=>$lgn->layanan->nama,
				// 'harga'=number_format($lgn->layanan->harga,0,".",","),
				'harga'=>$lgn->harga,
				// 'nominal_pajak'=>number_format($lgn->layanan->harga_pajak,0,".",",");
				'nominal_pajak'=>$lgn->harga_pajak,
				// 'nominal_bayar'=>number_format($lgn->layanan->harga_pajak+$lgn->layanan->harga,0,".",",");
				'nominal_bayar'=>$lgn->harga_pajak+$lgn->harga,
				// $data['layanan']=$ye;
				'sudah_bayar'=>$sudah_bayar
			);
		}
		
		return $this->responseSuccess($data);
	}

	public function print_invoice(Request $request)
	{
		if (!$request->id) {
			return $this->responseSuccess([]);
		}
		if(isset($request->total))
		{
			// Print setelah input pembayaran sukses
			$total=intval($request->total);
			$bayar=intval($request->bayar);
			$sudah=intval($request->sudah);
			$tgl_bayar=$request->tgl_bayar;
			$nama = $request->nama;
			$nomor = $request->nomor;
			$cust_id = $request->cust_id; 
			$subtotal = $total-$sudah;
			$selisih = $total-$sudah-$bayar;
			
			$connector = new NetworkPrintConnector(Setting::where('key', 'ip_printer')->first()->value, 9100);
			$printer = new Printer($connector);
		
			/* Information for the receipt */
			$items = array(
				new item("Tanggal Bayar: ".$tgl_bayar, ""),
				new item($request->cust_id." - ".$request->nama, ""),
				new item("Tagihan Internet", "Rp ".number_format($total,0,".",",")),
			);
			if($sudah>0)
			{
				new item("Sudah Bayar Rp. ".number_format(abs($sudah),0,".",","));
			} 
			$subtotal = new item('Subtotal', "Rp ".number_format($subtotal,0,".",","));
			$total = new item('Total', "Rp ".number_format($total,0,".",","));
			$bayar = new item('Bayar', "Rp ".number_format($bayar,0,".",","));
			if($selisih>0)
			{	
				$selisih = new item("Kurang Bayar Rp. ".number_format(abs($selisih),0,".",","));
			}
			else if($selisih<0){
				$selisih = new item("Lebih Bayar Rp. ".number_format(abs($selisih),0,".",","));
			}
			
			/* Start the printer */
			$logo = EscposImage::load(public_path()."/images/icon/logo.png", false);
			$printer = new Printer($connector);

			/* Print top logo */
			$printer -> setJustification(Printer::JUSTIFY_CENTER);
			$printer -> bitImage($logo);
			$printer -> feed();

			/* Name of shop */
			$printer -> selectPrintMode(Printer::MODE_DOUBLE_WIDTH);
			$printer -> text("Pembayaran Internet\n");
			$printer -> selectPrintMode();
			$printer -> feed();
			$printer -> text("================================================\n");
			$printer -> text(new title(" ", $nomor."/".Auth::user()->name));
			$printer -> text("================================================\n");



			/* Title of receipt */
			$printer -> setEmphasis(true);
			$printer -> text("Nota Pembayaran\n");
			$printer -> setEmphasis(false);

			/* Items */
			$printer -> feed();
			$printer -> setJustification(Printer::JUSTIFY_LEFT);
			$printer -> setEmphasis(true);
			$printer -> setEmphasis(false);
			foreach ($items as $item) {
				$printer -> text($item);
			}
			$printer -> setEmphasis(true);
			$printer -> text($subtotal);
			$printer -> setEmphasis(false);
			$printer -> text("------------------------------------------------\n");
			$printer -> feed();

			/* Tax and total */
			$printer -> setEmphasis(true);
			$printer -> text($total);
			$printer -> setEmphasis(false);
			$printer -> selectPrintMode();
			$printer -> text($bayar);

			$printer -> text($selisih);


			/* Footer */
			$printer -> feed(2);
			$printer -> setJustification(Printer::JUSTIFY_CENTER);
			// $printer -> text("Invoice dan faktur pajak menyusul\n");
			$printer -> text("Terima kasih\n");
            $printer -> text("Harga sudah termasuk PPN\n");
			$printer -> feed();
			$printer -> text("Saran, kritik, keluhan dimohon WA ke\n");
			$printer -> text("08135967525\n");
			$printer -> feed();

			/* Cut the receipt and open the cash drawer */
			$printer -> cut();
			$printer -> pulse();

			$printer -> close();
		}else
		{
			// Print dari History Pembayaran
			$invoice = Invoice::with(['customer', 'user'])->find($request->id);
			if (!$invoice) {
				return $this->responseError("Invoice not found!",404);
			}
			$invoiceItems = $invoice->nomor
				? Invoice::where('nomor', $invoice->nomor)
					->where('customer_id', $invoice->customer_id)
					->where('user_id', $invoice->user_id)
					->orderBy('id')->get()
				: collect([$invoice]);
			$amountDue = $invoiceItems->sum('harga');
			$amountPaid = $invoiceItems->sum('bayar');
			$connector = new NetworkPrintConnector(Setting::where('key', 'ip_printer')->first()->value, 9100);
			$printer = new Printer($connector);
			/* Print all services with the same receipt number once. */
			$items = array(
				new item($invoice->customer->cust_id." - ".$invoice->customer->nama, ""),
				new item("Tanggal Bayar: ".$invoice->payment_date, ""),
			);
			foreach ($invoiceItems as $line) {
				$items[] = new item($line->nama_layanan, "Rp ".number_format($line->bayar,0,".",","));
			}
			$subtotal = new item('Total Tagihan', "Rp ".number_format($amountDue,0,".",","));
			$total = new item('Total', "Rp ".number_format($amountDue,0,".",","));
			$bayar = new item('Bayar', "Rp ".number_format($amountPaid,0,".",","));

			/* Start the printer */
			$logo = EscposImage::load(public_path()."/images/icon/logo.png", false);
			$printer = new Printer($connector);

			/* Print top logo */
			$printer -> setJustification(Printer::JUSTIFY_CENTER);
			$printer -> bitImage($logo);
				$printer -> feed();

			/* Name of shop */
			$printer -> selectPrintMode(Printer::MODE_DOUBLE_WIDTH);
			$printer -> text("Pembayaran Internet\n");
			$printer -> selectPrintMode();
			$printer -> feed();
			$printer -> text("================================================\n");
			$printer -> text(new title(Carbon::now()->format('Y-m-d H:i:s'), $invoice->nomor."/".Auth::user()->name));
			$printer -> text("================================================\n");



			/* Title of receipt */
			$printer -> setEmphasis(true);
			$printer -> text("Nota Pembayaran\n");
			$printer -> setEmphasis(false);

			/* Items */
			$printer -> feed();
			$printer -> setJustification(Printer::JUSTIFY_LEFT);
			$printer -> setEmphasis(true);
			$printer -> setEmphasis(false);
			foreach ($items as $item) {
				$printer -> text($item);
			}
			$printer -> setEmphasis(true);
			$printer -> text($subtotal);
			$printer -> setEmphasis(false);
			$printer -> text("------------------------------------------------\n");
			$printer -> feed();

			/* Tax and total */
			$printer -> setEmphasis(true);
			$printer -> text($total);
			$printer -> setEmphasis(false);
			$printer -> selectPrintMode();
			$printer -> text($bayar);
			// $printer -> text($kembali);


			/* Footer */
			$printer -> feed(2);
			$printer -> setJustification(Printer::JUSTIFY_CENTER);
			// $printer -> text("Invoice dan faktur pajak menyusul\n");
			$printer -> text("Terima kasih\n");
            $printer -> text("Harga sudah termasuk PPN\n");
			$printer -> feed();
			$printer -> text("Saran, kritik, keluhan dimohon WA ke\n");
			$printer -> text("08135967525\n");
			$printer -> feed();
			
			/* Cut the receipt and open the cash drawer */
			$printer -> cut();
			$printer -> pulse();

			$printer -> close();
		}
	/* A wrapper to do organise item names & prices into columns */
		return $this->responseSuccess([]);
	}


  public function test_print(Request $request)
  {

    $connector = new NetworkPrintConnector($request->ip, 9100);
    $printer = new Printer($connector);
    /* Initialize */
  	$printer -> initialize();

  	/* Text */
  	$printer -> text("Hello world\n");
  	$printer -> cut();

  	/* Line feeds */
  	$printer -> text("ABC");
  	$printer -> feed(7);
  	$printer -> text("DEF");
  	$printer -> feedReverse(3);
  	$printer -> text("GHI");
  	$printer -> feed();
  	$printer -> cut();

  	/* Font modes */
  	$modes = array(
  	    Printer::MODE_FONT_B,
  	    Printer::MODE_EMPHASIZED,
  	    Printer::MODE_DOUBLE_HEIGHT,
  	    Printer::MODE_DOUBLE_WIDTH,
  	    Printer::MODE_UNDERLINE);
  	for ($i = 0; $i < pow(2, count($modes)); $i++) {
  	    $bits = str_pad(decbin($i), count($modes), "0", STR_PAD_LEFT);
  	    $mode = 0;
  	    for ($j = 0; $j < strlen($bits); $j++) {
  	        if (substr($bits, $j, 1) == "1") {
  	            $mode |= $modes[$j];
  	        }
  	    }
  	    $printer -> selectPrintMode($mode);
  	    $printer -> text("ABCDEFGHIJabcdefghijk\n");
  	}
  	$printer -> selectPrintMode(); // Reset
  	$printer -> cut();

  	/* Underline */
  	for ($i = 0; $i < 3; $i++) {
  	    $printer -> setUnderline($i);
  	    $printer -> text("The quick brown fox jumps over the lazy dog\n");
  	}
  	$printer -> setUnderline(0); // Reset
  	$printer -> cut();

  	/* Cuts */
  	$printer -> text("Partial cut\n(not available on all printers)\n");
  	$printer -> cut(Printer::CUT_PARTIAL);
  	$printer -> text("Full cut\n");
  	$printer -> cut(Printer::CUT_FULL);

  	/* Emphasis */
  	for ($i = 0; $i < 2; $i++) {
  	    $printer -> setEmphasis($i == 1);
  	    $printer -> text("The quick brown fox jumps over the lazy dog\n");
  	}
  	$printer -> setEmphasis(false); // Reset
  	$printer -> cut();

  	/* Double-strike (looks basically the same as emphasis) */
  	for ($i = 0; $i < 2; $i++) {
  	    $printer -> setDoubleStrike($i == 1);
  	    $printer -> text("The quick brown fox jumps over the lazy dog\n");
  	}
  	$printer -> setDoubleStrike(false);
  	$printer -> cut();

  	/* Fonts (many printers do not have a 'Font C') */
  	$fonts = array(
  	    Printer::FONT_A,
  	    Printer::FONT_B,
  	    Printer::FONT_C);
  	for ($i = 0; $i < count($fonts); $i++) {
  	    $printer -> setFont($fonts[$i]);
  	    $printer -> text("The quick brown fox jumps over the lazy dog\n");
  	}
  	$printer -> setFont(); // Reset
  	$printer -> cut();

  	/* Justification */
  	$justification = array(
  	    Printer::JUSTIFY_LEFT,
  	    Printer::JUSTIFY_CENTER,
  	    Printer::JUSTIFY_RIGHT);
  	for ($i = 0; $i < count($justification); $i++) {
  	    $printer -> setJustification($justification[$i]);
  	    $printer -> text("A man a plan a canal panama\n");
  	}
  	$printer -> setJustification(); // Reset
  	$printer -> cut();

  	/* Barcodes - see barcode.php for more detail */
  	$printer -> setBarcodeHeight(80);
  	$printer->setBarcodeTextPosition(Printer::BARCODE_TEXT_BELOW);
  	$printer -> barcode("9876");
  	$printer -> feed();
  	$printer -> cut();

  	/* Graphics - this demo will not work on some non-Epson printers */
  	try {
  	    $logo = EscposImage::load(public_path()."/images/icon/logo.png", false);
        $printer -> bitImage($logo);
  	} catch (Exception $e) {
  	    /* Images not supported on your PHP, or image file not found */
  	    $printer -> text($e -> getMessage() . "\n");
  	}
  	$printer -> cut();

  	/* QR Code - see also the more in-depth demo at qr-code.php */
  	$testStr = "Testing 123";
  	$models = array(
  	    Printer::QR_MODEL_1 => "QR Model 1",
  	    Printer::QR_MODEL_2 => "QR Model 2 (default)",
  	    Printer::QR_MICRO => "Micro QR code\n(not supported on all printers)");
  	foreach ($models as $model => $name) {
  	    $printer -> qrCode($testStr, Printer::QR_ECLEVEL_L, 3, $model);
  	    $printer -> text("$name\n");
  	    $printer -> feed();
  	}
  	$printer -> cut();

  	/* Pulse */
  	$printer -> pulse();

  	/* Always close the printer! On some PrintConnectors, no actual
  	 * data is sent until the printer is closed. */
  	$printer -> close();

  	/* A wrapper to do organise item names & prices into columns */
      return $this->responseSuccess([]);
    }
}


class item
{
    private $name;
    private $price;
    private $dollarSign;

    public function __construct($name = '', $price = '', $dollarSign = false)
    {
        $this -> name = $name;
        $this -> price = $price;
        $this -> dollarSign = $dollarSign;
    }

    public function __toString()
    {
        $rightCols = 10;
        $leftCols = 38;
        if ($this -> dollarSign) {
            $leftCols = $leftCols / 2 - $rightCols / 2;
        }
        $left = str_pad($this -> name, $leftCols) ;

        $sign = ($this -> dollarSign ? 'Rp ' : '');
        $right = str_pad($sign . $this -> price, $rightCols, ' ', STR_PAD_LEFT);
        return "$left$right\n";
    }
}

class title
{
    private $name;
    private $price;
    private $dollarSign;

    public function __construct($name = '', $price = '', $dollarSign = false)
    {
        $this -> name = $name;
        $this -> price = $price;
        $this -> dollarSign = $dollarSign;
    }

    public function __toString()
    {
        $rightCols = 28;
        $leftCols = 20;
        if ($this -> dollarSign) {
            $leftCols = $leftCols / 2 - $rightCols / 2;
        }
        $left = str_pad($this -> name, $leftCols) ;

        $sign = ($this -> dollarSign ? 'Rp ' : '');
        $right = str_pad($sign . $this -> price, $rightCols, ' ', STR_PAD_LEFT);
        return "$left$right\n";
    }
}
