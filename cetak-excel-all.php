<?php
session_start();



// Membatasi halaman sebelum login
if (!isset($_SESSION['login'])) {
    echo "<script>
            alert('Anda belum login');
            document.location.href = 'index.php';
        </script>";
    exit;
}

// Fungsi untuk menghitung nilai akhir (60% CF + 40% SF)
function calculateFinalScore($cf, $sf) {
    return ($cf * 0.6) + ($sf * 0.4);
}

// Fungsi Gap & Bobot
if (!function_exists('calculateGap')) {
    function calculateGap($nilai) {
        return $nilai; // sesuaikan logika jika perlu
    }
}
if (!function_exists('calculateBobot')) {
    function calculateBobot($gap) {
        return $gap; // sesuaikan logika jika perlu
    }
}

// Koneksi database
include 'config/database.php';

// Fungsi select()
if (!function_exists('select')) {
    function select($sql) {
        global $koneksi;
        $result = mysqli_query($koneksi, $sql);
        $data = [];
        if ($result) {
            while ($row = mysqli_fetch_assoc($result)) {
                $data[] = $row;
            }
        }
        return $data;
    }
}

// Inisialisasi variabel
$final_results = [];
$data_hasilsiswa = [];

// Ambil data
$data_hasilsiswa = select("SELECT * FROM datasiswa ORDER BY id_siswa DESC");

