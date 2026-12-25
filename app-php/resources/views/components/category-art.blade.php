<svg viewBox="0 0 48 48" width="46" height="46" fill="var(--color-surface)" stroke="currentColor" stroke-linejoin="round" stroke-linecap="round" stroke-width="2" aria-hidden="true">
    @switch($icon)
        @case('all')
            <path d="M6 20h36l-5 19H11Z" fill="var(--color-accent-hover)"/>
            <path d="m12 18 8-11m16 11L28 7M16 26l1 7m7-7v7m8-7-1 7"/>
            <rect x="4" y="16" width="40" height="6" rx="3"/>
            @break
        @case('toothpaste')
            <g transform="rotate(25 24 24)">
                <path d="M14 5h20l-3 27-3 4h-8l-3-4Z"/>
                <path d="M20 36h8v6h-8zm-5-22q9 4 18-1l-1 11q-8 6-16 2Z" fill="var(--color-accent-hover)"/>
                <path d="M15 9h18M21 21h6m-3-3v6"/>
            </g>
            <path d="M6 16h6M9 13v6"/>
            @break
        @case('toothbrush')
            <g transform="rotate(-16 24 24)">
                <rect x="12" y="5" width="13" height="13" rx="2"/>
                <path d="M14 9h10m-10 5h10"/>
                <path fill="var(--color-accent-hover)" d="M11 7a2 2 0 1 1 4 0v13q0 2 2 5v14a4 4 0 0 1-8 0V25q2-3 2-5Z"/>
            </g>
            <path d="M25 40q8-11 7-24V8a2 2 0 0 1 4 0v12q2 12-5 22Z" fill="var(--color-tint-strong)"/>
            <path d="M36 8h6v10h-6m0-5h5"/>
            @break
        @case('bag')
            <path fill="var(--color-accent-hover)" d="M10 14h28l4 26H6Z"/>
            <path fill="none" d="M17 18v-7a7 7 0 0 1 14 0v7M11 39l3-18"/>
            <path d="M26 34q-11-6-6-10 3-2 6 1 3-3 6-1 5 4-6 10Z"/>
            @break
        @case('mug')
            <path d="M35 20q14-3 6 10-2 3-9 2m2-8q7-2 0 5"/>
            <path d="M7 17h28v11q0 11-14 11T7 28Z" fill="var(--color-accent-hover)"/>
            <path d="M5 40h33M13 23v6M17 12c4-3-4-5 0-9m8 9c4-3-4-5 0-9" fill="none"/>
            @break
        @case('lamp')
            <path d="M22 22h4v15h-4zM12 41q0-6 12-6t12 6Zm20-18v8"/>
            <path d="M8 24 15 6h18l7 18Z" fill="var(--color-accent-hover)"/>
            <path d="m19 11-3 8M6 29l-3 4m39-4 3 4M3 17l3 1m39-1-3 1"/>
            @break
        @case('storage-box')
            <path d="m7 19 2 21h30l2-21Z" fill="var(--color-accent-hover)"/>
            <path d="M4 13h40v8H4Zm13 13h14v7H17ZM4 13l8-6h24l8 6M21 29.5h6"/>
            @break
        @case('clock')
            <path d="M6 17Q1 4 17 6ZM31 6q16-2 11 11ZM13 37l-4 5m26-5 4 5M24 6v5" fill="var(--color-accent-hover)"/>
            <circle cx="24" cy="25" r="16"/>
            <path d="M24 15v10l7 4M13 25h2m18 0h2M24 35v1"/>
            <circle cx="24" cy="25" r="2.5" fill="var(--color-accent)"/>
            @break
        @case('festive')
            <path d="M24 5v6M12 31h24" fill="none"/>
            <path d="M12 24c0-7 5-13 12-13s12 6 12 13v7H12Z" fill="var(--color-accent-hover)"/>
            <path d="M18 31v8m12-8v8m-6-8v11M9 39h30" fill="none"/>
            <path d="M24 11c-2-3 2-6 0-6m-10 8-3-2m26 2 3-2" fill="none"/>
            @break
        @case('decor')
            <path d="M15 22h18l-2 19H17Z" fill="var(--color-accent-hover)"/>
            <path d="M19 14h10v8H19Z"/>
            <path d="M24 14V7m0 4c-5 0-8-3-6-5 3-1 6 2 6 5Zm0 2c5 0 8-3 6-5-3-1-6 2-6 5Z" fill="var(--color-tint-strong)"/>
            <path d="M19 29h10M13 41h22" fill="none"/>
            @break
        @case('kitchen')
            <path d="M8 20h24v12a9 9 0 0 1-9 9h-6a9 9 0 0 1-9-9Z" fill="var(--color-accent-hover)"/>
            <path d="M32 23h10M6 20h28M17 15h6"/>
            <path d="M16 11c0-3 3-3 3-5m6 5c0-3 3-3 3-5" fill="none"/>
            @break
        @case('gift')
            <rect x="8" y="21" width="32" height="20" rx="2" fill="var(--color-accent-hover)"/>
            <rect x="6" y="15" width="36" height="7" rx="2"/>
            <path d="M24 15v26M24 15c-2-8-12-9-11-3 1 4 7 3 11 3Zm0 0c2-8 12-9 11-3-1 4-7 3-11 3Z" fill="var(--color-tint-strong)"/>
            @break
        @case('toys')
            <circle cx="15" cy="14" r="5" fill="var(--color-accent-hover)"/>
            <circle cx="33" cy="14" r="5" fill="var(--color-accent-hover)"/>
            <circle cx="24" cy="25" r="14" fill="var(--color-accent-hover)"/>
            <ellipse cx="24" cy="29" rx="6" ry="4.5"/>
            <path d="M19 21h.1M29 21h.1M24 27.5v2" stroke-width="2.6"/>
            @break
        @case('garden')
            <path d="M13 27h22l-3 14H16Z" fill="var(--color-accent-hover)"/>
            <rect x="11" y="23" width="26" height="5" rx="2"/>
            <path d="M24 23V11m0 9c-8 0-12-6-9-10 5-1 9 4 9 10Zm0-2c8 0 12-6 9-10-5-1-9 4-9 10Z" fill="var(--color-tint-strong)"/>
            @break
        @case('stationery')
            <rect x="9" y="8" width="22" height="32" rx="3" fill="var(--color-surface)"/>
            <path d="M14 16h12M14 23h12M14 30h8" fill="none"/>
            <path d="M35 12h6v21l-3 7-3-7Z" fill="var(--color-accent-hover)"/>
            <path d="M35 17h6" fill="none"/>
            @break
        @case('tech')
            <rect x="8" y="10" width="32" height="22" rx="3" fill="var(--color-accent-hover)"/>
            <rect x="12" y="14" width="24" height="14" rx="1"/>
            <path d="M5 36h38l-3 4H8Zm16-4v4m6-4v4" fill="var(--color-tint-strong)"/>
            @break
        @case('appliances')
            <path d="M13 15h18l2 22q0 4-4 4H15q-4 0-4-4Z" fill="var(--color-accent-hover)"/>
            <path d="M13 15q0-6 9-6t9 6M31 19h6a4 4 0 0 1 4 4v6a4 4 0 0 1-4 4h-4" fill="none"/>
            <path d="M11 22l-4-3v6ZM18 25h8" fill="var(--color-surface)"/>
            @break
        @case('personal')
            <path d="M17 17h14l2 22q0 3-3 3H18q-3 0-3-3Z" fill="var(--color-accent-hover)"/>
            <path d="M20 12h8v5h-8Zm4-6v6m-5-6h11l3 3" fill="none"/>
            <path d="M24 25c-4 5 0 9 0 9s4-4 0-9Z" fill="var(--color-tint-strong)"/>
            @break
        @case('outdoor')
            <path d="M6 39 24 11l18 28Z" fill="var(--color-accent-hover)"/>
            <path d="M19 39 24 26l5 13Z" fill="var(--color-tint-strong)"/>
            <path d="M18 6l6 5 6-5M4 39h40" fill="none"/>
            @break
        @default
            <rect x="9" y="9" width="12" height="12" rx="3" fill="var(--color-accent-hover)"/>
            <rect x="27" y="9" width="12" height="12" rx="3"/>
            <rect x="9" y="27" width="12" height="12" rx="3"/>
            <rect x="27" y="27" width="12" height="12" rx="3" fill="var(--color-tint-strong)"/>
    @endswitch
</svg>
