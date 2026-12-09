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
              <h4 class="card-title">History Payment</h4>
            </div>

          </div>


          <div class="row">
            <div class="col s12">
                <div id="html-view-validations">
                  @if ($errors->any())
                    <div class="card-panel red lighten-5 red-text text-darken-3" role="alert">
                      <ul>
                        @foreach ($errors->all() as $error)
                          <li>{{$error}}</li>
                        @endforeach
                      </ul>
                    </div>
                  @endif
                  <form class="formValidate" id="formValidate" action="{{route('payment_history.result')}}" method="POST">
                    @csrf
                    @method('POST')
                    <div class="row">
                      <div class="input-field col l12 m12">
                        <label for="tanggal_awal">Tanggal Awal Penerimaan*</label>
                        <input type="text" id="tanggal_awal" name="tanggal_awal" required class="datepicker">
                      </div>

                      <div class="input-field col l12 m12">
                        <label for="tanggal_akhir">Tanggal Akhir Penerimaan*</label>
                        <input type="text" id="tanggal_akhir" name="tanggal_akhir" required class="datepicker">
                      </div>

                      <div class="col m12">
                        <label for="petugas">Petugas*</label>
                        <div class="input-field" style="margin-top:0px;">
                          <select class="select2 browser-default" name="petugas" id="petugas" placeholder="Cari petugas" required>
                            <option value="">Pilih petugas</option>
                            <option value="-1">Semua</option>
                          @foreach ($user as $key)
                            <option value="{{$key->id}}">{{$key->name}}</option>
                          @endforeach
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

$('.datepicker').datepicker({
  format : 'yyyy-mm-dd',
});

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
