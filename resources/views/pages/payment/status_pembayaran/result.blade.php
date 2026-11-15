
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
            <div class="col s4">
              <a class="mb-6 btn waves-effect waves-light blue darken-2" href="{{route('dashboard.index')}}" >< Dashboard</a>
            </div>
          </div>
          <div class="row">
            <div class="col s6">
              <h4 class="card-title">Status Pembayaran</h4>
              <h5 class="card-title">{{$bln}} - {{$tahun}}</h5>
            </div>
            <div class="col s6">

            </div>
          </div>


          <div class="row">
            <div class="col s12">
              <table id="page-length-option-pembayaran" class="display">
                <thead>
                  <tr>
                    <th>Customer ID</th>
                    <th>Nama</th>
                    <th>NIK</th>
                    <th>Alamat</th>
                    <th>Layanan</th>
                    <th>Total Tagihan</th>
                    <th>Bayar Bulan Ini</th>
                    <th>Sisa Bulan Ini</th>
                    <th>{{$bln2}}</th>
                    <th>{{$bln}}</th>
            
                  </tr>
                </thead>
                <tbody>


                  @foreach ($rows as $data)
                    <tr>
                      <td>{{$data->cust_id}}</td>
                      <td>{{$data->customer_nama}}</td>
                      <td>{{$data->no_identitas ? '*****'.substr($data->no_identitas, -6) : '-'}}</td>
                      <td>{{$data->alamat}}</td>
                      <td>{{$data->layanan_nama}}</td>
                      <td>{{number_format($data->tagihan,0,".",",")}}</td>
                      <td>{{number_format($data->bayar_bulan_ini,0,".",",")}}</td>
                      <td>{{number_format($data->sisa_tagihan,0,".",",")}}</td>
                      <td>{{$data->status_bulan_lalu}}</td>
                      <td>{{$data->status_bulan_ini}}</td>
                    </tr>
                  @endforeach

                        @if ($jumlah2 >= $lgg->harga+$lgg->harga_pajak)
                            <td>Lunas</td>
                        @else
                            <td>Belum Lunas</td>
                        @endif
                       
                        <!-- Bulan 1  -->
                        @if ($jumlah >= $lgg->harga+$lgg->harga_pajak)
                            <td>Lunas</td>
                        @else
                            <td>Belum Lunas</td>
                        @endif

                        </tr>
                      
                       
                    @endforeach
                  @endforeach

                </tbody>
                <tfoot>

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


<!-- DataTables Buttons -->
<link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.2/css/buttons.bootstrap5.min.css">
<script src="https://cdn.datatables.net/buttons/2.4.2/js/dataTables.buttons.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.bootstrap5.min.js"></script>

<!-- Export ke Excel/PDF -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.html5.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.print.min.js"></script>

<script src="{{asset('js/scripts/data-tables.js')}}"></script>
<script src="{{asset('js/scripts/advance-ui-modals.js')}}"></script>

<script> 
 
</script>
@endsection
