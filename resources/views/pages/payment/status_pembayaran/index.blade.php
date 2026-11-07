{{-- layout --}}
@extends('layouts.contentLayoutMaster')

{{-- page title --}}
@section('title','Status Pembayaran')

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
              <a class="mb-6 btn waves-effect waves-light blue darken-2" href="{{route('status_pembayaran.index')}}" >< Status Pembayaran</a>
            </div>
          </div>
          <div class="row">
            <div class="col s6">
              <h4 class="card-title">Status Pembayaran</h4>
            </div>

          </div>


          <div class="row">
            <div class="col s12">
                <div id="html-view-validations">
                  <form class="formValidate" id="formValidate" action="{{route('status_pembayaran.post')}}" method="POST">
                    @csrf
                    @method('POST')
                    <div class="row">

                      <div class="col m12">
                        <label for="bulan">Bulan*</label>
                        <div class="input-field" style="margin-top:0px;">
                          <select class="select2 browser-default" name="bulan" id="bulan" placeholder="Cari bulan" required>
                            <option value="">Pilih bulan</option>
                            @for ($i=1; $i <= 12; $i++)
                              <option value="{{$i}}" @if ($i==$bulan) selected @endif>{{$i}}</option>
                            @endfor
                          </select>
                        </div>
                      </div>

                      <div class="col m12">
                        <label for="tahun">Tahun*</label>
                        <div class="input-field" style="margin-top:0px;">
                          <select class="select2 browser-default" name="tahun" id="tahun" placeholder="Cari tahun" required>
                            <option value="">Pilih tahun</option>
                            @for ($i=2022; $i <= 2050; $i++)
                              <option value="{{$i}}"  @if ($i==$tahun) selected @endif>{{$i}}</option>
                            @endfor
                          </select>
                        </div>
                      </div>


                      <div class="col m12">
                        <label for="jenis_layanan">Jenis Layanan*</label>
                        <div class="input-field" style="margin-top:0px;">
                          <select class="select2 browser-default" name="jenis_layanan" id="jenis_layanan" placeholder="Cari jenis layanan" required>
                            <option value="">Pilih jenis layanan</option>
                            @foreach (\App\Models\Layanan::all() as $key)
                              <option value="{{$key->id}}">{{$key->nama}}</option>
                            @endforeach
                          </select>
                        </div>
                      </div>
			<!--
                      <div class="col m12">
                        <label for="status">Status*</label>
                        <div class="input-field" style="margin-top:0px;">
                          <select class="select2 browser-default" name="status" id="status" placeholder="Cari status" required>
                            <option value="">Pilih status</option>
                            <option value="lunas">Lunas</option>
                            <option value="belum_lunas">Belum Lunas</option>
                          </select>
                        </div>
                      </div>
		      -->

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

$('#customer').on('change', function() {
  $.ajax({
      type: 'GET',
      url: "{{route('api.get_customer')}}",
      data: {
        _token:$('meta[name="csrf-token"]').attr('content'),
        _method: 'GET',
        id:this.value
      },
      statusCode: {

      200: function(data) {

        if (Object.keys(data).length === 0) {
          $('#no_identitas').val("");
          $('#nama').val("");
          $('#alamat').val("");
          $('#hp').val("");
          $('#nama_layanan').val("");
          $('#harga').val("");
          $('#nominal_pajak').val("");
          $('#total_tagihan').val("");
          $('#sudah_bayar').val("");
        }else {
            response = data.data

            $('#no_identitas').val(response.no_identitas);
            $('#nama').val(response.nama);
            $('#alamat').val(response.alamat);
            $('#hp').val(response.hp);
            $('#nama_layanan').val(response.nama_layanan);
            $('#harga').val(response.harga);
            $('#nominal_pajak').val(response.nominal_pajak);
            $('#total_tagihan').val(response.nominal_bayar);
            $('#sudah_bayar').val(response.sudah_bayar);

        }

      },
      400: function(data) {
          var data = data;
          var message = data.responseJSON.message;
            M.toast({ html: "Error! "+data.responseJSON.message })

      },
      500: function(data) {
          M.toast({ html: "Error! Something Wrong, please contact Administrator!" })

      },
    },
  });
});



$("#formValidate").validate({
  rules: {
    customer: {
      required: true
    },
    bayar: {
      required: true,
      number:true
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
