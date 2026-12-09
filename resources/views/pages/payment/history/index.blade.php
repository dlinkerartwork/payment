
{{-- layout --}}
@extends('layouts.contentLayoutMaster')

{{-- page title --}}
@section('title','History Payment')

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
              <a class="mb-6 btn waves-effect waves-light blue darken-2" href="{{route('payment_history.index')}}" >< History</a>
            </div>
          </div>
          <div class="row">
            <div class="col s6">
              <h4 class="card-title">History Payment</h4>
		
            </div>
            <div class="col s6">
              <div class="right-align">
                <a class="mb-6 btn waves-effect waves-light teal darken-2" href="{{route('payment_history.export')}}" >Export XLSX</a>
              </div>
            </div>
          </div>


          <div class="row">
            <div class="col s12">
              <table id="page-length-option" class="display">
                <thead>
                  <tr>
                    <th>Nomor</th>
                    <th>Customer ID</th>
                    <th>Nama</th>
                    <th>Layanan</th>
                    <th>Total Tagihan</th>
                    <th>Total Bayar</th>
                    <th>Tanggal Diterima</th>
                    <th>Periode Tagihan</th>
                    <th>Petugas</th>
                    <th>#</th>
                  </tr>
                </thead>
                <tbody>
                  @php
                    $total_semua=0;
                  @endphp
                  @foreach ($receiptGroups as $receiptItems)
                    @php
                      $data = $receiptItems->first();
                      $hargaReceipt = $receiptItems->sum('harga');
                      $bayarReceipt = $receiptItems->sum('bayar');
                      $layananReceipt = $receiptItems->pluck('nama_layanan')->filter()->unique()->implode(', ');
                      $total_semua += $bayarReceipt;
                    @endphp
                    <tr>
                      <td>{{$data->nomor ?: 'Tanpa nomor #'.$data->id}}</td>
                      <td>{{$data->customer ? $data->customer->cust_id : '-'}}</td>
                      <td>{{$data->customer ? $data->customer->nama : 'Customer tidak ditemukan'}} ({{$data->customer ? $data->customer->alias : '-'}})</td>
                      <td>{{$layananReceipt}} @if($receiptItems->count() > 1) ({{$receiptItems->count()}} detail) @endif</td>
                      <td>{{number_format($hargaReceipt,0,".",",")}}</td>
                      <td>{{number_format($bayarReceipt,0,".",",")}}</td>
                      <td>{{$receiptItems->pluck('received_at')->filter()->sort()->first() ?: 'Tidak tercatat (historis)'}}</td>
                      <td>{{$receiptItems->map(function ($item) { return \Carbon\Carbon::parse($item->billing_period ?: $item->payment_date)->format('m/Y'); })->unique()->implode(', ')}}</td>
                      <td>{{$data->user ? $data->user->name : '-'}}</td>
                      <td>
                        @can('Payment History Update')
                          <a class="btn round box-shadow-1 px-2 waves-effect waves-light edit cyan"
                             href="{{route('payment_history.show',$data->id)}}" title="Lihat seluruh detail invoice">
                            <i class="material-icons dp48">description</i>
                          </a>
                        @endcan
                      </td>
                    </tr>
                  @endforeach

                </tbody>
                <tfoot style="display: contents !important;">
                  <tr>
                    <th colspan="5">Total</th>
                    <th>{{number_format($total_semua,0,".",",")}}</th>
                    <th></th>
                    <th></th>
                    <th></th>
                    <th></th>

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




<form id="form_delete" action="{{route('payment_history.delete')}}" method="post">
  @csrf
  @method('DELETE')
<input id="invoice_delete_id" type="hidden" name="id" value="">
<input id="invoice_delete_cust_id" type="hidden" name="cust_id" value="">
</form>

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

function delete_data(id, cust_id) {
  swal({
   title: "Anda yakin?",
   text: "Ingin menghapus Invoice?!",
   icon: 'warning',
   dangerMode: true,
   buttons: {
     cancel: 'Tidak, Batalkan!',
     delete: 'Ya, Hapus saja!'
   }
 }).then(function (willDelete) {
   if (willDelete) {
     $("#invoice_delete_id").val(id);
     $("#invoice_delete_cust_id").val(id);
     $("#form_delete").submit();
     swal("Invoice berhasil dihapus!", {
       icon: "success",
       title: 'Berhasil',
     });
   } else {
     swal("Hapus Invoice dibatalkan!", {
       title: 'Dibatalkan',
       icon: "error",
     });
   }
 });
};


</script>
@endsection
