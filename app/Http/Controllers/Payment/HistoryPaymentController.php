<?php

namespace App\Http\Controllers\Payment;

use App\Http\Controllers\Controller;
use App\Exports\PaymentHistory;
use Illuminate\Http\Request;
use App\Helpers\Helper;
use App\Models\Invoice;
use App\Models\User;
use App\Models\Customer;
use App\Models\Langganan;
use App\Models\Layanan;
use App\Mikromon;
use Illuminate\Support\Str;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Auth;
use Excel;
use Carbon\Carbon;

class HistoryPaymentController extends Controller
{

  // Presentation-only grouping; never merge invoices lacking a receipt number.
  private function receiptGroups($rows)
  {
    return $rows->groupBy(function ($row) {
      if (!$row->nomor) {
        return 'row:' . $row->id;
      }
      return 'receipt:' . $row->customer_id . ':' . $row->user_id . ':' . $row->nomor;
    });
  }


  public function input()
  {
    $pageConfigs = Helper::getPageConfigs();
    $breadcrumbs = [
      ["link" => "/", "name" => __('locale.Home')], ["name" => "History Payment"]
    ];

    $user = User::all();

    return view('pages.payment.history.input', compact('pageConfigs', 'breadcrumbs', 'user'));
  }

  /**
   * The deployed datepicker may display dd/mm/yyyy while the request may also
   * contain the ISO yyyy-mm-dd format. Reject invalid calendar dates.
   */
  private function parseHistoryDate($value, $field)
  {
    $format = strpos($value, '/') !== false ? 'd/m/Y' : 'Y-m-d';
    try {
      $date = Carbon::createFromFormat('!' . $format, $value);
      if (!$date || $date->format($format) !== $value) {
        throw new \InvalidArgumentException('Invalid date');
      }
      return $date;
    } catch (\Exception $exception) {
      throw \Illuminate\Validation\ValidationException::withMessages([
        $field => 'Format tanggal tidak valid. Gunakan dd/mm/yyyy atau yyyy-mm-dd.',
      ]);
    }
  }

  public function history_input(Request $request)
  {
    $pageConfigs = Helper::getPageConfigs();
    $breadcrumbs = [
      ["link" => "/", "name" => __('locale.Home')], ["name" => "History Payment"]
    ];
    
    $filters = $request->validate([
      'tanggal_awal' => 'required|string',
      'tanggal_akhir' => 'required|string',
      'petugas' => 'required',
    ]);
    $start_date = $this->parseHistoryDate($filters['tanggal_awal'], 'tanggal_awal')->startOfDay();
    $finish_date = $this->parseHistoryDate($filters['tanggal_akhir'], 'tanggal_akhir')->endOfDay();
    if ($finish_date->lt($start_date)) {
      throw \Illuminate\Validation\ValidationException::withMessages([
        'tanggal_akhir' => 'Tanggal akhir tidak boleh lebih awal dari tanggal awal.',
      ]);
    }

    // New payments: actual receipt date. Historical records without
    // received_at: legacy payment_date fallback.
    $receiptDate = 'COALESCE(invoice.received_at, invoice.payment_date)';
    $query = DB::table('invoice')
      ->select('invoice.id','invoice.customer_id','invoice.user_id','invoice.nomor',
        'invoice.nama_layanan','customer.cust_id','customer.nama as nama_customer',
        'customer.alias','invoice.harga','invoice.bayar','invoice.payment_date',
        'invoice.received_at','invoice.billing_period','users.name as user_name')
      ->leftJoin('customer','customer.id','=','invoice.customer_id')
      ->leftJoin('users','users.id','=','invoice.user_id')
      ->whereRaw($receiptDate . ' >= ?', [$start_date->toDateTimeString()])
      ->whereRaw($receiptDate . ' <= ?', [$finish_date->toDateTimeString()]);

    if ((string) $filters['petugas'] !== '-1') {
      $query->where('invoice.user_id', $filters['petugas']);
    }
    $invoice = $query->orderBy('invoice.id')->get();
    // Actual recorded cash totals reconcile to Penerimaan Kas. The legacy
    // fallback is useful for finding old invoices, but is not proof of when
    // money was received and must not be added to the cash total.
    $confirmedCashTotal = $invoice->filter(function ($line) {
      return $line->received_at !== null;
    })->sum('bayar');
    $historicalFallbackTotal = $invoice->filter(function ($line) {
      return $line->received_at === null;
    })->sum('bayar');
    $confirmedDetailCount = $invoice->filter(function ($line) {
      return $line->received_at !== null;
    })->count();
    $historicalDetailCount = $invoice->filter(function ($line) {
      return $line->received_at === null;
    })->count();

    $petugas = $request->petugas;
    $receiptGroups = $this->receiptGroups($invoice);
    return view('pages.payment.history.result_input', compact('pageConfigs', 'breadcrumbs', 'invoice', 'receiptGroups',
      'start_date', 'finish_date', 'petugas', 'confirmedCashTotal',
      'historicalFallbackTotal', 'confirmedDetailCount', 'historicalDetailCount'));
  }

  
  public function index()
  {
    if (Auth::user()->hasRole(['Administrator','konter'])) {
      return redirect(route('payment_history.input'));
    }
    $pageConfigs = Helper::getPageConfigs();
    $breadcrumbs = [
      ["link" => "/", "name" => __('locale.Home')], ["name" => "History Payment"]
    ];

    if (Auth::user()->hasRole('Administrator')) {
      $invoice = Invoice::all();
    }else {
      $invoice = Invoice::where('user_id', Auth::id())->get();
    }

    $receiptGroups = $this->receiptGroups($invoice);
    return view('pages.payment.history.index', compact('pageConfigs', 'breadcrumbs', 'invoice', 'receiptGroups'));
  }

