{{-- layout --}}
@extends('layouts.contentLayoutMaster')

{{-- page title --}}
@section('title','Cari Pelanggan Hotspot')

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
            <div class="col s6">
              <h5>Remove False Active Session Hotspot</h5>
            </div>
          </div>
          <div class="row">
            <div class="col s12">
              <!-- <h4 class="card-title">Cari Pelanggan</h4> -->
            </div>

          </div>


          <div class="row">
            <div class="col s12">
                <div id="html-view-validations">
                  <form class="formValidate" id="formValidate" action="{{route('hotspot.show')}}" method="POST">
                    @csrf
                    @method('POST')
                    <div class="row">

                      <div class="col m12">
                        <label for="customer">Customer*</label>
                        <div class="input-field" style="margin-top:0px;">
                          <select class="select2 browser-default" name="customer" id="customer" placeholder="Cari customer" required>
                            <option value="">Pilih customer</option>
                          @foreach ($customer as $key)
                            @foreach ($key->langganan as $lg)
                            <option value="{{$key->id}}">{{$key->cust_id}} - {{$key->nama}} - {{$key->alias}} ( {{$lg->username}} / {{$lg->password}} ) - {{$key->alamat}} </option>
                            @endforeach
                          @endforeach
                          </select>
                        </div>
                      </div>

                      <div class="input-field col s12">
                        <div id="tambah-button" class="btn waves-effect waves-light right"  name="action">Remove Active
                          <i class="material-icons right">send</i>
                        </div>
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


$("#tambah-button").click(function(){
  $.post("/hotspot/remove/active",
  {
    customer_id: $('#customer').val(),
  },
  function(data, status){
    alert("Data: " + data);
    $('#customer').val("");
    $('#customer').prop('selectedIndex', 0);
    location.reload();
  });
});


$("#formValidate").validate({
  rules: {
    customer: {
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
