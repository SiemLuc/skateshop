{{-- A small icon for a social network by its name (Instagram, Facebook). Unknown names: nothing. --}}
@props(['network'])

@switch(mb_strtolower($network))
    @case('instagram')
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true" {{ $attributes }}>
            <rect x="3" y="3" width="18" height="18" rx="5"/>
            <circle cx="12" cy="12" r="4.2"/>
            <circle cx="17.4" cy="6.6" r="1.1" fill="currentColor" stroke="none"/>
        </svg>
        @break
    @case('facebook')
        <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" {{ $attributes }}>
            <path d="M13.6 21v-7.6h2.6l.4-3h-3V8.5c0-.9.3-1.5 1.6-1.5h1.6V4.3a21 21 0 0 0-2.3-.1c-2.3 0-3.9 1.4-3.9 4v2.2H8v3h2.6V21z"/>
        </svg>
        @break
@endswitch
