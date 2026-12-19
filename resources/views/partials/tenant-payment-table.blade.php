<div class="ledger-result-summary"><span><b>{{ number_format($payments->total(),0,',','.') }}</b> transaksi ditemukan</span><span>Total nominal hasil filter <b>Rp {{ number_format($paymentFilteredTotal,0,',','.') }}</b></span></div>
<article class="panel tablewrap"><table class="table payment-ledger-table">
<thead><tr><th>Tanggal</th><th>Penghuni</th><th>Periode</th><th>Metode</th><th>Pencatat</th><th>Nominal</th>@if(auth()->user()->isOwner())<th>Aksi</th>@endif</tr></thead>
<tbody>
@forelse($payments as $p)
<tr>
    <td>{{ $p->paid_at->format('d M Y') }}</td>
    <td><strong>{{ $p->tenant->name }}</strong><small>Kamar #{{ $p->tenant->room->number }}</small></td>
    <td><strong>{{ $p->period }}</strong><small>{{ match($p->billing_cycle){'DAILY'=>'Harian','WEEKLY'=>'Mingguan',default=>'Bulanan'} }} · {{ $p->period_count }} periode @if($p->is_historical)<span class="history-pill">Historis</span>@endif @if($p->import_batch_id)<span class="history-pill import-pill">Import</span>@endif</small></td>
    <td><span class="badge gray">{{ $p->method }}</span></td>
    <td>{{ $p->recorder->name }}</td>
    <td><strong>Rp {{ number_format($p->amount,0,',','.') }}</strong></td>
    @if(auth()->user()->isOwner())
    <td class="payment-action-cell">
        @if($p->import_batch_id)
            <span class="payment-source-lock">Kelola melalui batch import</span>
        @else
            <div class="payment-actions">
                <button type="button" class="btn secondary small" data-edit-payment
                    data-action="{{ route('payments.update',$p) }}"
                    data-name="{{ $p->tenant->name }} · Kamar #{{ $p->tenant->room->number }}"
                    data-kind="{{ $p->is_historical?'HISTORICAL':'REGULAR' }}"
                    data-amount="{{ (int)$p->amount }}"
                    data-paid-at="{{ $p->paid_at->toDateString() }}"
                    data-method="{{ $p->method }}"
                    data-cycle="{{ $p->billing_cycle }}"
                    data-periods="{{ max(1,(int)$p->period_count) }}"
                    data-period-start="{{ $p->coverage_start?->toDateString() }}">Edit</button>
                <form method="post" action="{{ route('payments.destroy',$p) }}" data-confirm="Hapus pembayaran {{ $p->tenant->name }} sebesar Rp {{ number_format($p->amount,0,',','.') }}? Jatuh tempo penghuni akan dihitung ulang.">
                    @csrf @method('DELETE')
                    <button class="btn danger small">Hapus</button>
                </form>
            </div>
        @endif
    </td>
    @endif
</tr>
@empty
<tr><td colspan="{{ auth()->user()->isOwner()?7:6 }}" class="empty">Tidak ada pembayaran yang cocok dengan filter.</td></tr>
@endforelse
</tbody>
</table></article>
<x-ledger-pagination :paginator="$payments" />

