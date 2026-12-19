@if(auth()->user()->isOwner() || ($booking->status !== 'CONFIRMED' && !$booking->payment))
    <a class="{{ $inDashboard ? 'btn secondary small' : 'secondary' }}" href="{{ route('daily-bookings.admin-edit', ['booking'=>$booking, 'source'=>$source]) }}">Edit</a>
@endif
@if(auth()->user()->isOwner())
    <a class="{{ $inDashboard ? 'btn danger small' : 'secondary' }}" href="{{ route('daily-bookings.admin-edit', ['booking'=>$booking, 'source'=>$source]) }}#hapus-reservasi">Hapus</a>
@endif
