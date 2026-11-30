<?php
// Ensure auth is loaded
require_once __DIR__ . '/auth.php';
require_login();
$adminUser = current_admin();
$currentPage = $pageTitle ?? 'Dashboard';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($currentPage) ?> - Voice Job Portal Admin</title>

    <!-- Bootstrap 5.3.2 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <!-- DataTables Bootstrap 5 CSS -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/responsive/2.5.0/css/responsive.bootstrap5.min.css">

    <!-- Google Fonts: Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <!-- Chart.js 4.4 -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
        :root {
            --sidebar-width: 260px;
            --primary-color: #2563eb;
            --sidebar-bg: #111827;
            --sidebar-hover: #1f2937;
            --sidebar-active: #374151;
        }
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background-color: #f3f4f6;
            color: #1f2937;
        }
        #wrapper {
            display: flex;
            min-height: 100vh;
            width: 100%;
        }
        #sidebar-wrapper {
            width: var(--sidebar-width);
            background-color: var(--sidebar-bg);
            color: #9ca3af;
            flex-shrink: 0;
            transition: all 0.3s ease;
            z-index: 1000;
        }
        #sidebar-wrapper .sidebar-brand {
            padding: 1.25rem 1.5rem;
            color: #ffffff;
            font-size: 1.15rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            text-decoration: none;
        }
        .sidebar-heading {
            font-size: 0.72rem;
            text-transform: uppercase;
            font-weight: 600;
            letter-spacing: 0.08em;
            color: #6b7280;
            padding: 1rem 1.5rem 0.4rem;
        }
        .sidebar-nav {
            list-style: none;
            padding: 0.5rem 0;
            margin: 0;
        }
        .sidebar-nav .nav-link {
            color: #9ca3af;
            padding: 0.65rem 1.5rem;
            display: flex;
            align-items: center;
            font-size: 0.9rem;
            font-weight: 500;
            transition: all 0.2s ease;
            text-decoration: none;
        }
        .sidebar-nav .nav-link i {
            font-size: 1.15rem;
            margin-right: 0.75rem;
            width: 22px;
            text-align: center;
        }
        .sidebar-nav .nav-link:hover {
            color: #ffffff;
            background-color: var(--sidebar-hover);
        }
        .sidebar-nav .nav-link.active {
            color: #ffffff;
            background-color: var(--primary-color);
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.3);
        }
        #page-content-wrapper {
            flex-grow: 1;
            display: flex;
            flex-direction: column;
            overflow-x: hidden;
            width: calc(100% - var(--sidebar-width));
            min-width: 0;
            background-color: #f3f4f6;
        }
        .top-navbar {
            background-color: #ffffff;
            border-bottom: 1px solid #e5e7eb;
            padding: 0.75rem 1.5rem;
        }
        .stat-card {
            border: 0;
            border-radius: 0.75rem;
            box-shadow: 0 1px 3px rgba(0,0,0,0.06), 0 1px 2px rgba(0,0,0,0.04);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
            background: #ffffff;
        }
        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 15px -3px rgba(0,0,0,0.08), 0 4px 6px -2px rgba(0,0,0,0.04);
        }
        .stat-icon {
            width: 48px;
            height: 48px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
        }
        .table-card {
            border: 0;
            border-radius: 0.75rem;
            box-shadow: 0 1px 3px rgba(0,0,0,0.06);
            background: #ffffff;
        }
        .badge {
            font-weight: 500;
        }
        @media (max-width: 991.98px) {
            #sidebar-wrapper {
                margin-left: calc(-1 * var(--sidebar-width));
            }
            #sidebar-wrapper.toggled {
                margin-left: 0;
            }
            #page-content-wrapper {
                width: 100%;
            }
        }

        /* ===== UI polish layer (2026 refresh) ===== */
        :root { --primary-color: #4f46e5; --primary-rgb: 79, 70, 229; }
        body { background-color: #f1f5f9; -webkit-font-smoothing: antialiased; }
        #sidebar-wrapper {
            background: linear-gradient(180deg, #0f172a 0%, #111827 100%);
            box-shadow: 2px 0 12px rgba(0,0,0,0.06);
        }
        .sidebar-brand { letter-spacing: 0.2px; }
        .sidebar-brand i { color: #818cf8 !important; }
        /* Active item: indigo wash + left accent bar, no heavy glow */
        .sidebar-nav .nav-link { border-left: 3px solid transparent; border-radius: 0; }
        .sidebar-nav .nav-link.active {
            background: linear-gradient(90deg, rgba(var(--primary-rgb),0.22), rgba(var(--primary-rgb),0.04));
            border-left-color: #818cf8;
            box-shadow: none;
            color: #fff;
        }
        .sidebar-nav .nav-link.active i { color: #a5b4fc; }
        /* Slim custom scrollbar inside the dark sidebar */
        #sidebar-wrapper { scrollbar-width: thin; scrollbar-color: #374151 transparent; overflow-y: auto; }
        #sidebar-wrapper::-webkit-scrollbar { width: 6px; }
        #sidebar-wrapper::-webkit-scrollbar-thumb { background: #374151; border-radius: 3px; }

        .top-navbar {
            backdrop-filter: saturate(180%) blur(6px);
            background-color: rgba(255,255,255,0.9);
            box-shadow: 0 1px 2px rgba(15,23,42,0.06);
        }
        .container-fluid.px-4.py-4 { animation: fadeUp .35s ease both; }
        @keyframes fadeUp { from { opacity: 0; transform: translateY(6px); } to { opacity: 1; transform: none; } }

        .card, .stat-card, .table-card { border-radius: 14px !important; border: 1px solid #e5e7eb !important; }
        .stat-card { box-shadow: 0 1px 2px rgba(15,23,42,0.04); }
        .stat-card:hover { box-shadow: 0 12px 24px -8px rgba(15,23,42,0.14); }

        .btn { border-radius: 10px; font-weight: 500; }
        .btn-primary {
            background: linear-gradient(135deg, #4f46e5, #6366f1);
            border: none;
            box-shadow: 0 4px 10px -2px rgba(var(--primary-rgb),0.4);
        }
        .btn-primary:hover { background: linear-gradient(135deg, #4338ca, #4f46e5); }
        .text-primary { color: var(--primary-color) !important; }
        .bg-primary { background-color: var(--primary-color) !important; }
        a { color: var(--primary-color); }

        .badge { border-radius: 8px; padding: 0.4em 0.65em; letter-spacing: 0.2px; }
        table.dataTable thead th { font-size: 0.78rem; text-transform: uppercase; letter-spacing: 0.04em; color: #64748b; }
        .table > :not(caption) > * > * { padding: 0.85rem 0.9rem; }

        /* Mobile slide-in backdrop */
        .sidebar-backdrop {
            position: fixed; inset: 0; background: rgba(15,23,42,0.5);
            z-index: 999; opacity: 0; visibility: hidden; transition: opacity .25s ease;
        }
        .sidebar-backdrop.show { opacity: 1; visibility: visible; }
        @media (max-width: 991.98px) {
            #sidebar-wrapper { position: fixed; top: 0; bottom: 0; }
        }
    </style>
</head>
<body>
<div id="wrapper">
