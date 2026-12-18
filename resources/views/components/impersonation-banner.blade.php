@if (session()->has(\App\Services\Auth\ImpersonationService::SESSION_KEY) && auth()->check())
    <div role="status" style="background:#dbff00;color:#102c40;padding:10px 16px;display:flex;flex-wrap:wrap;gap:8px 16px;align-items:center;justify-content:center;font-size:14px;font-weight:600">
        <span>{{ __('Du bist als :name angemeldet.', ['name' => auth()->user()->name]) }}</span>
        <form method="POST" action="{{ route('impersonation.stop') }}" style="margin:0">
            @csrf
            <button type="submit" style="min-height:40px;padding:0 14px;border-radius:8px;background:#102c40;color:#fff;font-weight:700;border:0;cursor:pointer">{{ __('Zurück zu meinem Konto') }}</button>
        </form>
    </div>
@endif
