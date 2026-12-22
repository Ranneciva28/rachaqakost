<svg class="mobile-nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
@switch($icon)
    @case('home')<path d="M3 10.5 12 3l9 7.5V21h-6v-7H9v7H3z"/>@break
    @case('calendar')<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4m10-4v4M3 10h18m-13 5h2m4 0h2m-8 3h2"/>@break
    @case('users')<circle cx="9" cy="8" r="3"/><path d="M3 21v-3a6 6 0 0 1 12 0v3m2-16a3 3 0 0 1 0 6m1 3a5 5 0 0 1 3 5v2"/>@break
    @case('wallet')<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 9h18m-5 5h5"/>@break
    @case('rooms')<rect x="4" y="3" width="16" height="18" rx="2"/><path d="M9 21V7h8v14m-3-7h.01"/>@break
    @case('tool')<path d="M14 6a5 5 0 0 0-7-3l3 3-4 4-3-3a5 5 0 0 0 7 7l7 7 4-4-7-7a5 5 0 0 0 0-4z"/>@break
    @case('expense')<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M7 9h10m-8 6h6"/>@break
    @case('file')<path d="M6 3h8l4 4v14H6zM14 3v5h4M9 12h6m-6 4h6"/>@break
    @case('list')<path d="M9 6h11M9 12h11M9 18h11M4 6h.01M4 12h.01M4 18h.01"/>@break
    @case('settings')<path d="M12 3l2 3 4-1 1 4 2 3-2 3-1 4-4-1-2 3-2-3-4 1-1-4-2-3 2-3 1-4 4 1z"/><circle cx="12" cy="12" r="3"/>@break
    @case('chart')<path d="M3 3v18h18M7 16v-4m5 4V7m5 9V4"/>@break
    @case('upload')<path d="M12 16V3m-5 5 5-5 5 5M4 16v5h16v-5"/>@break
    @case('globe')<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a15 15 0 0 1 0 18 15 15 0 0 1 0-18z"/>@break
    @case('logout')<path d="M10 3H4v18h6m4-13 5 4-5 4m-6-4h11"/>@break
    @case('close')<path d="m6 6 12 12M6 18 18 6"/>@break
    @default<path d="M4 6h16M4 12h16M4 18h16"/>
@endswitch
</svg>
