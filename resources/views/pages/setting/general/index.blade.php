

{{-- layout --}}
@extends('layouts.contentLayoutMaster')

{{-- page title --}}
@section('title','General')

{{-- vendor styles --}}
@section('vendor-style')
<link rel="stylesheet" type="text/css" href="{{asset('vendors/flag-icon/css/flag-icon.min.css')}}">
<link rel="stylesheet" type="text/css" href="{{asset('vendors/sweetalert/sweetalert.css')}}">
<link rel="stylesheet" type="text/css" href="{{asset('vendors/select2/select2.min.css')}}">
<link rel="stylesheet" type="text/css" href="{{asset('vendors/select2/select2-materialize.css')}}">

@endsection


{{-- page content --}}
@section('content')
<div class="section section-data-tables">
  <form class="formValidate" id="formValidate" action="#" method="POST">
    @csrf
    @method('PUT')

  <!-- Page Length Options -->
  <div class="row">
    <div class="col s12 m6">
      <div class="card animate fadeUp">

        <div class="card-content">
          <div class="row">
            <div class="col s6">
              <h4 class="card-title">Invoice</h4>
            </div>
            <div class="col s6">
              <div class="right-align">
              </div>
            </div>
          </div>


          <div class="row">
            <div class="col s12">


              <div class="input-field col s12">
                <label for="prefix_nomor_invoice">Prefix Nomor Invoice (tambahkan variable {NOMOR} untuk generate nomor invoice)*</label>
                <input id="prefix_nomor_invoice" name="prefix_nomor_invoice" type="text" placeholder="" value="{{$prefix_nomor_invoice}}"  data-error=".errorTxt-prefix_nomor_invoice">
                <small class="errorTxt-prefix_nomor_invoice"></small>
              </div>

              <div class="input-field col s12">
                <label for="counter_nomor_invoice">Counter Nomor Invoice*</label>
                <input id="counter_nomor_invoice" name="counter_nomor_invoice" type="text" placeholder="" value="{{$counter_nomor_invoice}}"  data-error=".errorTxt-counter_nomor_invoice">
                <small class="errorTxt-counter_nomor_invoice"></small>
              </div>

                <div class="input-field col s12">
                  <label for="panjang_nomor_invoice">Panjang Nomor Invoice*</label>
                  <input id="panjang_nomor_invoice" name="panjang_nomor_invoice" type="text" placeholder="" value="{{$panjang_nomor_invoice}}" data-error=".errorTxt-panjang_nomor_invoice">
                  <small class="errorTxt-panjang_nomor_invoice"></small>
                </div>

            </div>
          </div>
        </div>


      </div>
    </div>

    <div class="col s12 m6">
      <div class="card animate fadeUp">

        <div class="card-content">
          <div class="row">
            <div class="col s6">
              <h4 class="card-title">Tagihan</h4>
            </div>
            <div class="col s6">
              <div class="right-align">
              </div>
            </div>
          </div>


          <div class="row">
            <div class="col s12">


              <div class="input-field col s12">
                <label for="prefix_customer_id">Prefix Customer ID (tambahkan variable {NOMOR} untuk generate Customer ID)*</label>
                <input id="prefix_customer_id" name="prefix_customer_id" type="text" placeholder="" value="{{$prefix_customer_id}}"  data-error=".errorTxt-prefix_customer_id">
                <small class="errorTxt-prefix_customer_id"></small>
              </div>

              <div class="input-field col s12">
                <label for="counter_customer_id">Counter Customer ID*</label>
                <input id="counter_customer_id" name="counter_customer_id" type="text" placeholder="" value="{{$counter_customer_id}}"  data-error=".errorTxt-counter_customer_id">
                <small class="errorTxt-counter_customer_id"></small>
              </div>

                <div class="input-field col s12">
                  <label for="panjang_customer_id">Panjang Customer ID*</label>
                  <input id="panjang_customer_id" name="panjang_customer_id" type="text" placeholder="" value="{{$panjang_customer_id}}" data-error=".errorTxt-panjang_customer_id">
                  <small class="errorTxt-panjang_customer_id"></small>
                </div>

            </div>
          </div>
        </div>


      </div>
    </div>


  </div>

  <div class="row">
    <div class="col s12 m6">
      <div class="card animate fadeUp">

        <div class="card-content">
          <div class="row">
            <div class="col s6">
              <h4 class="card-title">Thermal Printer</h4>
            </div>
            <div class="col s6">
              <div class="right-align">
              </div>
            </div>
          </div>


          <div class="row">
            <div class="col s12">


              <div class="input-field col s12">
                <label for="ip_printer">IP Thermal Printer</label>
                <input id="ip_printer" name="ip_printer" type="text" placeholder="" value="{{$ip_printer}}"  data-error=".errorTxt-ip_printer">
                <small class="errorTxt-ip_printer"></small>
              </div>

            </div>

            <div class="col s12">
                <div class="input-field col s12">
                  <button id="test_print" class="btn waves-effect waves-light right" type="button" style="margin-left:10px;">Test Print
                    <i class="material-icons right">print</i>
                  </button>
                </div>
            </div>
          </div>
        </div>


      </div>
    </div>

    <div class="col s12 m6">
      <div class="card animate fadeUp">

        <div class="card-content">
          <div class="row">
            <div class="col s6">
              <h4 class="card-title">Lock Input</h4>
            </div>
            <div class="col s6">
              <div class="right-align">
              </div>
            </div>
          </div>


          <div class="row">

            <div class="col m12">
              <label for="lock_input">Petugas*</label>
              <div class="input-field" style="margin-top:0px;">
                <select class="select2 browser-default" name="lock_input" id="lock_input" placeholder="Lock input" required>
                  <option value="1" {{$lock_input=='1'?'selected':''}}>Enabled</option>
                  <option value="0" {{$lock_input=='0'?'selected':''}}>Disabled</option>
                </select>
              </div>
            </div>
          </div>
        </div>


      </div>
    </div>
  </div>


  <div class="row">
    <div class="col s12">
      <div class="card animate fadeUp">

        <div class="card-content">
          <div class="row">
            <div class="col s6">
              <h4 class="card-title">Action</h4>
            </div>
            <div class="col s6">
              <div class="right-align">
              </div>
            </div>
          </div>

          @can ('Setting General Update')
          <div class="row">
            <div class="col s12">

                <div class="input-field col s12">
                  <button id="submit-button" class="btn waves-effect waves-light right" style="margin-left:10px;" type="submit" name="action">Save
                    <i class="material-icons right">save</i>
                  </button>

                </div>

            </div>
          </div>
        @endcan
        </div>


      </div>
    </div>
  </div>
