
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
                    <th>Total Bayar</th>
                    <th>{{$bln2}}</th>
                    <th>{{$bln}}</th>
            
                  </tr>
                </thead>
                <tbody>


                  @foreach ($customer as $cust)
                    @php
                   if($layanan_id ==2){
                    $lg = $langganan->where('customer_id','=',$cust->id)->wherein('layanan_id',[2,14,15,16,17,18]);
                    }
                   else{
                     $lg = $langganan->where('customer_id','=',$cust->id)->where('layanan_id','=',$layanan_id);
                    }
                  @endphp
                  @foreach($lg as $lgg)
                      @php
                        $jumlah = 0;
                        $first_day = Carbon\Carbon::parse($tahun."-".substr(str_repeat(0, 2).(string)$bulan, - 2)."-01 00:00:00")->startOfMonth();
                        $last_day = Carbon\Carbon::parse($tahun."-".substr(str_repeat(0, 2).(string)$bulan, - 2)."-01 00:00:00")->endOfMonth();
                      @endphp

                      @foreach ($lgg->invoice->where('payment_date','>=', $first_day)->where('payment_date','<=',$last_day)->where('langganan_id','=',$lgg->id) as $invoice)
                        @php
                          $jumlah += $invoice->bayar;
                        @endphp
                      @endforeach
                      
                      <tr>
                        <td>{{$cust->cust_id}}</td>
                        <td>{{$cust->nama}}</td>
                        <td> '{{$cust->getRawOriginal('no_identitas')}} </td>
                        <td>{{$cust->alamat}}</td>
                        <td>{{$lgg->layanan->nama}}</td>
                        <td>{{number_format($lgg->harga+$lgg->harga_pajak,0,".",",")}}</td>
                        <td>{{$jumlah}}</td>    
                        
                        <!-- Bulan 2 -->
                        @php
                          $bulan2 = $bulan-1;
                          $jumlah2 = 0;
                          $first_day = Carbon\Carbon::parse($tahun."-".substr(str_repeat(0, 2).(string)$bulan2, - 2)."-01 00:00:00")->startOfMonth();
                          $last_day = Carbon\Carbon::parse($tahun."-".substr(str_repeat(0, 2).(string)$bulan2, - 2)."-01 00:00:00")->endOfMonth();
                        @endphp
                        
                        @foreach ($lgg->invoice->where('payment_date','>=', $first_day)->where('payment_date','<=',$last_day)->where('langganan_id','=',$lgg->id) as $invoice)
                          @php
                            $jumlah2 += $invoice->bayar;
                          @endphp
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
