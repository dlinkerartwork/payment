{{-- layout --}}
@extends('layouts.contentLayoutMaster')

{{-- page title --}}
@section('title','Permission')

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
            <div class="col s6">
              <h4 class="card-title">Permission</h4>
            </div>
            <div class="col s6">
              <div class="right-align">
                @can ('Master Data Permission Create')
                  <button class="mb-6 btn waves-effect waves-light purple lightrn-1 modal-trigger" data-target="modal-tambah">Tambah</button>
                @endcan
              </div>
            </div>
          </div>


          <div class="row">
            <div class="col s12">
              <table id="page-length-option" class="display">
                <thead>
                  <tr>
                    <th>No</th>
                    <th>Name</th>
                    <th>#</th>
                  </tr>
                </thead>
                <tbody>
                  @php
                    $i=1;
                  @endphp
                  @foreach ($permissions as $permission)
                    <tr>
                        <td>{{$i}}</td>
                        <td>{{$permission->name}}</td>
                        <td>
                          @can ('Master Data Permission Update')
                            <button class="btn round box-shadow-1 px-2 waves-effect waves-light edit cyan modal-trigger edit" data-target="modal-edit" data-name="{{$permission->name}}" data-action="{{route('permission.update',$permission->id)}}" aria-haspopup="true" aria-expanded="false">
                            <i class="material-icons dp48">edit</i></button>
                          @endcan

                          @can ('Master Data Permission Delete')
                            <button class="btn round box-shadow-1 px-2 waves-effect waves-light red accent-2" type="button" onclick="delete_data('{{$permission->id}}')" aria-haspopup="true" aria-expanded="false">
                            <i class="material-icons dp48">delete_forever</i></button>
                          @endcan
                          </td>
                    </tr>
                    @php
                      $i++;
                    @endphp
                  @endforeach

                </tbody>
                <tfoot>
                  <tr>
                    <th>No</th>
                    <th>Name</th>
                    <th>#</th>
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

<div id="modal-tambah" class="modal modal-fixed-footer">
  <form class="formValidate" id="formValidate" action="{{route('permission.post')}}" method="POST">
  <div class="modal-content">
    <h5>Tambah Permission</h5>
    @csrf
    @method('POST')
      <div class="row">
        <div class="input-field col s12">
          <label for="name">Name*</label>
          <input id="name" name="name" type="text" data-error=".errorTxt1">
          <small class="errorTxt1"></small>
        </div>
      </div>

  </div>
  <div class="modal-footer">
    <button id="button_tambah_modal" class="btn waves-effect waves-light right submit" type="submit" name="action">Tambah
      <i class="material-icons right">send</i>
    </button>
  </div>
  </form>
</div>



<div id="modal-edit" class="modal modal-fixed-footer">
  <form class="formValidate" id="formValidate_edit" action="" method="POST">
  <div class="modal-content">
    <h5>Edit Permission</h5>
    @csrf
    @method('PUT')
      <div class="row">
        <div class="input-field col s12">
          <label for="edit_name">Name*</label>
          <input id="edit_name" name="name" type="text" placeholder="Name" data-error=".errorTxt2">
          <small class="errorTxt2"></small>
        </div>
      </div>

  </div>
  <div class="modal-footer">
    <button id="button_edit_modal" class="btn waves-effect waves-light right submit" type="submit" name="action">Simpan
      <i class="material-icons right">send</i>
    </button>
  </div>
  </form>
</div>

<form id="form_delete" action="{{route('permission.delete')}}" method="post">
  @csrf
  @method('DELETE')
<input id="permission_delete_id" type="hidden" name="id" value="">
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

$("#formValidate").validate({
  rules: {
    name: {
      required: true,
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
    $("#button_tambah_modal").prop('disabled', true);
    $("#button_tambah_modal").html('Please wait...');
        }
});


$("#formValidate_edit").validate({
  rules: {
    name: {
      required: true,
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
    $("#button_edit_modal").prop('disabled', true);
    $("#button_edit_modal").html('Please wait...');
        }
});


$('button.edit').click(function(event) {
   var id = $(this).attr('data-id');
   var nama = $(this).attr('data-name');
   var action = $(this).attr('data-action');
   var oModalEdit = $('#modal-edit');
   oModalEdit.find('input[name="name"]').val(nama);
   $("#formValidate_edit").attr('action',action);
 });


 function delete_data(id) {
   swal({
    title: "Anda yakin?",
    text: "Ingin menghapus Permission?!",
    icon: 'warning',
    dangerMode: true,
    buttons: {
      cancel: 'Tidak, Batalkan!',
      delete: 'Ya, Hapus saja!'
    }
  }).then(function (willDelete) {
    if (willDelete) {
      $("#permission_delete_id").val(id);
      $("#form_delete").submit();
      swal("Permission berhasil dihapus!", {
        icon: "success",
        title: 'Berhasil',
      });
    } else {
      swal("Hapus Permission dibatalkan!", {
        title: 'Dibatalkan',
        icon: "error",
      });
    }
  });
 }

</script>
@endsection
