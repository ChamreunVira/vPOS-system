<svg {{ $attributes }} viewBox="0 0 480 400" fill="none" xmlns="http://www.w3.org/2000/svg" role="img"
    aria-label="{{ __('Secure login illustration') }}">

    {{-- Background rings --}}
    <circle cx="240" cy="200" r="170" fill="white" fill-opacity="0.04" />
    <circle cx="240" cy="200" r="125" stroke="white" stroke-opacity="0.15" stroke-dasharray="4 8" />

    {{-- Login card --}}
    <rect x="110" y="55" width="260" height="280" rx="20" fill="white" />

    {{-- Avatar --}}
    <circle cx="240" cy="112" r="26" fill="#0a0a0a" />
    <circle cx="240" cy="106" r="8" fill="white" />
    <path d="M225 131c0-8 7-13 15-13s15 5 15 13" fill="white" />

    {{-- Email field --}}
    <rect x="140" y="160" width="200" height="38" rx="9" fill="#fafafa" stroke="#d4d4d4" />
    <circle cx="158" cy="179" r="5" fill="#a3a3a3" />
    <rect x="172" y="175" width="90" height="8" rx="4" fill="#d4d4d4" />

    {{-- Password field --}}
    <rect x="140" y="210" width="200" height="38" rx="9" fill="#fafafa" stroke="#d4d4d4" />
    <circle cx="160" cy="229" r="4" fill="#0a0a0a" />
    <circle cx="176" cy="229" r="4" fill="#0a0a0a" />
    <circle cx="192" cy="229" r="4" fill="#0a0a0a" />
    <circle cx="208" cy="229" r="4" fill="#0a0a0a" />
    <circle cx="224" cy="229" r="4" fill="#0a0a0a" />
    <circle cx="240" cy="229" r="4" fill="#0a0a0a" />

    {{-- Sign in button --}}
    <rect x="140" y="268" width="200" height="42" rx="10" fill="#0a0a0a" />
    <rect x="214" y="285" width="52" height="8" rx="4" fill="white" />

    {{-- Padlock --}}
    <path d="M390 74v-10a12 12 0 0 1 24 0v10" stroke="white" stroke-width="5" stroke-linecap="round" />
    <rect x="380" y="74" width="44" height="34" rx="8" fill="white" />
    <circle cx="402" cy="88" r="4" fill="#0a0a0a" />
    <rect x="400" y="88" width="4" height="10" rx="2" fill="#0a0a0a" />

    {{-- Shield with check --}}
    <g transform="translate(335 255)">
        <path d="M40 0 80 14v32c0 24-18 42-40 52C18 88 0 70 0 46V14L40 0Z" fill="#0a0a0a" stroke="white"
            stroke-width="4" stroke-linejoin="round" />
        <path d="m24 48 12 12 22-24" stroke="white" stroke-width="6" stroke-linecap="round" stroke-linejoin="round" />
    </g>

    {{-- Decorations --}}
    <circle cx="72" cy="120" r="5" fill="white" fill-opacity="0.5" />
    <circle cx="48" cy="250" r="3" fill="white" fill-opacity="0.35" />
    <circle cx="440" cy="190" r="4" fill="white" fill-opacity="0.4" />
    <path d="M70 300h16M78 292v16" stroke="white" stroke-opacity="0.5" stroke-width="3" stroke-linecap="round" />
</svg>
