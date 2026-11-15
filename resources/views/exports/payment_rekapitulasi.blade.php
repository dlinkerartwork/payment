<table>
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
          <td>{{$data->nama}} ({{$data->alias}})</td>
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

            if ($jumlah > 0 && $jumlah >= $data->harga+$data->harga_pajak) {
              $data_operasional[$i] += 2000;
            }

              try {
                $data_bulan[$i] += $jumlah;
              } catch (\Exception $e) {
                $data_bulan[$i]=0;
                $data_bulan[$i] += $jumlah;
              }


            @endphp

              {{number_format($jumlah,0,"","")}}</td>
          @endfor
      </tr>
    @endforeach

  </tbody>
  <tfoot>
    <tr>
      <th>Total</th>
      @for ($i=1; $i <= 12; $i++)
        <th>{{number_format($data_bulan[$i],0,"","")}}</th>
      @endfor

    </tr>
    <tr>
      <th colspan="1">Operasional</th>
      @for ($i=1; $i <= 12; $i++)
        <th>{{number_format($data_operasional[$i],0,"","")}}</th>
      @endfor
    </tr>

    <tr>
      <th colspan="1">Saldo</th>
      @for ($i=1; $i <= 12; $i++)
        <th>{{number_format($data_bulan[$i] - $data_operasional[$i],0,"","")}}</th>
      @endfor
    </tr>
  </tfoot>
</table>
