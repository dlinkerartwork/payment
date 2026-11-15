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
@foreach ($rows as $data)
<tr>
<td>{{$data->nama}} ({{$data->alias}})</td>
@for ($month = 1; $month <= 12; $month++)
<td>{{ (float) $data->monthly[$month] }}</td>
@endfor
</tr>
@endforeach
</tbody>
<tfoot>
<tr><th>Total</th>
@for ($month = 1; $month <= 12; $month++)
<th>{{ (float) $totals[$month] }}</th>
@endfor
</tr>
<tr><th>Operasional (estimasi)</th>
@for ($month = 1; $month <= 12; $month++)
<th>{{ (float) $operational[$month] }}</th>
@endfor
</tr>
<tr><th>Saldo (estimasi)</th>
@for ($month = 1; $month <= 12; $month++)
<th>{{ (float) $balance[$month] }}</th>
@endfor
</tr>
</tfoot>
</table>
