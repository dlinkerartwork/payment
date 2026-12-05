
{{-- layout --}}
@extends('layouts.contentLayoutMaster')

{{-- page title --}}
@section('title', 'Rekapitulasi')

{{-- vendor styles --}}
@section('vendor-style')
<link rel="stylesheet" type="text/css"
      href="{{ asset('vendors/flag-icon/css/flag-icon.min.css') }}">
<link rel="stylesheet" type="text/css"
      href="{{ asset('vendors/data-tables/css/jquery.dataTables.min.css') }}">
<link rel="stylesheet" type="text/css"
      href="{{ asset('vendors/data-tables/extensions/Responsive/css/responsive.dataTables.min.css') }}">
<link rel="stylesheet" type="text/css"
      href="{{ asset('vendors/data-tables/css/select.dataTables.min.css') }}">
<link rel="stylesheet" type="text/css"
      href="{{ asset('vendors/sweetalert/sweetalert.css') }}">
@endsection

{{-- page style --}}
@section('page-style')
<link rel="stylesheet" type="text/css"
      href="{{ asset('css/pages/data-tables.css') }}">

<style>
    /* Wrapper tabel */
    #page-length-option_wrapper {
        width: 100%;
        max-width: 100%;
    }

    /*
     * Footer DataTables yang terlihat.
     * Saat scrollX aktif, DataTables membuat footer terpisah.
     */
    #page-length-option_wrapper .dataTables_scrollFoot {
        display: block !important;
        visibility: visible !important;
        width: 100%;
        overflow-x: auto !important;
        overflow-y: hidden !important;
        -webkit-overflow-scrolling: touch;
        overscroll-behavior-x: contain;
    }

    /* Hide main table scrollbar on desktop and mobile without disabling scrolling. */
    #page-length-option_wrapper .dataTables_scrollBody {
        overflow-x: auto !important;
        scrollbar-width: none;
        -ms-overflow-style: none;
    }
    #page-length-option_wrapper .dataTables_scrollBody::-webkit-scrollbar {
        display: none;
        width: 0;
        height: 0;
    }
    /* Keep the footer scrollbar visible. */
    #page-length-option_wrapper .dataTables_scrollFoot {
        scrollbar-width: thin;
    }

    #page-length-option_wrapper .dataTables_scrollFootInner {
        visibility: visible !important;
    }

    #page-length-option_wrapper
    .dataTables_scrollFoot table {
        table-layout: fixed !important;
        border-collapse: collapse;
        border-spacing: 0;
    }

    #page-length-option_wrapper
    .dataTables_scrollFoot tfoot {
        display: table-footer-group !important;
        visibility: visible !important;
    }

    #page-length-option_wrapper
    .dataTables_scrollFoot tfoot tr {
        display: table-row !important;
    }

    #page-length-option_wrapper
    .dataTables_scrollFoot tfoot th {
        display: table-cell !important;
        box-sizing: border-box !important;
        height: auto !important;
        padding: 10px 8px !important;
        font-size: 14.5px;
        vertical-align: middle;
        background-color: #f1f5f9;
        border-top: 1px solid #cbd5e1;
    }

    /* Kolom label pertama */
    #page-length-option_wrapper
    .dataTables_scrollFoot .rekap-footer-label {
        text-align: left !important;
        white-space: normal !important;
        overflow-wrap: break-word;
        word-break: normal;
        line-height: 1.4;
    }

    /* Semua kolom angka */
    #page-length-option_wrapper
    .dataTables_scrollFoot tfoot th:not(:first-child) {
        white-space: nowrap !important;
        text-align: right !important;
    }

    /* Baris saldo */
    #page-length-option_wrapper
    .dataTables_scrollFoot tfoot tr:last-child th {
        background-color: #e3f2fd;
        font-weight: 700;
        border-top: 2px solid #90caf9;
    }

    /* Angka di tabel utama */
    #page-length-option tbody td.ar {
        text-align: right !important;
        white-space: nowrap;
    }

    @media screen and (max-width: 767px) {
        #page-length-option_wrapper
        .dataTables_scrollFoot tfoot th {
            padding: 9px 6px !important;
            font-size: 14.5px;
        }

        #page-length-option_wrapper
        .dataTables_scrollFoot .rekap-footer-label {
            line-height: 1.3;
        }
    }
</style>
@endsection


