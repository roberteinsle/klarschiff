<x-layouts.mobile :title="config('app.name')" :greeting="__('Moin, :name.', ['name' => $user->name])">
    <h1 class="font-display text-[24px] font-bold leading-tight tracking-[-0.02em]">{{ __('Deine Wohnungen') }}</h1>

    @if ($properties->isEmpty())
        <p class="mt-2 text-muted">{{ __('Dir ist noch keine Wohnung zugeteilt. Gut so, dann ist heute nichts zu tun.') }}</p>
    @else
        <ul class="mt-4 space-y-4">
            @foreach ($properties as $property)
                <li class="card">
                    <p class="font-display text-[19px] font-bold leading-tight">{{ $property->name }}</p>
                    @if ($property->street || $property->city)
                        <p class="text-[14px] text-muted">{{ collect([$property->street, trim($property->postal_code.' '.$property->city)])->filter()->join(', ') }}</p>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif

    <p class="mt-6 text-muted">{{ __('Schichten und Checklisten kommen hier als Nächstes dazu.') }}</p>

    <p class="mt-8 text-center">
        <a href="{{ route('passkeys.index') }}" class="link">{{ __('Passkeys verwalten') }}</a>
    </p>
</x-layouts.mobile>
