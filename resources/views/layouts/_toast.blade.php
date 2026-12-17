@php
    $toastSukses = session('success') ?? session('sukses');
    $toastError = session('error');
@endphp
@if ($toastSukses || $toastError)
    <div class="toast-stack" aria-live="polite" aria-atomic="true">
        @if ($toastSukses)
            <div class="toast toast-sukses" role="status" data-toast data-toast-duration="4000">
                <span class="toast-icon" aria-hidden="true">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="m5 13 4 4L19 7"/></svg>
                </span>
                <span class="toast-text">{{ $toastSukses }}</span>
                <button type="button" class="toast-close" data-toast-close aria-label="Tutup notifikasi">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>
                </button>
            </div>
        @endif
        @if ($toastError)
            <div class="toast toast-error" role="alert" data-toast data-toast-duration="5000">
                <span class="toast-icon" aria-hidden="true">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M12 8v5"/><path d="M12 17h.01"/></svg>
                </span>
                <span class="toast-text">{{ $toastError }}</span>
                <button type="button" class="toast-close" data-toast-close aria-label="Tutup notifikasi">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>
                </button>
            </div>
        @endif
    </div>
@endif
