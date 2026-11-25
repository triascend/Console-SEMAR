<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Laporan Resmi RT 02 / RW 03')</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @media print {
            @page {
                size: A4 portrait;
                margin: 15mm 15mm 15mm 15mm;
            }
            .no-print {
                display: none !important;
            }
            body {
                background: white !important;
                color: black !important;
                font-size: 11pt;
            }
            .page-break {
                page-break-after: always;
            }
        }
        body {
            font-family: ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            background-color: #f8fafc;
        }
    </style>
</head>
<body class="p-4 sm:p-8">
    <!-- Non-print floating action bar -->
    <div class="no-print max-w-4xl mx-auto mb-6 flex items-center justify-between bg-white p-4 rounded-2xl border border-sky-200 shadow-sm">
        <div class="flex items-center gap-2">
            <span class="w-3 h-3 rounded-full bg-emerald-500"></span>
            <span class="text-xs font-bold text-slate-700">Mode Pratinjau Dokumen Resmi Siap Cetak (A4)</span>
        </div>
        <div class="flex items-center gap-2">
            <button
                type="button"
                onclick="window.close()"
                class="px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 rounded-xl transition"
            >
                Tutup
            </button>
            <button
                type="button"
                onclick="window.print()"
                class="px-5 py-2 bg-sky-600 hover:bg-sky-700 text-white text-xs font-bold rounded-xl shadow-xs transition flex items-center gap-2"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                </svg>
                <span>Cetak Dokumen / Simpan PDF</span>
            </button>
        </div>
    </div>

    <!-- Official A4 Document Paper Container -->
    <div class="max-w-4xl mx-auto bg-white p-8 sm:p-12 border border-slate-200 shadow-lg rounded-2xl print:border-none print:shadow-none print:p-0">
        <!-- Kop Surat Resmi RT -->
        <header class="border-b-4 border-double border-slate-900 pb-3 mb-6 text-center relative">
            <div class="w-12 h-12 rounded-xl bg-sky-600 text-white font-black text-lg flex items-center justify-center absolute left-0 top-1 print:hidden">
                RK
            </div>
            <h3 class="text-sm font-bold tracking-widest text-slate-700 uppercase">
                PENGURUS LINGKUNGAN WARGA
            </h3>
            <h1 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight uppercase">
                RUKUN TETANGGA 02 / RW 03
            </h1>
            <p class="text-xs text-slate-600 font-medium mt-0.5">
                Sekretariat: {{ $rt->nama_lingkungan ?? ($rt->nama_rt ?? 'Lingkungan RT') }} • Sistem Informasi Warga {{ config('app.name', 'SEMAR') }}
            </p>
        </header>

        <!-- Document Title -->
        <div class="text-center mb-6">
            <h2 class="text-base sm:text-lg font-bold uppercase tracking-wider text-slate-900 underline decoration-2 underline-offset-4">
                @yield('document_title')
            </h2>
            <p class="text-xs text-slate-600 font-semibold mt-1">
                @yield('document_subtitle')
            </p>
        </div>

        <!-- Main Document Body -->
        <main class="space-y-6">
            @yield('content')
        </main>

        <!-- Signature Section -->
        <footer class="mt-12 pt-6 text-xs text-slate-900">
            <div class="text-right mb-6">
                <span>Ditetapkan di: Lingkungan RT 02 / RW 03</span><br>
                <span>Pada tanggal: {{ $printed_at ?? now()->translatedFormat('d F Y') }}</span>
            </div>

            <div class="grid grid-cols-2 text-center gap-8">
                <div>
                    <span class="font-semibold text-slate-600">Mengetahui,</span>
                    <div class="font-bold uppercase mt-0.5">{{ $bendahara->jabatan ?? 'Bendahara RT 02' }}</div>
                    <div class="h-20"></div>
                    <div class="font-bold underline uppercase tracking-wide">
                        {{ $bendahara->name ?? 'Siti Nurhaliza' }}
                    </div>
                </div>

                <div>
                    <span class="font-semibold text-slate-600">Menyetujui,</span>
                    <div class="font-bold uppercase mt-0.5">{{ $ketua->jabatan ?? 'Ketua RT 02' }}</div>
                    <div class="h-20"></div>
                    <div class="font-bold underline uppercase tracking-wide">
                        {{ $ketua->name ?? 'Bambang Irawan' }}
                    </div>
                </div>
            </div>

            <div class="mt-8 pt-3 border-t border-slate-200 text-center text-[10px] text-slate-400">
                Dokumen ini dicetak otomatis secara resmi melalui Aplikasi Sistem Informasi {{ config('app.name', 'SEMAR') }}.
            </div>
        </footer>
    </div>
</body>
</html>
