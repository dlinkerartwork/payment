{{-- layout --}}
@extends('layouts.contentLayoutMaster')

{{-- page title --}}
@section('title','Rekapitulasi')

{{-- vendor styles --}}
@section('vendor-style')
<link rel="stylesheet" type="text/css" href="{{asset('vendors/flag-icon/css/flag-icon.min.css')}}">
<link rel="stylesheet" type="text/css" href="{{asset('vendors/data-tables/css/jquery.dataTables.min.css')}}">
<link rel="stylesheet" type="text/css"
  href="{{asset('vendors/data-tables/extensions/Responsive/css/responsive.dataTables.min.css')}}">
<link rel="stylesheet" type="text/css" href="{{asset('vendors/data-tables/css/select.dataTables.min.css')}}">
<link rel="stylesheet" type="text/css" href="{{asset('vendors/sweetalert/sweetalert.css')}}">

@endsection

{{-- page style --}}
@section('page-style')
<link rel="stylesheet" type="text/css" href="{{asset('css/pages/data-tables.css')}}">
<style>
/* DataTables scrollX memisahkan tabel utama dan footer. */
#page-length-option_wrapper .dataTables_scrollFoot {
    display: block !important;
    visibility: visible !important;
    overflow-x: auto !important;
    overflow-y: hidden !important;
    -webkit-overflow-scrolling: touch;
}
#page-length-option_wrapper .dataTables_scrollFoot tfoot {
    display: table-footer-group !important;
}
#page-length-option_wrapper .dataTables_scrollFoot tfoot th {
    background: #f1f5f9;
    padding: 10px 8px;
}
#page-length-option_wrapper .dataTables_scrollFoot tfoot th:first-child {
    text-align: left;
    white-space: normal;
}
#page-length-option_wrapper .dataTables_scrollFoot tfoot th:not(:first-child) {
    text-align: right;
    white-space: nowrap;
}
</style>
@endsection


{{-- page content --}}
@section('content')
<div class="section section-data-tables">

  <!-- Page Length Options -->
  <div class="row">
    <div class="col s12">
      <div class="card animate fadeUp">
        <div class="card-content">
          <div class="row">
            <div class="col s4">
              <a class="mb-6 btn waves-effect waves-light blue darken-2" href="{{route('payment_rekapitulasi.index')}}" >< Rekapitulasi</a>
            </div>
          </div>
          <div class="row">
            <div class="col s6">
              <h4 class="card-title">Rekapitulasi Detail</h4>
            </div>
            <div class="col s6">
              <div class="right-align">
                @can ('Payment Rekapitulasi')
                  <a class="mb-6 btn waves-effect waves-light teal darken-2" href="{{route('payment_rekapitulasi.export',$tahun)}}" >Export XLSX</a>
                  <a class="mb-6 btn waves-effect waves-light blue darken-2" href="{{route('payment_rekapitulasi.cash_receipts',$tahun)}}">Penerimaan Kas</a>
                  <a class="mb-6 btn waves-effect waves-light purple lightrn-1" href="{{route('payment_rekapitulasi.index')}}">Pilih Tahun</a>
                @endcan
              </div>
            </div>
          </div>


          <div class="row">
            <div class="col s12">
              <p>Rekap alokasi berdasarkan bulan tagihan, bukan tanggal uang diterima. Operasional Rp2.000 adalah estimasi per customer per bulan jika semua langganan yang tercatat saat ini lunas; bukan pengeluaran aktual dan historisnya dapat berbeda.</p>
              <table id="page-length-option" class="display">
                <thead>
                  <tr>
                    <th>Nama</th>
                    <th>Jan {{$tahun}}</th>
                    <th>Feb {{$tahun}}</th>
                    <th>Mar {{$tahun}}</th>
                    <th>Apr {{$tahun}}</th>
                    <th>Mei {{$tahun}}</th>
                    <th>Jun {{$tahun}}</th>
                    <th>Jul {{$tahun}}</th>
                    <th>Agt {{$tahun}}</th>
                    <th>Sep {{$tahun}}</th>
                    <th>Okt {{$tahun}}</th>
                    <th>Nov {{$tahun}}</th>
                    <th>Des {{$tahun}}</th>
                  </tr>
                </thead>
                <tbody>
@foreach ($rows as $data)
<tr>
<td>({{$data->cust_id}}) {{$data->nama}} ({{$data->alamat}})</td>
@for ($month = 1; $month <= 12; $month++)
<td>{{number_format($data->monthly[$month],0,".",",")}}</td>
@endfor
</tr>
@endforeach
</tbody>
<tfoot>
<tr><th>Total</th>
@for ($month = 1; $month <= 12; $month++)
<th>{{number_format($totals[$month],0,".",",")}}</th>
@endfor
</tr>
<tr><th>Operasional (estimasi)</th>
@for ($month = 1; $month <= 12; $month++)
<th>{{number_format($operational[$month],0,".",",")}}</th>
@endfor
</tr>
<tr><th>Saldo (estimasi)</th>
@for ($month = 1; $month <= 12; $month++)
<th>{{number_format($balance[$month],0,".",",")}}</th>
@endfor
</tr>
</tfoot>
              </table>
             </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Scroll - vertical, dynamic height -->

</div>


@endsection

{{-- vendor scripts --}}
@section('vendor-script')
<script src="{{asset('vendors/data-tables/js/jquery.dataTables.min.js')}}"></script>
<script src="{{asset('vendors/data-tables/extensions/Responsive/js/dataTables.responsive.min.js')}}"></script>
<script src="{{asset('vendors/data-tables/js/dataTables.select.min.js')}}"></script>
<script src="{{asset('vendors/jquery-validation/jquery.validate.min.js')}}"></script>
<script src="{{asset('vendors/sweetalert/sweetalert.min.js')}}"></script>
@endsection

{{-- page script --}}
@section('page-script')
<script src="{{asset('js/scripts/data-tables.js')}}"></script>
<script src="{{asset('js/scripts/advance-ui-modals.js')}}"></script>
<script>
$(function () {
    var $wrapper = $('#page-length-option_wrapper');
    var $body = $wrapper.find('.dataTables_scrollBody');
    var $foot = $wrapper.find('.dataTables_scrollFoot');
    var $head = $wrapper.find('.dataTables_scrollHead');

    // Tidak menginisialisasi DataTables lagi: konfigurasi ada di data-tables.js.
    if (!$body.length || !$foot.length || !$head.length) return;

    var syncing = false;
    function syncFrom($source) {
        if (syncing) return;
        syncing = true;
        var left = $source.scrollLeft();
        if ($source[0] !== $body[0]) $body.scrollLeft(left);
        if ($source[0] !== $foot[0]) $foot.scrollLeft(left);
        if ($source[0] !== $head[0]) $head.scrollLeft(left);
        syncing = false;
    }

    $body.off('scroll.rekapSync').on('scroll.rekapSync', function () {
        syncFrom($body);
    });
    $foot.off('scroll.rekapSync').on('scroll.rekapSync', function () {
        syncFrom($foot);
    });

    // Posisi awal header/footer mengikuti tabel utama.
    syncFrom($body);
});
</script>
@endsection
