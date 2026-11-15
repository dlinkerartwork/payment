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
		if (!$customer) {
			return response()->json(['message' => 'Customer tidak ditemukan.'], 404);
		}

		$langganan = Langganan::with('layanan')
			->where('customer_id', $customer->id)
			->orderBy('id', 'ASC')
			->get();

		// Match Status Pembayaran: allocation belongs to a billing month,
		// rather than the date the cash was received.
		$setting = Setting::where('key', 'lock_input')->first();
		$lockedNextMonth = $setting && (int) $setting->value === 1;
		$periodStart = $lockedNextMonth
			? Carbon::now()->addMonth()->startOfMonth()
			: Carbon::now()->startOfMonth();
		$periodEnd = $periodStart->copy()->addMonth();
		$periodExpression = 'COALESCE(billing_period, DATE(payment_date))';
		$paidBySubscription = DB::table('invoice')
			->select('langganan_id')
			->selectRaw('COALESCE(SUM(bayar), 0) AS total_bayar')
			->where('customer_id', $customer->id)
			->whereRaw($periodExpression . ' >= ?', [$periodStart->toDateString()])
			->whereRaw($periodExpression . ' < ?', [$periodEnd->toDateString()])
			->groupBy('langganan_id')
			->pluck('total_bayar', 'langganan_id');

		$data = [
			'no_identitas' => $customer->no_identitas,
			'nama' => $customer->nama,
			'alias' => $customer->alias,
			'alamat' => $customer->alamat,
			'hp' => $customer->hp,
			'layanan' => [],
			'billing_period' => $periodStart->format('Y-m'),
		];

		foreach ($langganan as $lgn) {
			if (!$lgn->layanan) {
				continue;
			}
			$data['layanan'][] = [
				'lgn_id' => $lgn->id,
				'layanan_id' => $lgn->layanan->id,
				'nama_layanan' => $lgn->layanan->nama,
				'harga' => $lgn->harga,
				'nominal_pajak' => $lgn->harga_pajak,
				'nominal_bayar' => (float) $lgn->harga + (float) $lgn->harga_pajak,
				'sudah_bayar' => (float) $paidBySubscription->get($lgn->id, 0),
			];
		}

		return $this->responseSuccess($data);
	}

	public function print_invoice(Request $request)
	{
		$request->validate(['id' => 'required|integer|min:1']);
		$invoice = Invoice::with(['customer', 'user'])->findOrFail($request->id);
		$invoiceItems = $invoice->nomor
			? Invoice::where('nomor', $invoice->nomor)
				->where('customer_id', $invoice->customer_id)
				->where('user_id', $invoice->user_id)
				->orderBy('id')->get()
			: collect([$invoice]);

		// Explicitly block physical printer writes from the isolated test DB.
		if (app()->environment('local')
			&& DB::connection()->getDatabaseName() === 'payment_test') {
			return response()->json([
				'message' => 'Cetak fisik dinonaktifkan pada database payment_test. Rincian invoice dapat dilihat di History.',
			], 409);
		}

		$setting = Setting::where('key', 'ip_printer')->first();
		if (!$setting || !$setting->value) {
			return response()->json(['message' => 'Alamat printer belum dikonfigurasi.'], 422);
		}
		$connector = new NetworkPrintConnector($setting->value, 9100);
		$printer = new Printer($connector);

		try {
			$logoPath = public_path('images/icon/logo.png');
			$printer->setJustification(Printer::JUSTIFY_CENTER);
			if (is_file($logoPath)) {
				$logo = EscposImage::load($logoPath, false);
				$printer->bitImage($logo);
				$printer->feed();
			}
			$printer->selectPrintMode(Printer::MODE_DOUBLE_WIDTH);
			$printer->text("Pembayaran Internet\n");
			$printer->selectPrintMode();
			$printer->text("================================\n");
			$printer->text('Invoice: ' . ($invoice->nomor ?: $invoice->id) . "\n");
			$printer->text('Petugas: ' . ($invoice->user ? $invoice->user->name : '-') . "\n");
			$printer->text("================================\n");
			$printer->setJustification(Printer::JUSTIFY_LEFT);
			$printer->text('Customer: ' . ($invoice->customer ? $invoice->customer->cust_id : '-') . "\n");
			$printer->text(($invoice->customer ? $invoice->customer->nama : '-') . "\n");
			$printer->text("Rincian Layanan\n");
			$printer->text("--------------------------------\n");

			foreach ($invoiceItems as $line) {
				$period = $line->billing_period ?: $line->payment_date;
				$printer->text($line->nama_layanan . "\n");
				$printer->text('Periode: ' . substr((string) $period, 0, 7) . "\n");
				$printer->text(new item('Tagihan', 'Rp ' . number_format($line->harga, 0, '.', ',')));
				$printer->text(new item('Bayar', 'Rp ' . number_format($line->bayar, 0, '.', ',')));
			}

			$totalDue = $invoiceItems->sum('harga');
			$totalPaid = $invoiceItems->sum('bayar');
			$printer->text("--------------------------------\n");
			$printer->setEmphasis(true);
			$printer->text(new item('Total Tagihan', 'Rp ' . number_format($totalDue, 0, '.', ',')));
			$printer->text(new item('Total Bayar', 'Rp ' . number_format($totalPaid, 0, '.', ',')));
			$printer->setEmphasis(false);
			// This is the balance of this receipt's service rows, not a
			// lifetime outstanding balance after other installment receipts.
			$printer->text(new item('Selisih Nota', 'Rp ' . number_format($totalDue - $totalPaid, 0, '.', ',')));
			$printer->feed(2);
			$printer->setJustification(Printer::JUSTIFY_CENTER);
			$printer->text("Terima kasih\n");
			$printer->text("Harga sudah termasuk PPN\n");
			$printer->feed();
			$printer->cut();
			$printer->pulse();
		} finally {
			$printer->close();
		}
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