{{-- page content --}}
@section('content')
<div class="section section-data-tables">

    <div class="row">
        <div class="col s12">

            <div class="card animate fadeUp">
                <div class="card-content">

                    {{-- Tombol kembali --}}
                    <div class="row">
                        <div class="col s4">
                            <a class="mb-6 btn waves-effect waves-light blue darken-2"
                               href="{{ route('payment_rekapitulasi.index') }}">
                                &lt; Rekapitulasi
                            </a>
                        </div>
                    </div>

                    {{-- Judul dan tombol aksi --}}
                    <div class="row">

                        <div class="col s6">
                            <h4 class="card-title">
                                Rekapitulasi Detail
                            </h4>
                        </div>

                        <div class="col s6">
                            <div class="right-align">

                                @can('Payment Rekapitulasi')

                                    <a class="mb-6 btn waves-effect waves-light teal darken-2"
                                       href="{{ route('payment_rekapitulasi.export', $tahun) }}">
                                        Export XLSX
                                    </a>

                                    <a class="mb-6 btn waves-effect waves-light blue darken-2"
                                       href="{{ route('payment_rekapitulasi.cash_receipts', $tahun) }}">
                                        Penerimaan Kas
                                    </a>

                                    <a class="mb-6 btn waves-effect waves-light purple lighten-1"
                                       href="{{ route('payment_rekapitulasi.index') }}">
                                        Pilih Tahun
                                    </a>

                                @endcan

                            </div>
                        </div>

                    </div>

                    <div class="row">
                        <div class="col s12">

                            <p>
                                Rekap alokasi berdasarkan bulan tagihan,
                                bukan tanggal uang diterima.
                                Operasional Rp2.000 adalah estimasi per customer
                                per bulan jika semua langganan yang tercatat
                                saat ini lunas; bukan pengeluaran aktual
                                dan historisnya dapat berbeda.
                            </p>

                            {{-- TABEL REKAPITULASI --}}
                            <table id="page-length-option"
                                   class="display"
                                   style="width:100%">

                                <thead>
                                    <tr>
                                        <th>Nama</th>
                                        <th>Jan {{ $tahun }}</th>
                                        <th>Feb {{ $tahun }}</th>
                                        <th>Mar {{ $tahun }}</th>
                                        <th>Apr {{ $tahun }}</th>
                                        <th>Mei {{ $tahun }}</th>
                                        <th>Jun {{ $tahun }}</th>
                                        <th>Jul {{ $tahun }}</th>
                                        <th>Agt {{ $tahun }}</th>
                                        <th>Sep {{ $tahun }}</th>
                                        <th>Okt {{ $tahun }}</th>
                                        <th>Nov {{ $tahun }}</th>
                                        <th>Des {{ $tahun }}</th>
                                    </tr>
                                </thead>

                                <tbody>
                                    @foreach ($rows as $data)
                                        <tr>
                                            <td>
                                                ({{ $data->cust_id }})
                                                {{ $data->nama }}
                                                ({{ $data->alamat }})
                                            </td>

                                            @for ($month = 1; $month <= 12; $month++)
                                                <td class="ar">
                                                    {{ number_format($data->monthly[$month], 0, '.', ',') }}
                                                </td>
                                            @endfor
                                        </tr>
                                    @endforeach
                                </tbody>

                                {{-- RINGKASAN REKAPITULASI --}}
                                <tfoot>
                                    <tr>
                                        <th class="rekap-footer-label">
                                            Total
                                        </th>

                                        @for ($month = 1; $month <= 12; $month++)
                                            <th>
                                                {{ number_format($totals[$month], 0, '.', ',') }}
                                            </th>
                                        @endfor
                                    </tr>

                                    <tr>
                                        <th class="rekap-footer-label">
                                            Operasional (estimasi)
                                        </th>

                                        @for ($month = 1; $month <= 12; $month++)
                                            <th>
                                                {{ number_format($operational[$month], 0, '.', ',') }}
                                            </th>
                                        @endfor
                                    </tr>

                                    <tr>
                                        <th class="rekap-footer-label">
                                            Saldo (estimasi)
                                        </th>

                                        @for ($month = 1; $month <= 12; $month++)
                                            <th>
                                                {{ number_format($balance[$month], 0, '.', ',') }}
                                            </th>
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

</div>
@endsection


{{-- vendor scripts --}}
@section('vendor-script')
<script src="{{ asset('vendors/data-tables/js/jquery.dataTables.min.js') }}"></script>
<script src="{{ asset('vendors/data-tables/extensions/Responsive/js/dataTables.responsive.min.js') }}"></script>
<script src="{{ asset('vendors/data-tables/js/dataTables.select.min.js') }}"></script>
<script src="{{ asset('vendors/jquery-validation/jquery.validate.min.js') }}"></script>
<script src="{{ asset('vendors/sweetalert/sweetalert.min.js') }}"></script>
@endsection


{{-- page scripts --}}
@section('page-script')

{{-- Pertahankan inisialisasi DataTables global --}}
<script src="{{ asset('js/scripts/data-tables.js') }}"></script>
<script src="{{ asset('js/scripts/advance-ui-modals.js') }}"></script>

