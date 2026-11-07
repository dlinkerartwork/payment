{{-- layout --}}
@extends('layouts.contentLayoutMaster')

{{-- page title --}}
@section('title','Payment Rekapitulasi')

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
              <a class="mb-6 btn waves-effect waves-light blue darken-2" href="{{route('payment_rekapitulasi.index')}}" >< Rekapitulasi</a>
            </div>
          </div>
          <div class="row">

            <div class="col s6">
              <h4 class="card-title">Payment Rekapitulasi</h4>
            </div>

          </div>


          <div class="row">
            <div class="col s12">
                <div id="html-view-validations">
                  <form class="formValidate" id="formValidate" action="{{route('payment_rekapitulasi.post')}}" method="POST">
                    @csrf
                    @method('POST')
                    <div class="row">


                      <div class="col s12">
                        <label for="tahun">Tahun Rekap*</label>
                        <div class="input-field" style="margin-top:0px;">
                          <select class="select2 browser-default" name="tahun" id="tahun" placeholder="Cari customer" required>
                            <option value="">Pilih tahun</option>
                            @for ($i=2022; $i <= 2050; $i++)
                              <option value="{{$i}}" {{ $i == now()->year ? 'selected' : '' }}>{{$i}}</option>
                            @endfor
                          </select>
                        </div>
                      </div>


                      <div class="input-field col s12">
                        <button id="tambah-button" class="btn waves-effect waves-light right" type="submit" name="action">Submit
                          <i class="material-icons right">send</i>
                        </button>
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

$("#formValidate").validate({
  rules: {
    tahun: {
      required: true
    },
    },
    //For custom messages
    messages: {
    name:{
      required: "Isikan nama!",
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
    $("#tambah-button").prop('disabled', true);
    $("#tambah-button").html('Please wait...');
        }
});


</script>
@endsection
