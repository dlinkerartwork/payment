{{-- layout --}}
@extends('layouts.contentLayoutMaster')

{{-- page title --}}
@section('title','Rekapitulasi')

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
              <a class="mb-6 btn waves-effect waves-light blue darken-2" href="{{route('payment_rekapitulasi.index')}}" >< Rekapitulasi</a>
            </div>
          </div>
          <div class="row">
            <div class="col s6">
              <h4 class="card-title">Rekapitulasi Detail</h4>
            </div>
            <div class="col s6">
              <div class="right-align">
                @can ('Payment Rekapitulasi')
                  <a class="mb-6 btn waves-effect waves-light teal darken-2" href="{{route('payment_rekapitulasi.export',$tahun)}}" >Export XLSX</a>
                  <a class="mb-6 btn waves-effect waves-light blue darken-2" href="{{route('payment_rekapitulasi.cash_receipts',$tahun)}}">Penerimaan Kas</a>
                  <a class="mb-6 btn waves-effect waves-light purple lightrn-1" href="{{route('payment_rekapitulasi.index')}}">Pilih Tahun</a>
                @endcan
              </div>
            </div>
          </div>


          <div class="row">
            <div class="col s12">
              <table id="page-length-option" class="display">
                <thead>
                  <tr>
                    <th>Nama</th>
                    <th>Jan {{$tahun}}</th>
                    <th>Feb {{$tahun}}</th>
                    <th>Mar {{$tahun}}</th>
                    <th>Apr {{$tahun}}</th>
                    <th>Mei {{$tahun}}</th>
                    <th>Jun {{$tahun}}</th>
                    <th>Jul {{$tahun}}</th>
                    <th>Agt {{$tahun}}</th>
                    <th>Sep {{$tahun}}</th>
                    <th>Okt {{$tahun}}</th>
                    <th>Nov {{$tahun}}</th>
                    <th>Des {{$tahun}}</th>
                  </tr>
                </thead>
                <tbody>
                  @php
                    $tagihan = 0;
                    $data_operasional  = [0,0,0,0,0,0,0,0,0,0,0,0,0];
                    $data_bulan = [0,0,0,0,0,0,0,0,0,0,0,0,0];
                  @endphp

                  @foreach ($customer as $data)

                    <tr>
                        <td>({{$data->cust_id}}) {{$data->nama}} ({{$data->alamat}})</td>
                        @php
                          $tagihan+=$data->harga+$data->harga_pajak;

                        @endphp
                        @for ($i=1; $i <= 12; $i++)
                          <td>
                          @php
                            $jumlah = 0;
                            $first_day = Carbon\Carbon::parse($tahun."-".substr(str_repeat(0, 2).(string)$i, - 2)."-01 00:00:00")->startOfMonth();
                            $last_day = Carbon\Carbon::parse($tahun."-".substr(str_repeat(0, 2).(string)$i, - 2)."-01 00:00:00")->endOfMonth();
                           
                          @endphp
                          @foreach ($data->invoice->where('payment_date','>=', $first_day)->where('payment_date','<=',$last_day) as $invoice)
                            @php

                              
                              $jumlah += $invoice->bayar;




                            @endphp
                          @endforeach
                            @php

                              if ($jumlah>0 && $jumlah >= $data->harga+$data->harga_pajak) {
                                $data_operasional[$i] += 2000;
                              }
                              try {
                                $data_bulan[$i] += $jumlah;



                              } catch (\Exception $e) {
                                $data_bulan[$i]=0;
                                $data_bulan[$i] += $jumlah;
                              }


                            @endphp
                            {{number_format($jumlah,0,".",",")}}</td>
                        @endfor
                    </tr>
                  @endforeach


                </tbody>
                <tfoot style="display: contents !important;">
                  <tr>
                    <th>Total</th>
                    @for ($i=1; $i <= 12; $i++)
                      <th>{{number_format($data_bulan[$i],0,".",",")}}</th>
                    @endfor

                  </tr>
                  <tr>
                    <th colspan="1">Operasional</th>
                    @for ($i=1; $i <= 12; $i++)
                      <th>{{number_format($data_operasional[$i],0,".",",")}}</th>
                    @endfor
                  </tr>

                  <tr>
                    <th colspan="1">Saldo</th>
                    @for ($i=1; $i <= 12; $i++)
                      <th>{{number_format($data_bulan[$i] - $data_operasional[$i],0,".",",")}}</th>
                    @endfor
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

</script>
@endsection
