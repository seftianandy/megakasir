@php
    $riwayat = \App\Models\PembayaranKasbon::with(['metodePembayaran', 'user'])
        ->where('transaksi_id', $record->transaksi_id)
        ->orderBy('tanggal_bayar', 'asc')
        ->orderBy('id', 'asc')
        ->get();

    $totalDibayar     = $riwayat->sum('jumlah_bayar');
    $jumlahPembayaran = $riwayat->count();
@endphp

<div style="background:#fff; border-radius:0.75rem; box-shadow:0 1px 3px rgba(0,0,0,.08); border:1px solid rgba(0,0,0,.06);">

    {{-- Header --}}
    <div style="display:flex; align-items:center; justify-content:space-between; padding:0.75rem 1rem; border-bottom:1px solid #e5e7eb;">
        <h3 style="font-size:0.9375rem; font-weight:600; color:#111827; margin:0;">
            Riwayat Pembayaran
        </h3>
        <span style="display:inline-flex; align-items:center; gap:4px; background:#eff6ff; color:#1d4ed8; border:1px solid rgba(29,78,216,.15); border-radius:9999px; padding:2px 10px; font-size:0.75rem; font-weight:500;">
            {{ $jumlahPembayaran }}x pembayaran
        </span>
    </div>

    {{-- Table --}}
    <div style="overflow-x:auto;">
        <table style="width:100%; font-size:0.875rem; border-collapse:collapse; text-align:left;">

            <thead>
                <tr style="background:#f9fafb;">
                    <th style="padding:0.625rem 1rem; width:2.5rem; text-align:center; font-size:0.7rem; font-weight:600; text-transform:uppercase; letter-spacing:.05em; color:#6b7280;">#</th>
                    <th style="padding:0.625rem 1rem; font-size:0.7rem; font-weight:600; text-transform:uppercase; letter-spacing:.05em; color:#6b7280;">Tanggal Bayar</th>
                    <th style="padding:0.625rem 1rem; font-size:0.7rem; font-weight:600; text-transform:uppercase; letter-spacing:.05em; color:#6b7280; text-align:right;">Jumlah Bayar</th>
                    <th style="padding:0.625rem 1rem; font-size:0.7rem; font-weight:600; text-transform:uppercase; letter-spacing:.05em; color:#6b7280;">Metode</th>
                    <th style="padding:0.625rem 1rem; font-size:0.7rem; font-weight:600; text-transform:uppercase; letter-spacing:.05em; color:#6b7280;">Catatan</th>
                    <th style="padding:0.625rem 1rem; font-size:0.7rem; font-weight:600; text-transform:uppercase; letter-spacing:.05em; color:#6b7280;">Dicatat Oleh</th>
                </tr>
            </thead>

            <tbody>
                @foreach ($riwayat as $index => $item)
                    @php $isActive = $item->id === $record->id; @endphp
                    <tr style="border-top:1px solid #f3f4f6; background:{{ $isActive ? '#eff6ff' : '#fff' }};">

                        {{-- Nomor --}}
                        <td style="padding:0.75rem 1rem; text-align:center; color:#6b7280;">
                            @if ($isActive)
                                <span style="display:inline-flex; align-items:center; justify-content:center; width:1.25rem; height:1.25rem; border-radius:9999px; background:#2563eb; color:#fff; font-size:0.625rem; font-weight:700;">
                                    {{ $index + 1 }}
                                </span>
                            @else
                                {{ $index + 1 }}
                            @endif
                        </td>

                        {{-- Tanggal --}}
                        <td style="padding:0.75rem 1rem; color:#374151; white-space:nowrap;">
                            {{ $item->tanggal_bayar->format('d/m/Y H:i') }}
                            @if ($isActive)
                                <span style="margin-left:6px; display:inline-flex; align-items:center; background:#eff6ff; color:#1d4ed8; border:1px solid rgba(29,78,216,.15); border-radius:4px; padding:1px 6px; font-size:0.625rem; font-weight:600;">
                                    ini
                                </span>
                            @endif
                        </td>

                        {{-- Jumlah --}}
                        <td style="padding:0.75rem 1rem; text-align:right; font-weight:600; white-space:nowrap; color:#16a34a;">
                            Rp {{ number_format((float) $item->jumlah_bayar, 0, ',', '.') }}
                        </td>

                        {{-- Metode --}}
                        <td style="padding:0.75rem 1rem; white-space:nowrap;">
                            @if ($item->metodePembayaran)
                                <span style="display:inline-flex; align-items:center; background:#f0f9ff; color:#0369a1; border:1px solid rgba(3,105,161,.15); border-radius:4px; padding:2px 8px; font-size:0.75rem; font-weight:500;">
                                    {{ $item->metodePembayaran->nama_metode }}
                                </span>
                            @else
                                <span style="color:#9ca3af;">-</span>
                            @endif
                        </td>

                        {{-- Catatan --}}
                        <td style="padding:0.75rem 1rem; color:#6b7280; max-width:200px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">
                            {{ $item->catatan ?: '-' }}
                        </td>

                        {{-- User --}}
                        <td style="padding:0.75rem 1rem; color:#6b7280; white-space:nowrap;">
                            {{ $item->user?->name ?? '-' }}
                        </td>

                    </tr>
                @endforeach
            </tbody>

            <tfoot>
                <tr style="background:#f9fafb; border-top:1px solid #e5e7eb;">
                    <td colspan="2" style="padding:0.75rem 1rem; font-weight:600; color:#374151;">
                        Total Dibayar
                    </td>
                    <td style="padding:0.75rem 1rem; text-align:right; font-weight:700; color:#16a34a;">
                        Rp {{ number_format((float) $totalDibayar, 0, ',', '.') }}
                    </td>
                    <td colspan="3"></td>
                </tr>
            </tfoot>

        </table>
    </div>
</div>