// Kelompokkan data hanya jika ada data
if (!empty($data_hasilsiswa)) {
    $grouped_data = [];
    foreach ($data_hasilsiswa as $hasilsiswa) {
        foreach ($hasilsiswa as $key => $value) {
            if (strpos($key, 'perusahaan') === 0) {
                $i = (int) substr($key, 10);
                $perusahaan_key = 'perusahaan'.$i;
                $soal_key = 'soal'.$i;
                $factor_key = 'factor'.$i;

                $perusahaan = $hasilsiswa[$perusahaan_key];
                $siswa = $hasilsiswa['siswa'];
                $nis = $hasilsiswa['nis'];

                if (empty(trim($perusahaan))) continue;

                if (!isset($grouped_data[$perusahaan])) {
                    $grouped_data[$perusahaan] = [];
                }
                if (!isset($grouped_data[$perusahaan][$siswa])) {
                    $grouped_data[$perusahaan][$siswa] = [
                        'soal' => [],
                        'factor' => [],
                        'perusahaan' => $perusahaan,
                        'nis' => $nis
                    ];
                }

                if (isset($hasilsiswa[$factor_key])) {
                    $grouped_data[$perusahaan][$siswa]['factor'][$i-1] = $hasilsiswa[$factor_key];
                }
                if (isset($hasilsiswa[$soal_key])) {
                    $gap = calculateGap($hasilsiswa[$soal_key]);
                    $bobot = calculateBobot($gap);
                    $grouped_data[$perusahaan][$siswa]['soal'][$i-1] = $bobot;
                }
            }
        }
    }

    // Hitung nilai akhir untuk setiap siswa di setiap perusahaan
    foreach ($grouped_data as $perusahaan => $siswaData) {
        $final_results[$perusahaan] = [];
        
        foreach ($siswaData as $siswa => $data) {
            $cf_sum = 0; $cf_count = 0;
            $sf_sum = 0; $sf_count = 0;

            foreach ($data['factor'] as $index => $factor) {
                if ($factor === 'core' && isset($data['soal'][$index])) {
                    $cf_sum += $data['soal'][$index];
                    $cf_count++;
                } elseif ($factor === 'secondary' && isset($data['soal'][$index])) {
                    $sf_sum += $data['soal'][$index];
                    $sf_count++;
                }
            }

            $cf = $cf_count > 0 ? $cf_sum / $cf_count : 0;
            $sf = $sf_count > 0 ? $sf_sum / $sf_count : 0;
            $final_score = calculateFinalScore($cf, $sf);

            $final_results[$perusahaan][] = [
                'siswa' => $siswa,
                'nis' => $data['nis'],
                'final_score' => $final_score,
                'cf' => $cf,
                'sf' => $sf
            ];
        }
        
        // Urutkan descending berdasarkan nilai akhir
        usort($final_results[$perusahaan], fn($a, $b) => $b['final_score'] <=> $a['final_score']);
    }
} else {
    // Jika tidak ada data, set final_results sebagai array kosong
    $final_results = [];
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Ranking Siswa</title>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <!-- DataTables CSS -->
    <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.11.5/css/jquery.dataTables.css">
    <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/buttons/2.2.2/css/buttons.dataTables.min.css">
    <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/responsive/2.2.9/css/responsive.dataTables.min.css">
    
    <!-- jQuery -->
    <script type="text/javascript" charset="utf8" src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    
    <!-- DataTables JS -->
    <script type="text/javascript" charset="utf8" src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.js"></script>
    <script type="text/javascript" charset="utf8" src="https://cdn.datatables.net/buttons/2.2.2/js/dataTables.buttons.min.js"></script>
    <script type="text/javascript" charset="utf8" src="https://cdn.datatables.net/buttons/2.2.2/js/buttons.html5.min.js"></script>
    <script type="text/javascript" charset="utf8" src="https://cdn.datatables.net/buttons/2.2.2/js/buttons.print.min.js"></script>
    <script type="text/javascript" charset="utf8" src="https://cdn.datatables.net/responsive/2.2.9/js/dataTables.responsive.min.js"></script>
    <link rel="icon" href="img/smk.jpg">
    <style>
        *, *::before, *::after {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #f0f4f8 0%, #e2e8f0 100%);
            min-height: 100vh;
            padding: 30px 20px;
            color: #334155;
        }

        /* ── Page Header ── */
        .page-header {
            text-align: center;
            margin-bottom: 32px;
        }
        .page-header h1 {
            font-size: 28px;
            font-weight: 700;
            color: #1e293b;
            letter-spacing: -0.5px;
            margin-bottom: 6px;
        }
        .page-header .subtitle {
            font-size: 14px;
            color: #64748b;
            font-weight: 400;
        }

        /* ── Main Container ── */
        .container {
            max-width: 1100px;
            margin: 0 auto;
            background: #ffffff;
            border-radius: 16px;
            box-shadow: 0 4px 24px rgba(0,0,0,0.06), 0 1px 3px rgba(0,0,0,0.04);
            padding: 32px;
            border: 1px solid #e2e8f0;
        }

        /* ── Dropdown ── */
        .dropdown-container {
            margin-bottom: 28px;
        }
        .dropdown-label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: #475569;
            margin-bottom: 8px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .company-dropdown {
            width: 100%;
            padding: 12px 16px;
            font-size: 15px;
            font-family: 'Inter', sans-serif;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            background-color: #f8fafc;
            color: #1e293b;
            cursor: pointer;
            transition: all 0.2s ease;
            appearance: none;
            -webkit-appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='20' height='20' viewBox='0 0 24 24' fill='none' stroke='%2364748b' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 14px center;
            padding-right: 44px;
        }
        .company-dropdown:hover {
            border-color: #94a3b8;
            background-color: #fff;
        }
        .company-dropdown:focus {
            outline: none;
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59,130,246,0.15);
            background-color: #fff;
        }

        /* ── Tab Content ── */
        .tabcontent {
            display: none;
            animation: slideUp 0.4s ease;
        }
        @keyframes slideUp {
            from { opacity: 0; transform: translateY(12px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        /* ── Company Card Header ── */
        .company-card-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: linear-gradient(135deg, #1e40af 0%, #3b82f6 100%);
            border-radius: 12px;
            padding: 20px 24px;
            margin-bottom: 24px;
            color: #fff;
        }
        .company-card-header .info h2 {
            font-size: 20px;
            font-weight: 700;
            margin-bottom: 4px;
        }
        .company-card-header .info .date {
            font-size: 13px;
            opacity: 0.85;
            font-weight: 400;
        }
        .company-card-header .badge-count {
            background: rgba(255,255,255,0.2);
            backdrop-filter: blur(4px);
            border-radius: 10px;
            padding: 10px 18px;
            text-align: center;
        }
        .company-card-header .badge-count .num {
            font-size: 24px;
            font-weight: 700;
            display: block;
            line-height: 1;
        }
        .company-card-header .badge-count .label {
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            opacity: 0.85;
        }

        /* ── DataTables Overrides ── */
        .dataTables_wrapper {
            margin-top: 0;
        }
        table.dataTable {
            border-collapse: collapse !important;
            border-spacing: 0 !important;
            width: 100% !important;
            font-size: 14px;
        }
        table.dataTable thead th {
            background: #1e293b !important;
            color: #f1f5f9 !important;
            font-weight: 600;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 14px 16px !important;
            border-bottom: none !important;
            position: relative;
            cursor: pointer;
            white-space: nowrap;
        }
        table.dataTable thead th:hover {
            background: #263548 !important;
        }
        table.dataTable thead th:first-child {
            border-radius: 10px 0 0 0;
        }
        table.dataTable thead th:last-child {
            border-radius: 0 10px 0 0;
        }
        /* Hapus segitiga sorting bawaan DataTables sepenuhnya */
        table.dataTable thead th.sorting,
        table.dataTable thead th.sorting_asc,
        table.dataTable thead th.sorting_desc,
        table.dataTable thead th.sorting_asc_disabled,
        table.dataTable thead th.sorting_desc_disabled {
            background-image: none !important;
        }
        table.dataTable thead th.sorting::before, table.dataTable thead th.sorting::after,
        table.dataTable thead th.sorting_asc::before,
        table.dataTable thead th.sorting_desc::before,
        table.dataTable thead th.sorting_asc_disabled::before,
        table.dataTable thead th.sorting_desc_disabled::before {
            display: none !important;
        }
        /* Panah kustom simpel via ::after */
        table.dataTable thead th.sorting::after {
            display: block !important;
            content: '⇅' !important;
            position: absolute !important;
            right: 12px !important;
            top: 50% !important;
            transform: translateY(-50%) !important;
            font-size: 12px !important;
            color: #64748b !important;
            opacity: 0.4 !important;
        }
        table.dataTable thead th.sorting_asc::after {
            display: block !important;
            content: '↑' !important;
            position: absolute !important;
            right: 12px !important;
            top: 50% !important;
            transform: translateY(-50%) !important;
            font-size: 13px !important;
            color: #93c5fd !important;
            opacity: 1 !important;
        }
        table.dataTable thead th.sorting_desc::after {
            display: block !important;
            content: '↓' !important;
            position: absolute !important;
            right: 12px !important;
            top: 50% !important;
            transform: translateY(-50%) !important;
            font-size: 13px !important;
            color: #93c5fd !important;
            opacity: 1 !important;
        }
        table.dataTable tbody td {
            padding: 12px 16px !important;
            border-bottom: 1px solid #f1f5f9 !important;
            vertical-align: middle;
            color: #334155;
        }
        table.dataTable tbody tr {
            transition: background 0.15s ease, box-shadow 0.15s ease;
        }
        table.dataTable tbody tr:nth-child(even) > td {
            background-color: #f8fafc;
        }
        table.dataTable tbody tr:hover > td {
            background-color: #eff6ff !important;
            border-top: 1px solid #bfdbfe !important;
            border-bottom: 1px solid #bfdbfe !important;
        }

        /* Ranking badges */
        .rank-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 32px;
            height: 32px;
            border-radius: 50%;
            font-weight: 700;
            font-size: 13px;
            line-height: 1;
        }
        .rank-1 {
            background: linear-gradient(135deg, #fbbf24, #f59e0b);
            color: #78350f;
            box-shadow: 0 2px 8px rgba(245,158,11,0.35);
        }
        .rank-2 {
            background: linear-gradient(135deg, #d1d5db, #9ca3af);
            color: #374151;
            box-shadow: 0 2px 8px rgba(156,163,175,0.35);
        }
        .rank-3 {
            background: linear-gradient(135deg, #fdba74, #f97316);
            color: #7c2d12;
            box-shadow: 0 2px 8px rgba(249,115,22,0.3);
        }
        .rank-default {
            background: #f1f5f9;
            color: #475569;
        }

        /* Score styling */
        .score-value {
            font-weight: 600;
            color: #1e40af;
            font-size: 15px;
        }
        .student-name {
            font-weight: 500;
            color: #1e293b;
        }
        .nis-text {
            font-family: 'Inter', monospace;
            color: #64748b;
            font-size: 13px;
        }

        /* ── DataTables Buttons ── */
        .dt-buttons {
            margin-bottom: 16px !important;
        }
        .dt-buttons .dt-button {
            background: #f8fafc !important;
            border: 1px solid #e2e8f0 !important;
            border-radius: 8px !important;
            padding: 8px 16px !important;
            font-family: 'Inter', sans-serif !important;
            font-size: 13px !important;
            font-weight: 500 !important;
            color: #475569 !important;
            transition: all 0.2s ease !important;
            margin-right: 6px !important;
        }
        .dt-buttons .dt-button:hover {
            background: #3b82f6 !important;
            color: #fff !important;
            border-color: #3b82f6 !important;
            box-shadow: 0 2px 8px rgba(59,130,246,0.3) !important;
        }

        /* DataTables search & info */
        .dataTables_filter input {
            font-family: 'Inter', sans-serif !important;
            border: 1px solid #cbd5e1 !important;
            border-radius: 8px !important;
            padding: 8px 14px !important;
            font-size: 14px !important;
            transition: all 0.2s ease;
        }
        .dataTables_filter input:focus {
            border-color: #3b82f6 !important;
            box-shadow: 0 0 0 3px rgba(59,130,246,0.12) !important;
            outline: none;
        }
        .dataTables_info,
        .dataTables_paginate {
            font-size: 13px !important;
            color: #64748b !important;
            margin-top: 16px !important;
        }
        .dataTables_paginate .paginate_button {
            border-radius: 6px !important;
            font-family: 'Inter', sans-serif !important;
            padding: 4px 12px !important;
            margin: 0 2px !important;
        }
        .dataTables_paginate .paginate_button.current,
        .dataTables_paginate .paginate_button.current:hover {
            background: linear-gradient(135deg, #2563eb, #3b82f6) !important;
            border-color: #2563eb !important;
            color: #fff !important;
            box-shadow: 0 2px 6px rgba(59,130,246,0.35) !important;
        }
        .dataTables_paginate .paginate_button:not(.current):not(.disabled):hover {
            background: #eff6ff !important;
            border-color: #bfdbfe !important;
            color: #1e40af !important;
            box-shadow: none !important;
        }
        .dataTables_paginate .paginate_button.disabled,
        .dataTables_paginate .paginate_button.disabled:hover {
            color: #cbd5e1 !important;
            cursor: default !important;
            background: transparent !important;
            border-color: transparent !important;
            box-shadow: none !important;
        }
        .dataTables_length select {
            font-family: 'Inter', sans-serif;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            padding: 4px 8px;
        }

        /* ── Empty State ── */
        .no-data {
            text-align: center;
            padding: 60px 20px;
        }
        .no-data-icon {
            width: 80px;
            height: 80px;
            margin: 0 auto 20px;
            background: #f1f5f9;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .no-data-icon svg {
            width: 36px;
            height: 36px;
            color: #94a3b8;
        }
        .no-data h3 {
            font-size: 18px;
            font-weight: 600;
            color: #475569;
            margin-bottom: 6px;
        }
        .no-data p {
            font-size: 14px;
            color: #94a3b8;
        }

        /* ── Print Title ── */
        .print-title {
            display: none;
        }

        /* ── Back Button ── */
        .back-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 10px 20px;
            font-family: 'Inter', sans-serif;
            font-size: 14px;
            font-weight: 500;
            color: #475569;
            text-decoration: none;
            transition: all 0.2s ease;
            margin-bottom: 20px;
        }
        .back-btn:hover {
            background: #fff;
            border-color: #94a3b8;
            color: #1e293b;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
        }

        /* ── Print Styles ── */
        @media print {
            body {
                background: #fff;
                padding: 0;
            }
            .container {
                box-shadow: none;
                border: none;
                padding: 0;
            }
            .dropdown-container, .back-btn, .dt-buttons, .dataTables_filter, .dataTables_length, .dataTables_paginate, .dataTables_info {
                display: none !important;
            }
            .print-title {
                display: block;
                text-align: center;
                font-size: 20px;
                font-weight: bold;
                margin-bottom: 15px;
            }
            table.dataTable thead th {
                background: #1e293b !important;
                color: #fff !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .rank-badge {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .company-card-header {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
    </style>
</head>
<body>

    <div class="container">
        <!-- Page Header -->
        <div class="page-header">
            <h1>📊 Data Ranking Siswa</h1>
            <p class="subtitle">Sistem Pendukung Keputusan — Profile Matching</p>
        </div>
        
        <?php if (!empty($final_results)): ?>
            <!-- Dropdown untuk memilih perusahaan -->
            <div class="dropdown-container">
                <label class="dropdown-label" for="company-select">Pilih Perusahaan</label>
                <select id="company-select" class="company-dropdown">
                    <option value="">— Pilih Perusahaan —</option>
                    <?php 
                    $first = true;
                    foreach ($final_results as $perusahaan => $data): 
                        $tab_id = preg_replace('/[^a-zA-Z0-9]/', '_', $perusahaan);
                    ?>
                        <option value="<?= $tab_id ?>" <?= $first ? 'selected' : '' ?> data-company-name="<?= htmlspecialchars($perusahaan) ?>">
                            <?= htmlspecialchars($perusahaan) ?>
                        </option>
                    <?php 
                    $first = false;
                    endforeach; 
                    ?>
                </select>
            </div>
            
            <!-- Judul perusahaan yang akan dicetak -->
            <div id="print-company-title" class="print-title"></div>
            
            <!-- Konten untuk setiap perusahaan -->
            <?php 
            $first = true;
            foreach ($final_results as $perusahaan => $data): 
                $tab_id = preg_replace('/[^a-zA-Z0-9]/', '_', $perusahaan);
                $total_siswa = count($data);
            ?>
                <div id="<?= $tab_id ?>" class="tabcontent" style="<?= $first ? 'display: block;' : '' ?>">
                    
                    <!-- Company Info Card -->
                    <div class="company-card-header">
                        <div class="info">
                            <h2><?= htmlspecialchars($perusahaan) ?></h2>
                            <span class="date">📅 Tanggal: <?= date('d/m/Y') ?></span>
                        </div>
                        <div class="badge-count">
                            <span class="num"><?= $total_siswa ?></span>
                            <span class="label">Siswa</span>
                        </div>
                    </div>
                    
                    <table id="table-<?= $tab_id ?>" class="display nowrap" style="width:100%">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Nama Siswa</th>
                                <th>NIS</th>
                                <th>Nilai Akhir</th>
                                <th>Ranking</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $no = 1;
                            foreach ($data as $row): 
                                $rank_class = 'rank-default';
                                if ($no === 1) $rank_class = 'rank-1';
                                elseif ($no === 2) $rank_class = 'rank-2';
                                elseif ($no === 3) $rank_class = 'rank-3';
                            ?>
                                <tr>
                                    <td><?= $no ?></td>
                                    <td><span class="student-name"><?= htmlspecialchars($row['siswa']) ?></span></td>
                                    <td><span class="nis-text"><?= htmlspecialchars($row['nis']) ?></span></td>
                                    <td><span class="score-value"><?= number_format($row['final_score'], 2) ?></span></td>
                                    <td><span class="rank-badge <?= $rank_class ?>"><?= $no ?></span></td>
                                </tr>
                            <?php 
                            $no++;
                            endforeach; 
                            ?>
                        </tbody>
                    </table>
                </div>
            <?php 
            $first = false;
            endforeach; 
            ?>
        <?php else: ?>
            <div class="no-data">
                <div class="no-data-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5m6 4.125l2.25 2.25m0 0l2.25 2.25M12 13.875l2.25-2.25M12 13.875l-2.25 2.25M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z"/>
                    </svg>
                </div>
                <h3>Belum Ada Data</h3>
                <p>Data ranking siswa belum tersedia. Silakan input data terlebih dahulu.</p>
            </div>
        <?php endif; ?>
    </div>

    <script>
    // Fungsi untuk menampilkan tab berdasarkan dropdown
    function showSelectedTab() {
        var selectedValue = document.getElementById("company-select").value;
        var selectedOption = document.getElementById("company-select").options[document.getElementById("company-select").selectedIndex];
        var companyName = selectedOption.getAttribute("data-company-name");
        
        // Sembunyikan semua tab content
        var tabcontent = document.getElementsByClassName("tabcontent");
        for (var i = 0; i < tabcontent.length; i++) {
            tabcontent[i].style.display = "none";
        }
        
        // Tampilkan tab yang dipilih
        if (selectedValue) {
            document.getElementById(selectedValue).style.display = "block";
            
            // Perbarui judul untuk dicetak
            document.getElementById("print-company-title").textContent = "DATA RANKING SISWA - PERUSAHAAN: " + companyName;
        }
    }
    
    // Event listener untuk dropdown
    document.getElementById("company-select").addEventListener("change", showSelectedTab);
    
    // Inisialisasi DataTables untuk setiap tabel
    $(document).ready(function() {
        <?php 
        if (!empty($final_results)) {
            foreach ($final_results as $perusahaan => $data): 
                $tab_id = preg_replace('/[^a-zA-Z0-9]/', '_', $perusahaan);
        ?>
            $('#table-<?= $tab_id ?>').DataTable({
                dom: 'Bfrtip',
                buttons: [
                    {
                        extend: 'print',
                        text: '🖨️ Print',
                        title: '',
                        messageTop: '',
                        exportOptions: {
                            columns: ':visible'
                        },
                        customize: function (win) {
                            var body = $(win.document.body);
                            
                            // Font global laporan
                            body.css('font-family', '"Inter", sans-serif');
                            
                            // Hapus elemen bawaan
                            body.find('h1').remove();
                            body.find('.messageTop').remove();
                            
                            // Kop Laporan Modern
                            body.prepend(`
                                <div style="text-align: center; margin-bottom: 24px; border-bottom: 2px solid #1e293b; padding-bottom: 16px;">
                                    <h2 style="font-size: 16pt; font-weight: 700; color: #1e293b; margin: 0 0 6px 0; letter-spacing: 0.5px;">LAPORAN HASIL RANKING SISWA</h2>
                                    <h3 style="font-size: 13pt; color: #3b82f6; margin: 0 0 8px 0; font-weight: 600;">PERUSAHAAN: <?= strtoupper(addslashes($perusahaan)) ?></h3>
                                    <p style="font-size: 10pt; color: #64748b; margin: 0;">Tanggal Cetak: <?= date('d/m/Y') ?></p>
                                </div>
                            `);
                            
                            // Styling Tabel Khusus Cetak
                            var table = body.find('table');
                            table.css({
                                'border-collapse': 'collapse',
                                'width': '100%',
                                'margin-top': '10px'
                            });
                            
                            // Header Tabel Print
                            table.find('thead th').css({
                                'background-color': '#1e293b',
                                'color': '#ffffff',
                                'border': '1px solid #cbd5e1',
                                'padding': '12px 10px',
                                'font-size': '11pt',
                                'font-weight': '600',
                                'text-transform': 'uppercase',
                                'text-align': 'center'
                            });
                            
                            // Body Tabel Print
                            table.find('tbody td').css({
                                'border': '1px solid #cbd5e1',
                                'padding': '10px',
                                'font-size': '10pt',
                                'color': '#334155'
                            });
                            
                            // Alignment Kolom (No, NIS, Nilai, Rank -> Tengah)
                            table.find('tbody tr').each(function() {
                                $(this).children('td:eq(0), td:eq(2), td:eq(3), td:eq(4)').css('text-align', 'center');
                            });
                        }
                    },
                    {
                        extend: 'excel',
                        text: '📗 Excel',
                        title: 'DATA RANKING SISWA - PERUSAHAAN: <?= addslashes($perusahaan) ?>',
                        messageTop: 'Tanggal: <?= date('d/m/Y') ?>',
                        exportOptions: {
                            columns: ':visible'
                        }
                    },
                    {
                        extend: 'pdf',
                        text: '📄 PDF',
                        title: 'LAPORAN RANKING SISWA PENEMPATAN PKL',
                        filename: 'Ranking_Siswa_<?= addslashes($perusahaan) ?>_<?= date('Ymd') ?>',
                        orientation: 'portrait',
                        pageSize: 'A4',
                        exportOptions: {
                            columns: ':visible'
                        },
                        customize: function(doc) {
                            // Susun ulang content judul dengan struktur array
                            doc.content.splice(0, 1, {
                                stack: [
                                    { text: 'LAPORAN RANKING SISWA PENEMPATAN PKL', fontSize: 15, bold: true, alignment: 'center', color: '#1e293b' },
                                    { text: 'Perusahaan: <?= addslashes($perusahaan) ?>', fontSize: 11, alignment: 'center', color: '#3b82f6', margin: [0, 6, 0, 4] },
                                    { text: 'Tanggal Cetak: <?= date('d/m/Y') ?>', fontSize: 9, alignment: 'center', color: '#94a3b8' },
                                    { canvas: [{ type: 'line', x1: 0, y1: 4, x2: 515, y2: 4, lineWidth: 1, lineColor: '#e2e8f0' }], margin: [0, 10, 0, 0] }
                                ],
                                margin: [0, 0, 0, 14]
                            });

                            // Styling header tabel
                            doc.styles.tableHeader.fillColor = '#1e293b';
                            doc.styles.tableHeader.color = '#ffffff';
                            doc.styles.tableHeader.fontSize = 10;
                            doc.styles.tableHeader.bold = true;
                            doc.styles.tableHeader.alignment = 'center';

                            // Lebar kolom proporsional
                            doc.content[1].table.widths = ['8%', '42%', '20%', '18%', '12%'];

                            // Alignment data per kolom
                            var body = doc.content[1].table.body;
                            for (var i = 1; i < body.length; i++) {
                                body[i][0].alignment = 'center';  // No
                                body[i][1].alignment = 'left';    // Nama Siswa
                                body[i][2].alignment = 'center';  // NIS
                                body[i][3].alignment = 'center';  // Nilai Akhir
                                body[i][4].alignment = 'center';  // Ranking
                                // Zebra striping
                                if (i % 2 === 0) {
                                    for (var j = 0; j < body[i].length; j++) {
                                        body[i][j].fillColor = '#f8fafc';
                                    }
                                }
                            }

                            // Garis tabel
                            doc.content[1].layout = {
                                hLineColor: function(i) { return i === 1 ? '#1e293b' : '#e2e8f0'; },
                                vLineColor: function() { return '#e2e8f0'; },
                                hLineWidth: function(i) { return i === 1 ? 1.5 : 0.5; },
                                vLineWidth: function() { return 0.5; }
                            };

                            // Footer nomor halaman
                            doc.footer = function(page, pages) {
                                return {
                                    text: 'Halaman ' + page + ' dari ' + pages,
                                    alignment: 'center',
                                    fontSize: 8,
                                    color: '#94a3b8',
                                    margin: [0, 0, 0, 8]
                                };
                            };
                        }
                    },
                    {
                        extend: 'csv',
                        text: '📋 CSV'
                    },
                    {
                        extend: 'copy',
                        text: '📑 Copy'
                    }
                ],
                responsive: true,
                order: [[3, 'desc']],
                pageLength: 10,
                language: {
                    url: '//cdn.datatables.net/plug-ins/1.11.5/i18n/id.json'
                }
            });
        <?php 
            endforeach; 
        }
        ?>
        
        // Inisialisasi judul untuk perusahaan pertama
        var firstOption = document.getElementById("company-select").options[1];
        if (firstOption) {
            var firstCompanyName = firstOption.getAttribute("data-company-name");
            document.getElementById("print-company-title").textContent = "DATA RANKING SISWA - PERUSAHAAN: " + firstCompanyName;
        }
    });
    </script>
</body>
</html>     