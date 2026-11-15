{{-- layout --}}
@extends('layouts.contentLayoutMaster')

{{-- page title --}}
@section('title','Detail Payment')

{{-- vendor styles --}}
@section('vendor-style')
<link rel="stylesheet" type="text/css" href="{{asset('vendors/flag-icon/css/flag-icon.min.css')}}">
<link rel="stylesheet" type="text/css" href="{{asset('vendors/data-tables/css/jquery.dataTables.min.css')}}">
<link rel="stylesheet" type="text/css"
  href="{{asset('vendors/data-tables/extensions/Responsive/css/responsive.dataTables.min.css')}}">
<link rel="stylesheet" type="text/css" href="{{asset('vendors/data-tables/css/select.dataTables.min.css')}}">
<link rel="stylesheet" type="text/css" href="{{asset('vendors/sweetalert/sweetalert.css')}}">
<link rel="stylesheet" type="text/css" href="{{asset('vendors/select2/select2.min.css')}}">
<link rel="stylesheet" type="text/css" href="{{asset('vendors/select2/select2-materialize.css')}}">

@endsection

{{-- page style --}}
@section('page-style')
<link rel="stylesheet" type="text/css" href="{{asset('css/pages/data-tables.css')}}">

<style>
.text-wrap{
  white-space:normal;
}
.width-200{
  width:200px;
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
              <a class="mb-6 btn waves-effect waves-light blue darken-2" href="{{route('payment_history.index')}}" >< History</a>
            </div>
          </div>
          <div class="row">
            <div class="col s6">
              <h4 class="card-title">Detail Payment</h4>
            </div>

          </div>


          <div class="row">
            <div class="col s12">
                <div id="html-view-validations">
                  <form class="formValidate" id="formValidate" action="" method="POST">
                    <div class="row">

                      <div class="input-field col l12 m12">
                        <label for="nomor">Nomor*</label>
                        <input class="validate" required="" readonly id="nomor" placeholder="" name="nomor" type="text" value="{{$invoice->nomor}}">
                      </div>

                      <div class="input-field col l12 m12">
                        <label for="customer_id">Customer ID*</label>
                        <input class="validate" required="" readonly id="customer_id" placeholder="" name="customer_id" type="text" value="{{$invoice->customer->cust_id}}">
                      </div>

                      <div class="input-field col l12 m12">
                        <label for="no_identitas">No Identitas*</label>
                        <input class="validate" required="" readonly id="no_identitas" placeholder="" name="no_identitas" type="text" value="{{$invoice->customer->no_identitas}}">
                      </div>

                      <div class="input-field col l12 m12">
                        <label for="nama">Nama*</label>
                        <input class="validate"  readonly id="nama" placeholder="" name="nama" type="text" value="{{$invoice->customer->nama}}">
                      </div>

                      <div class="input-field col l12 m12">
                        <label for="alamat">Alamat*</label>
                        <input class="validate"  readonly id="alamat" placeholder="" name="alamat" type="text" value="{{$invoice->customer->alamat}}">
                      </div>

                      <div class="input-field col l12 m12">
                        <label for="hp">HP*</label>
                        <input class="validate"  readonly id="hp" placeholder="" name="hp" type="text" value="{{$invoice->customer->hp}}">
                      </div>


                      <div class="col s12" style="margin:16px 0;">
                        <h6>Rincian Layanan — Invoice {{$invoice->nomor}}</h6>
                        <table class="striped responsive-table">
                          <thead>
                            <tr>
                              <th>Layanan</th>
                              <th>Harga</th>
                              <th>Bayar</th>
                              <th>Periode Tagihan</th>
                              <th>Tanggal Diterima</th>
                              <th>Aksi Detail</th>
                            </tr>
                          </thead>
                          <tbody>
                            @foreach ($invoiceItems as $item)
                              <tr>
                                <td>{{$item->nama_layanan}}</td>
                                <td>Rp {{number_format($item->harga,0,".",",")}}</td>
                                <td>Rp {{number_format($item->bayar,0,".",",")}}</td>
                                <td>{{\Carbon\Carbon::parse($item->billing_period ?: $item->payment_date)->format('m/Y')}}</td>
                                <td>{{$item->received_at ?: 'Tidak tercatat (historis)'}}</td>
                                <td>
                                  @can('Payment History Update')
                                    <a href="{{route('payment_history.edit',$item->id)}}">Edit nominal</a>
                                  @endcan
                                </td>
                              </tr>
                            @endforeach
                          </tbody>
                          <tfoot>
                            <tr>
                              <th>Total</th>
                              <th>Rp {{number_format($totalHarga,0,".",",")}}</th>
                              <th>Rp {{number_format($totalBayar,0,".",",")}}</th>
                              <th></th>
                              <th></th>
                              <th></th>
                            </tr>
                          </tfoot>
                        </table>
                      </div>

                      <div class="input-field col l12 m12">
                        <label for="petugas">Petugas*</label>
                        <input class="validate" readonly id="petugas" placeholder="" name="petugas" type="text" value="{{$invoice->user->name}}">
                      </div>

                      <div class="input-field col s12">
                        <button id="btn_print" type="button" class="btn waves-effect waves-light center-align blue darken-2" href="{{route('payment_history.print_receipt')}}">Print
                            <i class="material-icons right">print</i>
                          </button>

                        {{-- A multi-line receipt must not offer a misleading
                             single-row delete action. Detail deletion logic
                             requires separate reconciliation safeguards. --}}
                        @can ('Payment History Delete')
                        @if ($invoiceItems->count() === 1 || (app()->environment('local') && DB::connection()->getDatabaseName() === 'payment_test'))
                          <button id="tambah-button" type="button" class="btn waves-effect waves-light right red darken-2" onclick="delete_data('{{$invoice->id}}')">Delete{{ $invoiceItems->count() > 1 ? ' Nota' : '' }}
                            <i class="material-icons right">delete_forever</i>
                          </button>
                        @endif
                        @endcan

                        @if ($invoiceItems->count() === 1)
                        @can ('Payment History Update')
                          <a id="edit-button" class="btn waves-effect waves-light right teal darken-2 mr-1" href="{{route('payment_history.edit',$invoice->id)}}">Edit Nominal
                            <i class="material-icons right">edit</i>
                          </a>
                        @endcan
                        @endif
                      </div>
                    </div>
                  </form>
                </div>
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
</form>

@endsection

{{-- vendor scripts --}}
@section('vendor-script')
<script src="{{asset('vendors/data-tables/js/jquery.dataTables.min.js')}}"></script>
<script src="{{asset('vendors/data-tables/extensions/Responsive/js/dataTables.responsive.min.js')}}"></script>
<script src="{{asset('vendors/data-tables/js/dataTables.select.min.js')}}"></script>
<script src="{{asset('vendors/jquery-validation/jquery.validate.min.js')}}"></script>
<script src="{{asset('vendors/sweetalert/sweetalert.min.js')}}"></script>
<script src="{{asset('vendors/select2/select2.full.min.js')}}"></script>
@endsection

{{-- page script --}}
@section('page-script')
<script src="{{asset('js/scripts/data-tables.js')}}"></script>
<script src="{{asset('js/scripts/advance-ui-modals.js')}}"></script>
<script src="{{asset('js/scripts/form-select2.js')}}"></script>
<script>

function disable_print() {
  $("#btn_print").prop('disabled', true);
  $("#btn_print").html('Please wait...');
}

function enable_print() {
  $("#btn_print").prop('disabled', false);
  $("#btn_print").html('Print <i class="material-icons right">print</i>');
}

$("#btn_print").on('click',function(){
  disable_print();
  var values = []

  values.push({ // *expand the array to include a csrf token*
    name: "_method",
    value: "POST"
  });
  values.push({ // *expand the array to include a csrf token*
    name: '_token',
    value: $('meta[name="csrf-token"]').attr('content') // getCookie function from django docs
  });

  values.push({ // *expand the array to include a csrf token*
    name: 'id',
    value: '{{$invoice->id}}' // getCookie function from django docs
  });

  $.ajax({
      type: 'POST',
      url: "{{route('payment_history.print_receipt')}}",
      data: values,
      statusCode: {

      200: function(data) {
        enable_print();
        var data = data;
          var message = data.message;
          M.toast({ html: "Success! "+message })
      },
      400: function(data) {
          enable_print();
          var data = data;
          var message = data.responseJSON.message;
            M.toast({ html: "Error! "+data.responseJSON.message })

      },
      500: function(data) {
          enable_print();
          M.toast({ html: "Error! Something Wrong, please contact Administrator!" })

      },
    },
  });
});

    function delete_data(id) {
      swal({
       title: "Anda yakin?",
       text: @json($invoiceItems->count() > 1
         ? 'Hapus seluruh '.$invoiceItems->count().' detail pada nota ini dari database testing?'
         : 'Hapus invoice ini dari database testing?'),
       icon: 'warning',
       dangerMode: true,
       buttons: {
         cancel: 'Tidak, Batalkan!',
         delete: 'Ya, Hapus saja!'
       }
     }).then(function (willDelete) {
       if (willDelete) {
         $("#invoice_delete_id").val(id);
         $("#form_delete").submit();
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