</form>
  <!-- Scroll - vertical, dynamic height -->

</div>


@endsection

{{-- vendor scripts --}}
@section('vendor-script')
<script src="{{asset('vendors/jquery-validation/jquery.validate.min.js')}}"></script>
<script src="{{asset('vendors/sweetalert/sweetalert.min.js')}}"></script>
<script src="{{asset('vendors/select2/select2.full.min.js')}}"></script>
@endsection

{{-- page script --}}
@section('page-script')
<script src="{{asset('js/scripts/advance-ui-modals.js')}}"></script>
<script src="{{asset('js/scripts/form-select2.js')}}"></script>
<script>

$("#test_print").on('click',function(){
  disable_test_print();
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
    name: 'ip',
    value: $('#ip_printer').val() // getCookie function from django docs
  });

  $.ajax({
      type: 'POST',
      url: "{{route('api.test_print')}}",
      data: values,
      statusCode: {

      200: function(data) {
        enable_test_print();
        var data = data;
          var message = data.message;
          M.toast({ html: "Success! "+message })
      },
      400: function(data) {
          enable_test_print();
          var data = data;
          var message = data.responseJSON.message;
            M.toast({ html: "Error! "+data.responseJSON.message })

      },
      500: function(data) {
          enable_test_print();
          M.toast({ html: "Error! Something Wrong, please contact Administrator!" })

      },
    },
  });
});

function disable_test_print() {
  $("#test_print").prop('disabled', true);
  $("#test_print").html('Please wait...');
}

function enable_test_print() {
  $("#test_print").prop('disabled', false);
  $("#test_print").html('Test Print <i class="material-icons right">print</i>');
}

function disable_submit() {
  $("#submit-button").prop('disabled', true);
  $("#submit-button").html('Please wait...');
}

function enable_submit() {
  $("#submit-button").prop('disabled', false);
  $("#submit-button").html('Save <i class="material-icons right">save</i>');
}

$("#formValidate").validate({
  rules: {
    prefix_nomor_invoice: {
      required: true
    },
    counter_nomor_invoice: {
      required: true,
      number:true
    },
    panjang_nomor_invoice: {
      required: true,
      number:true
    },
    prefix_customer_id: {
      required: true
    },
    counter_customer_id: {
      required: true,
      number:true
    },
    panjang_customer_id: {
      required: true,
      number:true
    },

    },
    //For custom messages
    messages: {
    nama:{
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
  submitHandler: function(form,event) {

      disable_submit();
      event.preventDefault();
      var values = []
      var data = $("#formValidate").serializeArray();

      values.push({ // *expand the array to include a csrf token*
        name: "_method",
        value: "PUT"
      });
      values.push({ // *expand the array to include a csrf token*
        name: '_token',
        value: $('meta[name="csrf-token"]').attr('content') // getCookie function from django docs
      });
      values= values.concat(data);

      $.ajax({
          type: 'POST',
          url: "{{route('setting_general.update')}}",
          data: values,
          statusCode: {

          200: function(data) {
            enable_submit();
            var data = data;
              var message = data.message;
              M.toast({ html: "Success! "+message })
          },
          400: function(data) {
              enable_submit();
              var data = data;
              var message = data.responseJSON.message;
                M.toast({ html: "Error! "+data.responseJSON.message })

          },
          500: function(data) {
              enable_submit();
              M.toast({ html: "Error! Something Wrong, please contact Administrator!" })

          },
        },
      });

        }
});

</script>
@endsection