  public function show($id)
  {
    $pageConfigs = Helper::getPageConfigs();
    $breadcrumbs = [
      ["link" => "/", "name" => __('locale.Home')], ["name" => "History Payment"]
    ];

    $invoice = Invoice::with(['customer', 'user'])->findOrFail($id);
    // A receipt number may have multiple service lines. Scope by customer as
    // well to avoid accidentally combining unrelated historical records.
    $invoiceItems = $invoice->nomor
      ? Invoice::where('nomor', $invoice->nomor)
          ->where('customer_id', $invoice->customer_id)
          ->where('user_id', $invoice->user_id)
          ->orderBy('id')
          ->get()
      : collect([$invoice]);
    $totalHarga = $invoiceItems->sum('harga');
    $totalBayar = $invoiceItems->sum('bayar');

    return view('pages.payment.history.detail', compact(
      'pageConfigs', 'breadcrumbs', 'invoice', 'invoiceItems',
      'totalHarga', 'totalBayar'
    ));
  }

  public function edit($id)
  {
    $pageConfigs = Helper::getPageConfigs();
    $breadcrumbs = [
      ["link" => "/", "name" => __('locale.Home')], ["name" => "History Payment"]
    ];

    $invoice = Invoice::find($id);
    return view('pages.payment.history.edit', compact('pageConfigs', 'breadcrumbs', 'invoice'));
  }

  public function update(Request $request,$id)
  {
    // Correct an allocation, not a cash receipt date or service period.
    $data = $request->validate([
      'nominal_baru' => ['required', 'regex:/^[0-9]+(?:\\.0{1,2})?$/'],
    ]);
    $newAmount = (int) $data['nominal_baru'];

    $result = DB::transaction(function () use ($id, $newAmount) {
      // Serialize edits with other corrections for the same subscription.
      $initial = Invoice::findOrFail($id);
      $subscription = Langganan::where('id', $initial->langganan_id)
        ->lockForUpdate()->first();
      $invoice = Invoice::where('id', $id)->lockForUpdate()->firstOrFail();

      // The original invoice price preserves the tariff applied to this
      // particular historical billing period.
      $charge = (int) $invoice->harga;
      $period = Carbon::parse($invoice->billing_period ?: $invoice->payment_date)
        ->startOfMonth();
      $end = $period->copy()->addMonth();

      $paidInOtherReceipts = DB::table('invoice')
        ->where('langganan_id', $invoice->langganan_id)
        ->where('id', '<>', $invoice->id)
        ->whereRaw('COALESCE(billing_period, DATE(payment_date)) >= ?', [$period->toDateString()])
        ->whereRaw('COALESCE(billing_period, DATE(payment_date)) < ?', [$end->toDateString()])
        ->sum('bayar');

      if ($charge <= 0 || $newAmount + (int) $paidInOtherReceipts > $charge) {
        throw \Illuminate\Validation\ValidationException::withMessages([
          'nominal_baru' => 'Nominal melebihi sisa tagihan layanan untuk bulan ini. Maksimal Rp '
            . number_format(max(0, $charge - (int) $paidInOtherReceipts), 0, '.', ','),
        ]);
      }

      $invoice->bayar = $newAmount;
      $invoice->save();
      return $invoice;
    }, 3);

    return redirect(route('payment_history.show', $result->id))
      ->with('success', 'Nominal pembayaran diperbarui. Status koneksi layanan tidak diubah.');
  }

  /**
   * A multi-line receipt must be reconciled as one operation. Old endpoints
   * cannot safely delete a single line and change MikroTik subscription state.
   */
  private function isGroupedReceipt($invoice)
  {
    if (!$invoice->nomor) {
      return false;
    }
    return Invoice::where('nomor', $invoice->nomor)
      ->where('customer_id', $invoice->customer_id)
      ->where('user_id', $invoice->user_id)
      ->where('id', '<>', $invoice->id)
      ->exists();
  }

