<style>
.enquiry-heading{display:flex;align-items:center;justify-content:space-between;gap:18px;flex-wrap:wrap;margin-bottom:22px}.enquiry-heading h2{margin:0 0 6px}.enquiry-heading p{margin:0}.enquiry-label{display:inline-block;padding:5px 10px;border-radius:20px;background:#eff6ff;color:#1d4ed8;font-size:12px;font-weight:600;white-space:nowrap}.enquiry-label.new{background:#ecfdf5;color:#047857}.enquiry-label.failed{background:#fff7ed;color:#9a3412}.enquiry-details{display:grid;grid-template-columns:minmax(0,2fr) minmax(240px,1fr);gap:24px}.enquiry-message{white-space:pre-wrap;overflow-wrap:anywhere;line-height:1.8;margin-top:24px;border-top:1px solid #e2e8f0;padding-top:24px}.enquiry-meta{margin:0}.enquiry-meta dt{font-size:12px;font-weight:600;color:#64748b;margin-top:20px}.enquiry-meta dt:first-child{margin-top:0}.enquiry-meta dd{margin:6px 0 0;overflow-wrap:anywhere}@media(max-width:750px){.enquiry-details{grid-template-columns:1fr}}
.platform-content .card.enquiry-inbox { padding:0; overflow:hidden; border-color:#dfe5ee; }
.enquiry-views { display:flex; align-items:stretch; gap:24px; padding:0 24px; border-bottom:1px solid #e2e8f0; }
.platform-content .enquiry-views a { display:inline-flex; align-items:center; gap:8px; padding:15px 2px 12px; border-bottom:3px solid transparent; color:#475569; }
.platform-content .enquiry-views a[aria-current="page"] { border-bottom-color:#2563eb; color:#1d4ed8; }
.enquiry-inbox a:focus-visible,.enquiry-inbox button:focus-visible { outline:2px solid #2563eb; outline-offset:3px; }
.enquiry-view-count { min-width:24px; padding:2px 7px; border-radius:99px; background:#eff6ff; color:#1d4ed8; text-align:center; font-size:12px; }
.enquiry-filterbar { display:flex; flex-wrap:wrap; align-items:flex-end; gap:12px; padding:16px 24px; }
.platform-content .enquiry-filterbar label { margin:0; flex:0 1 180px; }
.platform-content .enquiry-filterbar label > span:first-child { display:block; margin-bottom:5px; }
.platform-content .enquiry-filterbar label.enquiry-search { flex:1 1 240px; }
.enquiry-search-field { position:relative; display:block; }
.enquiry-search-field svg { position:absolute; left:12px; top:50%; width:16px; height:16px; transform:translateY(-50%); color:#64748b; stroke:currentColor; stroke-width:1.75; stroke-linecap:round; pointer-events:none; }
.platform-content .enquiry-search-field input { padding-left:36px; }
.platform-content .enquiry-filterbar input[type="search"],.platform-content .enquiry-filterbar select { height:42px; border-color:#dbe3ee; }
.enquiry-filter-actions { display:flex; align-items:center; gap:12px; }
.platform-content .enquiry-filter-actions button { margin:0; min-height:42px; }
.platform-content .enquiry-table th { color:#475569; background:#f8fafc; border-top:1px solid #e2e8f0; }
.platform-content .enquiry-table th,.platform-content .enquiry-table td { padding:13px 16px; vertical-align:middle; border-bottom-color:#e2e8f0; }
.platform-content .enquiry-table th:first-child,.platform-content .enquiry-table td:first-child { padding-left:24px; }
.platform-content .enquiry-table th:last-child,.platform-content .enquiry-table td:last-child { padding-right:24px; }
.platform-content .enquiry-table tbody tr.is-unread { background:#f5f8ff; }
.platform-content .enquiry-table tbody tr:hover { background:#f1f5fb; }
.enquiry-table tr.is-unread td:first-child { box-shadow:inset 3px 0 #2563eb; }
.enquiry-subject,.enquiry-row-meta { display:flex; flex-wrap:wrap; align-items:center; gap:5px 8px; }
.platform-content .enquiry-subject a { color:#17233b; overflow-wrap:anywhere; }
.platform-content .enquiry-subject a:hover { color:#1d4ed8; text-decoration:underline; }
.enquiry-row-meta { margin-top:5px; font-size:12px; color:#64748b; }
.enquiry-row-meta .enquiry-label,.enquiry-subject .enquiry-label { padding:3px 8px; }
.enquiry-contact,.enquiry-table td:first-child { overflow-wrap:anywhere; }
.enquiry-table small { display:block; color:#64748b; margin-top:3px; }
.enquiry-received,.enquiry-row-action { white-space:nowrap; }
.enquiry-row-action { text-align:right; }
.enquiry-inbox-footer { display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:12px; padding:12px 24px; color:#475569; font-size:12px; }
.platform-content .enquiry-table td.enquiry-empty { padding:36px 24px; text-align:center; color:#64748b; }
.enquiry-sr-only { position:absolute; width:1px; height:1px; padding:0; overflow:hidden; clip-path:inset(50%); white-space:nowrap; }
@media(max-width:760px) {
    .enquiry-views,.enquiry-filterbar,.enquiry-inbox-footer { padding-inline:16px; }
    .platform-content .enquiry-filterbar label.enquiry-search { flex-basis:100%; }
    .platform-content .enquiry-filterbar label { flex:1 1 135px; }
    .enquiry-table thead { position:absolute; width:1px; height:1px; overflow:hidden; clip-path:inset(50%); }
    .enquiry-table tbody { display:block; }
    .enquiry-table tbody tr { display:grid; grid-template-columns:minmax(0,1fr) auto; gap:8px 14px; padding:14px 16px; border-top:1px solid #e2e8f0; }
    .enquiry-table tbody tr.is-unread { box-shadow:inset 3px 0 #2563eb; }
    .platform-content .enquiry-table tbody tr td { padding:0; border:0; box-shadow:none; }
    .enquiry-table td:first-child { grid-column:1/-1; }
    .enquiry-row-action { grid-column:1/-1; text-align:left; }
}
</style>
