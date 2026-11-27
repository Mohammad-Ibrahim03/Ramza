<svg aria-hidden="true" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round">
@switch($icon)
    @case('bell')<path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9ZM10 20a2 2 0 0 0 4 0"/>@break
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
@endswitch
</svg>
