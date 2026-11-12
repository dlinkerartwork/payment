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
  $text ='%0A---------%0A*
Pembayaran*%0A%0A
Tanggal Bayar: '.$tgl_bayar.' %0A
Kode Pelanggan : '.$customer->cust_id.' %0A
Nama : '.$customer->nama.' %0A
Harga : '.number_format($total).' %0A';
if($sudah>0){
  $text .='Sudah Bayar : '.number_format($sudah).' %0A';
}
$text .='Subtotal : '.number_format($subtotal).' %0A
Bayar : '.number_format($bayar).' %0A';
if($selisih>0)
	{
    $text .='Kurang Bayar Rp. '.number_format(abs($selisih),0,".",",").' %0A';
  }
  else if( $selisih<0 ){
    $text .='Lebih Bayar Rp. '.number_format(abs($selisih),0,".",",").' %0A';
  }
$text .= '---------';
@endphp

		  <a class="btn bg-green mb-3" style="margin-left: .2rem; background-color: #1bad1b;" href="whatsapp://send?text=
{{$text}}" target="_blank"><i class="fa fa-whatsapp" style="font-size:18px;"></i> Bagikan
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
    value: '{{$lgg_id}}' // getCookie function from django docs
  });
  
  values.push({ // *expand the array to include a csrf token*
    name: 'sudah',
    value: '{{$sudah}}' // getCookie function from django docs
  });
  
  values.push({ // *expand the array to include a csrf token*
    name: 'bayar',
    value: '{{$bayar}}' // getCookie function from django docs
  });
  
  values.push({ // *expand the array to include a csrf token*
    name: 'total',
    value: '{{$total}}' // getCookie function from django docs
  });
 
  values.push({ // *expand the array to include a csrf token*
    name: 'tgl_bayar',
    value: '{{$tgl_bayar}}' // getCookie function from django docs
  });
  
  values.push({ // *expand the array to include a csrf token*
    name: 'customer_id',
    value: '{{$customer->id}}' // getCookie function from django docs
  });
  
  values.push({ // *expand the array to include a csrf token*
    name: 'nama',
    value: '{{$customer->nama}}' // getCookie function from django docs
  });
  
  values.push({ // *expand the array to include a csrf token*
    name: 'nomor',
    value: '{{$nomor}}' // getCookie function from django docs
  });
  
  values.push({ // *expand the array to include a csrf token*
    name: 'cust_id',
    value: '{{$customer->cust_id}}' // getCookie function from django docs
  });

  $.ajax({
      type: 'POST',
      url: "{{route('payment_input.print_receipt')}}",
      data: values,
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
