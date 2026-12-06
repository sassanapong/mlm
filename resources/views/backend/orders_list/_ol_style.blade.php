<style>
        #table_orders thead th { background:#f1f5f9; color:#475569; font-size:.78rem; font-weight:700; padding:.75rem .6rem; border-bottom:2px solid #e2e8f0; white-space:nowrap; text-align:center; }
        #table_orders thead th:first-child { border-radius:.6rem 0 0 .6rem; } #table_orders thead th:last-child { border-radius:0 .6rem .6rem 0; }
        #table_orders tbody td { font-size:.85rem; }
        #table_orders tbody tr:hover td { background:#fbfcfe; }
        .ol-code { color:#0f172a; letter-spacing:.01em; } .ol-amt { color:#0f172a; font-size:.95rem; } .ol-time { font-size:.72rem; color:#94a3b8; }
        .ol-chip2 { display:inline-block; border-radius:.45rem; padding:.1rem .6rem; font-size:.74rem; font-weight:600; background:#f1f5f9; color:#475569; }
        .ol-chip2.sp { background:#ede9fe; color:#6d28d9; } .ol-chip2.guest { background:#fef3c7; color:#92400e; } .ol-chip2.ok { background:#dcfce7; color:#15803d; }
        .ol-pill { display:inline-block; border-radius:999px; padding:.2rem .8rem; font-size:.76rem; font-weight:700; background:#f1f5f9; color:#475569; }
        .ol-success { background:#dcfce7; color:#15803d; } .ol-warning, .ol-pending { background:#fff1d6; color:#b45309; } .ol-danger { background:#fee2e2; color:#b91c1c; }
        .ol-primary, .ol-info { background:#dbeafe; color:#1d4ed8; } .ol-secondary { background:#f1f5f9; color:#475569; }
        #table_orders_wrapper .dataTables_paginate, #table_orders_wrapper .dataTables_info { font-size:.82rem; margin-top:.8rem; }
        #table_orders_processing { background:#fff; border-radius:.6rem; padding:.5rem 1rem; box-shadow:0 4px 14px rgba(15,23,42,.15); font-size:.85rem; }
        .ol-panel { background:#fff; border:1px solid #e5eaf1; border-radius:.9rem; padding:1rem 1.1rem; box-shadow:0 1px 2px rgba(15,23,42,.04); }
        .ol-filters { display:flex; flex-wrap:wrap; gap:.8rem; align-items:flex-end; }
        .ol-f { min-width:150px; } .ol-f.ol-grow { flex:1 1 200px; }
        .ol-f label { display:block; font-size:.76rem; font-weight:600; color:#64748b; margin-bottom:.25rem; }
        .ol-inp { position:relative; } .ol-inp svg { position:absolute; left:.7rem; top:50%; transform:translateY(-50%); color:#94a3b8; pointer-events:none; }
        .ol-inp input { padding-left:2.2rem; }
        .ol-reset { height:2.4rem; white-space:nowrap; }
        .ol-quick { display:flex; flex-wrap:wrap; gap:.4rem; align-items:center; margin-top:.8rem; padding-top:.8rem; border-top:1px dashed #e5eaf1; font-size:.78rem; color:#94a3b8; }
        .ol-chip { border:1px solid #d6dee9; background:#f8fafc; color:#475569; border-radius:999px; padding:.2rem .85rem; font-size:.78rem; font-weight:600; cursor:pointer; }
        .ol-chip:hover { background:#eef2f7; } .ol-chip.on { background:rgb(var(--color-primary)); border-color:rgb(var(--color-primary)); color:#fff; }
        .ol-tools { display:flex; flex-wrap:wrap; gap:.8rem; align-items:center; justify-content:space-between; }
        .ol-tool-group { display:flex; flex-wrap:wrap; gap:.5rem; align-items:center; }
        .ol-tool-group .btn { display:inline-flex; align-items:center; }
        .ol-import { display:flex; flex-wrap:wrap; gap:.5rem; align-items:center; margin:0; }
        .ol-file { display:inline-flex; align-items:center; margin:0; border:1px dashed #b8c4d4; border-radius:.5rem; padding:.3rem .8rem; font-size:.8rem; color:#475569; cursor:pointer; background:#f8fafc; max-width:240px; }
        .ol-file span { overflow:hidden; text-overflow:ellipsis; white-space:nowrap; } .ol-file:hover { background:#eef2f7; }
        .date_start, .date_end { width:100%; }
</style>
