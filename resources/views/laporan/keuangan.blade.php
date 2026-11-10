@extends('laporan.layout')

@section('title', 'Laporan Pertanggungjawaban Kas RT - ' . $periode_label)
@section('document_title', 'LAPORAN PERTANGGUNGJAWABAN KAS & KEUANGAN RT')
@section('document_subtitle', 'Periode Pembukuan: ' . $periode_label)

@section('content')
    <!-- Summary Financial Highlights -->
    <div class="grid grid-cols-3 gap-3 mb-6">
        <div class="border border-slate-300 rounded-xl p-3 bg-slate-50/50">
            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-600 block">Total Pemasukan</span>
            <div class="text-base font-black text-slate-900 mt-0.5">
                Rp {{ number_format($total_masuk, 0, ',', '.') }}
            </div>
        </div>

        <div class="border border-slate-300 rounded-xl p-3 bg-slate-50/50">
            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-600 block">Total Pengeluaran</span>
            <div class="text-base font-black text-slate-900 mt-0.5">
                Rp {{ number_format($total_keluar, 0, ',', '.') }}
            </div>
        </div>

        <div class="border border-slate-300 rounded-xl p-3 bg-slate-50/50">
            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-600 block">Sisa Saldo Kas</span>
            <div class="text-base font-black {{ $saldo_bersih >= 0 ? 'text-slate-900' : 'text-rose-600' }} mt-0.5">
                Rp {{ number_format($saldo_bersih, 0, ',', '.') }}
            </div>
        </div>
    </div>

    <!-- Category Breakdown Summary -->
    <div class="grid grid-cols-2 gap-4 text-xs mb-6">
        <div class="border border-slate-200 rounded-xl p-3">
            <h4 class="font-bold text-slate-800 uppercase tracking-wide text-[11px] mb-2 border-b border-slate-200 pb-1">
                Rincian Sumber Pemasukan
            </h4>
            <table class="w-full">
                <tbody>
                    @forelse($kategori_masuk as $kat => $nom)
                        <tr class="border-b border-slate-100 last:border-none">
                            <td class="py-1 text-slate-600">{{ $kat }}</td>
                            <td class="py-1 text-right font-bold text-slate-900">Rp {{ number_format($nom, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="2" class="py-1 text-slate-400 italic">Tidak ada transaksi pemasukan</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="border border-slate-200 rounded-xl p-3">
            <h4 class="font-bold text-slate-800 uppercase tracking-wide text-[11px] mb-2 border-b border-slate-200 pb-1">
                Rincian Pos Pengeluaran
            </h4>
            <table class="w-full">
                <tbody>
                    @forelse($kategori_keluar as $kat => $nom)
                        <tr class="border-b border-slate-100 last:border-none">
                            <td class="py-1 text-slate-600">{{ $kat }}</td>
                            <td class="py-1 text-right font-bold text-slate-900">Rp {{ number_format($nom, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="2" class="py-1 text-slate-400 italic">Tidak ada transaksi pengeluaran</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Transaction Ledger Table -->
    <div>
        <h4 class="font-bold text-slate-800 uppercase tracking-wide text-[11px] mb-2">
            Buku Catatan Transaksi Kas
        </h4>
        <table class="w-full border-collapse border border-slate-300 text-xs text-left">
            <thead>
                <tr class="bg-slate-100 border-b border-slate-300 text-[10px] font-bold text-slate-700 uppercase">
                    <th class="border border-slate-300 px-2 py-2 text-center w-8">No</th>
                    <th class="border border-slate-300 px-2 py-2 w-24">Tanggal</th>
                    <th class="border border-slate-300 px-2 py-2 w-28">Kategori</th>
                    <th class="border border-slate-300 px-2 py-2">Keterangan / Uraian</th>
                    <th class="border border-slate-300 px-2 py-2 text-right w-28">Masuk (Rp)</th>
                    <th class="border border-slate-300 px-2 py-2 text-right w-28">Keluar (Rp)</th>
                </tr>
            </thead>
            <tbody>
                @forelse($transaksi as $index => $tx)
                    <tr class="border-b border-slate-200">
                        <td class="border border-slate-300 px-2 py-1.5 text-center">{{ $index + 1 }}</td>
                        <td class="border border-slate-300 px-2 py-1.5 whitespace-nowrap">{{ $tx->tanggal_transaksi?->format('d/m/Y') }}</td>
                        <td class="border border-slate-300 px-2 py-1.5 font-medium">{{ $tx->kategori }}</td>
                        <td class="border border-slate-300 px-2 py-1.5">{{ $tx->keterangan ?? '-' }}</td>
                        <td class="border border-slate-300 px-2 py-1.5 text-right font-mono">
                            {{ $tx->jenis_transaksi === 'Masuk' ? number_format($tx->nominal, 0, ',', '.') : '-' }}
                        </td>
                        <td class="border border-slate-300 px-2 py-1.5 text-right font-mono">
                            {{ $tx->jenis_transaksi === 'Keluar' ? number_format($tx->nominal, 0, ',', '.') : '-' }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="border border-slate-300 px-4 py-6 text-center text-slate-400 italic">
                            Tidak ada catatan transaksi pada periode ini.
                        </td>
                    </tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr class="bg-slate-100 font-bold border-t-2 border-slate-400">
                    <td colspan="4" class="border border-slate-300 px-2 py-2 text-right uppercase text-[10px]">Total Keseluruhan:</td>
                    <td class="border border-slate-300 px-2 py-2 text-right font-mono">Rp {{ number_format($total_masuk, 0, ',', '.') }}</td>
                    <td class="border border-slate-300 px-2 py-2 text-right font-mono">Rp {{ number_format($total_keluar, 0, ',', '.') }}</td>
                </tr>
                <tr class="bg-slate-200 font-black">
                    <td colspan="4" class="border border-slate-300 px-2 py-2 text-right uppercase text-[10px]">Sisa Saldo Kas Bersih:</td>
                    <td colspan="2" class="border border-slate-300 px-2 py-2 text-center text-sm">
                        Rp {{ number_format($saldo_bersih, 0, ',', '.') }}
                    </td>
                </tr>
            </tfoot>
        </table>
    </div>
@endsection
