{{-- layout extend --}}
@extends('layouts.contentLayoutMaster')

{{-- page title --}}
@section('title','Dashboard Modern')

{{-- vendor styles --}}
@section('vendor-style')
<link rel="stylesheet" type="text/css" href="{{asset('vendors/animate-css/animate.css')}}">
<link rel="stylesheet" type="text/css" href="{{asset('vendors/chartist-js/chartist.min.css')}}">
<link rel="stylesheet" type="text/css" href="{{asset('vendors/chartist-js/chartist-plugin-tooltip.css')}}">
@endsection

{{-- page styles --}}
@section('page-style')
<link rel="stylesheet" type="text/css" href="{{asset('css/pages/dashboard-modern.css')}}">
@endsection

{{-- page content --}}
@section('content')
<div class="section">

  @if (\Auth::user()->hasRole('Administrator'))
    <div class="row">
       <div class="col s12 m4 l4">
          <div class="card padding-4 animate fadeLeft">
             <div class="row">
                <div class="col s5 m5">
                   <h5 class="mb-0">{{App\Models\Customer::count()}}</h5>
                   <p class="no-margin">Customer</p>
                </div>
                <div class="col s7 m7 right-align">
                   <i
                      class="material-icons background-round mt-5 mb-5 gradient-45deg-purple-amber gradient-shadow white-text">perm_identity</i>
                   <p class="mb-0">Total Customer</p>
                </div>
             </div>
          </div>
       </div>

       <div class="col s12 m4 l4">
          <div class="card padding-4 animate fadeUp">
             <div class="row">
                <div class="col s5 m5">
                   <h5 class="mb-0">{{App\Models\User::count()}}</h5>
                   <p class="no-margin">User</p>
                </div>
                <div class="col s7 m7 right-align">
                   <i
                      class="material-icons background-round mt-5 mb-5 gradient-45deg-purple-amber gradient-shadow white-text">perm_identity</i>
                   <p class="mb-0">Total User</p>
                </div>
             </div>
          </div>
       </div>

       <div class="col s12 m4 l4">
          <div class="card padding-4 animate fadeRight">
             <div class="row">
                <div class="col s5 m5">
                   <h5 class="mb-0">{{App\Models\Layanan::count()}}</h5>
                   <p class="no-margin">Layanan</p>
                </div>
                <div class="col s7 m7 right-align">
                   <i
                      class="material-icons background-round mt-5 mb-5 gradient-45deg-purple-amber gradient-shadow white-text">vibration</i>
                   <p class="mb-0">Total Layanan</p>
                </div>
             </div>
          </div>
       </div>
    </div>
  @else
    <div class="row">
      @can ('Master Data Customer Read')
      <div class="col s12 m4 l4">
        <a href="{{route('customer.index')}}">
           <div class="card padding-4 animate fadeLeft">
              <div class="row">
                 <div class="col s5 m5">
                    <center><h4 class="mb-0">Customer</h4></center>
                 </div>
                 <div class="col s7 m7 right-align">
                    <i
                       class="material-icons background-round mt-5 mb-5 gradient-45deg-purple-amber gradient-shadow white-text">perm_identity</i>
                 </div>
              </div>
           </div>
         </a>
      </div>
      @endcan

       <div class="col s12 m4 l4">
         <a href="{{route('payment_input.index')}}">
            <div class="card padding-4 animate fadeLeft">
               <div class="row">
                  <div class="col s5 m5">
                     <center><h4 class="mb-0">Input</h4></center>
                  </div>
                  <div class="col s7 m7 right-align">
                     <i
                        class="material-icons background-round mt-5 mb-5 gradient-45deg-purple-amber gradient-shadow white-text">perm_identity</i>
                  </div>
               </div>
            </div>
          </a>
       </div>

       <div class="col s12 m4 l4">
         <a href="{{route('payment_history.index')}}">
            <div class="card padding-4 animate fadeLeft">
               <div class="row">
                  <div class="col s5 m5">
                     <center><h4 class="mb-0">History</h4></center>
                  </div>
                  <div class="col s7 m7 right-align">
                     <i
                        class="material-icons background-round mt-5 mb-5 gradient-45deg-purple-amber gradient-shadow white-text">perm_identity</i>
                  </div>
               </div>
            </div>
          </a>
       </div>
    </div>

    <div class="row">
    
       <div class="col s12 m4 l4">
         <a href="{{route('payment_rekapitulasi.index')}}">
            <div class="card padding-4 animate fadeLeft">
               <div class="row">
                  <div class="col s5 m5">
                     <center><h4 class="mb-0">Rekapitulasi</h4></center>
                  </div>
                  <div class="col s7 m7 right-align">
                     <i
                        class="material-icons background-round mt-5 mb-5 gradient-45deg-purple-amber gradient-shadow white-text">perm_identity</i>
                  </div>
               </div>
            </div>
          </a>
       </div>
    </div>
  @endif


   <!-- Current balance & total transactions cards-->
   <div class="row vertical-modern-dashboard">
     @can ('Chart Transaksi')
      <div class="col s12 m12 l12">
       <div id="chartjs-line-chart" class="card fadeUp">
          <div class="card-content">
             <h4 class="card-title">Transaksi</h4>
             <p class="caption">
                Transaksi pembayaran dalam satu tahun
             </p>
             <div class="row">
                <div class="col s12">
                   <div class="sample-chart-wrapper"><canvas id="line-chart" height="400"></canvas></div>
                </div>
             </div>
          </div>
       </div>
     </div>
    @endcan
   </div>
   <!--/ Current balance & total transactions cards-->

   <!--/ Current balance & appointment cards-->


