<?php
/**
 * =========================================================
 * FILE: index.php
 * DESKRIPSI: Dashboard utama — menangani request HTTP &
 *            merender tampilan HTML lengkap
 * KONSEP OOP:
 *   - Semua operasi CRUD dilakukan melalui objek controller
 *   - Polymorphism aktif saat menentukan LayananReguler/Ekspres
 *   - Aggregation aktif saat membuat objek Transaksi
 *   - Dependency aktif saat CetakNota menerima objek Transaksi
 * =========================================================
 */

require_once __DIR__ . '/Koneksi.php';
require_once __DIR__ . '/Pelanggan.php';
require_once __DIR__ . '/Layanan.php';
require_once __DIR__ . '/Transaksi.php';
require_once __DIR__ . '/CetakNota.php';
require_once __DIR__ . '/TransaksiController.php';

// --- Inisialisasi Controller (Singleton connection) ------
$koneksi    = Koneksi::getInstance();
$controller = new TransaksiController($koneksi);
$cetakNota  = new CetakNota();   // KONSEP: Dependency — akan digunakan nanti

// --- Variabel pesan feedback -----------------------------
$pesan = '';
$tipeAlert = '';
$notaHtml = '';

// =========================================================
// HANDLER: Proses POST request (CRUD actions)
// =========================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    // --- CREATE: Tambah Transaksi Baru -------------------
    if ($aksi === 'tambah') {
        $namaPelanggan  = trim($_POST['nama']          ?? '');
        $noHp           = trim($_POST['no_hp']         ?? '');
        $beratInput     = floatval($_POST['berat']      ?? 0);
        $jenisLayanan   = trim($_POST['jenis_layanan'] ?? '');

        if ($namaPelanggan && $noHp && $beratInput > 0 && $jenisLayanan) {
            try {
                // 1. Buat objek Pelanggan
                $pelanggan = new Pelanggan($namaPelanggan, $noHp);

                // 2. KONSEP: POLYMORPHISM
                //    buatLayanan() memilih kelas yang tepat (Reguler/Ekspres)
                //    berdasarkan input. Kita tidak perlu if/else — Polymorphism
                //    menanganinya secara otomatis.
                $layanan = buatLayanan($jenisLayanan);

                // 3. KONSEP: AGGREGATION
                //    Buat Transaksi dengan meng-inject objek Pelanggan & Layanan
                $transaksi = new Transaksi($pelanggan, $layanan, $beratInput);

                // 4. Simpan ke database melalui controller
                $controller->simpanPelanggan($pelanggan);
                $idBaru = $controller->simpanTransaksi($transaksi);

                // 5. KONSEP: DEPENDENCY
                //    CetakNota bergantung pada objek Transaksi untuk membuat nota
                $notaHtml = $cetakNota->generateHtmlNota($transaksi);

                $pesan    = "Transaksi #TRX-{$idBaru} berhasil ditambahkan!";
                $tipeAlert = 'success';
            } catch (Exception $e) {
                $pesan    = 'Gagal menambahkan transaksi: ' . $e->getMessage();
                $tipeAlert = 'error';
            }
        } else {
            $pesan    = 'Mohon lengkapi semua field dengan benar.';
            $tipeAlert = 'warning';
        }
    }

    // --- UPDATE: Ubah Status Transaksi -------------------
    elseif ($aksi === 'update_status') {
        $idTransaksi = intval($_POST['id_transaksi'] ?? 0);
        $statusBaru  = trim($_POST['status_baru']   ?? '');

        if ($idTransaksi > 0 && $statusBaru) {
            $berhasil = $controller->updateStatus($idTransaksi, $statusBaru);
            if ($berhasil) {
                $pesan    = "Status transaksi #TRX-{$idTransaksi} diperbarui menjadi '{$statusBaru}'.";
                $tipeAlert = 'success';
            } else {
                $pesan    = 'Gagal memperbarui status. ID tidak ditemukan atau status tidak valid.';
                $tipeAlert = 'error';
            }
        }
    }

    // --- DELETE: Hapus Transaksi -------------------------
    elseif ($aksi === 'hapus') {
        $idTransaksi = intval($_POST['id_transaksi'] ?? 0);
        if ($idTransaksi > 0) {
            $berhasil = $controller->deleteTransaksi($idTransaksi);
            if ($berhasil) {
                $pesan    = "Transaksi #TRX-{$idTransaksi} berhasil dihapus.";
                $tipeAlert = 'success';
            } else {
                $pesan    = 'Gagal menghapus. Transaksi tidak ditemukan.';
                $tipeAlert = 'error';
            }
        }
    }

    // --- CETAK NOTA: Generate Nota untuk Transaksi ------
    elseif ($aksi === 'cetak_nota') {
        $idTransaksi = intval($_POST['id_transaksi'] ?? 0);
        $row = $controller->getTransaksiById($idTransaksi);

        if ($row) {
            // Rekonstruksi objek dari data DB untuk CetakNota (DEPENDENCY)
            $pelanggan = new Pelanggan($row['nama_pelanggan'], $row['no_hp'], (int)$row['id_pelanggan']);
            $layanan   = buatLayanan($row['jenis_layanan']);
            $transaksi = new Transaksi(
                $pelanggan, $layanan,
                (float) $row['berat'],
                $row['status'],
                (int)   $row['id_transaksi']
            );
            // KONSEP: DEPENDENCY — CetakNota bergantung pada objek Transaksi
            $notaHtml = $cetakNota->generateHtmlNota($transaksi);
            $tipeAlert = 'nota';
        }
    }
}

