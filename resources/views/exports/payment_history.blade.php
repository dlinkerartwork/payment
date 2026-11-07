<table>
  <thead>
    <tr>
      <th>Nomor</th>
      <th>Customer ID</th>
      <th>No Identitas</th>
      <th>Nama</th>
      <th>HP</th>
      <th>Layanan</th>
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
          <td>{{$data->nomor}}</td>
          <td>{{$data->customer->cust_id}}</td>
          <td>{{$data->customer->no_identitas}}</td>
          <td>{{$data->customer->nama}}</td>
          <td>{{$data->customer->hp}}</td>
          <td>{{$data->nama_layanan}}</td>
          <td>{{number_format($data->harga,0,"","")}}</td>
          <td>{{number_format($data->bayar,0,"","")}}</td>

          @php
            $total_semua += $data->bayar;
          @endphp
          <td>{{$data->payment_date}}</td>
          <td>{{$data->user->name}}</td>

      </tr>
    @endforeach

  </tbody>
  <tfoot>
    <tr>
      <th colspan="7">Total</th>
      <th>{{number_format($total_semua,0,"","")}}</th>
      <th></th>
      <th></th>
      <th></th>
    </tr>
  </tfoot>
</table>
