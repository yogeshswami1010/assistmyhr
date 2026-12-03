<style>
.platform-content .card.platform-directory { padding:0; overflow:hidden; border-color:#dfe5ee; }
.platform-directory-header { display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; padding:18px 24px; }
.platform-content .platform-directory-header h2 { margin:0; font-size:18px; }
.platform-content .platform-directory-header p { margin:4px 0 0; color:#64748b; }
.platform-directory-count,.platform-directory-badge { display:inline-flex; padding:4px 10px; border-radius:999px; background:#f1f5f9; color:#475569; font-size:12px; font-weight:600; white-space:nowrap; }
.platform-directory-badge.is-positive { color:#047857; background:#ecfdf5; }
.platform-directory-badge.is-warning { color:#a12c37; background:#fff1f2; }
.platform-directory-badge.is-pending { color:#92400e; background:#fffbeb; }
.platform-directory-filters { display:flex; align-items:flex-end; flex-wrap:wrap; gap:12px; padding:14px 24px; border-top:1px solid #e2e8f0; }
.platform-directory-filters label { flex:1 1 140px; margin:0; }
.platform-directory-filters .platform-directory-search { flex:3 1 260px; }
.platform-directory-filters label span { display:block; margin-bottom:5px; }
.platform-content .platform-directory-filters input,.platform-content .platform-directory-filters select { min-height:42px; border-color:#dbe3ee; }
.platform-directory-search .directory-search-field { position:relative; margin:0; }
.directory-search-field svg { position:absolute; top:50%; left:12px; transform:translateY(-50%); width:16px; height:16px; stroke:currentColor; stroke-width:1.75; stroke-linecap:round; color:#64748b; pointer-events:none; }
.platform-content .directory-search-field input { padding-left:36px; }
.platform-directory-actions { display:flex; gap:12px; align-items:center; white-space:nowrap; }
.platform-content .platform-directory-filters button { margin:0; min-height:42px; }
.platform-directory-table th:first-child,.platform-directory-table td:first-child { padding-left:24px; }
.platform-directory-table th:last-child,.platform-directory-table td:last-child { padding-right:24px; }
.platform-content .platform-directory-table th { background:#f8fafc; color:#475569; border-top:1px solid #e2e8f0; white-space:nowrap; }
.platform-content .platform-directory-table td { vertical-align:middle; border-color:#e2e8f0; overflow-wrap:anywhere; }
.platform-directory-table small { display:block; margin-top:4px; color:#64748b; }
.platform-directory-table time,.platform-directory-manage { white-space:nowrap; }
.platform-directory-client { display:flex; align-items:center; gap:12px; min-width:180px; }
.platform-directory-avatar { display:grid; place-items:center; flex:none; width:36px; height:36px; border-radius:10px; background:#eff6ff; color:#1d4ed8; font-weight:700; }
.platform-directory-client-actions { display:flex; flex-wrap:wrap; align-items:center; gap:8px 12px; }
.platform-directory-footer { padding:12px 24px; color:#475569; font-size:12px; }
.platform-content td.platform-directory-empty { padding:36px 24px; text-align:center; color:#64748b; }
.platform-directory a:focus-visible,.platform-directory button:focus-visible,.platform-directory summary:focus-visible { outline:2px solid #2563eb; outline-offset:3px; }
.platform-content .directory-grid { display:grid; grid-template-columns:minmax(0,1.35fr) minmax(0,1fr); align-items:start; gap:18px; }
.directory-form { padding:0 24px 20px; border-top:1px solid #e2e8f0; }
.directory-form > p.directory-help { color:#475569; font-size:12px; margin:6px 0 12px; }
.directory-icon { display:grid; place-items:center; width:36px; height:36px; border-radius:10px; flex:none; color:#1d4ed8; background:#eff6ff; }
.directory-icon svg { width:18px; height:18px; stroke:currentColor; stroke-width:1.65; stroke-linecap:round; stroke-linejoin:round; }
.directory-title { display:flex; align-items:center; gap:12px; min-width:0; }
.directory-message { white-space:pre-wrap; min-width:180px; max-width:340px; }
.directory-changes { min-width:120px; max-width:350px; }
.directory-changes summary { color:#1d4ed8; cursor:pointer; font-weight:600; }
.directory-changes[open] summary { margin-bottom:6px; }
@media(max-width:1050px) { .platform-content .directory-grid { grid-template-columns:minmax(0,1fr); } }
@media(max-width:640px) { .platform-directory-header,.platform-directory-filters,.platform-directory-footer { padding-inline:16px; } }
</style>
