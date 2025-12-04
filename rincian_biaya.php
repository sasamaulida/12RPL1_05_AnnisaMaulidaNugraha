<?php
require_once __DIR__.'/includes/db.php';

// Ambil data biaya per bulan dari DB (pakai SELECT * agar tahan perubahan kolom)
$sql = "SELECT * FROM biaya_bulan";
$res = mysqli_query($conn, $sql);
$biaya = [];
$db_error = '';
if ($res) {
  while($r = mysqli_fetch_assoc($res)){
    $raw = strtolower(trim($r['kode']));
    // Hilangkan spasi, tanda kurung, dan simbol lain agar konsisten: "april (2)" => "april2"
    $kode = preg_replace('/[^a-z0-9]+/','', $raw);
    $biaya[$kode] = $r;
  }
} else {
  $db_error = mysqli_error($conn);
}

// Urutan tampil (jika ada kode lain di DB, akan ditambahkan di akhir)
$order = ['april','mei','juni','juli','agustus','september','oktober','november','desember','januari','februari','maret','april2','mei2'];

// Label bulan dari kode
$bulan_label = [
  'januari'=>'Januari','februari'=>'Februari','maret'=>'Maret','april'=>'April','mei'=>'Mei','juni'=>'Juni','juli'=>'Juli','agustus'=>'Agustus','september'=>'September','oktober'=>'Oktober','november'=>'November','desember'=>'Desember',
  'april2'=>'April (2)','mei2'=>'Mei (2)'
];

function rupiah_fmt($n){ return number_format((int)$n,0,',','.'); }
function tenor_text_from_row($row){
  if (!empty($row['catatan'])) return $row['catatan'];
  $n = (int)$row['cicil_bulan'];
  $bulanan = rupiah_fmt($row['cicil_bulanan']);
  $last = isset($row['cicil_terakhir']) ? (int)$row['cicil_terakhir'] : 0;
  if ($n <= 0 && !$last) return '';
  if ($last > 0) {
    // Interpretasi: cicil_bulan = jumlah cicilan dengan nominal bulanan.
    // Jika ada cicil_terakhir, tampilkan tambahan "terakhir ... × 1 bulan" tanpa mengurangi n.
    return $bulanan.' × '.$n.' bulan, terakhir '.rupiah_fmt($last).' × 1 bulan';
  }
  return $bulanan.' × '.$n.' bulan';
}

