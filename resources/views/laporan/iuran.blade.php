@extends('laporan.layout')

@section('title', 'Rekapitulasi Iuran Warga - Tahun ' . $tahun)
@section('document_title', 'REKAPITULASI IURAN WARGA RT 02 / RW 03')
@section('document_subtitle', 'Tahun Buku: ' . $tahun)

@section('content')
    <!-- Summary Financial Highlights -->
    <div class="grid grid-cols-3 gap-3 mb-6">
        <div class="border border-slate-300 rounded-xl p-3 bg-slate-50/50">
            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-600 block">Total Iuran Terkumpul</span>
            <div class="text-base font-black text-slate-900 mt-0.5">
                Rp {{ number_format($stats['total_terkumpul'], 0, ',', '.') }}
            </div>
        </div>

        <div class="border border-slate-300 rounded-xl p-3 bg-slate-50/50">
            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-600 block">Sisa Tunggakan Warga</span>
            <div class="text-base font-black text-slate-900 mt-0.5">
                Rp {{ number_format($stats['total_tunggakan'], 0, ',', '.') }}
            </div>
        </div>

        <div class="border border-slate-300 rounded-xl p-3 bg-slate-50/50">
            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-600 block">Tingkat Kepatuhan Lunas</span>
            <div class="text-base font-black text-slate-900 mt-0.5">
                {{ $stats['persentase_lunas'] }}%
            </div>
        </div>
    </div>

    <!-- Matrix Table -->
    <div>
        <h4 class="font-bold text-slate-800 uppercase tracking-wide text-[11px] mb-2">
            Matriks Pembayaran Iuran Per Warga (Januari s/d Desember)
        </h4>
        <div class="overflow-x-auto">
            <table class="w-full border-collapse border border-slate-300 text-[10px] text-left">
                <thead>
                    <tr class="bg-slate-100 border-b border-slate-300 font-bold text-slate-700 uppercase">
                        <th class="border border-slate-300 px-1.5 py-2 text-center w-6">No</th>
                        <th class="border border-slate-300 px-2 py-2 min-w-[120px]">Nama Warga</th>
                        <th class="border border-slate-300 px-2 py-2 min-w-[110px]">Alamat Rumah</th>
                        @foreach(['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'] as $bln)
                            <th class="border border-slate-300 px-1 py-2 text-center w-7">{{ $bln }}</th>
                        @endforeach
                        <th class="border border-slate-300 px-2 py-2 text-center w-14">Lunas</th>
                        <th class="border border-slate-300 px-2 py-2 text-right w-24">Nominal (Rp)</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($residents as $index => $res)
                        <tr class="border-b border-slate-200">
                            <td class="border border-slate-300 px-1.5 py-1.5 text-center">{{ $index + 1 }}</td>
                            <td class="border border-slate-300 px-2 py-1.5 font-bold">{{ $res['nama_lengkap'] }}</td>
                            <td class="border border-slate-300 px-2 py-1.5 text-slate-600">{{ $res['alamat_rumah'] ?? '-' }}</td>
                            @for($b = 1; $b <= 12; $b++)
                                @php
                                    $item = $res['iuran_bulanan'][$b] ?? null;
                                    $isLunas = $item && $item['status'] === 'Lunas';
                                @endphp
                                <td class="border border-slate-300 px-1 py-1.5 text-center {{ $isLunas ? 'font-bold text-slate-900 bg-slate-50' : 'text-slate-300' }}">
                                    {{ $isLunas ? '✓' : '-' }}
                                </td>
                            @endfor
                            <td class="border border-slate-300 px-2 py-1.5 text-center font-bold">
                                {{ $res['total_bulan_lunas'] }}/12
                            </td>
                            <td class="border border-slate-300 px-2 py-1.5 text-right font-mono font-bold">
                                {{ number_format($res['total_nominal_lunas'], 0, ',', '.') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="17" class="border border-slate-300 px-4 py-6 text-center text-slate-400 italic">
                                Belum ada data warga terdaftar.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr class="bg-slate-100 font-bold border-t-2 border-slate-400">
                        <td colspan="16" class="border border-slate-300 px-2 py-2 text-right uppercase text-[10px]">Total Penerimaan Iuran:</td>
                        <td class="border border-slate-300 px-2 py-2 text-right font-mono font-black">
                            Rp {{ number_format($stats['total_terkumpul'], 0, ',', '.') }}
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
@endsection
