<svg aria-hidden="true" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round">
@switch($icon)
    @case('project-done')
        <circle cx="12" cy="12" r="9.25"/>
        <path d="m7.9 12.2 2.8 2.8 5.5-5.8"/>
        @break
    @case('rating-star')
        <path d="M11.15 3.24a.95.95 0 0 1 1.7 0l2.54 5.2 5.67.83a.95.95 0 0 1 .53 1.62l-4.12 4.02.97 5.67a.95.95 0 0 1-1.38 1L12 18.9l-5.06 2.68a.95.95 0 0 1-1.38-1l.97-5.67-4.12-4.02a.95.95 0 0 1 .53-1.62l5.67-.83z"/>
        @break
    @case('open-position')
        <rect x="2.75" y="6.75" width="18.5" height="14" rx="3"/>
        <path d="M8.5 6.75V5a2 2 0 0 1 2-2h3a2 2 0 0 1 2 2v1.75M7.5 6.75v14m9-14v14"/>
        @break
    @case('payment-time')
        <circle cx="12" cy="12" r="9.25"/>
        <path d="M12 6.7V12l3.7 2.25"/>
        @break
    @case('layers')<path d="m2 7 10-5 10 5-10 5zM2 12l10 5 10-5M2 17l10 5 10-5"/>@break
    @case('pulse')<path d="M2 12h5l3-9 4 18 3-9h5"/>@break
    @case('sparkles')<path d="M10 4q1 8 8 9-7 1-8 9-1-8-8-9 7-1 8-9ZM19 2v6m-3-3h6"/>@break
    @case('people')<circle cx="9" cy="8" r="4"/><path d="M2 21v-2a5 5 0 0 1 5-5h4a5 5 0 0 1 5 5v2M16 4a4 4 0 0 1 0 8m2 2a5 5 0 0 1 4 5v2"/>@break
    @case('check')<path d="m4 12 5 5L20 6"/>@break
    @case('document')<path d="M5 2h9l5 5v15H5zM14 2v6h5M9 12h6M9 16h4"/>@break
    @case('briefcase')<rect x="2" y="7" width="20" height="14" rx="3"/><path d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2M2 12q10 4 20 0M12 13v3"/>@break
    @case('chevron-down')<path d="m6 9 6 6 6-6"/>@break
    @case('clock')<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>@break
    @case('refresh')<path d="M20 4v5h-5m5 0a8 8 0 1 0 .2 5"/>@break
    @case('eye')<path d="M2.5 12S6 6.5 12 6.5s9.5 5.5 9.5 5.5-3.5 5.5-9.5 5.5S2.5 12 2.5 12Z"/><circle cx="12" cy="12" r="2.5"/>@break
    @case('pointer')<path d="m4 3 6 17 2.5-6 6-2.5L4 3Zm10 11 4 4"/>@break
    @case('trend')<path d="M4 19h16M5 15l4-4 3 2 6-7m-4 0h4v4"/>@break
    @case('bell')<path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9ZM10 20a2 2 0 0 0 4 0"/>@break
    @case('sidebar')<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M9 4v16m7-11-3 3 3 3"/>@break
    @case('overview')<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>@break
    @case('shield')<path d="M12 22s7-3 7-10V5l-7-3-7 3v7c0 7 7 10 7 10Z"/><path d="m9 12 2 2 4-4"/>@break
    @case('catalog')<path d="M5 4h14v16H5Zm4 4h6m-6 4h6m-6 4h4"/>@break
    @case('billing')<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 10h18m-14 5h3"/>@break
    @case('message')<path d="M21 11.5a8.5 8.5 0 0 1-8.5 8.5H4l1.6-3.3A8.5 8.5 0 1 1 21 11.5Z"/><path d="M8 11.5h8"/>@break
    @case('profile')<circle cx="12" cy="8" r="3.5"/><path d="M5 20v-2a5 5 0 0 1 5-5h4a5 5 0 0 1 5 5v2"/>@break
    @case('settings')<path d="M4 6h16M4 12h16M4 18h16"/><circle cx="8" cy="6" r="2" fill="var(--text)"/><circle cx="15" cy="12" r="2" fill="var(--text)"/><circle cx="10" cy="18" r="2" fill="var(--text)"/>@break
    @case('workspace')<rect x="3" y="6" width="18" height="14" rx="2"/><path d="M8 6V4h8v2M3 12h18"/>@break
    @case('calendar')<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4m10-4v4M3 10h18m-13 5h2m4 0h2m-8 3h2"/>@break
    @case('checklist')<rect x="5" y="3" width="14" height="18" rx="2"/><path d="m8 9 1 1 2-2m-3 7 1 1 2-2m3-5h2m-2 6h2"/>@break
    @case('open')<path d="M12 6h6v6m0-6-9 9m6-1v4H6V9h4"/>@break
    @case('logout')<path d="M11 4H5v16h6m-2-8h12m-4-4 4 4-4 4"/>@break
    @case('camera')<path d="M8 6l2-3h4l2 3h4a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2Z"/><circle cx="12" cy="13" r="3"/>@break
    @case('edit')<path d="m4 16-1 5 5-1L20 8l-4-4L4 16Zm10-10 4 4"/>@break
    @case('delete')<path d="M4 7h16M9 7V4h6v3m3 0-1 13H7L6 7m4 4v5m4-5v5"/>@break
    @case('flag')<path d="M5 21V4m0 1c6-5 8 4 14 0v10c-6 4-8-5-14 0"/>@break
    @case('moon')<path d="M20.5 15A8.5 8.5 0 0 1 9 3.5 8.5 8.5 0 1 0 20.5 15Z"/>@break
    @case('sun')<circle cx="12" cy="12" r="4"/><path d="M12 2v2m0 16v2M2 12h2m16 0h2M5 5l1.5 1.5m11 11L19 19M5 19l1.5-1.5m11-11L19 5"/>@break
@endswitch
</svg>
