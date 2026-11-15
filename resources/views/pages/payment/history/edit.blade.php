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
              <h4 class="card-title">Edit Payment</h4>
            </div>

          </div>


          <div class="row">
            <div class="col s12">
                <div id="html-view-validations">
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


                      <div class="input-field col l12 m12" id="nama_layanan_field">
                        <label for="nama_layanan">Nama Layanan*</label>
                        <input class="validate" id="nama_layanan" readonly placeholder="" name="nama_layanan" type="text" value="{{$invoice->nama_layanan}}">
                      </div>

                      <div class="input-field col l12 m12">
                        <label for="harga">Harga*</label>
                        <input class="validate" readonly id="harga" placeholder="" name="harga" type="text" value="{{number_format($invoice->harga,0,".",",")}}">
                      </div>

                      <div class="input-field col l12 m12" id="nominal_pajak_field">
                        <label for="bayar">Jumlah Bayar*</label>
                        <input class="validate" id="bayar" placeholder="" readonly required name="bayar" type="text" value="{{number_format($invoice->bayar,0,".",",")}}">
                      </div>

                      <div class="input-field col l12 m12">
                        <label for="petugas">Petugas*</label>
                        <input class="validate" readonly id="petugas" placeholder="" name="petugas" type="text" value="{{$invoice->user->name}}">
                      </div>
                    </div>
                </div>
            </div>
          </div>
        </div>
      </div>
    </div>




    <div class="col s12">
      <div class="card animate fadeUp">
        <div class="card-content">
          <div class="row">
            <div class="col s6">
              <h4 class="card-title">Nominal Baru</h4>
            </div>

          </div>

          <div class="row">
            <div class="col s12">
                <div id="html-view-validations">
                  <form class="formValidate" id="formValidate_edit" action="{{route('payment_history.update',$invoice->id)}}" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="row">

                      <div class="input-field col l12 m12" id="nominal_pajak_field">
                        <label for="nominal_baru">Jumlah Bayar*</label>
                        <input class="validate" id="nominal_baru" placeholder="0" required min="0" step="any" name="nominal_baru" type="number" value="{{old('nominal_baru', $invoice->bayar)}}">
                        @error('nominal_baru')
                          <div class="red-text" role="alert">{{$message}}</div>
                        @enderror
                        <p>Koreksi nominal pembayaran untuk periode invoice ini. Tidak mengubah tanggal, periode tagihan, atau status koneksi layanan.</p>
                      </div>

                      <div class="input-field col s12">
                        @can ('Payment History Update')
                          <button id="edit-button" class="btn waves-effect waves-light right teal darken-2 mr-1"  type="submit">Simpan
                            <i class="material-icons right">save</i>
                          </button>
                        @endcan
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

$("#formValidate_edit").validate({
  rules: {
    nominal_baru: {
      required: true,
    },

    },
    //For custom messages
    messages: {
    nominal_baru:{
      required: "Isikan nominal baru!",
    },
    },
    errorElement : 'div',
    errorPlacement: function(error, element) {
      var placement = $(element).data('error');
      if (placement) {
        $(placement).append(error)
      } else {
    error.insertAfter(element);
    }
  },
  submitHandler: function(form) {
    form.submit();
    $("#edit-button").prop('disabled', true);
    $("#edit-button").html('Please wait...');
        }
});

</script>
@endsection
