{{-- layout --}}
@extends('layouts.contentLayoutMaster')

{{-- page title --}}
@section('title','Payment Input')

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
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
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
              <a class="mb-6 btn waves-effect waves-light blue darken-2" href="{{route('payment_input.index')}}" >< Input</a>
            </div>
          </div>
          <div class="row">

            <div class="col s6">
              <h4 class="card-title">Payment Input</h4>
            </div>

          </div>


          <div class="row">
            <div class="col s12">
              <br>
                <center><img src="{{asset('images/success.png')}}" alt="" class="circle responsive-img" style="height:200px;"></center>
                <center><h5>Pembayaran Customer {{$customer->cust_id}} - {{$customer->nama}} berhasil!</h5></center>
                <br>
                <br>
                <br>


                <center>
                  <button id="btn_print" type="button" class="btn waves-effect waves-light center-align blue darken-2 mb-3" href="{{route('payment_input.print_receipt')}}">Print
                      <i class="material-icons right">print</i>
                    </button>



                  <a class="btn waves-effect waves-light center-align teal darken-2 mb-3" href="{{route('payment_input.index')}}">Input Payment
                    <i class="material-icons right">send</i>
                  </a>

@php
  // The success page receives all invoice lines from the completed request.
  // Build the share text from saved rows, not from client-submitted totals.
  $receiptNumber = count($invoices) ? $invoices[0]->nomor : $nomor;
  $receiptDue = collect($invoices)->sum('harga');
  $receiptPaid = collect($invoices)->sum('bayar');
  $cashDate = count($invoices) ? $invoices[0]->received_at : null;
  $shareLines = [
    '*NOTA PEMBAYARAN INTERNET*',
    'Nomor: ' . $receiptNumber,
    'Customer: ' . $customer->cust_id . ' - ' . $customer->nama,
    'Tanggal diterima: ' . ($cashDate ?: 'Tidak tercatat'),
    'Rincian:'
  ];
  foreach ($invoices as $line) {
    $period = \Carbon\Carbon::parse($line->billing_period ?: $line->payment_date)->format('m/Y');
    $shareLines[] = $line->nama_layanan . ' (' . $period . ')';
    $shareLines[] = '  Tagihan Rp ' . number_format($line->harga, 0, ',', '.')
      . ' | Bayar Rp ' . number_format($line->bayar, 0, ',', '.');
  }
  $shareLines[] = 'Total Tagihan: Rp ' . number_format($receiptDue, 0, ',', '.');
  $shareLines[] = 'Total Bayar: Rp ' . number_format($receiptPaid, 0, ',', '.');
  $shareText = implode("\n", $shareLines);
@endphp
                  <a class="btn bg-green mb-3" style="margin-left: .2rem; background-color: #1bad1b;"
                     href="https://wa.me/?text={{rawurlencode($shareText)}}" target="_blank" rel="noopener noreferrer">
                     <i class="fa fa-whatsapp" style="font-size:18px;"></i> Bagikan
                  </a>
		</center>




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
    value: '{{ $invoices[0]->id }}' // DB invoice line ID, not subscription ID
  });
  
  $.ajax({
      type: 'POST',
      url: "{{route('payment_input.print_receipt')}}",
      data: values,
      error: function(xhr) {
        enable_print();
        var message = (xhr.responseJSON && xhr.responseJSON.message)
          ? xhr.responseJSON.message : 'Tidak dapat mencetak struk.';
        M.toast({ html: message });
      },
      statusCode: {

      200: function(data) {
        enable_print();
        var data = data;
        console.log(data.data);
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

</script>
@endsection
