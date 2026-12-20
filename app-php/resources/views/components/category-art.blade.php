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
    @endswitch
</svg>
