{{-- layout --}}
@extends('layouts.contentLayoutMaster')

{{-- page title --}}
@section('title','Detail Pelanggan')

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
    <div class="col s12 m6">
      <div class="card animate fadeUp">
        <div class="card-content">
          <div class="row">
            <div class="col s6">
              <h4 class="card-title">Detail Pelanggan</h4>
            </div>

          </div>

          <div class="row">
            <div class="col s12">
                <div id="html-view-validations">
                  <form class="formValidate" id="formValidate" action="{{route('customer.put',$customer->id)}}" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="row">
                      <div class="input-field col l12 m12">
                        <label for="cust_id">Customer ID*</label>
                        <input class="validate" id="cust_id" name="cust_id" readonly type="text" value="{{$customer->cust_id}}" readonly>
                      </div>
                      <div class="input-field col l12 m12">
                        <label for="no_identitas">No Identitas*</label>
                        <input class="validate" required="" id="no_identitas" readonly name="no_identitas" type="text" value="{{$customer->getRawOriginal('no_identitas')}}">
                      </div>

                      <div class="input-field col l12 m12">
                        <label for="nama">Nama*</label>
                        <input class="validate" required="" id="nama" name="nama" readonly type="text" value="{{$customer->nama}}">
                      </div>

                      <div class="input-field col l12 m12">
                        <label for="alias">Alias*</label>
                        <input class="validate" required="" id="alias" name="alias" readonly type="text" value="{{$customer->alias}}">
                      </div>

                      <div class="input-field col l12 m12">
                        <label for="alamat">Alamat*</label>
                        <input class="validate" required="" id="alamat" name="alamat" readonly type="text" value="{{$customer->alamat}}">
                      </div>

                      <div class="input-field col l12 m12">
                        <label for="hp">HP*</label>
                        <input class="validate" required="" id="hp" name="hp" readonly type="text" value="{{$customer->hp}}">
                      </div>
                      
                    </div>
                  </form>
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
                  <h4 class="card-title">Riwayat Pembayaran</h4>
                </div>

              </div>


              <div class="row">
                <div class="col s12">
                  <table id="history-table" class="display">
                    <thead>
                      <tr>
                        <th>Nama Layanan</th>
                        <th>Total Tagihan</th>
                        <th>Total Bayar</th>
                        <th>Tanggal Bayar</th>
                        <th>Petugas</th>
                      </tr>
                    </thead>
                    <tbody>
                      @php
                        $total_semua=0;
                      @endphp
                      @foreach ($invoice as $data)
                        <tr>
                            <td>
                              {{$data->nama_layanan}}
                            </td>
                            <td>{{number_format($data->harga,0,".",",")}}</td>
                            <td>{{number_format($data->bayar,0,".",",")}}</td>

                            @php
                              $total_semua += $data->bayar;
                            @endphp
                            <td>{{$data->payment_date}}</td>
                            <td>{{$data->nama_user}}</td>
                        </tr>
                      @endforeach

                    </tbody>

                  </table>

                </div>
              </div>
            </div>
          </div>
        </div>

      </div>
    </div>



    <div class="col s12 m6">
      



      <!-- Start -->

      <div class="col s12">
          <div class="card animate fadeUp">
            <div class="card-content">
              <div class="row">
                <div class="col s6">
                  <h4 class="card-title">Status Tagihan</h4>
                </div>

              </div>


              <div class="row">
                <div class="col s12">
                    <div id="html-view-validations">
                        <div class="row">

                        @foreach ($langganan as $data)
                      <div class="input-field col l12 m12" style="border: 2px solid lightgray; padding-top:15px">
                        <div class="row" >
                          <div class="input-field col l12 m12"  >
                            <label >Nama Layanan*</label>
                            <input class="validate" style="font-weight:bold;"   readonly type="text" value="{{$data->nama_layanan}}">
                          </div>

                          <div class="input-field col l12 m12">
                            <label  >Harga*</label>
                            <input class="validate" required=""  readonly type="text" value="Rp. {{number_format($data->harga,0,'.',',')}}">
                          </div>

                          <div class="input-field col l12 m12">
                            <label  >Pajak*</label>
                            <input class="validate" required="" readonly type="text" value="{{$data->pajak==0?'Tidak':'Ya'}}">
                          </div>

                          <div class="input-field col l12 m12"   style="{{$data->pajak==1?'':'display:none;'}}">
                            <label  >Nominal Pajak*</label>
                            <input class="validate"   readonly type="text" value="Rp. {{number_format($data->harga_pajak,0,'.',',')}}">
                          </div>
          
                          <div class="input-field col l12 m12">
                            <label for="cust_id">Total Tagihan*</label>
                            <input class="validate" id="cust_id" name="cust_id" readonly type="text" value="Rp. {{number_format($data->harga+$data->harga_pajak,0,'.',',')}}" readonly>
                          </div>
                          
                          @php
                            $jumlah = 0;
                            $first_day = Carbon\Carbon::now()->startOfMonth();
                            $last_day = Carbon\Carbon::now()->endOfMonth();
                      
                            @endphp

                          @foreach ($invoice->where('payment_date','>=', $first_day)->where('payment_date','<=',$last_day)->where('langganan_id','=',$data->lgn_id) as $invoice)
                            @php
                              $jumlah += $invoice->bayar; 
                            @endphp
                          @endforeach
                          
                          <div class="input-field col l12 m12">
                            <label for="no_identitas">Jumlah yang sudah dibayarkan*</label>
                            <input class="validate" required="" id="no_identitas" readonly name="no_identitas" type="text" value="Rp. {{number_format($jumlah,0,'.',',')}}">
                          </div>

                          <div class="input-field col l12 m12">
                            <label for="nama">Status Pembayaran*</label>
                            <input class="validate" required="" id="nama" name="nama" readonly type="text" value="{{$jumlah>=$data->harga+$data->harga_pajak?'Lunas':'Belum Lunas'}}">
                          </div>

                        </div>
                      </div>
                      @endforeach





                          


                        </div>
                    </div>
                </div>
              </div>
            </div>
          </div>
        </div>

      <!-- End -->
    </div>
  </div>

  <!-- Scroll - vertical, dynamic height -->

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
<script src="{{asset('vendors/select2/select2.full.min.js')}}"></script>
@endsection

{{-- page script --}}
@section('page-script')
<script src="{{asset('js/scripts/data-tables.js')}}"></script>
<script src="{{asset('js/scripts/advance-ui-modals.js')}}"></script>
<script src="{{asset('js/scripts/form-select2.js')}}"></script>
<script>

$('#layanan').on('change', function() {
  if (this.value == 11) {
    $('#nama_layanan_field').show();

  }else {
    $('#nama_layanan_field').hide();
  }
});


$('#pajak').on('change', function() {
  if (this.value == 1) {
    $('#nominal_pajak_field').show();

  }else {
    $('#nominal_pajak_field').hide();
  }
});

$("#formValidate").validate({
  rules: {
    no_identitas: {
      number:true
    },
    nama:{
        required: true,
      },
      alias:{
          required: true,
        },
    alamat:{
        required: true,
      },
    hp: {
      required: true,
      number: true
    },
    layanan: {
      required: true,
    },
    harga: {
        required: true,
        number:true
      },
    pajak: {
        required: true,
      },
    nominal_pajak: {
        number: true,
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

$('#history-table').DataTable({
  order: [[3, 'desc']]
});
</script>
@endsection
