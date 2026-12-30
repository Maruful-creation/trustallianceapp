<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>TRUST ALLIANCE ERP</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Rounded:opsz,wght,FILL,GRAD@20..48,400,0,0" rel="stylesheet">
    <style>
        :root {
            --deep-green:#173b73;
            --green:#2563eb;
            --green-light:#3b82f6;
            --gold:#60a5fa;
            --gold-soft:#2563eb;
            --cream:#f4f7fc;
        }
        body { background:var(--cream); }
        .sidebar {
            min-height:100vh;
            max-height:100vh;
            position:sticky;
            top:0;
            overflow-y:auto;
            background:#f8fafc;
            border-right:1px solid #dbe4f0;
            box-shadow:4px 0 18px rgba(23,59,115,.06);
        }
        .app-shell-row { flex-wrap:nowrap; }
        .app-shell-row > .sidebar { flex:0 0 clamp(230px, 19vw, 285px); width:auto; max-width:none; }
        .app-shell-row > .content { flex:1 1 0; width:auto; max-width:none; min-width:0; }
        .brand { color:var(--deep-green); font-weight:800; letter-spacing:.04em; }
        .brand-logo { width:58px; height:58px; object-fit:cover; border:2px solid var(--green); border-radius:50%; }
        .menu-label { color:#64748b; font-size:.72rem; font-weight:700; letter-spacing:.08em; margin:.75rem .75rem .35rem; text-transform:uppercase; }
        .sidebar .nav-link {
            color:#334155;
            display:flex;
            align-items:center;
            gap:.7rem;
            padding:.68rem .75rem;
            border-radius:.55rem;
            text-decoration:none;
            text-align:left;
            font-size:.92rem;
            line-height:1.35;
        }
        .sidebar .nav-link:hover, .sidebar .nav-link.active { background:#eaf2ff; color:#1d4ed8; }
        .sidebar .nav-link.active { border-left:3px solid var(--green); }
        .sidebar .submenu { padding-left:1.15rem; }
        .sidebar .submenu .nav-link { padding:.48rem .65rem; font-size:.84rem; }
        .sidebar .material-symbols-rounded { font-size:21px; color:var(--green); }
        .sidebar-brand { position:sticky; top:0; z-index:5; border-bottom:1px solid #dbe4f0; background:#f8fafc; }
        .sidebar-toggle { color:#475569; }
        .sidebar-toggle:hover, .sidebar-toggle:focus { color:#1d4ed8; background:#eaf2ff; }
        .sidebar-brand-toggle { width:34px; height:34px; margin-left:auto; padding:0; flex:0 0 34px; }
        .sidebar-mobile-close,.mobile-menu-toggle,.mobile-sidebar-backdrop { display:none; }
        .metric-card { border:0; border-left:4px solid var(--gold); box-shadow:0 3px 14px rgba(37,99,235,.08); }
        .chart-card { height:100%; border:0; box-shadow:0 3px 14px rgba(37,99,235,.08); }
        .chart-card .card-body { padding:1.25rem; }
        .chart-heading { color:var(--deep-green); font-size:1rem; font-weight:700; }
        .chart-subheading { color:#718078; font-size:.8rem; }
        .growth-chart { display:block; width:100%; height:auto; margin-top:.75rem; overflow:visible; }
        .growth-chart-grid { stroke:#e7ede8; stroke-width:1; }
        .growth-chart-line { fill:none; stroke:var(--green); stroke-width:3; stroke-linecap:round; stroke-linejoin:round; }
        .growth-chart-point { fill:var(--gold); stroke:#fff; stroke-width:2; }
        .growth-chart-label { fill:#718078; font-size:11px; }
        .share-value-chart-wrap { width:100%; max-width:340px; margin:0 auto 0 0; }
        .dashboard-right-card-stack { display:flex; flex-direction:column; gap:.75rem; }
        .dashboard-right-card-stack > .chart-card { height:auto; }
        .share-value-chart-card { height:100%; }
        .dashboard-chart-row { container-type:inline-size; }
        .dashboard-chart-row > section:first-child,
        .dashboard-chart-row > section:nth-child(2) { flex:0 0 100%; width:100%; max-width:100%; }
        @container (min-width: 760px) {
            .dashboard-chart-row > section:first-child { flex-basis:50%; width:50%; }
            .dashboard-chart-row > section:nth-child(2) { flex-basis:50%; width:50%; }
        }
        .content { min-height:100vh; display:flex; flex-direction:column; }
        .topbar { position:sticky; top:0; z-index:1020; border-bottom:1px solid #dde5ef; background:rgba(255,255,255,.96); border-radius:.65rem; box-shadow:0 3px 14px rgba(23,59,115,.05); backdrop-filter:blur(10px); }
        .company-header-logo { width:36px; height:36px; object-fit:cover; border:1px solid #e4ebe6; border-radius:50%; }
        .profile-icon { display:flex; align-items:center; justify-content:center; width:2.5rem; height:2.5rem; border-radius:50%; color:var(--green); background:#eff6ff; font-size:1.75rem; }
        .profile-photo { width:2.5rem;height:2.5rem;border:2px solid #dbeafe;border-radius:50%;object-fit:cover;background:#eff6ff; }
        .page-content { flex:1; }
        .app-footer { display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:.5rem 1rem; margin-top:2rem; padding:1rem .25rem .25rem; border-top:1px solid #dde5ef; color:#667085; font-size:.8rem; }
        .app-footer strong { color:var(--deep-green); }
        .btn-primary { --bs-btn-bg:var(--green); --bs-btn-border-color:var(--green); --bs-btn-hover-bg:#1d4ed8; --bs-btn-hover-border-color:#1d4ed8; --bs-btn-active-bg:#1e40af; --bs-btn-active-border-color:#1e40af; }
        .btn-outline-light:hover { color:var(--deep-green); }
        .text-gold { color:var(--green) !important; }
        .card { border-color:#e1e8f0; }
        .table thead th { color:var(--deep-green); background:#eff6ff; }
        .content .btn { display:inline-flex; align-items:center; justify-content:center; gap:.4rem; }
        .content .btn .material-symbols-rounded { font-size:1.15rem; line-height:1; }
        .content .btn-icon { width:2.1rem; height:2.1rem; padding:.25rem; }
        .approval-actions { display:flex; align-items:center; gap:.4rem; white-space:nowrap; }
        .member-application-modal .application-form-grid {
            display:flex;
            gap:1rem;
            margin:0;
        }
        .member-application-modal .application-form-grid > [class*="col-"] {
            flex:1 1 320px;
            width:auto;
            max-width:none;
            padding:0;
        }
        .member-application-modal .application-form-grid .form-control { min-width:0; }
        .nominee-list { display:grid; gap:1rem; }
        .nominee-fields { display:flex; flex-wrap:wrap; gap:1rem; }
        .nominee-fields > div { flex:1 1 320px; min-width:0; }
        .member-cv { max-width:1100px; margin:0 auto; background:#fff; border:1px solid #e1e8f0; border-radius:1rem; overflow:hidden; box-shadow:0 8px 26px rgba(37,99,235,.08); color:#26352f; }
        .member-cv-header { display:flex; align-items:center; gap:1.5rem; padding:2rem; background:linear-gradient(120deg,var(--deep-green),var(--green)); color:#fff; border-bottom:4px solid var(--gold); }
        .member-cv-avatar { flex:0 0 124px; width:124px; height:124px; display:flex; align-items:center; justify-content:center; overflow:hidden; border:4px solid rgba(255,255,255,.8); border-radius:50%; background:var(--gold); color:var(--deep-green); font-size:2.6rem; font-weight:700; }
        .member-cv-avatar img { width:100%; height:100%; object-fit:cover; }
        .member-cv-heading h1 { margin:.25rem 0; color:#fff; font-size:2rem; font-weight:700; }
        .member-cv-eyebrow { color:#f1d982; font-size:.75rem; font-weight:700; letter-spacing:.12em; }
        .member-cv-profession { color:rgba(255,255,255,.82); font-size:1.05rem; }
        .member-cv-tags { display:flex; flex-wrap:wrap; gap:.5rem; margin-top:.8rem; }
        .member-cv-tags span { padding:.28rem .65rem; border:1px solid rgba(255,255,255,.35); border-radius:99px; font-size:.78rem; font-weight:600; }
        .member-cv-tags .member-cv-status-active { background:#d9f3e5; color:#155f3c; border-color:#d9f3e5; }
        .member-cv-tags .member-cv-status-pending { background:#fff0c2; color:#765900; border-color:#fff0c2; }
        .member-cv-tags .member-cv-status-rejected { background:#ffe0dc; color:#8d2921; border-color:#ffe0dc; }
        .member-cv-grid { display:grid; grid-template-columns:minmax(230px,.8fr) minmax(0,1.8fr); gap:1.25rem; padding:1.5rem; }
        .member-cv-sidebar,.member-cv-main { display:grid; align-content:start; gap:1rem; }
        .member-cv-section { padding:1.2rem; border:1px solid #e4ebe6; border-radius:.75rem; background:#fff; break-inside:avoid; }
        .member-cv-section h2 { display:flex; align-items:center; gap:.5rem; margin:0 0 1rem; padding-bottom:.65rem; border-bottom:1px solid #e7ece8; color:var(--deep-green); font-size:1.05rem; font-weight:700; }
        .member-cv-section h2 .material-symbols-rounded { color:var(--green); font-size:1.25rem; }
        .member-cv-detail { display:flex; align-items:flex-start; gap:.7rem; margin:.8rem 0; min-width:0; }
        .member-cv-detail > .material-symbols-rounded { color:var(--green); font-size:1.2rem; }
        .member-cv-detail div,.member-cv-fact { display:grid; gap:.15rem; min-width:0; }
        .member-cv-detail small,.member-cv-fact small,.member-cv-stat small { color:#66766d; font-size:.76rem; }
        .member-cv-detail strong,.member-cv-fact strong { overflow-wrap:anywhere; font-size:.9rem; font-weight:600; }
        .member-cv-fact { padding:.65rem 0; border-bottom:1px dashed #e2e8e3; }
        .member-cv-fact:last-child { border-bottom:0; }
        .member-cv-membership-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:.8rem; }
        .member-cv-stat { display:grid; gap:.2rem; padding:.8rem; border-radius:.6rem; background:#f3f7f4; }
        .member-cv-stat strong { color:var(--deep-green); font-size:.95rem; }
        .member-cv-nominee { padding:.85rem 0; border-bottom:1px solid #e8ede9; break-inside:avoid; }
        .member-cv-nominee:last-child { padding-bottom:0; border-bottom:0; }
        .member-cv-nominee-top { display:flex; justify-content:space-between; gap:1rem; }
        .member-cv-nominee-details { display:flex; align-items:center; gap:.75rem; min-width:0; }
        .member-cv-nominee-info { display:grid; gap:.15rem; min-width:0; }
        .member-cv-nominee-photo { flex:0 0 56px; width:56px; height:56px; border-radius:50%; object-fit:cover; background:#e8eee9; }
        .member-cv-nominee-photo-empty { display:flex; align-items:center; justify-content:center; color:var(--green); font-size:1.75rem; }
        .member-cv-nominee-top small { color:#66766d; }
        .member-cv-percentage { color:var(--deep-green); white-space:nowrap; }
        .member-cv-progress { height:7px; margin-top:.6rem; overflow:hidden; border-radius:99px; background:#e8eee9; }
        .member-cv-progress span { display:block; height:100%; border-radius:inherit; background:var(--gold); }
        .member-cv-empty { color:#66766d; }
        .member-cv-history-item { position:relative; padding:.2rem 0 1rem 1rem; border-left:2px solid #e3ebe5; break-inside:avoid; }
        .member-cv-history-item:last-child { padding-bottom:0; border-left-color:transparent; }
        .member-cv-history-item::before { position:absolute; top:.35rem; left:-6px; width:10px; height:10px; border:2px solid #fff; border-radius:50%; background:var(--gold); box-shadow:0 0 0 1px #d4dfd7; content:""; }
        .member-cv-history-heading { display:flex; flex-wrap:wrap; justify-content:space-between; gap:.3rem 1rem; }
        .member-cv-history-heading strong { color:var(--deep-green); }
        .member-cv-history-heading time,.member-cv-history-meta { color:#66766d; font-size:.75rem; }
        .member-cv-history-summary { margin:.3rem 0 .45rem; font-size:.86rem; }
        .member-cv-history-details { margin-top:.4rem; font-size:.8rem; }
        .member-cv-history-details summary { color:var(--green); cursor:pointer; font-weight:600; }
        .member-cv-change-list { display:grid; gap:.45rem; margin-top:.5rem; }
        .member-cv-change { display:grid; grid-template-columns:minmax(110px,.55fr) minmax(0,1fr) minmax(0,1fr); gap:.4rem .8rem; padding:.45rem .6rem; border-radius:.4rem; background:#f4f7f5; overflow-wrap:anywhere; }
        .member-cv-change > strong { color:#34453b; }
        .member-cv-change small { display:block; color:#66766d; }
        .member-cv-footer { padding:.8rem 1.5rem; border-top:1px solid #e7ece8; color:#66766d; font-size:.72rem; letter-spacing:.06em; text-align:right; }
        @media (max-width:767px) {
            .member-cv-header { align-items:flex-start; padding:1.25rem; }
            .member-cv-avatar { flex-basis:88px; width:88px; height:88px; font-size:1.8rem; }
            .member-cv-heading h1 { font-size:1.45rem; }
            .member-cv-grid { grid-template-columns:minmax(0,1fr); padding:1rem; }
            .member-cv-change { grid-template-columns:minmax(0,1fr); }
        }
        @media print {
            @page { margin:.45in; }
            body { background:#fff !important; }
            .sidebar,.topbar,.app-footer,.member-cv-toolbar,.alert { display:none !important; }
            .container-fluid,.container-fluid > .row,.content { display:block !important; width:100% !important; max-width:none !important; margin:0 !important; padding:0 !important; }
            .member-cv { max-width:none; border:0; border-radius:0; box-shadow:none; }
            .member-cv-header { -webkit-print-color-adjust:exact; print-color-adjust:exact; }
            .member-cv-history-details:not([open]) > :not(summary) { display:block !important; }
        }
        @media (min-width:768px) {
            .member-application-modal { left:25%; width:75%; }
        }
        @media (min-width:992px) {
            .member-application-modal { left:16.666667%; width:83.333333%; }
        }
        @media (min-width:768px) {
            .app-shell-row.sidebar-collapsed > .sidebar { flex:0 0 78px; width:78px; padding-right:.75rem !important; padding-left:.75rem !important; }
            .app-shell-row.sidebar-collapsed > .content { flex:1 1 0; }
            .sidebar-collapsed .sidebar-brand { justify-content:center; padding-right:0 !important; padding-left:0 !important; }
            .sidebar-collapsed .sidebar-brand-copy,
            .sidebar-collapsed .menu-label { display:none; }
            .sidebar-collapsed .brand-logo { width:44px; height:44px; }
            .sidebar-collapsed .sidebar-brand { flex-direction:column; gap:.5rem !important; }
            .sidebar-collapsed .sidebar-brand-toggle { margin:.25rem auto 0; }
            .sidebar-collapsed .sidebar .nav-link { justify-content:center; gap:0; padding-right:.25rem; padding-left:.25rem; }
            .sidebar-collapsed .sidebar .nav-link > span:not(.material-symbols-rounded),
            .sidebar-collapsed .sidebar .nav-link > .material-symbols-rounded.ms-auto,
            .sidebar-collapsed .sidebar .sidebar-label { display:none; }
            .sidebar-collapsed .sidebar .submenu { padding-left:0; }
            .sidebar-collapsed .sidebar form { padding-right:0 !important; padding-left:0 !important; }
            .sidebar-collapsed .sidebar form .btn { padding-right:.25rem; padding-left:.25rem; }
        }
        @media (max-width:767px) {
            .app-shell-row { flex-wrap:nowrap; }
            .app-shell-row > .sidebar {
                position:fixed;
                z-index:1050;
                top:0;
                bottom:0;
                left:0;
                flex:0 0 min(360px, 88vw);
                width:min(360px, 88vw);
                max-width:88vw;
                min-height:0;
                max-height:100vh;
                max-height:100dvh;
                padding:1rem !important;
                overflow-x:hidden;
                overflow-y:auto;
                overscroll-behavior:contain;
                transform:translateX(-100%);
                visibility:hidden;
                transition:transform .24s ease, visibility .24s ease;
                box-shadow:8px 0 28px rgba(15,23,42,.16);
            }
            .app-shell-row.sidebar-open > .sidebar { transform:translateX(0); visibility:visible; }
            .app-shell-row > .content { flex:0 0 100%; width:100%; max-width:100%; }
            .sidebar .sidebar-brand { gap:.75rem !important; padding:.75rem 0 1rem !important; margin-bottom:1rem !important; }
            .sidebar .brand-logo { width:68px; height:68px; flex:0 0 68px; }
            .sidebar .brand { max-width:145px; font-size:1.05rem; line-height:1.3; }
            .sidebar .sidebar-mobile-close {
                display:inline-flex;
                align-items:center;
                justify-content:center;
                width:44px;
                height:44px;
                margin-left:auto;
                padding:0;
                flex:0 0 44px;
                color:#1d4ed8;
                background:#eaf2ff;
                border:0;
                border-radius:.5rem;
            }
            .sidebar .sidebar-mobile-close .material-symbols-rounded { font-size:26px; }
            .sidebar .sidebar-brand-toggle,.sidebar .nav-link { min-height:48px; }
            .sidebar .nav-link { gap:.8rem; padding:.72rem .8rem; font-size:1rem; }
            .sidebar .submenu .nav-link { min-height:44px; }
            .sidebar nav > .nav-link { margin-bottom:.2rem; }
            .sidebar form { padding:0 .25rem !important; }
            .sidebar-toggle { display:none !important; }
            .mobile-menu-toggle {
                display:inline-flex;
                align-items:center;
                justify-content:center;
                width:44px;
                height:44px;
                flex:0 0 44px;
                padding:0;
                color:#1d4ed8;
                border-color:#dbeafe;
            }
            .mobile-menu-toggle .material-symbols-rounded { font-size:25px; }
            .mobile-sidebar-backdrop:not([hidden]) {
                display:block;
                position:fixed;
                z-index:1040;
                inset:0;
                width:100%;
                height:100%;
                padding:0;
                border:0;
                background:rgba(15,23,42,.48);
            }
            body.mobile-menu-open { overflow:hidden; }
            body.mobile-menu-open .topbar { z-index:1060; }
            .content { min-height:100vh; }
            .content.p-4 { padding:.75rem !important; }
            .topbar { gap:.5rem; margin-bottom:1rem !important; padding:.5rem !important; }
            .topbar > div:first-child { min-width:0; gap:.5rem !important; }
            .topbar > div:first-child > div { min-width:0; }
            .topbar > div:first-child strong { display:block; overflow:hidden; max-width:42vw; text-overflow:ellipsis; white-space:nowrap; font-size:.9rem; }
            .topbar > div:first-child .small { display:none; }
            .topbar > div:last-child { gap:.35rem !important; }
            .topbar .company-header-logo { width:32px; height:32px; flex:0 0 32px; }
            .topbar .profile-icon,.topbar .profile-photo { width:2.25rem; height:2.25rem; }
        }
    </style>
</head>
<body>
<div class="container-fluid">
    <div class="row app-shell-row" data-sidebar-shell>
        <button type="button" class="mobile-sidebar-backdrop" data-mobile-sidebar-backdrop aria-label="Close navigation" hidden></button>
        <aside id="appSidebar" class="col-lg-2 col-md-3 sidebar p-3" aria-label="Primary navigation">
            <div class="sidebar-brand d-flex align-items-center gap-2 px-2 py-3 mb-3">
                <img src="{{ asset('asset/icon.jpg') }}" class="brand-logo" alt="TRUST ALLIANCE logo">
                <div class="sidebar-brand-copy">
                    <div class="brand">{{ $activeCompany?->name ?? 'TRUST ALLIANCE' }}</div>
                    <small class="text-secondary">ERP System</small>
                </div>
                <button type="button" class="sidebar-mobile-close" data-mobile-sidebar-close aria-label="Close navigation"><span class="material-symbols-rounded" aria-hidden="true">chevron_left</span></button>
                <button
                    type="button"
                    class="btn btn-light btn-sm btn-icon sidebar-toggle sidebar-brand-toggle"
                    data-sidebar-toggle
                    aria-controls="appSidebar"
                    aria-expanded="true"
                    aria-label="Collapse sidebar"
                    title="Collapse sidebar"
                ><span class="material-symbols-rounded" aria-hidden="true">chevron_left</span></button>
            </div>
            <nav>
                @if(auth()->user()->role === 'Member')
                    @if(isset($moduleAccess['reports']))
                        <a class="nav-link {{ request()->routeIs('member.reports') ? 'active' : '' }}" href="{{ route('member.reports') }}">
                            <span class="material-symbols-rounded">assessment</span><span>Reports</span>
                        </a>
                    @endif
                    @if(isset($moduleAccess['members']) || isset($moduleAccess['shares']) || isset($moduleAccess['status']))
                        <a class="nav-link {{ request()->routeIs('member.activity') ? 'active' : '' }}" href="{{ route('member.activity') }}">
                            <span class="material-symbols-rounded">history</span><span>Activity</span>
                        </a>
                    @endif
                    @if(isset($moduleAccess['status']))
                        <a class="nav-link {{ request()->routeIs('member.status') ? 'active' : '' }}" href="{{ route('member.status') }}">
                            <span class="material-symbols-rounded">event_available</span><span>Status</span>
                        </a>
                    @endif
                    @if(isset($moduleAccess['members']) || isset($moduleAccess['applications']))
                        <a class="nav-link {{ request()->routeIs('member.profile') ? 'active' : '' }}" href="{{ route('member.profile') }}">
                            <span class="material-symbols-rounded">person</span><span>My Profile</span>
                        </a>
                    @endif
                @endif
                @if(auth()->user()->role !== 'Member' && isset($moduleAccess['dashboard']))
                    <a class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}">
                        <span class="material-symbols-rounded">dashboard</span><span>Dashboard</span>
                    </a>
                @endif
                @if(isset($moduleAccess['approvals']) && auth()->user()->role !== 'Super Admin')
                    <a class="nav-link {{ request()->routeIs('approvals') ? 'active' : '' }}" href="{{ route('approvals') }}">
                        <span class="material-symbols-rounded">approval</span><span>Approvals</span>
                    </a>
                @endif

                @if(isset($moduleAccess['members']) || isset($moduleAccess['applications']) || isset($moduleAccess['status']))
                    <a class="nav-link" data-bs-toggle="collapse" href="#applicationMenu" role="button" aria-expanded="{{ request()->routeIs('members', 'applications.*') || in_array(request()->route('module'), ['applications', 'kyc', 'status'], true) ? 'true' : 'false' }}">
                        <span class="material-symbols-rounded">assignment</span><span>Membership</span><span class="material-symbols-rounded ms-auto">expand_more</span>
                    </a>
                    <div class="collapse {{ request()->routeIs('members', 'applications.*') || in_array(request()->route('module'), ['applications', 'kyc', 'status'], true) ? 'show' : '' }} submenu" id="applicationMenu">
                        @if(isset($moduleAccess['members']))
                            <a class="nav-link {{ request()->routeIs('members') ? 'active' : '' }}" href="{{ route('members') }}"><span class="material-symbols-rounded">badge</span><span>Member Register</span></a>
                        @endif
                        @foreach(['status' => ['event_busy', 'Status & Inactivity']] as $key => $item)
                            @if(isset($moduleAccess[$key]))
                                <a class="nav-link {{ request()->route('module') === $key ? 'active' : '' }}" href="{{ route('modules.show', $key) }}"><span class="material-symbols-rounded">{{ $item[0] }}</span><span>{{ $item[1] }}</span></a>
                            @endif
                        @endforeach
                    </div>
                @endif

                @if(isset($moduleAccess['shares']) || isset($moduleAccess['register']) || isset($moduleAccess['nav']))
                    <a class="nav-link" data-bs-toggle="collapse" href="#shareMenu" role="button" aria-expanded="{{ request()->routeIs('shares', 'shares.transfer') || in_array(request()->route('module'), ['register', 'nav'], true) ? 'true' : 'false' }}">
                        <span class="material-symbols-rounded">account_balance</span><span>Share Capital</span><span class="material-symbols-rounded ms-auto">expand_more</span>
                    </a>
                    <div class="collapse {{ request()->routeIs('shares', 'shares.transfer') || in_array(request()->route('module'), ['register', 'nav'], true) ? 'show' : '' }} submenu" id="shareMenu">
                        @if(isset($moduleAccess['shares']))
                            <a class="nav-link {{ request()->routeIs('shares') ? 'active' : '' }}" href="{{ route('shares') }}"><span class="material-symbols-rounded">payments</span><span>Share Purchases</span></a>
                            <a class="nav-link {{ request()->routeIs('shares.transfer') ? 'active' : '' }}" href="{{ route('shares.transfer') }}"><span class="material-symbols-rounded">swap_horiz</span><span>Share Transfer</span></a>
                        @endif
                        @foreach(['register' => ['confirmation_number', 'Share Register'], 'nav' => ['monitoring', 'NAV Management']] as $key => $item)
                            @if(isset($moduleAccess[$key]))
                                <a class="nav-link {{ request()->route('module') === $key ? 'active' : '' }}" href="{{ route('modules.show', $key) }}"><span class="material-symbols-rounded">{{ $item[0] }}</span><span>{{ $item[1] }}</span></a>
                            @endif
                        @endforeach
                    </div>
                @endif

                @if(isset($moduleAccess['accounting']) || isset($moduleAccess['accounts']) || isset($moduleAccess['vouchers']) || isset($moduleAccess['ledger']) || isset($moduleAccess['bank']) || isset($moduleAccess['projects']))
                    @if(isset($moduleAccess['accounting']) || isset($moduleAccess['accounts']) || isset($moduleAccess['vouchers']) || isset($moduleAccess['ledger']))
                        <a class="nav-link" data-bs-toggle="collapse" href="#accountingMenu" role="button" aria-expanded="{{ in_array(request()->route('module'), ['accounting', 'accounts', 'vouchers', 'ledger'], true) || request()->routeIs('accounting.reports') ? 'true' : 'false' }}">
                            <span class="material-symbols-rounded">calculate</span><span>Accounting</span><span class="material-symbols-rounded ms-auto">expand_more</span>
                        </a>
                        <div class="collapse {{ in_array(request()->route('module'), ['accounting', 'accounts', 'vouchers', 'ledger'], true) || request()->routeIs('accounting.reports') ? 'show' : '' }} submenu" id="accountingMenu">
                            @foreach(['accounting' => ['calculate', 'Accounting Overview'], 'accounts' => ['category', 'Chart of Accounts'], 'vouchers' => ['receipt_long', 'Vouchers & Journals'], 'ledger' => ['menu_book', 'General Ledger']] as $key => $item)
                                @if(isset($moduleAccess[$key]))
                                    <a class="nav-link {{ request()->route('module') === $key ? 'active' : '' }}" href="{{ route('modules.show', $key) }}"><span class="material-symbols-rounded">{{ $item[0] }}</span><span>{{ $item[1] }}</span></a>
                                @endif
                            @endforeach
                            @if(isset($moduleAccess['accounting']))
                                <a class="nav-link" data-bs-toggle="collapse" href="#accountReportsMenu" role="button" aria-expanded="{{ request()->routeIs('accounting.reports') ? 'true' : 'false' }}">
                                    <span class="material-symbols-rounded">assessment</span><span>Accounts Reports</span><span class="material-symbols-rounded ms-auto">expand_more</span>
                                </a>
                                <div class="collapse {{ request()->routeIs('accounting.reports') ? 'show' : '' }} submenu" id="accountReportsMenu">
                                    <a class="nav-link {{ request()->routeIs('accounting.reports') && request()->route('report') === 'trial-balance' ? 'active' : '' }}" href="{{ route('accounting.reports', 'trial-balance') }}"><span class="material-symbols-rounded">balance</span><span>Trial Balance</span></a>
                                    <a class="nav-link {{ request()->routeIs('accounting.reports') && request()->route('report') === 'cash-flow' ? 'active' : '' }}" href="{{ route('accounting.reports', 'cash-flow') }}"><span class="material-symbols-rounded">payments</span><span>Cash Flow Statement</span></a>
                                    <a class="nav-link {{ request()->routeIs('accounting.reports') && request()->route('report') === 'balance-sheet' ? 'active' : '' }}" href="{{ route('accounting.reports', 'balance-sheet') }}"><span class="material-symbols-rounded">account_balance</span><span>Balance Sheet</span></a>
                                    <a class="nav-link {{ request()->routeIs('accounting.reports') && request()->route('report') === 'notes' ? 'active' : '' }}" href="{{ route('accounting.reports', 'notes') }}"><span class="material-symbols-rounded">description</span><span>Notes to Accounts</span></a>
                                </div>
                            @endif
                        </div>
                    @endif
                    @if(isset($moduleAccess['bank']))
                        <a class="nav-link {{ request()->route('module') === 'bank' ? 'active' : '' }}" href="{{ route('modules.show', 'bank') }}"><span class="material-symbols-rounded">account_balance_wallet</span><span>Banking</span></a>
                    @endif
                    @if(isset($moduleAccess['projects']))
                        <a class="nav-link {{ request()->route('module') === 'projects' ? 'active' : '' }}" href="{{ route('modules.show', 'projects') }}"><span class="material-symbols-rounded">real_estate_agent</span><span>Investments</span></a>
                    @endif
                @endif

                @if(isset($moduleAccess['governance']) || isset($moduleAccess['withdrawals']))
                    @if(isset($moduleAccess['governance']))
                        <a class="nav-link {{ request()->route('module') === 'governance' ? 'active' : '' }}" href="{{ route('modules.show', 'governance') }}"><span class="material-symbols-rounded">how_to_vote</span><span>Governance</span></a>
                    @endif
                    @if(isset($moduleAccess['withdrawals']))
                        <a class="nav-link {{ request()->route('module') === 'withdrawals' ? 'active' : '' }}" href="{{ route('modules.show', 'withdrawals') }}"><span class="material-symbols-rounded">published_with_changes</span><span>Withdrawals</span></a>
                    @endif
                @endif

                @if(isset($moduleAccess['reports']))
                    @php($reportsMenuOpen = request()->route('module') === 'reports' || request()->routeIs('reports.member-ledger'))
                    <a class="nav-link" data-bs-toggle="collapse" href="#reportsMenu" role="button" aria-expanded="{{ $reportsMenuOpen ? 'true' : 'false' }}">
                        <span class="material-symbols-rounded">assessment</span><span>Reports</span><span class="material-symbols-rounded ms-auto">expand_more</span>
                    </a>
                    <div class="collapse {{ $reportsMenuOpen ? 'show' : '' }} submenu" id="reportsMenu">
                        <a class="nav-link {{ request()->route('module') === 'reports' ? 'active' : '' }}" href="{{ route('modules.show', 'reports') }}"><span class="material-symbols-rounded">payments</span><span>Member-wise Collection</span></a>
                        <a class="nav-link {{ request()->routeIs('reports.member-ledger') ? 'active' : '' }}" href="{{ route('reports.member-ledger') }}"><span class="material-symbols-rounded">menu_book</span><span>Member Ledger Reports</span></a>
                    </div>
                @endif
                @if(auth()->user()->role === 'Super Admin')
                    <a class="nav-link" data-bs-toggle="collapse" href="#adminMenu" role="button" aria-expanded="{{ request()->routeIs('admin.*', 'approvals') ? 'true' : 'false' }}">
                        <span class="material-symbols-rounded">admin_panel_settings</span><span>Administration</span><span class="material-symbols-rounded ms-auto">expand_more</span>
                    </a>
                    <div class="collapse {{ request()->routeIs('admin.*', 'approvals') ? 'show' : '' }} submenu" id="adminMenu">
                        @if(isset($moduleAccess['approvals']))
                            <a class="nav-link {{ request()->routeIs('approvals') ? 'active' : '' }}" href="{{ route('approvals') }}"><span class="material-symbols-rounded">approval</span><span>Approvals</span></a>
                        @endif
                        <a class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" href="{{ route('admin.dashboard') }}"><span class="material-symbols-rounded">tune</span><span>Control Center</span></a>
                        <a class="nav-link {{ request()->routeIs('admin.users') ? 'active' : '' }}" href="{{ route('admin.users') }}"><span class="material-symbols-rounded">manage_accounts</span><span>Users & Roles</span></a>
                        <a class="nav-link {{ request()->routeIs('admin.role-permissions') ? 'active' : '' }}" href="{{ route('admin.role-permissions') }}"><span class="material-symbols-rounded">lock_person</span><span>Role Permissions</span></a>
                        <a class="nav-link {{ request()->routeIs('admin.modules') ? 'active' : '' }}" href="{{ route('admin.modules') }}"><span class="material-symbols-rounded">widgets</span><span>Module Control</span></a>
                        <a class="nav-link {{ request()->routeIs('admin.settings') ? 'active' : '' }}" href="{{ route('admin.settings') }}"><span class="material-symbols-rounded">settings</span><span>Company Settings</span></a>
                        <a class="nav-link {{ request()->routeIs('admin.audit') ? 'active' : '' }}" href="{{ route('admin.audit') }}"><span class="material-symbols-rounded">history</span><span>Audit Trail</span></a>
                    </div>
                @endif
            </nav>
            <form method="POST" action="{{ route('logout') }}" class="px-2 mt-4">
                @csrf
                <button class="btn btn-outline-primary btn-sm w-100 d-flex align-items-center justify-content-center gap-2"><span class="material-symbols-rounded">logout</span><span class="sidebar-label">Sign Out</span></button>
            </form>
        </aside>
        <main class="col-lg-10 col-md-9 content p-4">
            <header class="topbar px-3 py-2 mb-4 d-flex align-items-center justify-content-between" aria-label="Application header">
                <div class="d-flex align-items-center gap-2">
                    <button
                        type="button"
                        class="btn btn-light btn-sm btn-icon mobile-menu-toggle"
                        data-mobile-menu-toggle
                        aria-controls="appSidebar"
                        aria-expanded="false"
                        aria-label="Open navigation"
                        title="Open navigation"
                    ><span class="material-symbols-rounded" aria-hidden="true">menu</span></button>
                    <button
                        type="button"
                        class="btn btn-light btn-sm btn-icon sidebar-toggle"
                        data-sidebar-toggle
                        aria-controls="appSidebar"
                        aria-expanded="true"
                        aria-label="Collapse sidebar"
                        title="Collapse sidebar"
                    ><span class="material-symbols-rounded" aria-hidden="true">chevron_left</span></button>
                    <img
                        class="company-header-logo"
                        src="{{ $activeCompany?->logo_path ? route('company.logo', ['path' => $activeCompany->logo_path]) : asset('asset/icon.jpg') }}"
                        alt="{{ $activeCompany?->name ?? 'Company' }} logo"
                    >
                    <div><strong style="color:var(--deep-green)">{{ $activeCompany?->name ?? 'TRUST ALLIANCE' }}</strong><div class="small text-muted">Secure financial operations</div></div>
                </div>
                <div class="d-flex align-items-center gap-2">
                    @if(auth()->user()->role === 'Super Admin' && $availableCompanies->count() > 1)
                        <form method="POST" action="{{ route('admin.companies.active') }}" class="d-flex align-items-center gap-2">
                            @csrf
                            <label class="visually-hidden" for="active-company">Active company</label>
                            <select id="active-company" name="company_id" class="form-select form-select-sm" onchange="this.form.submit()">
                                @foreach($availableCompanies as $company)
                                    <option value="{{ $company->id }}" @selected($activeCompany?->id === $company->id)>{{ $company->name }}</option>
                                @endforeach
                            </select>
                        </form>
                    @endif
                    @if($profileMember?->profile_image_path)
                        <img class="profile-photo" src="{{ route('admin.members.profile-photo', $profileMember) }}" alt="{{ $profileMember->full_name }} profile photo">
                    @else
                        <span class="material-symbols-rounded profile-icon" aria-hidden="true">account_circle</span>
                    @endif
                    <div class="text-end d-none d-sm-block">
                        <div class="fw-semibold" style="color:var(--deep-green)">{{ auth()->user()->name }}</div>
                    </div>
                </div>
            </header>
            <div class="page-content">
                @if(session('success'))
                    <div class="alert alert-success">{{ session('success') }}</div>
                @endif
                @if($errors->any())
                    <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
                @endif
                @yield('content')
            </div>
            <footer class="app-footer" aria-label="Application footer">
                <span>&copy; {{ date('Y') }} <strong>{{ $activeCompany?->name ?? 'TRUST ALLIANCE' }}</strong>. All rights reserved.</span>
                <span>Invest together, prosper together.</span>
            </footer>
        </main>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
@vite('resources/js/app.js')
</body>
</html>