// Siapkan data JS
$pricing_js = [
  '9-11' => [ 'new' => [] ]
];
foreach ($order as $k){
  if (!isset($biaya[$k])) continue;
  $row = $biaya[$k];
  $pricing_js['9-11']['new'][$k] = [
    'total' => (int)$row['total'],
    'dp'    => (int)$row['dp'],
    'tenor' => tenor_text_from_row($row),
    'lunas' => (string)$row['bulan_lunas']
  ];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rincian Biaya - BimbelKuu</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/BimbelKu/style.css">
    <style>
      /* Hilangkan gutter putih dari aturan global body:not(.login-page) */
      body:not(.login-page){
        padding: 0 !important;
        max-width: none !important;
        margin: 0 !important;
      }
      /* Cegah scroll horizontal dan matikan overlay global */
      body.rincian-page{ 
        overflow-x: hidden; 
      }
      body.rincian-page::before{ 
        display: none !important; 
      }
      
      /* Background dengan gradient */
      body.rincian-page {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 50%, #f093fb 100%);
        background-attachment: scroll;
        min-height: 100vh;
        position: relative;
      }
      
      /* Floating Background Elements */
      .floating-elements {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        pointer-events: none;
        z-index: 0;
        overflow: hidden;
        will-change: transform;
      }
      
      .floating-icon {
        position: absolute;
        font-size: 4rem;
        color: rgba(255, 255, 255, 0.1);
        animation: float 20s infinite ease-in-out;
        will-change: transform, opacity;
        transform: translateZ(0);
      }
      
      .floating-icon:nth-child(1) {
        top: 10%;
        left: 10%;
        animation-delay: 0s;
      }
      
      .floating-icon:nth-child(2) {
        top: 60%;
        right: 15%;
        animation-delay: 5s;
      }
      
      .floating-icon:nth-child(3) {
        bottom: 20%;
        left: 20%;
        animation-delay: 10s;
      }
      
      .floating-icon:nth-child(4) {
        top: 30%;
        right: 30%;
        animation-delay: 15s;
      }
      
      @keyframes float {
        0%, 100% {
          transform: translate3d(0, 0, 0) rotate(0deg);
          opacity: 0.15;
        }
        50% {
          transform: translate3d(30px, -30px, 0) rotate(180deg);
          opacity: 0.3;
        }
      }
      
      /* Optimasi performa - nonaktifkan animasi saat scroll */
      @media (prefers-reduced-motion: reduce) {
        .floating-icon {
          animation: none;
        }
      }
      
      /* Header Styles */
      .header {
        position: sticky;
        top: 0;
        z-index: 1000;
        background: rgba(255, 255, 255, 0.95);
        backdrop-filter: blur(10px) saturate(180%);
        -webkit-backdrop-filter: blur(10px) saturate(180%);
        box-shadow: 0 2px 20px rgba(0, 0, 0, 0.08);
        border: none !important;
        border-bottom: none !important;
        will-change: transform;
        transform: translateZ(0);
      }
      
      .header-content {
        max-width: 1400px;
        margin: 0 auto;
        padding: 1rem 2rem;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 1rem;
      }
      
      .logo-section {
        display: flex;
        align-items: center;
        gap: 1rem;
      }
      
      .logo {
        width: 210px;
        height: auto;
        display: flex;
        align-items: center;
        justify-content: flex-start;
        border-radius: 18px;
        overflow: hidden;
      }

      .logo img {
        display: block;
        width: 100%;
        height: auto;
      }
      
      .brand-text h1 {
        margin: 0;
        font-size: 1.8rem;
        font-weight: 700;
        color: #4c1d95;
        background: none;
        -webkit-text-fill-color: #4c1d95;
      }
      
      .action-buttons {
        display: flex;
        gap: 1rem;
        flex-wrap: wrap;
      }
      
      .back-btn {
        padding: 0.75rem 1.5rem;
        background: linear-gradient(135deg, #667eea, #764ba2);
        color: white;
        text-decoration: none;
        border-radius: 30px;
        font-weight: 600;
        font-size: 0.95rem;
        transition: all 0.3s;
        display: flex;
        align-items: center;
        gap: 0.5rem;
        box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
        border: none;
      }
      
      .back-btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(102, 126, 234, 0.5);
        background: linear-gradient(135deg, #764ba2, #667eea);
      }
      
      .back-btn:first-of-type {
        background: linear-gradient(135deg, #667eea, #764ba2);
      }
      
      .back-btn:last-of-type {
        background: linear-gradient(135deg, rgba(102, 126, 234, 0.8), rgba(118, 75, 162, 0.8));
      }
      
      /* Main Content */
      .main-content {
        position: relative;
        z-index: 1;
        padding: 2rem 0;
        transform: translateZ(0);
        will-change: scroll-position;
      }
      
      .main-content .container {
        max-width: 1400px;
        margin: 0 auto;
        padding: 0 2rem;
        position: relative;
        z-index: 1;
        background: transparent !important;
      }
      
      /* Page Title */
      .page-title {
        text-align: center;
        margin-bottom: 3rem;
        padding: 1rem 0;
        position: relative;
        z-index: 1;
        background: transparent !important;
        border: none !important;
        box-shadow: none !important;
        backdrop-filter: none !important;
      }
      
      .page-title h1 {
        font-size: 3rem;
        font-weight: 800;
        color: white;
        margin-bottom: 1rem;
        text-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
        letter-spacing: -0.5px;
        background: transparent !important;
        padding: 0;
        border: none !important;
        box-shadow: none !important;
      }
      
      .page-title p {
        font-size: 1.25rem;
        color: rgba(255, 255, 255, 0.98);
        text-shadow: 0 2px 10px rgba(0, 0, 0, 0.2);
        font-weight: 400;
        background: transparent !important;
        padding: 0;
        border: none !important;
        box-shadow: none !important;
      }
      
      /* Pricing Section */
      .pricing-section {
        margin-bottom: 3rem;
      }
      
      .pricing-card {
        background: #ffffff;
        border-radius: 24px;
        box-shadow: 0 10px 40px rgba(0, 0, 0, 0.15);
        overflow: hidden;
        border: none;
        transition: transform 0.3s ease, box-shadow 0.3s ease;
        margin: 0 auto;
        max-width: 1200px;
        will-change: transform;
        transform: translateZ(0);
      }
      
      .pricing-card:hover {
        box-shadow: 0 15px 50px rgba(0, 0, 0, 0.2);
        transform: translateY(-3px) translateZ(0);
      }
      
      .card-header {
        background: #ffffff;
        color: #1f2937;
        padding: 2.5rem 2rem 2rem;
        text-align: center;
        position: relative;
        border: none !important;
      }
      
      .card-header::after {
        display: none !important;
      }
      
      .card-header::before {
        display: none !important;
      }
      
      .student-badge {
        display: inline-block;
        background: linear-gradient(135deg, #a78bfa 0%, #8b5cf6 50%, #7c3aed 100%);
        padding: 0.6rem 1.8rem;
        border-radius: 30px;
        font-size: 0.8rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 2px;
        margin-bottom: 1.2rem;
        border: none;
        box-shadow: 0 4px 12px rgba(139, 92, 246, 0.3);
        color: white;
      }
      
      .card-title {
        font-size: 2.2rem;
        font-weight: 800;
        margin: 0.5rem 0 0.75rem;
        color: #1f2937;
        letter-spacing: -0.5px;
        text-shadow: none;
        background: none;
        -webkit-text-fill-color: #1f2937;
        filter: none;
      }
      
      .card-subtitle {
        font-size: 1.05rem;
        margin: 0;
        color: #6b7280;
        text-shadow: none;
        font-weight: 400;
      }
      
      /* Table Container */
      .table-container {
        overflow-x: auto;
        padding: 2rem 1.5rem;
      }
      
      .pricing-table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0;
        background: transparent;
      }
      
      .pricing-table thead {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
      }
      
      .pricing-table th {
        padding: 1.3rem 1.2rem;
        text-align: left;
        font-weight: 700;
        font-size: 0.85rem;
        text-transform: uppercase;
        letter-spacing: 1px;
        border: none;
        color: white;
      }
      
      .pricing-table th:first-child {
        border-top-left-radius: 0;
      }
      
      .pricing-table th:last-child {
        border-top-right-radius: 0;
      }
      
      .pricing-table tbody tr {
        border-bottom: 1px solid #e5e7eb;
        transition: background-color 0.2s ease;
        background: white;
      }
      
      .pricing-table tbody tr:hover {
        background: #f9fafb;
      }
      
      .pricing-table tbody tr:last-child {
        border-bottom: none;
      }
      
      .pricing-table td {
        padding: 1.2rem;
        color: #1f2937;
        border: none;
        font-size: 0.95rem;
      }
      
      .month-cell {
        font-weight: 700;
        color: #4c1d95;
        font-size: 1rem;
      }
      
      .price-cell {
        font-weight: 700;
        color: #059669;
        font-size: 1.15rem;
      }
      
      .dp-cell {
        font-weight: 700;
        color: #d97706;
        font-size: 1.05rem;
      }
      
      .tenor-cell {
        color: #6b7280;
        font-size: 0.95rem;
        line-height: 1.5;
      }
      
      .lunas-cell {
        color: #dc2626;
        font-weight: 700;
        font-size: 1rem;
      }
      
      /* Calculator Section */
      .calculator-section {
        background: #ffffff;
        border-radius: var(--radius-lg);
        padding: 2.5rem;
        box-shadow: 0 10px 40px rgba(0, 0, 0, 0.15);
        border: none;
        margin-bottom: 3rem;
        transform: translateZ(0);
      }
      
      .calculator-title {
        font-size: 1.8rem;
        font-weight: 700;
        color: var(--primary-color);
        margin-bottom: 2rem;
        display: flex;
        align-items: center;
        gap: 1rem;
        background: linear-gradient(135deg, var(--primary-color), var(--primary-lighter));
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
      }
      
      .calculator-title i {
        color: var(--primary-lighter);
        -webkit-text-fill-color: var(--primary-lighter);
      }
      
      .calculator-form {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 1.5rem;
        margin-bottom: 2rem;
        background: transparent;
        padding: 0;
        box-shadow: none;
        border: none;
      }
      
      .calculator-form:hover {
        box-shadow: none;
      }
      
      .form-group {
        display: flex;
        flex-direction: column;
        gap: 0.5rem;
      }
      
      .form-group label {
        font-weight: 600;
        color: var(--text-primary);
        font-size: 0.95rem;
      }
      
      .form-group select {
        padding: 0.875rem 1rem;
        border: 1px solid #eaf1ff;
        border-radius: var(--radius-md);
        font-size: 1rem;
        background: white;
        color: var(--text-primary);
        transition: all 0.3s ease;
      }
      
      .form-group select:focus {
        outline: none;
        border-color: var(--primary-lighter);
        box-shadow: 0 0 0 3px rgba(74, 144, 226, 0.1);
      }
      
      .calculate-btn {
        padding: 1rem 2rem;
        background: linear-gradient(135deg, var(--primary-color), var(--primary-light));
        color: white;
        border: none;
        border-radius: var(--radius-md);
        font-size: 1.1rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s ease;
        box-shadow: var(--shadow-md);
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 0.5rem;
        grid-column: 1 / -1;
      }
      
      .calculate-btn:hover {
        transform: translateY(-3px);
        box-shadow: var(--shadow-xl), 0 0 25px rgba(74, 144, 226, 0.4);
        background: linear-gradient(135deg, var(--primary-light), var(--primary-lighter));
      }
      
      /* Result Card */
      .result-card {
        background: linear-gradient(135deg, rgba(74, 144, 226, 0.1), rgba(30, 60, 114, 0.05));
        border-radius: var(--radius-lg);
        padding: 2rem;
        border: 2px solid var(--primary-lighter);
        opacity: 0;
        transform: translateY(20px);
        transition: all 0.5s ease;
        display: none;
      }
      
      .result-card.show {
        display: block;
        opacity: 1;
        transform: translateY(0);
      }
      
      .result-title {
        font-size: 1.5rem;
        font-weight: 700;
        color: var(--primary-color);
        margin-bottom: 1.5rem;
        text-align: center;
      }
      
      .result-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 1rem;
        background: white;
        border-radius: var(--radius-md);
        margin-bottom: 0.75rem;
        box-shadow: var(--shadow-sm);
      }
      
      .result-item:last-child {
        margin-bottom: 0;
      }
      
      .result-item span:first-child {
        font-weight: 600;
        color: var(--text-primary);
      }
      
      .result-item span:last-child {
        font-weight: 700;
        color: var(--primary-color);
        font-size: 1.1rem;
      }
      
      /* Note Section */
      .note-section {
        background: #ffffff;
        border-radius: var(--radius-lg);
        padding: 2rem;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
        border: none;
        border-left: 4px solid var(--warning-color);
        transform: translateZ(0);
      }
      
      .note-title {
        font-size: 1.3rem;
        font-weight: 700;
        color: var(--primary-color);
        margin-bottom: 1rem;
        display: flex;
        align-items: center;
        gap: 0.75rem;
      }
      
      .note-title i {
        color: var(--warning-color);
      }
      
      .note-text {
        color: var(--text-primary);
        line-height: 1.8;
        font-size: 1rem;
      }
      
      .note-text strong {
        color: var(--accent-color);
        font-weight: 700;
      }
      
      /* Responsive Design */
      @media (max-width: 768px) {
        .header-content {
          padding: 1rem;
          flex-direction: column;
          align-items: flex-start;
        }
        
        .action-buttons {
          width: 100%;
          justify-content: flex-start;
        }
        
        .main-content .container {
          padding: 0 1rem;
        }
        
        .page-title h1 {
          font-size: 1.8rem;
        }
        
        .page-title p {
          font-size: 1rem;
        }
        
        .card-title {
          font-size: 1.5rem;
        }
        
        .calculator-section {
          padding: 1.5rem;
        }
        
        .calculator-title {
          font-size: 1.5rem;
        }
        
        .calculator-form {
          grid-template-columns: 1fr;
        }
        
        .table-container {
          padding: 1rem;
        }
        
        .pricing-table {
          font-size: 0.9rem;
        }
        
        .pricing-table th,
        .pricing-table td {
          padding: 0.75rem 0.5rem;
        }
      }
      
      @media (max-width: 480px) {
        .brand-text h1 {
          font-size: 1.4rem;
        }
        
        .back-btn {
          padding: 0.6rem 1.2rem;
          font-size: 0.9rem;
        }
        
        .page-title h1 {
          font-size: 1.5rem;
        }
        
        .calculator-section {
          padding: 1rem;
        }
        
        .result-card {
          padding: 1.5rem;
        }
        
        .result-item {
          flex-direction: column;
          align-items: flex-start;
          gap: 0.5rem;
        }
      }
    </style>
    </head>
<body class="rincian-page">
    <!-- Floating Background Elements -->
    <div class="floating-elements">
        <i class="fas fa-book floating-icon"></i>
        <i class="fas fa-graduation-cap floating-icon"></i>
        <i class="fas fa-calculator floating-icon"></i>
        <i class="fas fa-pencil-alt floating-icon"></i>
    </div>

    <!-- Header -->
    <header class="header">
        <div class="header-content">
            <div class="logo-section">
                <div class="logo">
                    <img src="/BimbelKu/assets/logo-alphapro.png" alt="AlphaPro" loading="lazy">
                </div>
            </div>
            <div class="action-buttons">
                <a href="register.php" class="back-btn">
                    <i class="fas fa-user-plus"></i>
                    Daftar Sekarang
                </a>
                <a href="info_bimbel.php" class="back-btn">
                    <i class="fas fa-arrow-left"></i>
                    Kembali ke Beranda
                </a>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="main-content">
        <div class="container">
            <?php if(isset($_GET['debug'])): ?>
              <div style="background:#fff3cd;border:1px solid #ffeeba;color:#856404;padding:8px 12px;border-radius:8px;margin-bottom:12px">
                Debug: rows=<?php echo count($biaya); ?><?php if($db_error){ echo ' | db_error: '.htmlspecialchars($db_error); } ?>
              </div>
            <?php endif; ?>
            <div class="page-title">
                <h1>Rincian Biaya Kelas 9 SMP, 10 SMA, 11 SMA, 12 SMA</h1>
                <p>Pilih paket yang sesuai dengan kebutuhan belajar Anda</p>
            </div>

            <!-- Pricing Cards -->
            <div class="pricing-section">
                <!-- Siswa Baru -->
                <div class="pricing-card">
                    <div class="card-header">
                        <div class="student-badge">SISWA BARU</div>
                        <h2 class="card-title">Paket Siswa Baru</h2>
                        <p class="card-subtitle">Untuk siswa yang baru mendaftar</p>
                    </div>
                    <div class="table-container">
                        <table class="pricing-table">
                            <thead>
                                <tr>
                                    <th>Bulan</th>
                                    <th>Total Biaya</th>
                                    <th>DP Awal</th>
                                    <th>Tenor Pembayaran</th>
                                    <th>Bulan Lunas</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                  $rendered = [];
                                  foreach($order as $kode){
                                    if(!isset($biaya[$kode])) continue;
                                    $r=$biaya[$kode];
                                    $rendered[$kode]=true;
                                ?>
                                    <tr>
                                        <td class="month-cell"><?php echo htmlspecialchars($bulan_label[$kode] ?? ucfirst($kode)); ?></td>
                                        <td class="price-cell">Rp <?php echo rupiah_fmt($r['total']); ?></td>
                                        <td class="dp-cell">Rp <?php echo rupiah_fmt($r['dp']); ?></td>
                                        <td class="tenor-cell"><?php echo htmlspecialchars(tenor_text_from_row($r)); ?></td>
                                        <td class="lunas-cell"><?php echo htmlspecialchars($r['bulan_lunas']); ?></td>
                                    </tr>
                                <?php }
                                  // Tampilkan sisa data yang kodenya tidak ada di $order
                                  foreach($biaya as $k=>$r){ if(isset($rendered[$k])) continue; ?>
                                    <tr>
                                        <td class="month-cell"><?php echo htmlspecialchars($bulan_label[$k] ?? ucfirst($k)); ?></td>
                                        <td class="price-cell">Rp <?php echo rupiah_fmt($r['total']); ?></td>
                                        <td class="dp-cell">Rp <?php echo rupiah_fmt($r['dp']); ?></td>
                                        <td class="tenor-cell"><?php echo htmlspecialchars(tenor_text_from_row($r)); ?></td>
                                        <td class="lunas-cell"><?php echo htmlspecialchars($r['bulan_lunas']); ?></td>
                                    </tr>
                                <?php }
                                  if (empty($biaya)) { ?>
                                    <tr><td colspan="5" class="tenor-cell">Data biaya_bulan kosong. Pastikan tabel sudah terisi.</td></tr>
                                <?php } ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>


            <!-- Calculator Section -->
            <div class="calculator-section">
                <h2 class="calculator-title">
                    <i class="fas fa-calculator"></i>
                    Kalkulator Biaya
                </h2>
                <form class="calculator-form" id="calculatorForm">
                    <div class="form-group">
                        <label for="studentClass">Kelas</label>
                        <select id="studentClass" name="studentClass">
                            <option value="9-11">Kelas 9 SMP, 10 SMA, 11 SMA, 12 SMA</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="studentType">Tipe Siswa</label>
                        <select id="studentType" name="studentType">
                            <option value="new">Siswa Baru</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="enrollmentMonth">Bulan Pendaftaran</label>
                        <select id="enrollmentMonth" name="enrollmentMonth">
                            <option value="april">April</option>
                            <option value="mei">Mei</option>
                            <option value="juni">Juni</option>
                            <option value="juli">Juli</option>
                            <option value="agustus">Agustus</option>
                            <option value="september">September</option>
                            <option value="oktober">Oktober</option>
                            <option value="november">November</option>
                            <option value="desember">Desember</option>
                            <option value="januari">Januari</option>
                            <option value="februari">Februari</option>
                            <option value="maret">Maret</option>
                            <option value="april2">April (2)</option>
                            <option value="mei2">Mei (2)</option>
                        </select>
                    </div>
                    <button type="button" class="calculate-btn" onclick="calculateCost()">
                        <i class="fas fa-calculator"></i>
                        Hitung Biaya
                    </button>
                </form>
                <div class="result-card" id="resultCard">
                    <div class="result-title">Rincian Biaya Anda</div>
                    <div class="result-item">
                        <span>Total Biaya:</span>
                        <span id="totalCost">-</span>
                    </div>
                    <div class="result-item">
                        <span>DP Awal:</span>
                        <span id="downPayment">-</span>
                    </div>
                    <div class="result-item">
                        <span>Cicilan per Bulan:</span>
                        <span id="monthlyPayment">-</span>
                    </div>
                    <div class="result-item">
                        <span>Bulan Lunas:</span>
                        <span id="completionMonth">-</span>
                    </div>
                </div>
            </div>

            <!-- Note Section -->
            <div class="note-section">
                <div class="note-title">
                    <i class="fas fa-info-circle"></i>
                    Catatan Penting
                </div>
                <div class="note-text">
                    <strong>1. HARGA SUDAH TERMASUK PENDAFTARAN</strong><br>
                    Semua harga yang tertera sudah termasuk biaya pendaftaran dan tidak ada biaya tambahan lainnya.
                </div>
            </div>
        </div>
    </main>

    <script>
        // Pricing data dari DB (sinkron dengan tabel biaya_bulan)
        const pricingData = <?php echo json_encode($pricing_js, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES); ?>;

        function formatCurrency(amount) {
            return new Intl.NumberFormat('id-ID', {
                style: 'currency',
                currency: 'IDR',
                minimumFractionDigits: 0
            }).format(amount);
        }

        function calculateCost() {
            const studentClass = document.getElementById('studentClass').value;
            const studentType = document.getElementById('studentType').value;
            const enrollmentMonth = document.getElementById('enrollmentMonth').value;
            
            const data = pricingData[studentClass][studentType][enrollmentMonth];
            
            if (data) {
                document.getElementById('totalCost').textContent = formatCurrency(data.total);
                document.getElementById('downPayment').textContent = formatCurrency(data.dp);
                document.getElementById('monthlyPayment').textContent = data.tenor;
                document.getElementById('completionMonth').textContent = data.lunas;
                
                document.getElementById('resultCard').classList.add('show');
            }
        }

        // Smooth scrolling for navigation
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });

        // Add scroll effect to header (optimized with requestAnimationFrame)
        let ticking = false;
        const header = document.querySelector('.header');
        
        function updateHeader() {
            if (window.scrollY > 100) {
                header.style.background = 'rgba(255, 255, 255, 0.98)';
            } else {
                header.style.background = 'rgba(255, 255, 255, 0.95)';
            }
            ticking = false;
        }
        
        window.addEventListener('scroll', function() {
            if (!ticking) {
                window.requestAnimationFrame(updateHeader);
                ticking = true;
            }
        }, { passive: true });
    </script>
</body>
</html>
