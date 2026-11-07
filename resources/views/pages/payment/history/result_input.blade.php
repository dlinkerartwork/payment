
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

@endsection

{{-- page style --}}
@section('page-style')
<link rel="stylesheet" type="text/css" href="{{asset('css/pages/data-tables.css')}}">
@endsection
<style>
  #checkAll{
    opacity:1 !important;
  }
  .switch {
  position: relative;
  display: inline-block;
  width: 40px;
  max-height: 34px;
}

.switch input { 
  opacity: 0;
  width: 0;
  height: 0;  
  display:none;
}

.checkItem{
  display:none;
}
.slider {
  position: absolute;
  cursor: pointer;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background-color: #e70c0c;
  -webkit-transition: .4s;
  transition: .4s;
}

.slider:before {
  position: absolute;
  content: "";
  height: 26px ;
  width: 26px;
  left: 4px;
  bottom: 4px;
  background-color: white;
  -webkit-transition: .4s;
  transition: .4s;
}

input:checked + .slider {
  background-color: #37d322;
}

input:focus + .slider {
  box-shadow: 0 0 1px #37d322;
}

input:checked + .slider:before {
  -webkit-transform: translateX(42px) !important;
  -ms-transform: translateX(42px) !important;
  transform: translateX(42px) !important;
}

/* Rounded sliders */
.slider.round {
  border-radius: 22px !important;
}

.slider.round:before {
  border-radius: 22px !important;
  opacity:1;
  border:0 !important;
  top: 3px !important;
  left: 5px !important;
  width: 22px !important;
  height: 22px !important;
}
tfoot{
  display:block !important;
}

.kolspan{
  width:83% !important;
}
</style>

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
              <a class="mb-6 btn waves-effect waves-light blue darken-2" href="{{route('dashboard.index')}}" >< Dashboard</a>
            </div>
          </div>
          <div class="row">
            <div class="col s6">
              <h4 class="card-title">History Payment</h4>
            </div>
            <div class="col s6">
              <div class="right-align">
                <button id="btn_export" class="mb-6 btn waves-effect waves-light teal darken-2" onclick="export()" >Export XLSX</button>
                
              </div>
            </div>
          </div>


          <div class="row">
            <div class="col s12">
               
                @csrf
                @method('DELETE')
                <div class="btn btn-primary mt-2" id="checkAll" style="display:none;">Select All</div>
                <div class="btn btn-primary mt-2" id="resetCheck"  style="display:none;" >Reset</div>
                <button id="btnDeleteSelected" class="btn btn-danger mt-2" style="display:none;">
                    <i class="fa fa-trash"></i> Delete Selected
                </button>
                        
              <table  id="page-length-option" class="display d-none"  >
                <thead>
                  <tr>
                    <th style="min-width:100px;"> 
                        
                    </th>
                    <th>Nomor</th>
                    <th>Customer ID</th>
                    <th>Nama</th>
                    <th>Layanan</th>
                    <th>Total Tagihan</th>
                    <th>Total Bayar</th>
                    <th>Tanggal Bayar</th>
                    <th>Petugas</th>
                    <th>#</th>
                  </tr>
                </thead>
                <tbody>
                  @php
                    $total_semua=0;
                  @endphp
                  @foreach ($invoice as $data)
                    <tr>
                      <td>
                        <label class="switch">
                            <input class="checkItem" name="ids[]" value="{{ $data->id }}" style="width:40px; max-height:34px; display:none" type="checkbox" >
                            <span class="slider round" style="width:40px; max-height:34px;" ></span>
                          </label>  
                      </td>
                      <td>{{$data->nomor}}</td>
                        <td>{{$data->cust_id}}</td>
                        <td>{{$data->nama_customer}} ({{$data->alias}})</td>
                        <td>{{$data->nama_layanan}}</td>
                        <td>{{number_format($data->harga,0,".",",")}}</td>
                        <td>{{number_format($data->bayar,0,".",",")}}</td>

                        @php
                          $total_semua += $data->bayar;
                        @endphp
                        <td>{{$data->payment_date}}</td>
                        <td>{{$data->user_name}}</td>

                        <td>
                          @can ('Payment History Update')
                            <a class="btn round box-shadow-1 px-2 waves-effect waves-light edit cyan" aria-haspopup="true" aria-expanded="false" href="{{route('payment_history.show',$data->id)}}">
                            <i class="material-icons dp48">description</i></a>
                          @endcan
                            @can ('Payment History Delete')
                              <button class="btn round box-shadow-1 px-2 waves-effect waves-light red accent-2" type="button" onclick="delete_data('{{$data->id}}')" aria-haspopup="true" aria-expanded="false">
                              <i class="material-icons dp48">delete_forever</i></button>
                            @endcan
                          </td>
                    </tr>
                  @endforeach

                </tbody>
                <tfoot>
                  <tr> 
                    <td class="kolspan" colspan="5" ></td>
                    <td>Total</td>
                    <td>{{number_format($total_semua,0,".",",")}}</td>
                    <td></td>
                    <td></td>
                    <td></td>

                  </tr>
                </tfoot>
              </table>
               
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
  