// =========================================================
// AMBIL DATA untuk ditampilkan
// =========================================================
$semuaTransaksi = $controller->getAllTransaksi();
$statistik      = $controller->getStatistik();

$totalTransaksi  = $statistik['total_transaksi']  ?? 0;
$totalPendapatan = $statistik['total_pendapatan']  ?? 0;
$totalDiproses   = $statistik['total_diproses']    ?? 0;
$totalSelesai    = $statistik['total_selesai']     ?? 0;

$pendapatanFormatted = 'Rp ' . number_format($totalPendapatan, 0, ',', '.');

// =========================================================
// RENDER HTML
// =========================================================
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Manajemen Laundry — UAS OOP</title>
    <style>
        /* ====================================================
           RESET & BASE
           ==================================================== */
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --bg-page:     #f0f4f8;
            --bg-card:     #ffffff;
            --bg-sidebar:  #0f172a;
            --accent:      #3b82f6;
            --accent-dark: #1d4ed8;
            --accent-light:#eff6ff;
            --success:     #16a34a;
            --success-bg:  #dcfce7;
            --warning:     #d97706;
            --warning-bg:  #fef3c7;
            --danger:      #dc2626;
            --danger-bg:   #fee2e2;
            --text-primary:#0f172a;
            --text-muted:  #64748b;
            --border:      #e2e8f0;
            --shadow-sm:   0 1px 3px rgba(0,0,0,.08), 0 1px 2px rgba(0,0,0,.06);
            --shadow-md:   0 4px 6px -1px rgba(0,0,0,.1), 0 2px 4px -1px rgba(0,0,0,.06);
            --shadow-lg:   0 10px 15px -3px rgba(0,0,0,.1), 0 4px 6px -2px rgba(0,0,0,.05);
            --radius:      10px;
            --radius-sm:   6px;
            --font:        'Segoe UI', system-ui, -apple-system, sans-serif;
        }

        body {
            font-family: var(--font);
            background: var(--bg-page);
            color: var(--text-primary);
            min-height: 100vh;
            display: flex;
        }

        /* ====================================================
           SIDEBAR
           ==================================================== */
        .sidebar {
            width: 240px;
            min-height: 100vh;
            background: var(--bg-sidebar);
            padding: 28px 20px;
            display: flex;
            flex-direction: column;
            gap: 8px;
            position: sticky;
            top: 0;
            height: 100vh;
            overflow-y: auto;
            flex-shrink: 0;
        }

        .sidebar-brand {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 12px 12px 24px;
            border-bottom: 1px solid rgba(255,255,255,.1);
            margin-bottom: 8px;
        }

        .sidebar-brand .brand-icon {
            font-size: 28px;
            line-height: 1;
        }

        .sidebar-brand h1 {
            font-size: 15px;
            font-weight: 700;
            color: #fff;
            line-height: 1.3;
        }

        .sidebar-brand p {
            font-size: 10px;
            color: #94a3b8;
            text-transform: uppercase;
            letter-spacing: .08em;
        }

        .sidebar-label {
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: .1em;
            color: #475569;
            padding: 8px 12px 4px;
            font-weight: 600;
        }

        .sidebar-link {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 12px;
            border-radius: var(--radius-sm);
            color: #94a3b8;
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            transition: background .15s, color .15s;
            cursor: pointer;
        }

        .sidebar-link:hover, .sidebar-link.active {
            background: rgba(59,130,246,.15);
            color: #93c5fd;
        }

        .sidebar-link span.icon { font-size: 16px; width: 20px; text-align: center; }

        .sidebar-footer {
            margin-top: auto;
            padding-top: 16px;
            border-top: 1px solid rgba(255,255,255,.08);
            font-size: 11px;
            color: #475569;
            text-align: center;
            line-height: 1.6;
        }

        /* ====================================================
           MAIN CONTENT
           ==================================================== */
        .main {
            flex: 1;
            display: flex;
            flex-direction: column;
            min-width: 0;
        }

        .topbar {
            background: var(--bg-card);
            border-bottom: 1px solid var(--border);
            padding: 16px 32px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: sticky;
            top: 0;
            z-index: 50;
            box-shadow: var(--shadow-sm);
        }

        .topbar h2 {
            font-size: 18px;
            font-weight: 700;
            color: var(--text-primary);
        }

        .topbar p {
            font-size: 13px;
            color: var(--text-muted);
            margin-top: 2px;
        }

        .topbar-badge {
            background: var(--accent-light);
            color: var(--accent-dark);
            font-size: 12px;
            font-weight: 600;
            padding: 4px 12px;
            border-radius: 100px;
            border: 1px solid #bfdbfe;
        }

        .content {
            padding: 28px 32px;
            display: flex;
            flex-direction: column;
            gap: 24px;
        }

        /* ====================================================
           ALERT / PESAN
           ==================================================== */
        .alert {
            padding: 14px 18px;
            border-radius: var(--radius-sm);
            font-size: 14px;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 10px;
            animation: slideDown .3s ease;
        }

        @keyframes slideDown {
            from { opacity: 0; transform: translateY(-8px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        .alert-success { background: var(--success-bg); color: var(--success); border: 1px solid #bbf7d0; }
        .alert-error   { background: var(--danger-bg);  color: var(--danger);  border: 1px solid #fecaca; }
        .alert-warning { background: var(--warning-bg); color: var(--warning); border: 1px solid #fde68a; }

        /* ====================================================
           STATS CARDS
           ==================================================== */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 16px;
        }

        .stat-card {
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 20px;
            display: flex;
            align-items: center;
            gap: 16px;
            box-shadow: var(--shadow-sm);
            transition: box-shadow .2s, transform .2s;
        }

        .stat-card:hover {
            box-shadow: var(--shadow-md);
            transform: translateY(-2px);
        }

        .stat-icon {
            width: 48px;
            height: 48px;
            border-radius: var(--radius-sm);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            flex-shrink: 0;
        }

        .stat-icon.blue   { background: #eff6ff; }
        .stat-icon.green  { background: #dcfce7; }
        .stat-icon.amber  { background: #fef3c7; }
        .stat-icon.purple { background: #f5f3ff; }

        .stat-info p.label { font-size: 12px; color: var(--text-muted); font-weight: 500; text-transform: uppercase; letter-spacing: .05em; }
        .stat-info p.value { font-size: 22px; font-weight: 800; color: var(--text-primary); line-height: 1.2; margin-top: 2px; }

        /* ====================================================
           GRID 2-KOLOM: Form + Nota
           ==================================================== */
        .two-col {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 24px;
            align-items: start;
        }

        /* ====================================================
           CARD
           ==================================================== */
        .card {
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            box-shadow: var(--shadow-sm);
            overflow: hidden;
        }

        .card-header {
            padding: 18px 24px;
            border-bottom: 1px solid var(--border);
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: #f8fafc;
        }

        .card-header h3 {
            font-size: 15px;
            font-weight: 700;
            color: var(--text-primary);
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .card-body { padding: 24px; }

        /* ====================================================
           FORM
           ==================================================== */
        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .form-group.full-width { grid-column: 1 / -1; }

        label {
            font-size: 13px;
            font-weight: 600;
            color: var(--text-primary);
        }

        input[type="text"],
        input[type="tel"],
        input[type="number"],
        select {
            width: 100%;
            padding: 10px 14px;
            border: 1.5px solid var(--border);
            border-radius: var(--radius-sm);
            font-size: 14px;
            font-family: var(--font);
            color: var(--text-primary);
            background: #fff;
            transition: border-color .2s, box-shadow .2s;
            outline: none;
            -webkit-appearance: none;
        }

        input[type="text"]:focus,
        input[type="tel"]:focus,
        input[type="number"]:focus,
        select:focus {
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(59,130,246,.15);
        }

        input::placeholder { color: #94a3b8; }

        select {
            cursor: pointer;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 12 12'%3E%3Cpath fill='%2364748b' d='M6 8L1 3h10z'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 12px center;
            padding-right: 36px;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            padding: 10px 20px;
            border-radius: var(--radius-sm);
            font-size: 14px;
            font-weight: 600;
            font-family: var(--font);
            cursor: pointer;
            border: none;
            transition: background .15s, transform .1s, box-shadow .15s;
        }

        .btn:active { transform: scale(.97); }

        .btn-primary {
            background: var(--accent);
            color: #fff;
        }
        .btn-primary:hover { background: var(--accent-dark); box-shadow: var(--shadow-md); }

        .btn-success {
            background: var(--success);
            color: #fff;
            padding: 6px 12px;
            font-size: 12px;
        }
        .btn-success:hover { background: #15803d; }

        .btn-danger {
            background: var(--danger);
            color: #fff;
            padding: 6px 12px;
            font-size: 12px;
        }
        .btn-danger:hover { background: #b91c1c; }

        .btn-outline {
            background: transparent;
            color: var(--accent);
            border: 1.5px solid var(--accent);
            padding: 6px 12px;
            font-size: 12px;
        }
        .btn-outline:hover { background: var(--accent-light); }

        .btn-full { width: 100%; }

        .form-hint {
            font-size: 11px;
            color: var(--text-muted);
            display: flex;
            align-items: center;
            gap: 6px;
            padding: 10px 14px;
            background: #f8fafc;
            border-radius: var(--radius-sm);
            border: 1px solid var(--border);
            grid-column: 1 / -1;
        }

        /* ====================================================
           TABEL
           ==================================================== */
        .table-wrapper {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13.5px;
        }

        thead tr {
            background: #f8fafc;
            border-bottom: 2px solid var(--border);
        }

        th {
            padding: 12px 16px;
            text-align: left;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .07em;
            color: var(--text-muted);
            white-space: nowrap;
        }

        td {
            padding: 13px 16px;
            border-bottom: 1px solid var(--border);
            color: var(--text-primary);
            vertical-align: middle;
        }

        tbody tr:last-child td { border-bottom: none; }

        tbody tr:hover { background: #f8fafc; }

        .id-badge {
            font-family: 'Courier New', monospace;
            font-size: 12px;
            color: var(--accent);
            background: var(--accent-light);
            padding: 2px 8px;
            border-radius: 4px;
            font-weight: 700;
        }

        .layanan-badge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 3px 10px;
            border-radius: 100px;
            font-size: 12px;
            font-weight: 600;
        }

        .layanan-reguler { background: #eff6ff; color: #1d4ed8; }
        .layanan-ekspres { background: #fff7ed; color: #c2410c; }

        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 4px 10px;
            border-radius: 100px;
            font-size: 12px;
            font-weight: 600;
        }

        .status-diproses { background: var(--warning-bg); color: var(--warning); }
        .status-selesai  { background: var(--success-bg); color: var(--success); }
        .status-diambil  { background: #f1f5f9; color: #475569; }

        .status-dot {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: currentColor;
        }

        .harga { font-weight: 700; color: var(--text-primary); }

        .td-aksi {
            display: flex;
            gap: 6px;
            flex-wrap: wrap;
        }

        .empty-state {
            text-align: center;
            padding: 48px 24px;
            color: var(--text-muted);
        }

        .empty-state .icon { font-size: 48px; margin-bottom: 12px; opacity: .4; }
        .empty-state p { font-size: 14px; }

        /* ====================================================
           NOTA
           ==================================================== */
        .nota-wrapper {
            background: #fff;
            border-radius: var(--radius);
            padding: 24px;
            font-size: 14px;
            line-height: 1.6;
        }

        .nota-header {
            text-align: center;
            margin-bottom: 4px;
        }

        .nota-logo { font-size: 40px; margin-bottom: 4px; }

        .nota-title {
            font-size: 18px;
            font-weight: 800;
            color: var(--accent-dark);
            letter-spacing: .05em;
        }

        .nota-subtitle {
            font-size: 12px;
            color: var(--text-muted);
            margin-top: 2px;
            text-transform: uppercase;
            letter-spacing: .1em;
        }

        .nota-divider {
            border: none;
            border-top: 1px dashed var(--border);
            margin: 14px 0;
        }

        .nota-table { width: 100%; border-collapse: collapse; }
        .nota-table td { padding: 4px 0; vertical-align: top; font-size: 13px; }
        .nota-label { color: var(--text-muted); width: 48%; }
        .nota-sep { color: var(--text-muted); width: 4%; }
        .nota-value { font-weight: 500; }

        .nota-total-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px 0;
        }

        .nota-total-label {
            font-size: 13px;
            font-weight: 700;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: .07em;
        }

        .nota-total-amount {
            font-size: 22px;
            font-weight: 800;
            color: var(--accent-dark);
        }

        .nota-status-row {
            display: flex;
            justify-content: center;
            margin-bottom: 4px;
        }

        .nota-status-badge {
            padding: 4px 16px;
            border-radius: 100px;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: .05em;
        }

        .nota-footer {
            text-align: center;
            font-size: 12px;
            color: var(--text-muted);
            line-height: 1.6;
        }

        .nota-placeholder {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 10px;
            padding: 40px 24px;
            color: var(--text-muted);
            text-align: center;
        }

        .nota-placeholder .icon { font-size: 40px; opacity: .3; }
        .nota-placeholder p { font-size: 13px; }

        /* ====================================================
           KONSEP OOP LEGEND
           ==================================================== */
        .oop-legend {
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 20px 24px;
            box-shadow: var(--shadow-sm);
        }

        .oop-legend h3 {
            font-size: 14px;
            font-weight: 700;
            margin-bottom: 14px;
            color: var(--text-primary);
        }

        .oop-tags {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }

        .oop-tag {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 14px;
            border-radius: 100px;
            font-size: 12px;
            font-weight: 600;
        }

        .oop-tag.polymorphism { background: #fdf4ff; color: #7e22ce; border: 1px solid #e9d5ff; }
        .oop-tag.inheritance  { background: #fff7ed; color: #c2410c; border: 1px solid #fed7aa; }
        .oop-tag.aggregation  { background: #f0fdf4; color: #15803d; border: 1px solid #bbf7d0; }
        .oop-tag.dependency   { background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; }
        .oop-tag.encapsulation{ background: #fff1f2; color: #be123c; border: 1px solid #fecdd3; }
        .oop-tag.singleton    { background: #f8fafc; color: #475569; border: 1px solid var(--border); }

        /* ====================================================
           RESPONSIVE
           ==================================================== */
        @media (max-width: 1024px) {
            .two-col { grid-template-columns: 1fr; }
        }

        @media (max-width: 768px) {
            .sidebar { display: none; }
            .content { padding: 20px 16px; }
            .form-grid { grid-template-columns: 1fr; }
            .stats-grid { grid-template-columns: 1fr 1fr; }
        }

        @media (max-width: 480px) {
            .stats-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>

<!-- ====================================================
     SIDEBAR
     ==================================================== -->
<aside class="sidebar">
    <div class="sidebar-brand">
        <div class="brand-icon">🧺</div>
        <div>
            <h1>Laundry Express</h1>
            <p>Management System</p>
        </div>
    </div>

    <span class="sidebar-label">Menu Utama</span>
    <a class="sidebar-link active" href="#">
        <span class="icon">📊</span> Dashboard
    </a>
    <a class="sidebar-link" href="#form-section">
        <span class="icon">➕</span> Tambah Transaksi
    </a>
    <a class="sidebar-link" href="#tabel-section">
        <span class="icon">📋</span> Data Transaksi
    </a>

</aside>

<!-- ====================================================
     MAIN CONTENT
     ==================================================== -->
<main class="main">

    <!-- TOP BAR -->
    <div class="topbar">
        <div>
            <h2>Sistem Manajemen Transaksi Laundry</h2>
        </div>
        <span class="topbar-badge">db_laundry</span>
    </div>

    <div class="content">

        <!-- ALERT PESAN -->
        <?php if ($pesan && $tipeAlert !== 'nota'): ?>
            <div class="alert alert-<?= htmlspecialchars($tipeAlert) ?>">
                <?php if ($tipeAlert === 'success'): ?>✅<?php elseif ($tipeAlert === 'error'): ?>❌<?php else: ?>⚠️<?php endif; ?>
                <?= htmlspecialchars($pesan) ?>
            </div>
        <?php endif; ?>

        <!-- STATS CARDS -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon blue">📦</div>
                <div class="stat-info">
                    <p class="label">Total Transaksi</p>
                    <p class="value"><?= $totalTransaksi ?></p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon green">💰</div>
                <div class="stat-info">
                    <p class="label">Total Pendapatan</p>
                    <p class="value" style="font-size:16px;"><?= $pendapatanFormatted ?></p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon amber">⏳</div>
                <div class="stat-info">
                    <p class="label">Sedang Diproses</p>
                    <p class="value"><?= $totalDiproses ?></p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon purple">✅</div>
                <div class="stat-info">
                    <p class="label">Selesai</p>
                    <p class="value"><?= $totalSelesai ?></p>
                </div>
            </div>
        </div>


        <!-- FORM + NOTA -->
        <div class="two-col" id="form-section">

            <!-- FORM TAMBAH TRANSAKSI -->
            <div class="card">
                <div class="card-header">
                    <h3>➕ Tambah Transaksi Baru</h3>
                </div>
                <div class="card-body">
                    <form method="POST" action="">
                        <input type="hidden" name="aksi" value="tambah">
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="nama">Nama Pelanggan</label>
                                <input type="text" id="nama" name="nama"
                                       placeholder="Contoh: Budi Santoso" required>
                            </div>
                            <div class="form-group">
                                <label for="no_hp">Nomor HP</label>
                                <input type="tel" id="no_hp" name="no_hp"
                                       placeholder="Contoh: 08123456789" required>
                            </div>
                            <div class="form-group">
                                <label for="berat">Berat Cucian (kg)</label>
                                <input type="number" id="berat" name="berat"
                                       placeholder="Contoh: 3.5" step="0.1" min="0.1" required>
                            </div>
                            <div class="form-group">
                                <label for="jenis_layanan">Jenis Layanan</label>
                                <!--
                                    KONSEP: POLYMORPHISM
                                    Pilihan di sini menentukan kelas mana yang diinstansiasi:
                                    "Reguler" → new LayananReguler() → Rp 6.000/kg
                                    "Ekspres" → new LayananEkspres() → Rp 12.000/kg
                                    Logika if/else tidak diperlukan karena Polymorphism menanganinya.
                                -->
                                <select id="jenis_layanan" name="jenis_layanan" required>
                                    <option value="" disabled selected>-- Pilih Layanan --</option>
                                    <option value="reguler">🔵 Reguler — Rp 6.000/kg</option>
                                    <option value="ekspres">🔴 Ekspres — Rp 12.000/kg</option>
                                </select>
                            </div>
                            <div class="form-hint">
                                💡 Harga dihitung otomatis menggunakan <strong>Polymorphism</strong> (method
                                <code>hitungTotal()</code> di kelas Layanan yang sesuai).
                            </div>
                            <div class="form-group full-width">
                                <button type="submit" class="btn btn-primary btn-full">
                                    💾 Simpan Transaksi
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- CETAK NOTA -->
            <div class="card">
                <div class="card-header">
                    <h3>🧾 Nota Pembayaran</h3>
                    <small style="font-size:11px;color:var(--text-muted);">KONSEP: Dependency (CetakNota ← Transaksi)</small>
                </div>
                <div class="card-body">
                    <?php if ($tipeAlert === 'nota' && $notaHtml): ?>
                        <?= $notaHtml ?>
                    <?php elseif ($notaHtml): ?>
                        <?= $notaHtml ?>
                    <?php else: ?>
                        <div class="nota-placeholder">
                            <div class="icon">🧾</div>
                            <p>Nota akan muncul di sini setelah transaksi<br>
                            berhasil ditambahkan atau tombol Cetak Nota ditekan.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

        </div>

        <!-- TABEL DATA TRANSAKSI -->
        <div class="card" id="tabel-section">
            <div class="card-header">
                <h3>📋 Data Seluruh Transaksi Laundry</h3>
                <span style="font-size:12px;color:var(--text-muted);"><?= count($semuaTransaksi) ?> transaksi ditemukan</span>
            </div>
            <div class="table-wrapper">
                <?php if (empty($semuaTransaksi)): ?>
                    <div class="empty-state">
                        <div class="icon">📭</div>
                        <p>Belum ada data transaksi. Tambahkan transaksi pertama Anda!</p>
                    </div>
                <?php else: ?>
                    <table>
                        <thead>
                            <tr>
                                <th>#ID</th>
                                <th>Nama Pelanggan</th>
                                <th>No. HP</th>
                                <th>Layanan</th>
                                <th>Berat</th>
                                <th>Total Harga</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($semuaTransaksi as $row): ?>
                            <?php
                                $id        = (int) $row['id_transaksi'];
                                $statusKey = strtolower(str_replace(' ', '', $row['status']));
                                $layanan   = strtolower($row['jenis_layanan']);
                                $harga     = 'Rp ' . number_format($row['total_harga'], 0, ',', '.');
                            ?>
                            <tr>
                                <td><span class="id-badge">#TRX-<?= $id ?></span></td>
                                <td><strong><?= htmlspecialchars($row['nama_pelanggan']) ?></strong></td>
                                <td style="color:var(--text-muted);"><?= htmlspecialchars($row['no_hp']) ?></td>
                                <td>
                                    <span class="layanan-badge layanan-<?= $layanan ?>">
                                        <?= $layanan === 'reguler' ? '🔵' : '🔴' ?>
                                        <?= htmlspecialchars($row['jenis_layanan']) ?>
                                    </span>
                                </td>
                                <td><?= number_format($row['berat'], 1, ',', '.') ?> kg</td>
                                <td class="harga"><?= $harga ?></td>
                                <td>
                                    <span class="status-badge status-<?= $statusKey ?>">
                                        <span class="status-dot"></span>
                                        <?= htmlspecialchars($row['status']) ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="td-aksi">
                                        <!-- UPDATE STATUS -->
                                        <form method="POST" style="display:inline;">
                                            <input type="hidden" name="aksi" value="update_status">
                                            <input type="hidden" name="id_transaksi" value="<?= $id ?>">
                                            <select name="status_baru" style="padding:5px 8px;font-size:12px;border-radius:4px;border:1.5px solid var(--border);cursor:pointer;">
                                                <option value="Diproses"  <?= $row['status']==='Diproses' ?'selected':'' ?>>⏳ Diproses</option>
                                                <option value="Selesai"   <?= $row['status']==='Selesai'  ?'selected':'' ?>>✅ Selesai</option>
                                                <option value="Diambil"   <?= $row['status']==='Diambil'  ?'selected':'' ?>>📦 Diambil</option>
                                            </select>
                                            <button type="submit" class="btn btn-success">✔</button>
                                        </form>

                                        <!-- CETAK NOTA -->
                                        <form method="POST" style="display:inline;">
                                            <input type="hidden" name="aksi" value="cetak_nota">
                                            <input type="hidden" name="id_transaksi" value="<?= $id ?>">
                                            <button type="submit" class="btn btn-outline" title="Cetak Nota">🧾</button>
                                        </form>

                                        <!-- DELETE -->
                                        <form method="POST" style="display:inline;"
                                              onsubmit="return confirm('⚠️ Hapus transaksi #TRX-<?= $id ?>?\nTindakan ini tidak dapat dibatalkan!');">
                                            <input type="hidden" name="aksi" value="hapus">
                                            <input type="hidden" name="id_transaksi" value="<?= $id ?>">
                                            <button type="submit" class="btn btn-danger" title="Hapus">🗑</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>

        <!-- FOOTER PENJELASAN OOP -->
        <div style="background:var(--bg-card);border:1px solid var(--border);border-radius:var(--radius);padding:20px 24px;font-size:13px;color:var(--text-muted);line-height:1.8;box-shadow:var(--shadow-sm);">
            <strong style="color:var(--text-primary);font-size:14px;">📚 Catatan Akademik — Implementasi OOP</strong><br><br>
            <strong>1. Polymorphism &amp; Inheritance:</strong> Kelas <code>LayananReguler</code> dan <code>LayananEkspres</code> sama-sama mewarisi (<em>extends</em>) abstract class <code>Layanan</code> dan meng-<em>override</em> method <code>hitungTotal()</code> dengan tarif yang berbeda. Saat tombol Simpan ditekan, fungsi <code>buatLayanan()</code> memilih kelas yang tepat secara otomatis — inilah inti dari <strong>Polymorphism</strong>.<br>
            <strong>2. Aggregation:</strong> Kelas <code>Transaksi</code> menerima objek <code>Pelanggan</code> dan <code>Layanan</code> melalui constructor-nya. Kedua objek ini dapat berdiri sendiri tanpa <code>Transaksi</code> — berbeda dengan <em>Composition</em> di mana objek anak tidak bisa hidup tanpa induknya.<br>
            <strong>3. Dependency:</strong> Kelas <code>CetakNota</code> tidak mewarisi dan tidak membuat <code>Transaksi</code>. Ia hanya <em>bergantung</em> pada objek <code>Transaksi</code> yang dioper sebagai parameter method <code>generateHtmlNota(Transaksi $t)</code> — inilah relasi <strong>Dependency</strong>.<br>
            <strong>4. Singleton:</strong> Kelas <code>Koneksi</code> menggunakan pola Singleton agar hanya ada satu koneksi PDO aktif sepanjang siklus hidup request.
        </div>

    </div><!-- /content -->
</main>

</body>
</html>