<script>
$(function () {

    var selector = '#page-length-option';
    var $table = $(selector);

    /*
     * Sinkronisasi lebar 13 kolom footer dengan header DataTables.
     *
     * Ini diperlukan karena scrollX membuat tabel footer terpisah.
     * Kolom berisi "0" tidak boleh menjadi lebih sempit.
     *
     * Tidak menginisialisasi DataTables untuk kedua kalinya.
     */
    function syncRekapFooter() {

        if (!$.fn.DataTable.isDataTable(selector)) {
            return;
        }

        var $wrapper = $(selector + '_wrapper');

        var $headerCells = $wrapper.find(
            '.dataTables_scrollHead thead tr:first-child > th'
        );

        var $footerContainer = $wrapper.find(
            '.dataTables_scrollFoot'
        );

        var $footerInner = $wrapper.find(
            '.dataTables_scrollFootInner'
        );

        var $footerTable = $footerInner.find('table');

        var $footerRows = $footerTable.find('tfoot tr');

        if (!$headerCells.length ||
            !$footerTable.length ||
            !$footerRows.length) {
            return;
        }

        var widths = [];

        /*
         * Ambil lebar sebenarnya setiap kolom header.
         * Gunakan getBoundingClientRect agar memperoleh
         * ukuran yang dihitung browser.
         */
        $headerCells.each(function () {
            widths.push(this.getBoundingClientRect().width);
        });

        if (widths.length !== 13) {
            return;
        }

        /*
         * Lebar total harus mengikuti tabel header,
         * termasuk seluruh 12 bulan.
         */
        var totalWidth = widths.reduce(function (a, b) {
            return a + b;
        }, 0);

        if (totalWidth <= 0) {
            return;
        }

        /*
         * Atur tabel footer dan pembungkusnya.
         * Lebar kolom tetap mengikuti ukuran header,
         * bukan panjang teks atau nominal.
         */
        $footerTable.css({
            width: totalWidth + 'px',
            minWidth: totalWidth + 'px',
            tableLayout: 'fixed'
        });

        // Pastikan area footer benar-benar lebih lebar dari viewport mobile.
        // Gunakan lebar tabel body jika lebih besar dari penjumlahan header.
        var bodyTable = $wrapper.find('.dataTables_scrollBody table')[0];
        var bodyWidth = bodyTable ? bodyTable.getBoundingClientRect().width : 0;
        var scrollWidth = Math.max(totalWidth, bodyWidth);

        $footerInner.css({
            width: scrollWidth + 'px',
            minWidth: scrollWidth + 'px'
        });

        /*
         * Samakan seluruh kolom pada ketiga baris footer.
         */
        $footerRows.each(function () {

            $(this).children('th').each(function (index) {

                if (widths[index] === undefined) {
                    return;
                }

                $(this).css({
                    width: widths[index] + 'px',
                    minWidth: widths[index] + 'px',
                    maxWidth: widths[index] + 'px',
                    boxSizing: 'border-box'
                });

            });

        });

        /*
         * Pastikan footer dapat ditampilkan.
         * Jangan mengubah .dataTables_sizing,
         * karena digunakan untuk pengukuran internal.
         */
        $footerContainer.css({
            display: 'block',
            visibility: 'visible'
        });

        $footerTable.find('tfoot').css({
            display: 'table-footer-group',
            visibility: 'visible'
        });
    }

    /*
     * Jalankan sinkronisasi setelah browser selesai
     * menghitung layout.
     */
    var syncQueued = false;

    function scheduleFooterSync() {
        if (syncQueued) {
            return;
        }

        syncQueued = true;

        requestAnimationFrame(function () {
            syncQueued = false;
            syncRekapFooter();
        });
    }

    /*
     * Inisialisasi pertama.
     */
    scheduleFooterSync();

    /*
     * DataTables selesai menggambar ulang:
     * pagination, pencarian, atau pengurutan.
     */
    $table.on('draw.dt', function () {
        scheduleFooterSync();
    });

    /*
     * Penyesuaian ketika layar berubah ukuran.
     */
    $(window).on('resize orientationchange', function () {
        scheduleFooterSync();
    });

    /*
     * Pastikan gambar dan layout halaman sudah dimuat.
     */
    $(window).on('load', function () {
        scheduleFooterSync();
    });

});
</script>
<script>
$(function () {
    var $wrapper = $('#page-length-option_wrapper');

    var $body = $wrapper.find('.dataTables_scrollBody');
    var $foot = $wrapper.find('.dataTables_scrollFoot');
    var $head = $wrapper.find('.dataTables_scrollHead');

    if (!$body.length || !$foot.length || !$head.length) {
        return;
    }

    var syncing = false;

    function syncScroll($source) {
        if (syncing) return;

        syncing = true;

        var left = $source.scrollLeft();

        if ($source[0] !== $body[0]) {
            $body.scrollLeft(left);
        }

        if ($source[0] !== $foot[0]) {
            $foot.scrollLeft(left);
        }

        if ($source[0] !== $head[0]) {
            $head.scrollLeft(left);
        }

        syncing = false;
    }

    $body.on('scroll.rekapSync', function () {
        syncScroll($body);
    });

    $foot.on('scroll.rekapSync', function () {
        syncScroll($foot);
    });

    // Browser/mobile dapat mengubah lebar setelah layout selesai.
    // Pastikan scrollLeft footer dan body tetap sama ketika tabel digambar ulang.
    $('#page-length-option').on('draw.dt.rekapSync', function () {
        syncScroll($body);
    });

    syncScroll($body);
});
</script>

@endsection