<div class="modal fade" id="modalDeleteSelected" tabindex="-1">
    <div class="modal-dialog">
        <form id="formConfirmDeleteSelected" method="POST" action="{{ route('payment_history.deletemultiple') }}">
            @csrf
            @method('DELETE')
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title">Hapus Invoice Terpilih</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">
                    <p>Hapus <strong id="jumlahSelected"></strong> invoice terpilih?</p>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger">Hapus</button>
                </div>
            </div>
        </form>
    </div>
</div>
  <!-- Scroll - vertical, dynamic height -->

</div>




<form id="form_delete" action="{{route('payment_history.delete')}}" method="post">
  @csrf
  @method('DELETE')
<input id="invoice_delete_id" type="hidden" name="id" value="">
</form>

<form id="form_export" action="{{route('payment_history.result_export')}}" method="post">
  @csrf
  @method('POSt')
<input id="start_date" type="hidden" name="start_date" value="{{$start_date}}">
<input id="finish_date" type="hidden" name="finish_date" value="{{$finish_date}}">
<input id="petugas" type="hidden" name="petugas" value="{{$petugas}}">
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
  
    $( document ).ready(function() {
        $("#page-length-option").show(); 
        $("#page-length-option tfoot").css('display','block'); 
        $("#page-length-option tfoot").show(); 

        $("#checkAll").show();
        
    });
     
    $("#checkAll").on("click", function() {
        $(".checkItem").prop("checked", true);
        $("#checkAll").hide();
        $("#resetCheck").show();
        $("#btnDeleteSelected").show();
    });
    $("#resetCheck").on("click", function() {
        $(".checkItem").prop("checked", false);
        $("#resetCheck").hide();
        $("#btnDeleteSelected").hide();
        $("#checkAll").show();
    });
    // Jika salah satu row checkbox di-uncheck → select-all harus ikut off
    $(document).on("click", ".checkItem", function () {
        let selected = [];
        $(".checkItem:checked").each(function () {
            selected.push($(this).val());
        });
        if (!this.checked) {
            $("#checkAll").prop("checked", false);
            
            if(selected.length==0)$("#btnDeleteSelected").hide();
        }else{
           
          $("#btnDeleteSelected").show();
        }
    });

    // Delete Selected
    $("#btnDeleteSelected").click(function () {

        let selected = [];
        $(".checkItem:checked").each(function () {
            selected.push($(this).val());
        });
        console.log(selected);
        if (selected.length === 0) {
            alert("Tidak ada invoice yang dipilih.");
            return;
        }

         
        swal({
          title: "Anda yakin?",
          text: "Ingin menghapus " + selected.length + " invoice?!",
          icon: 'warning',
          dangerMode: true,
          buttons: {
            cancel: 'Tidak, Batalkan!',
            delete: 'Ya, Hapus saja!'
          }
        }).then(function (willDelete) {
          if (willDelete) {
            $.ajax({
                url: "{{ route('payment_history.deletemultiple') }}",
                type: "POST",
                data: {
                    ids: selected,
                    _token: "{{ csrf_token() }}"
                },
                success: function (response) {
                    //alert(response.success);
                    location.reload();
                }
            });
          } else {
            swal("Hapus Invoice dibatalkan!", {
              title: 'Dibatalkan',
              icon: "error",
            });
          }
        });
        // AJAX request
        
    });
$("#btn_export").on('click',function() {
  $("#form_export").submit();
});

function delete_data(id) {
  swal({
   title: "Anda yakin?",
   text: "Ingin menghapus Invoice?!",
   icon: 'warning',
   dangerMode: true,
   buttons: {
     cancel: 'Tidak, Batalkan!',
     delete: 'Ya, Hapus saja!'
   }
 }).then(function (willDelete) {
   if (willDelete) {
     $("#invoice_delete_id").val(id);
     $("#form_delete").submit();
     swal("Invoice berhasil dihapus!", {
       icon: "success",
       title: 'Berhasil',
     });
   } else {
     swal("Hapus Invoice dibatalkan!", {
       title: 'Dibatalkan',
       icon: "error",
     });
   }
 });
};


</script>
@endsection