</div>
@endsection

{{-- vendor scripts --}}
@section('vendor-script')
<script src="{{asset('vendors/chartjs/chart.min.js')}}"></script>
@endsection

{{-- page scripts --}}
@section('page-script')
<script>
$(window).on("load", function() {
    //Get the context of the Chart canvas element we want to select
    var ctx = $("#line-chart");

    var data_transaksi = [];



    @for ($i=1; $i <= 12; $i++)

    @php
      $first_day = Carbon\Carbon::parse(date('Y')."-".substr(str_repeat(0, 2).(string)$i, - 2)."-01 00:00:00")->startOfMonth();
      $last_day = Carbon\Carbon::parse(date('Y')."-".substr(str_repeat(0, 2).(string)$i, - 2)."-01 00:00:00")->endOfMonth();
      $jumlah = 0;
    @endphp

      @foreach (App\Models\Customer::all() as $customer)
        @if ($customer->invoice->first())
          @php
            $tagihan = $customer->invoice->first()->harga;
            $bayar = 0;
          @endphp
          @foreach (App\Models\Invoice::where('customer_id', $customer->id)->where('payment_date','>=', $first_day)->where('payment_date','<=',$last_day)->get() as $data)
            @php
              $bayar = $data->bayar;
            @endphp
          @endforeach
          @php
            if ($bayar > $tagihan) {
              $jumlah += $tagihan;
            }else {
              $jumlah += $bayar;
            }

          @endphp
        @endif

      @endforeach
      data_transaksi.push({{number_format($jumlah,0,"","")}});
    @endfor

    // Chart Options
    var chartOptions = {
       responsive: true,
       maintainAspectRatio: false,
       legend: {
          position: "bottom"
       },
       hover: {
          mode: "label"
       },
       scales: {
          xAxes: [
             {
                display: true,
                gridLines: {
                   color: "#f3f3f3",
                   drawTicks: false
                },
                scaleLabel: {
                   display: true,
                   labelString: "Bulan"
                }
             }
          ],
          yAxes: [
             {
                display: true,
                gridLines: {
                   color: "#f3f3f3",
                   drawTicks: false
                },
                scaleLabel: {
                   display: true,
                   labelString: "Nominal"
                }
             }
          ]
       },
       title: {
          display: true,
          text: "Transaksi dalam satu tahun"
       }
    };

    // Chart Data
    var chartData = {
       labels: ["Jan", "Feb", "Mar", "Apr", "Mei", "Jun", "Jul","Agt","Sep","Okt","Nov","Des"],
       datasets: [
          {
             label: "Transaksi",
             data: data_transaksi,
             fill: false,
             borderColor: "#e91e63",
             pointBorderColor: "#e91e63",
             pointBackgroundColor: "#FFF",
             pointBorderWidth: 2,
             pointHoverBorderWidth: 2,
             pointRadius: 4
          },

       ]
    };

    var config = {
       type: "line",

       // Chart Options
       options: chartOptions,

       data: chartData
    };

    // Create the chart
    var lineChart = new Chart(ctx, config);


 });

</script>
@endsection
