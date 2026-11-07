{{-- layout --}}
@extends('layouts.contentLayoutMaster')

{{-- page title --}}
@section('title','Role')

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
              <h4 class="card-title">Role</h4>
            </div>
            <div class="col s6">
              <div class="right-align">
                @can ('Master Data Role Create')
                <a class="mb-6 btn waves-effect waves-light purple lightrn-1" href="{{route('role.tambah')}}">Tambah</a>
              @endcan
              </div>
            </div>
          </div>


          <div class="row">
            <div class="col s12">
              <table id="" class="wrap">
                <thead>
                  <tr>
                    <th>No</th>
                    <th>Name</th>
                    <th>Permissions</th>
                    <th>#</th>
                  </tr>
                </thead>
                <tbody>
                  @php
                    $i=1;
                  @endphp
                  @foreach ($role as $role)
                    <tr>
                        <td>{{$i}}</td>
                        <td>{{$role->name}}</td>
                        <td> @foreach($role->permissions->sortBy('name')->pluck('name') as $role_name)
                               <span class="new badge" data-badge-caption=""> {{$role_name}}</span>
                            @endforeach
                          </td>
                        <td>

                          @if ($role->id!=1)
                          @can ('Master Data Role Update')
                            <a href="{{route('role.edit',$role->id)}}" class="btn round box-shadow-1 px-2 waves-effect waves-light edit cyan " aria-haspopup="true" aria-expanded="false" style="margin-bottom:5px;">
                            <i class="material-icons dp48">edit</i></a>
                          @endcan

                          @can ('Master Data Role Delete')
                            <button class="btn round box-shadow-1 px-2 waves-effect waves-light red accent-2" type="button" onclick="delete_data('{{$role->id}}')" aria-haspopup="true" aria-expanded="false">
                            <i class="material-icons dp48">delete_forever</i></button>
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
                    <th>Permissions</th>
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


<form id="form_delete" action="{{route('role.delete')}}" method="post">
  @csrf
  @method('DELETE')
<input id="role_delete_id" type="hidden" name="id" value="">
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
$('#custom-table').DataTable({

    });

 function delete_data(id) {
   swal({
    title: "Anda yakin?",
    text: "Ingin menghapus Role?!",
    icon: 'warning',
    dangerMode: true,
    buttons: {
      cancel: 'Tidak, Batalkan!',
      delete: 'Ya, Hapus saja!'
    }
  }).then(function (willDelete) {
    if (willDelete) {
      $("#role_delete_id").val(id);
      $("#form_delete").submit();
      swal("Role berhasil dihapus!", {
        icon: "success",
        title: 'Berhasil',
      });
    } else {
      swal("Hapus Role dibatalkan!", {
        title: 'Dibatalkan',
        icon: "error",
      });
    }
  });
 }

</script>
@endsection
