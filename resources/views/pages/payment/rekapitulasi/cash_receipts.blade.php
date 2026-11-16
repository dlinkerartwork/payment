{{-- Cash receipt totals are intentionally separate from the legacy billing-period recap. --}}
@extends('layouts.contentLayoutMaster')

@section('title','Penerimaan Kas')
@section('content')
<div class="section">
  <div class="row">
    <div class="col s12">
      <div class="card">
        <div class="card-content">
          <div class="row">
            <div class="col s12">
              <a class="btn blue darken-2" href="{{route('payment_rekapitulasi.index')}}">Pilih Tahun</a>
              <h4>Penerimaan Kas {{$tahun}}</h4>
              <p>Hanya pembayaran dengan tanggal penerimaan tercatat (<code>received_at</code>). Bulan tagihan (<code>billing_period</code>) tidak menentukan bulan penerimaan kas.</p>
              <p><strong>Catatan:</strong> {{$unknownDateCount}} detail invoice historis belum memiliki tanggal penerimaan dan tidak dimasukkan ke rekap ini. Nilai historis tidak diestimasi.</p>
              <table class="striped responsive-table">
                <thead>
                  <tr><th>Bulan Diterima</th><th>Jumlah Nota</th><th>Jumlah Detail Pembayaran</th><th>Kas Diterima</th></tr>
                </thead>
                <tbody>
                  @php
                    $bulanList = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
                    $total = 0;
                    $count = 0;
                    $receiptCount = 0;
                  @endphp
                  @foreach($bulanList as $i => $namaBulan)
                    @php
                      $month = $i + 1;
                      $record = $monthly->get($month);
                      $amount = $record ? $record->total_bayar : 0;
                      $items = $record ? $record->jumlah_detail : 0;
                      $notes = $record ? $record->jumlah_nota : 0;
                      $total += $amount;
                      $count += $items;
                      $receiptCount += $notes;
                    @endphp
                    <tr>
                      <td>{{$namaBulan}}</td>
                      <td>{{$notes}}</td>
                      <td>{{$items}}</td>
                      <td>Rp {{number_format($amount,0,',','.')}}</td>
                    </tr>
                  @endforeach
                </tbody>
                <tfoot>
                  <tr>
                    <th>Total {{$tahun}}</th>
                    <th>{{$receiptCount}}</th>
                    <th>{{$count}}</th>
                    <th>Rp {{number_format($total,0,',','.')}}</th>
                  </tr>
                </tfoot>
              </table>
              <p>Jumlah Nota dihitung berdasarkan nomor nota, customer, dan petugas. Invoice tanpa nomor dihitung sendiri-sendiri. Satu nota prepaid dapat mencakup beberapa detail dan beberapa periode tagihan.</p>
              <p>Rekap ini belum mengurangi biaya operasional atau pengeluaran. Karena itu angkanya adalah penerimaan bruto, bukan saldo bersih.</p>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection
