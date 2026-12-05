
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
  #checkAll, #resetCheck, #btnDeleteSelected, .checkItem {
    display: none !important;
  }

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
/* Let DataTables measure natural content widths. Horizontal overflow is expected. */
#page-length-option_wrapper .dataTables_scrollBody {
  overflow-x: auto !important;
}
#page-length-option_wrapper table.dataTable {
  table-layout: auto !important;
}
#page-length-option_wrapper table.dataTable th,
#page-length-option_wrapper table.dataTable td {
  padding: 8px 10px !important;
  box-sizing: border-box;
  vertical-align: middle;
  white-space: nowrap !important;
  max-width: none !important;
  overflow: visible;
}
/* Extra room for DataTables sort arrows, without fixing column widths. */
#page-length-option_wrapper table.dataTable thead th {
  padding: 10px 36px 10px 14px !important;
  min-width: 105px;
  white-space: nowrap !important;
}
/* Long headers need their own comfortable minimum widths. */
#page-length-option_wrapper table.dataTable thead th:nth-child(2) {
  min-width: 125px;
}
#page-length-option_wrapper table.dataTable thead th:nth-child(3),
#page-length-option_wrapper table.dataTable thead th:nth-child(4) {
  min-width: 190px;
}
#page-length-option_wrapper table.dataTable thead th:nth-child(7) {
  min-width: 175px;
}
#page-length-option_wrapper table.dataTable thead th:nth-child(8) {
  min-width: 145px;
}
/* Keep the action column wide enough for both buttons. */
#page-length-option_wrapper table.dataTable thead th:last-child {
  min-width: 180px;
}

/* Preserve the full text; horizontal scrolling replaces wrapping/overlap. */
#page-length-option_wrapper table.dataTable tfoot {
  display: table-footer-group;
}
.history-row-actions {
  display: flex;
  align-items: center;
  gap: 8px;
  white-space: nowrap;
}
.history-row-actions .btn {
  flex: 0 0 auto;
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
                <!-- Receipt rows are display-only; edit individual lines from Detail. -->
                

                        
              <div class="card-panel" style="margin-bottom:20px;">
                <h6>Rekonsiliasi Tanggal Penerimaan</h6>
                <p><strong>Penerimaan tercatat:</strong> Rp {{number_format($confirmedCashTotal,0,',','.')}}
                  ({{$confirmedDetailCount}} detail dengan <code>received_at</code>).</p>
                <p><strong>Data historis (tanggal kas belum diketahui):</strong>
                  Rp {{number_format($historicalFallbackTotal,0,',','.')}}
                  ({{$historicalDetailCount}} detail yang ditemukan menggunakan <code>payment_date</code>).</p>
                <p>Hanya <strong>Penerimaan tercatat</strong> yang dapat dibandingkan dengan laporan Penerimaan Kas
                  untuk rentang tanggal dan petugas yang sama. Baris Total tabel di bawah tetap menunjukkan
                  seluruh record hasil pencarian, termasuk data historis.</p>
              </div>
              <table id="page-length-option" class="display" style="width:100%;">
                <thead>
                  <tr>
                    <th>Nomor</th>
                    <th>Customer ID</th>
                    <th>Nama</th>
                    <th>Layanan</th>
                    <th>Total Tagihan</th>
                    <th>Total Bayar</th>
                    <th>Tanggal Diterima</th>
                    <th>Periode Tagihan</th>
                    <th>Petugas</th>
                    <th>#</th>
                  </tr>
                </thead>
                <tbody>
                  @php
                    $total_semua=0;
                  @endphp
                  @foreach ($receiptGroups as $receiptItems)
                    @php
                      $data = $receiptItems->first();
                      $hargaReceipt = $receiptItems->sum('harga');
                      $bayarReceipt = $receiptItems->sum('bayar');
                      $layananReceipt = $receiptItems->pluck('nama_layanan')->filter()->unique()->implode(', ');
                      $total_semua += $bayarReceipt;
                    @endphp
                    <tr>
                      <td>{{$data->nomor ?: 'Tanpa nomor #'.$data->id}}</td>
                      <td>{{$data->cust_id ?: '-'}}</td>
                      <td>{{$data->nama_customer ?: 'Customer tidak ditemukan'}} ({{$data->alias ?: '-'}})</td>
                      <td>{{$layananReceipt}} @if($receiptItems->count() > 1) ({{$receiptItems->count()}} detail) @endif</td>
                      <td>{{number_format($hargaReceipt,0,".",",")}}</td>
                      <td>{{number_format($bayarReceipt,0,".",",")}}</td>
                      <td>{{$receiptItems->pluck('received_at')->filter()->sort()->first() ?: 'Tidak tercatat (historis)'}}</td>
                      <td>{{$receiptItems->map(function ($item) { return \Carbon\Carbon::parse($item->billing_period ?: $item->payment_date)->format('m/Y'); })->unique()->implode(', ')}}</td>
                      <td>{{$data->user_name ?: 'Petugas tidak ditemukan'}}</td>
                      <td>
                        <div class="history-row-actions">
                          @can('Payment History Read')
                            <a class="btn round box-shadow-1 px-2 waves-effect waves-light edit cyan"
                               href="{{route('payment_history.show',$data->id)}}" title="Lihat seluruh detail invoice"
                               aria-label="Lihat detail invoice">
                              <i class="material-icons dp48">description</i>
                            </a>
                          @endcan
                          {{-- Direct receipt deletion is restricted to an isolated local test DB.
                               Production deletion may change MikroTik service state. --}}
                          @can('Payment History Delete')
                            @if(app()->environment('local') && DB::connection()->getDatabaseName() === 'payment_test')
                              <button type="button"
                                      class="btn round box-shadow-1 px-2 waves-effect waves-light red darken-2"
                                      title="Hapus seluruh detail nota dari database testing"
                                      aria-label="Hapus nota"
                                      onclick="delete_data({{ (int) $data->id }}, {{ (int) $receiptItems->count() }})">
                                <i class="material-icons dp48">delete_forever</i>
                              </button>
                            @endif
                          @endcan
                        </div>
                      </td>
                    </tr>
                  @endforeach

                </tbody>
                <tfoot>
                  <tr> 
                    <td class="kolspan" colspan="4" ></td>
                    <td>Total</td>
                    <td>{{number_format($total_semua,0,".",",")}}</td>
                    <td></td>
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
{{-- Initialize this table once with intrinsic column widths and horizontal scrolling. --}}
<script src="{{asset('js/scripts/advance-ui-modals.js')}}"></script>
<script>
  
    $(function () {
        $('#page-length-option').DataTable({
            responsive: false,
            scrollX: true,
            scrollCollapse: false,
            autoWidth: true,
            pageLength: 10,
            lengthMenu: [[10, 25, 50, -1], [10, 25, 50, 'All']]
        });

        $('#checkAll').hide();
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

function delete_data(id, detailCount) {
  var count = Number(detailCount) || 1;
  swal({
    title: "Hapus nota dari database testing?",
    text: "Seluruh " + count + " detail pada nota ini akan dihapus dari payment_test. Tindakan ini tidak bisa dibatalkan.",
    icon: 'warning',
    dangerMode: true,
    buttons: {
      cancel: 'Batal',
      confirm: 'Ya, Hapus'
    }
  }).then(function (willDelete) {
    if (!willDelete) return;
    $("#invoice_delete_id").val(id);
    $("#form_delete").submit();
  });
}


</script>
@endsection
