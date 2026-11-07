{{-- layout --}}
@extends('layouts.contentLayoutMaster')

{{-- page title --}}
@section('title','User')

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
              <h4 class="card-title">User</h4>
            </div>
            <div class="col s6">
              <div class="right-align">
                @can ('Master Data User Create')
                  <a class="mb-6 btn waves-effect waves-light purple lightrn-1" href="{{route('user.tambah')}}" >Tambah</a>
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
                    <th>Username</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>#</th>
                  </tr>
                </thead>
                <tbody>
                  @php
                    $i=1;
                  @endphp
                  @foreach ($user as $user)
                    <tr>
                        <td>{{$i}}</td>
                        <td>{{$user->name}}</td>
                        <td>{{$user->username}}</td>
                        <td>{{$user->email}}</td>
                        <td>{{$user->getRoleNames()[0]}}</td>
                        <td>
                          @if ($user->status==0)
                            <span class="new badge red" data-badge-caption="">Blocked</span>
                          @else
                            <span class="new badge green" data-badge-caption="">Active</span>
                          @endif
                        </td>
                        <td>
                          @can ('Master Data User Update')
                            <a class="btn round box-shadow-1 px-2 waves-effect waves-light edit cyan" aria-haspopup="true" aria-expanded="false" href="{{route('user.edit',$user->id)}}">
                            <i class="material-icons dp48">edit</i></a>
                          @endcan
                          @if ($user->id!=1)
                            @can ('Master Data User Delete')
                              <button class="btn round box-shadow-1 px-2 waves-effect waves-light red accent-2" type="button" onclick="delete_data('{{$user->id}}')" aria-haspopup="true" aria-expanded="false">
                              <i class="material-icons dp48">delete_forever</i></button>
                            @endcan

                            @can ('Master Data User Block')
                              @if ($user->status)
                                <button class="btn round box-shadow-1 px-2 waves-effect waves-light red accent-2" type="button" onclick="block_data('{{$user->id}}')" aria-haspopup="true" aria-expanded="false">
                                <i class="material-icons dp48">block</i></button>
                              @else
                                <button class="btn round box-shadow-1 px-2 waves-effect waves-light green darken-2" type="button" onclick="activate_data('{{$user->id}}')" aria-haspopup="true" aria-expanded="false">
                                <i class="material-icons dp48">check</i></button>
                              @endif

                            @endcan
                          @endif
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
                    <th>Username</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Status</th>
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




<form id="form_delete" action="{{route('user.delete')}}" method="post">
  @csrf
  @method('DELETE')
<input id="user_delete_id" type="hidden" name="id" value="">
</form>

<form id="form_block" action="{{route('user.block')}}" method="post">
  @csrf
<input id="user_block_id" type="hidden" name="id" value="">
</form>

<form id="form_activate" action="{{route('user.activate')}}" method="post">
  @csrf
<input id="user_activate_id" type="hidden" name="id" value="">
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

 function delete_data(id) {
   swal({
    title: "Anda yakin?",
    text: "Ingin menghapus User?!",
    icon: 'warning',
    dangerMode: true,
    buttons: {
      cancel: 'Tidak, Batalkan!',
      delete: 'Ya, Hapus saja!'
    }
  }).then(function (willDelete) {
    if (willDelete) {
      $("#user_delete_id").val(id);
      $("#form_delete").submit();
      swal("User berhasil dihapus!", {
        icon: "success",
        title: 'Berhasil',
      });
    } else {
      swal("Hapus User dibatalkan!", {
        title: 'Dibatalkan',
        icon: "error",
      });
    }
  });
 }

 function block_data(id) {
   swal({
    title: "Anda yakin?",
    text: "Ingin blokir User?!",
    icon: 'warning',
    dangerMode: true,
    buttons: {
      cancel: 'Tidak, Batalkan!',
      delete: 'Ya, blokir saja!'
    }
  }).then(function (willDelete) {
    if (willDelete) {
      $("#user_block_id").val(id);
      $("#form_block").submit();
      swal("User berhasil diblokir!", {
        icon: "success",
        title: 'Berhasil',
      });
    } else {
      swal("Blokir User dibatalkan!", {
        title: 'Dibatalkan',
        icon: "error",
      });
    }
  });
 }

 function activate_data(id) {
   swal({
    title: "Anda yakin?",
    text: "Ingin mengaktifkan User?!",
    icon: 'warning',
    dangerMode: true,
    buttons: {
      cancel: 'Tidak, Batalkan!',
      delete: 'Ya, Aktifkan!'
    }
  }).then(function (willDelete) {
    if (willDelete) {
      $("#user_activate_id").val(id);
      $("#form_activate").submit();
      swal("User berhasil diaktivasi!", {
        icon: "success",
        title: 'Berhasil',
      });
    } else {
      swal("Aktivasi User dibatalkan!", {
        title: 'Dibatalkan',
        icon: "error",
      });
    }
  });
 }

</script>
@endsection