  private function isIsolatedTestDatabase()
  {
    return app()->environment('local')
      && DB::connection()->getDatabaseName() === 'payment_test';
  }

  public function delete(Request $request)
  {
    $invoice = Invoice::findOrFail($request->id);

    // Only allow database-only deletion in the isolated local testing DB.
    // A numbered receipt may contain several invoice lines: delete the whole
    // receipt atomically, never leave a partially deleted multi-service receipt.
    if ($this->isIsolatedTestDatabase()) {
      $deleted = DB::transaction(function () use ($invoice) {
        if ($invoice->nomor) {
          return Invoice::where('nomor', $invoice->nomor)
            ->where('customer_id', $invoice->customer_id)
            ->where('user_id', $invoice->user_id)
            ->delete();
        }
        return Invoice::where('id', $invoice->id)->delete();
      });

      // This test-only path does not change subscription status or access
      // MikroTik. Dynamic payment reports reflect the deleted rows.
      return redirect(route('payment_history.index'))
        ->with('success', $deleted . ' detail invoice dihapus dari payment_test tanpa mengubah status layanan.');
    }

    if ($this->isGroupedReceipt($invoice)) {
      return back()->with('error',
        'Invoice gabungan tidak dapat dihapus per detail. Gunakan proses koreksi transaksi terkontrol.');
    }

    $customer = Customer::find($invoice->customer_id);
    if (!$customer) {
      return back()->with('error', 'Customer tidak ditemukan.');
    }

    // Deleting a payment-history record isolates every service belonging to
    // this customer, matching the per-service behavior of the customer page.
    // Router changes are external side effects: commit each local status only
    // after that service reports success, and retain the invoice if any fail.
    $subscriptions = Langganan::where('customer_id', $customer->id)
      ->orderBy('id')
      ->get();

    if ($subscriptions->isEmpty()) {
      return back()->with('error', 'Customer tidak memiliki langganan. Invoice tidak dihapus.');
    }

    $mikro = new Mikromon();
    $failedServices = [];
    $processedBindingGroups = [];

    foreach ($subscriptions as $subscription) {
      $service = Layanan::find($subscription->layanan_id);
      if (!$service) {
        $failedServices[] = 'Langganan #' . $subscription->id . ': layanan tidak ditemukan';
        continue;
      }

      $serviceName = (string) $service->nama;
      $isBinding = Str::contains(strtoupper($serviceName), 'HOTSPOT')
        && Str::contains(strtoupper($serviceName), 'BINDING');

      // CustomerController treats all subscriptions with the same binding
      // service ID as one router binding. Perform that router action once and
      // synchronize every matching local subscription together.
      $bindingKey = $customer->id . ':' . $subscription->layanan_id;
      if ($isBinding && isset($processedBindingGroups[$bindingKey])) {
        continue;
      }

      try {
        $response = $mikro->updateMikrotik(
          $subscription->id,
          $customer->cust_id,
          0,
          $subscription->username ? $subscription->username : null
        );
        $parts = explode(',', (string) $response, 2);
        if (($parts[0] ?? '') !== 'success') {
          $failedServices[] = $serviceName . ' (langganan #' . $subscription->id . '): '
            . ($parts[1] ?? 'isolir router gagal');
          continue;
        }

        if ($isBinding) {
          Langganan::where('customer_id', $customer->id)
            ->where('layanan_id', $subscription->layanan_id)
            ->update(['status' => 0]);
          $processedBindingGroups[$bindingKey] = true;
        } else {
          $subscription->status = 0;
          $subscription->save();
        }
      } catch (\Throwable $exception) {
        report($exception);
        $failedServices[] = $serviceName . ' (langganan #' . $subscription->id . '): terjadi kesalahan saat mengisolir router';
      }
    }

    if (!empty($failedServices)) {
      return back()->with('error',
        'Invoice tidak dihapus karena isolir belum berhasil untuk semua langganan: '
        . implode('; ', $failedServices)
        . '. Langganan yang berhasil diisolir sudah diperbarui statusnya; ulangi setelah kendala diperbaiki.');
    }

    $invoice->delete();
    return redirect(route('payment_history.index'))
      ->with('success', 'Invoice dihapus dan seluruh langganan customer berhasil diisolir.');
  }

  public function deletemultiple(Request $request)
  {
    // The legacy batch path can partially delete records if a MikroTik
    // operation fails mid-loop. A DB transaction cannot roll back router
    // changes, so reject the entire request until reconciliation is designed.
    return back()->with('error',
      'Hapus massal dinonaktifkan untuk mencegah penghapusan sebagian transaksi. Gunakan koreksi manual yang diaudit.');
  }


  public function export()
  {
    return Excel::download(new PaymentHistory, 'Payment History.xlsx');
  }

  public function export_input(Request $request)
  {
    return Excel::download(new PaymentHistory($request->start_date,$request->finish_date,$request->petugas), 'Payment History.xlsx');
  }
}
