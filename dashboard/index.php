<?php
/**
 * Call Center Voting Dashboard - Vendor scope only.
 * Displays raw evaluation data from API (agreed fields only). No analytics.
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/api-client.php';

// Fetch data from API (server-side only)
$apiResponse = fetchVotingResults();
$results = [];
$errorMessage = '';

if ($apiResponse === null) {
    $errorMessage = 'err_connection';
} elseif (isset($apiResponse['errorCode']) && (int)$apiResponse['errorCode'] === 200 && isset($apiResponse['results'])) {
    $results = is_array($apiResponse['results']) ? $apiResponse['results'] : [];
} else {
    $errorMessage = isset($apiResponse['errorMessage']) ? $apiResponse['errorMessage'] : 'no_data';
}
$apiMeta = $apiResponse ?? [];

// --- KPIs from $results only (no API change) ---
$kpiTotalCalls = count($results);
$kpiSumVote = 0;
$kpiSumWaiting = 0;
$kpiCountVote = 0;
$kpiCountWaiting = 0;
foreach ($results as $row) {
    $v = isset($row['vote_number']) ? $row['vote_number'] : null;
    if (is_numeric($v)) { $kpiSumVote += (float) $v; $kpiCountVote++; }
    $w = isset($row['waiting_time']) ? $row['waiting_time'] : null;
    if (is_numeric($w)) { $kpiSumWaiting += (float) $w; $kpiCountWaiting++; }
}
$kpiAvgRating = ($kpiCountVote > 0) ? round($kpiSumVote / $kpiCountVote, 2) : null;
$kpiAvgWaiting = ($kpiCountWaiting > 0) ? round($kpiSumWaiting / $kpiCountWaiting, 2) : null;

// --- Language (EN / AR) ---
$lang = isset($_GET['lang']) && $_GET['lang'] === 'en' ? 'en' : (isset($_GET['lang']) && $_GET['lang'] === 'ar' ? 'ar' : (isset($_COOKIE['dashboard_lang']) ? $_COOKIE['dashboard_lang'] : 'ar'));
if (!in_array($lang, ['en', 'ar'], true)) { $lang = 'ar'; }
if (isset($_GET['lang'])) {
    setcookie('dashboard_lang', $lang, time() + (86400 * 365), '/');
}
$TRANS = [
    'ar' => [
        'title' => 'لوحة تصويت مركز الاتصال',
        'open_menu' => 'فتح القائمة',
        'dashboard' => 'الداشبورد',
        'logout' => 'تسجيل الخروج',
        'table_title' => 'بيانات التقييم',
        'th_customer' => 'رقم اتصال العميل',
        'th_extension' => 'رقم تحويلة الموظف',
        'th_vote_time' => 'تاريخ التقييم',
        'th_rating' => 'قيمة التقييم',
        'th_call_duration' => 'مدة المكالمة',
        'th_waiting_time' => 'مدة انتظار العميل',
        'th_queue' => 'رقم الطابور',
        'th_status' => 'حالة المكالمة',
        'no_records' => 'لا توجد سجلات',
        'err_connection' => 'فشل الاتصال بالواجهة البرمجية أو خطأ في الاستجابة.',
        'no_data' => 'لا توجد بيانات.',
        'user_default' => 'المستخدم',
        'lang_switch' => 'EN',
    ],
    'en' => [
        'title' => 'Call Center Voting Dashboard',
        'open_menu' => 'Open menu',
        'dashboard' => 'Dashboard',
        'logout' => 'Logout',
        'table_title' => 'Evaluation data',
        'th_customer' => 'customer_mobile',
        'th_extension' => 'user_extention',
        'th_vote_time' => 'vote_time',
        'th_rating' => 'vote_number',
        'th_call_duration' => 'call_duration',
        'th_waiting_time' => 'waiting_time',
        'th_queue' => 'queue_number',
        'th_status' => 'status',
        'no_records' => 'No records',
        'err_connection' => 'Failed to connect to the API or invalid response.',
        'no_data' => 'No data.',
        'user_default' => 'User',
        'lang_switch' => 'عربي',
        'kpi_total_calls' => 'Total calls',
        'kpi_avg_rating' => 'Average rating',
        'kpi_avg_waiting' => 'Avg. waiting time',
    ],
];
function t($key) {
    global $TRANS, $lang;
    return $TRANS[$lang][$key] ?? $key;
}

?>
<!DOCTYPE html>
<html lang="<?php echo $lang === 'en' ? 'en' : 'ar'; ?>" dir="<?php echo $lang === 'en' ? 'ltr' : 'rtl'; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars(t('title'), ENT_QUOTES, 'UTF-8'); ?></title>
    <?php if ($lang === 'en'): ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <?php else: ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    <?php endif; ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root {
            --sidebar-width: 260px;
            --navbar-height: 64px;
            --primary-blue: #2F80ED;
            --primary-blue-bright: #4A90FF;
            --primary-blue-hover: #3a7ee8;
            --primary-blue-light: #E8F2FD;
            --sidebar-bg: #E8F2FD;
            --sidebar-border: rgba(47, 128, 237, 0.12);
            --sidebar-hover: rgba(47, 128, 237, 0.12);
            --card-shadow: 0 2px 12px rgba(0, 0, 0, 0.06);
            --card-radius: 12px;
            --text-primary: #1a1d21;
            --text-secondary: #5c6370;
            --surface: #FFFFFF;
            --bg-page: #F4F6F9;
        }
        body {
            font-family: 'Segoe UI', 'Tahoma', 'Geeza Pro', sans-serif;
            background: var(--bg-page);
            min-height: 100vh;
            padding-top: var(--navbar-height);
            overflow-x: hidden;
            color: var(--text-primary);
        }
        /* ----- Top Bar: clean white, subtle shadow ----- */
        .top-navbar {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            height: var(--navbar-height);
            background: #FFFFFF;
            border-bottom: 1px solid #EEF0F2;
            z-index: 1030;
            padding: 0 1.5rem;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
        }
        .top-navbar .navbar-inner {
            display: flex;
            align-items: center;
            justify-content: space-between;
            width: 100%;
            gap: 1rem;
        }
        .top-navbar .navbar-brand-wrap {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        .top-navbar .company-name { font-weight: 600; font-size: 1.05rem; letter-spacing: -0.01em; }
        .top-navbar .company-name .ez-part { color: #2d3748; }
        .top-navbar .company-name .ins-part { color: #2F80ED; }
        .top-navbar .nav-left {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .top-navbar .lang-btn {
            text-decoration: none;
            border: 1px solid #E0E4E8;
            color: var(--text-secondary);
            padding: 0.4rem 0.8rem;
            border-radius: 8px;
            font-size: 0.875rem;
            background: #FFFFFF;
        }
        .top-navbar .lang-btn:hover {
            background: var(--primary-blue-light);
            color: var(--primary-blue);
            border-color: var(--primary-blue);
        }
        .top-navbar .nav-icon-btn {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: #F0F2F5;
            border: none;
            color: var(--text-secondary);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
        }
        .top-navbar .nav-icon-btn:hover { background: #E4E6E9; color: var(--text-primary); }
        .top-navbar .user-wrap {
            display: flex;
            align-items: center;
            gap: 0.6rem;
        }
        .top-navbar .user-avatar {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            background: var(--primary-blue);
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 500;
            font-size: 0.9rem;
        }
        .top-navbar .user-info { text-align: right; }
        .top-navbar .user-name { font-weight: 600; color: var(--text-primary); font-size: 0.875rem; display: block; }
        .top-navbar .user-role { font-size: 0.75rem; color: var(--text-secondary); }
        .top-navbar .dropdown-menu {
            border-radius: var(--card-radius);
            box-shadow: var(--card-shadow);
            border: 1px solid #EEF0F2;
        }
        .top-navbar .dropdown-item:hover { background: var(--primary-blue-light); color: var(--primary-blue); }
        .top-navbar .dropdown-item.logout:hover { background: #FEF2F2; color: #dc3545; }
        /* ----- Right Sidebar: light corporate blue, header + nav + button ----- */
        .sidebar {
            position: fixed;
            top: var(--navbar-height);
            right: 0;
            width: var(--sidebar-width);
            height: calc(100vh - var(--navbar-height));
            background: var(--sidebar-bg);
            border-left: 1px solid var(--sidebar-border);
            z-index: 1020;
            transition: transform 0.25s ease;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
        }
        .sidebar.collapsed { transform: translateX(100%); }
        .sidebar-header {
            padding: 1rem;
            border-bottom: 1px solid var(--sidebar-border);
        }
        .sidebar-header .user-row {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .sidebar-header .user-avatar {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: var(--primary-blue);
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.8rem;
        }
        .sidebar-header .user-name { font-size: 0.8125rem; font-weight: 600; color: var(--text-primary); }
        .sidebar-header .user-role { font-size: 0.7rem; color: var(--text-secondary); }
        .sidebar-nav { flex: 1; padding: 0.5rem 0; }
        .sidebar .nav-link {
            color: var(--text-primary);
            padding: 0.75rem 1rem;
            border-radius: 8px;
            margin: 0 0.5rem;
            display: flex;
            align-items: center;
            gap: 0.65rem;
            transition: background 0.2s ease, color 0.2s ease;
            font-size: 0.9375rem;
            font-weight: 500;
        }
        .sidebar .nav-link:hover { background: var(--sidebar-hover); color: var(--primary-blue); transition: background 0.2s ease, color 0.2s ease; }
        .sidebar .nav-link.active {
            background: var(--primary-blue-bright);
            color: #fff;
            font-weight: 600;
        }
        .sidebar .nav-link.active i { color: #fff; }
        .sidebar .nav-link i { font-size: 1.05rem; }
        .sidebar-footer { padding: 1rem; border-top: 1px solid var(--sidebar-border); }
        .sidebar .btn-update-data {
            width: 100%;
            padding: 0.6rem 1rem;
            border-radius: 10px;
            background: var(--primary-blue-bright);
            color: #fff;
            border: none;
            font-weight: 500;
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }
        .sidebar .btn-update-data:hover { background: var(--primary-blue); color: #fff; }
        .sidebar-toggle {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            background: var(--surface);
            border: 1px solid var(--sidebar-border);
            color: var(--text-secondary);
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .top-navbar .sidebar-toggle-nav { position: static; margin-left: 0.5rem; }
        .sidebar-toggle:hover { color: var(--primary-blue); border-color: var(--primary-blue); }
        .sidebar-toggle i { transition: transform 0.25s; }
        .sidebar-toggle-nav.collapsed i { transform: scaleX(-1); }
        /* ----- Main content: spacious layout, hierarchy ----- */
        .main-content {
            margin-right: var(--sidebar-width);
            padding: 2.25rem 2rem;
            min-height: calc(100vh - var(--navbar-height));
            transition: margin-right 0.25s ease;
            max-width: 1400px;
            margin-left: auto;
        }
        .sidebar.collapsed ~ .main-content { margin-right: 0; }
        .chart-tabs {
            display: flex;
            gap: 0.5rem;
            margin-bottom: 1rem;
        }
        .chart-tabs .btn-tab {
            padding: 0.35rem 0.75rem;
            border-radius: 8px;
            border: none;
            background: transparent;
            color: var(--text-secondary);
            font-size: 0.8125rem;
        }
        /* ----- Error alert ----- */
        .alert-danger {
            border-radius: var(--card-radius);
            background: #FEF2F2;
            border: 1px solid rgba(220, 53, 69, 0.15);
            color: #B91C1C;
        }
        /* ----- Content cards: white, 12px radius, soft shadow ----- */
        .content-card {
            border: none;
            border-radius: var(--card-radius);
            background: var(--surface);
            box-shadow: var(--card-shadow);
        }
        .content-card .card-header {
            background: var(--surface);
            border-bottom: 1px solid #EEF0F2;
            padding: 1.15rem 1.35rem;
            font-weight: 600;
            color: var(--text-primary);
            font-size: 0.9375rem;
            border-radius: var(--card-radius) var(--card-radius) 0 0;
        }
        .content-card .card-body { padding: 1.25rem 1.35rem; }
        /* ----- KPI cards: premium layout, accent strip, icon + label + value ----- */
        .kpi-card {
            min-height: 130px;
            border: none;
            border-radius: var(--card-radius);
            background: var(--surface);
            box-shadow: var(--card-shadow);
            transition: box-shadow 0.25s ease, transform 0.2s ease;
            overflow: hidden;
            position: relative;
        }
        .kpi-card::before {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 4px;
            height: 100%;
            border-radius: 0 var(--card-radius) var(--card-radius) 0;
        }
        .kpi-card.kpi-1::before { background: linear-gradient(180deg, #2F80ED, #5B9CF4); }
        .kpi-card.kpi-2::before { background: linear-gradient(180deg, #4A90FF, #7BB3FF); }
        .kpi-card.kpi-3::before { background: linear-gradient(180deg, #0d9668, #198754); }
        .kpi-card.kpi-4::before { background: linear-gradient(180deg, #e67a00, #fd7e14); }
        .kpi-card:hover {
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.08);
            transform: translateY(-2px);
        }
        .kpi-card .card-body {
            padding: 1.5rem 1.4rem;
            position: relative;
            display: flex;
            flex-wrap: wrap;
            align-items: flex-start;
            gap: 0.75rem;
        }
        .kpi-card.kpi-1 .card-body { background: linear-gradient(145deg, #FFFFFF 0%, #F0F7FF 100%); }
        .kpi-card.kpi-2 .card-body { background: linear-gradient(145deg, #FFFFFF 0%, #F0F8FF 100%); }
        .kpi-card.kpi-3 .card-body { background: linear-gradient(145deg, #FFFFFF 0%, #F0F9F4 100%); }
        .kpi-card.kpi-4 .card-body { background: linear-gradient(145deg, #FFFFFF 0%, #FFF8F0 100%); }
        .kpi-card .kpi-icon {
            width: 52px;
            height: 52px;
            min-width: 52px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.35rem;
            color: #fff;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.12);
            flex-shrink: 0;
        }
        .kpi-card.kpi-1 .kpi-icon { background: linear-gradient(145deg, #2F80ED, #2563c7); }
        .kpi-card.kpi-2 .kpi-icon { background: linear-gradient(145deg, #4A90FF, #2F80ED); }
        .kpi-card.kpi-3 .kpi-icon { background: linear-gradient(145deg, #0d9668, #198754); }
        .kpi-card.kpi-4 .kpi-icon { background: linear-gradient(145deg, #e67a00, #fd7e14); }
        .kpi-card .kpi-text { flex: 1; min-width: 0; }
        .kpi-card .kpi-label {
            font-size: 0.8rem;
            color: var(--text-secondary);
            margin-bottom: 0.35rem;
            font-weight: 500;
            line-height: 1.3;
        }
        .kpi-card .kpi-value {
            font-size: 2rem;
            font-weight: 800;
            color: var(--text-primary);
            margin-bottom: 0;
            letter-spacing: -0.03em;
            line-height: 1.2;
        }
        /* ----- Vote distribution: horizontal stat breakdown, colored badges, modern spacing ----- */
        .vote-distribution-card .card-body { padding: 1.5rem 1.25rem; }
        .vote-count-item {
            padding: 1rem 1.25rem;
            border-radius: 12px;
            background: #FAFBFC;
            border: 1px solid #EEF0F2;
            text-align: center;
            position: relative;
        }
        .vote-count-item .vote-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 28px;
            height: 28px;
            border-radius: 8px;
            font-size: 0.875rem;
            font-weight: 700;
            color: #fff;
            margin-bottom: 0.5rem;
        }
        .vote-count-item .vote-badge.bg-1 { background: #2F80ED; }
        .vote-count-item .vote-badge.bg-2 { background: #5B8DEF; }
        .vote-count-item .vote-badge.bg-3 { background: #198754; }
        .vote-count-item .vote-badge.bg-4 { background: #fd7e14; }
        .vote-count-item .vote-badge.bg-5 { background: #6f42c1; }
        .vote-count-item .num-label { font-size: 0.75rem; color: var(--text-secondary); text-transform: uppercase; letter-spacing: 0.02em; margin-bottom: 0.2rem; }
        .vote-count-item .num-value { font-size: 1.5rem; font-weight: 700; color: var(--text-primary); }
        /* ----- Charts: large white card, proper padding, clear title, minimal grid ----- */
        .chart-card {
            border-radius: var(--card-radius);
            overflow: hidden;
        }
        .chart-card .card-header {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 1.15rem 1.35rem;
        }
        .chart-card .card-header i { color: var(--primary-blue); font-size: 1.2rem; }
        .chart-card .card-body { padding: 1.35rem 1.5rem; min-height: 280px; }
        /* ----- Table: white card, rounded corners, sticky header, light hover, professional typography ----- */
        .table-card { border-radius: var(--card-radius); overflow: hidden; }
        .table-card .card-header { padding: 1.15rem 1.35rem; }
        .table-card .table-responsive { max-height: 70vh; overflow: auto; }
        .table-card .table { margin-bottom: 0; }
        .table-card .table thead th {
            position: sticky;
            top: 0;
            z-index: 5;
            background: #F8F9FA !important;
            color: var(--text-primary);
            font-weight: 600;
            font-size: 0.8125rem;
            padding: 1rem 1.15rem;
            border-bottom: 1px solid #EEF0F2;
            white-space: nowrap;
        }
        .table-card .table tbody td {
            padding: 1rem 1.15rem;
            font-size: 0.875rem;
            vertical-align: middle;
            color: var(--text-primary);
        }
        .table-card .table tbody tr { transition: background 0.15s ease; }
        .table-card .table tbody tr:hover { background: var(--primary-blue-light) !important; }
        .table-card .table tbody tr:nth-of-type(even) { background: #FAFBFC; }
        .table-card .table tbody tr:nth-of-type(odd) { background: var(--surface); }
        @media (max-width: 991.98px) {
            .sidebar { transform: translateX(100%); border-left: none; }
            .sidebar.show { transform: translateX(0); box-shadow: -4px 0 12px rgba(0,0,0,.08); }
            .sidebar ~ .main-content { margin-right: 0; }
            .main-content { padding: 1.25rem; }
        }
        /* LTR layout (English) */
        [dir="ltr"] .sidebar { right: auto; left: 0; border-left: none; border-right: 1px solid var(--sidebar-border); }
        [dir="ltr"] .sidebar.collapsed { transform: translateX(-100%); }
        [dir="ltr"] .main-content { margin-right: 0; margin-left: var(--sidebar-width); }
        [dir="ltr"] .sidebar.collapsed ~ .main-content { margin-left: 0; }
        [dir="ltr"] .sidebar-toggle-nav:not(.collapsed) i { transform: scaleX(-1); }
        @media (max-width: 991.98px) {
            [dir="ltr"] .sidebar { transform: translateX(-100%); border-right: none; }
            [dir="ltr"] .sidebar.show { transform: translateX(0); box-shadow: 4px 0 12px rgba(0,0,0,.08); }
            [dir="ltr"] .sidebar ~ .main-content { margin-left: 0; }
        }
    </style>
</head>
<body>
    <!-- Top Navbar: EZ Insurance, white bg, user + lang on left (RTL) -->
    <nav class="top-navbar navbar navbar-expand-lg navbar-light">
        <div class="container-fluid">
            <div class="d-flex align-items-center w-100">
                <div class="navbar-inner flex-grow-1" id="navbarMain">
                    <div class="navbar-brand-wrap">
                        <button class="sidebar-toggle sidebar-toggle-nav" type="button" id="sidebarToggle" aria-label="<?php echo htmlspecialchars(t('open_menu'), ENT_QUOTES, 'UTF-8'); ?>">
                            <i class="bi bi-chevron-right"></i>
                        </button>
                        <span class="company-name"><span class="ez-part">EZ</span><span class="ins-part"> insurance</span></span>
                    </div>
                    <div class="nav-left">
                        <a href="?lang=<?php echo $lang === 'en' ? 'ar' : 'en'; ?>" class="lang-btn btn btn-sm" aria-label="Language"><i class="bi bi-globe2 me-1"></i> <?php echo t('lang_switch'); ?></a>
                    </div>
                </div>
            </div>
        </div>
    </nav>

    <!-- Sidebar (RTL: right side) -->
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <div class="user-row">
                <div class="user-avatar"><i class="bi bi-person-fill"></i></div>
                <div>
                    <span class="user-name d-block"><?php echo htmlspecialchars((string)($apiMeta['user_name'] ?? t('user_default')), ENT_QUOTES, 'UTF-8'); ?></span>
                    <span class="user-role"><?php echo htmlspecialchars((string)($apiMeta['user_role'] ?? '—'), ENT_QUOTES, 'UTF-8'); ?></span>
                </div>
            </div>
        </div>
        <nav class="sidebar-nav">
            <ul class="nav flex-column">
                <li class="nav-item"><a class="nav-link active" href="#"><i class="bi bi-speedometer2"></i> <?php echo t('dashboard'); ?></a></li>
                <li class="nav-item"><a class="nav-link" href="#"><i class="bi bi-box-arrow-right"></i> <?php echo t('logout'); ?></a></li>
            </ul>
        </nav>
    </aside>

    <!-- Main content -->
    <main class="main-content">

        <?php if ($errorMessage !== ''): ?>
            <div class="alert alert-danger" role="alert">
                <?php echo in_array($errorMessage, ['err_connection', 'no_data'], true) ? t($errorMessage) : htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8'); ?>
            </div>
        <?php endif; ?>

        <!-- KPI Cards -->
        <div class="row g-3 mb-4">
            <div class="col-sm-6 col-lg-4">
                <div class="card h-100 shadow-sm border-0 rounded-3">
                    <div class="card-body">
                        <p class="text-muted small mb-1"><?php echo htmlspecialchars(t('kpi_total_calls'), ENT_QUOTES, 'UTF-8'); ?></p>
                        <p class="mb-0 fs-4 fw-bold"><?php echo (int) $kpiTotalCalls; ?></p>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-lg-4">
                <div class="card h-100 shadow-sm border-0 rounded-3">
                    <div class="card-body">
                        <p class="text-muted small mb-1"><?php echo htmlspecialchars(t('kpi_avg_rating'), ENT_QUOTES, 'UTF-8'); ?></p>
                        <p class="mb-0 fs-4 fw-bold"><?php echo $kpiAvgRating !== null ? number_format($kpiAvgRating, 2) : '—'; ?></p>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-lg-4">
                <div class="card h-100 shadow-sm border-0 rounded-3">
                    <div class="card-body">
                        <p class="text-muted small mb-1"><?php echo htmlspecialchars(t('kpi_avg_waiting'), ENT_QUOTES, 'UTF-8'); ?></p>
                        <p class="mb-0 fs-4 fw-bold"><?php echo $kpiAvgWaiting !== null ? number_format($kpiAvgWaiting, 2) : '—'; ?></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Raw evaluation data (agreed fields only) -->
        <div class="row">
            <div class="col-12">
                <div class="card content-card table-card">
                    <div class="card-header">
                        <h6 class="mb-0"><?php echo t('table_title'); ?></h6>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th><?php echo t('th_customer'); ?></th>
                                        <th><?php echo t('th_extension'); ?></th>
                                        <th><?php echo t('th_vote_time'); ?></th>
                                        <th><?php echo t('th_rating'); ?></th>
                                        <th><?php echo t('th_call_duration'); ?></th>
                                        <th><?php echo t('th_waiting_time'); ?></th>
                                        <th><?php echo t('th_queue'); ?></th>
                                        <th><?php echo t('th_status'); ?></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($results)): ?>
                                        <tr>
                                            <td colspan="8" class="text-center text-muted py-4"><?php echo t('no_records'); ?></td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($results as $row): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars((string)($row['customer_mobile'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                                                <td><?php echo htmlspecialchars((string)($row['user_extention'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                                                <td><?php echo htmlspecialchars((string)($row['vote_time'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                                                <td><?php echo htmlspecialchars((string)($row['vote_number'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                                                <td><?php echo htmlspecialchars((string)($row['call_duration'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                                                <td><?php echo htmlspecialchars((string)($row['waiting_time'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                                                <td><?php echo htmlspecialchars((string)($row['queue_number'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                                                <td><?php echo htmlspecialchars((string)($row['status'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        (function () {
            var sidebar = document.getElementById('sidebar');
            var toggle = document.getElementById('sidebarToggle');
            function updateToggleIcon() {
                if (!toggle || !sidebar) return;
                var isDesktop = window.innerWidth >= 992;
                var closed = isDesktop ? sidebar.classList.contains('collapsed') : !sidebar.classList.contains('show');
                toggle.classList.toggle('collapsed', closed);
            }
            if (sidebar && toggle) {
                updateToggleIcon();
                toggle.addEventListener('click', function () {
                    sidebar.classList.toggle('collapsed');
                    sidebar.classList.toggle('show');
                    updateToggleIcon();
                });
            }
        })();
    </script>
</body>
</html>
