{{-- layout --}}
@extends('layouts.contentLayoutMaster')

{{-- page title --}}
@section('title','Profile')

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
              <h4 class="card-title">Profile</h4>
            </div>

          </div>


          <div class="row">
            <div class="col s12">
                <div id="html-view-validations">
                  <form class="formValidate" id="formValidate" action="{{route('profile.update')}}" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="row">
                      <div class="input-field col l6 m12">
                        <label for="name">Nama*</label>
                        <input class="validate" required="" id="name" name="name" type="text" value="{{$user->name}}">
                      </div>

                      <div class="input-field col l6 m12">
                        <label for="username">Username*</label>
                        <input class="validate" required="" id="username" name="username" type="text" value="{{$user->username}}">
                      </div>

                      <div class="input-field col l6 m12">
                        <label for="email">Email*</label>
                        <input class="validate" required="" id="email" name="email" type="email" value="{{$user->email}}">
                      </div>



                      <div class="input-field col l6 m12">
                        <label for="password">Password (isi jika ingin diganti)</label>
                        <input class="validate" id="password" name="password" type="password">
                      </div>

                      <div class="input-field col l6 m12">
                        <label for="confirm_password">Confirm Password (isi jika ingin diganti)</label>
                        <input class="validate" id="confirm_password" name="confirm_password" type="password">
                      </div>


                      <div class="input-field col s12">
                        <button id="tambah-button" class="btn waves-effect waves-light right" type="submit" name="action">Save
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
@endsection

{{-- page script --}}
@section('page-script')
<script src="{{asset('js/scripts/data-tables.js')}}"></script>
<script src="{{asset('js/scripts/advance-ui-modals.js')}}"></script>
<script>

$("#formValidate").validate({
  rules: {
    name: {
      required: true,
    },
    username:{
        required: true,
      },
    password: {
      minlength: 6
    },
    confirm_password: {
      minlength: 6,
      equalTo: "#password"
    },
    email: {
        required: true,
        email:true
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
