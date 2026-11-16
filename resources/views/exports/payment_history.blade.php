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
      <th>Tanggal Diterima</th>
      <th>Periode Tagihan</th>
      <th>Petugas</th>
    </tr>
  </thead>
  <tbody>
    @php $total_semua = 0; @endphp
    @foreach ($receipts as $lines)
      @php
        $first = $lines->first();
        $tagihan = $lines->sum('harga');
        $bayar = $lines->sum('bayar');
        $total_semua += $bayar;
        $services = $lines->pluck('nama_layanan')->filter()->unique()->implode(', ');
      @endphp
      <tr>
        <td>{{ $first->nomor ?: 'Tanpa nomor #'.$first->id }}</td>
        <td>{{ $first->customer ? $first->customer->cust_id : '-' }}</td>
        <td>{{ $first->customer ? $first->customer->no_identitas : '-' }}</td>
        <td>{{ $first->customer ? $first->customer->nama : 'Customer tidak ditemukan' }}</td>
        <td>{{ $first->customer ? $first->customer->hp : '-' }}</td>
        <td>{{ $services }}@if($lines->count() > 1) ({{ $lines->count() }} detail)@endif</td>
        <td>{{ (float) $tagihan }}</td>
        <td>{{ (float) $bayar }}</td>
        <td>{{ $lines->pluck('received_at')->filter()->sort()->first() ?: 'Tidak tercatat (historis)' }}</td>
        <td>{{ $lines->map(function ($line) { return \Carbon\Carbon::parse($line->billing_period ?: $line->payment_date)->format('m/Y'); })->unique()->implode(', ') }}</td>
        <td>{{ $first->user ? $first->user->name : '-' }}</td>
      </tr>
    @endforeach
  </tbody>
  <tfoot>
    <tr>
      <th colspan="7">Total</th>
      <th>{{ (float) $total_semua }}</th>
      <th></th>
      <th></th>
      <th></th>
    </tr>
  </tfoot>
</table>
