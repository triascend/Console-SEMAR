@extends('laporan.layout')

@section('title', 'Buku Induk Data Penduduk - RT 02 / RW 03')
@section('document_title', 'BUKU INDUK DATA WARGA / PENDUDUK')
@section('document_subtitle', 'Lingkungan RT 02 / RW 03' . ($status_filter ? ' (Kategori: ' . $status_filter . ')' : ''))

@section('content')
    <!-- Demographics Summary -->
    <div class="grid grid-cols-3 gap-3 mb-6">
        <div class="border border-slate-300 rounded-xl p-3 bg-slate-50/50">
            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-600 block">Total Penduduk</span>
            <div class="text-base font-black text-slate-900 mt-0.5">
                {{ $total_penduduk }} Jiwa / KK
            </div>
        </div>

        <div class="border border-slate-300 rounded-xl p-3 bg-slate-50/50">
            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-600 block">Warga Tetap (Lokal)</span>
            <div class="text-base font-black text-slate-900 mt-0.5">
                {{ $total_lokal }} Orang
            </div>
        </div>

        <div class="border border-slate-300 rounded-xl p-3 bg-slate-50/50">
            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-600 block">Warga Pendatang</span>
            <div class="text-base font-black text-slate-900 mt-0.5">
                {{ $total_pendatang }} Orang
            </div>
        </div>
    </div>

    <!-- Residents Table -->
    <div>
        <h4 class="font-bold text-slate-800 uppercase tracking-wide text-[11px] mb-2">
            Daftar Induk Warga Lingkungan RT 02 / RW 03
        </h4>
        <table class="w-full border-collapse border border-slate-300 text-xs text-left">
            <thead>
                <tr class="bg-slate-100 border-b border-slate-300 text-[10px] font-bold text-slate-700 uppercase">
                    <th class="border border-slate-300 px-2 py-2 text-center w-8">No</th>
                    <th class="border border-slate-300 px-2 py-2">Nama Lengkap</th>
                    <th class="border border-slate-300 px-2 py-2 w-32">Status Warga</th>
                    <th class="border border-slate-300 px-2 py-2">Alamat Rumah</th>
                    <th class="border border-slate-300 px-2 py-2 w-36">No HP / WhatsApp</th>
                </tr>
            </thead>
            <tbody>
                @forelse($residents as $index => $res)
                    <tr class="border-b border-slate-200">
                        <td class="border border-slate-300 px-2 py-1.5 text-center">{{ $index + 1 }}</td>
                        <td class="border border-slate-300 px-2 py-1.5 font-bold">{{ $res->nama_lengkap }}</td>
                        <td class="border border-slate-300 px-2 py-1.5">
                            <span class="font-semibold">{{ $res->status_warga }}</span>
                        </td>
                        <td class="border border-slate-300 px-2 py-1.5">{{ $res->alamat_rumah ?? '-' }}</td>
                        <td class="border border-slate-300 px-2 py-1.5 font-mono text-[11px]">{{ $res->no_hp ?? '-' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="border border-slate-300 px-4 py-6 text-center text-slate-400 italic">
                            Belum ada data warga terdaftar.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
