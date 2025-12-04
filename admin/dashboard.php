<?php
session_name('admin_session');
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header('Location: ../login.php');
    exit;
}
include '../includes/db.php';
$current = basename($_SERVER['PHP_SELF']);
$pending_uploads = 0;
// Hitung jumlah bukti pembayaran yang sudah diupload namun belum disetujui
function count_pending_uploads_dashboard($conn){
    $dir = dirname(__DIR__).DIRECTORY_SEPARATOR.'uploads';
    $count = 0;
    $rs = mysqli_query($conn, "SELECT id_tagihan, status FROM tagihan");
    if ($rs){
        while($r = mysqli_fetch_assoc($rs)){
            if ($r['status']==='Sudah Bayar') continue;
            foreach (glob($dir.DIRECTORY_SEPARATOR.'bukti_'.((int)$r['id_tagihan']).'.*') as $f){ $count++; break; }
        }
    }
    return $count;
}
$pending_uploads = count_pending_uploads_dashboard($conn);
// Nonaktifkan notifikasi pembelajaran pada dashboard admin
$notif_pembelajaran = 0;
$total_siswa = 0;
$total_tagihan = 0.0;
$sudah = 0;
$belum = 0;
$r1 = mysqli_query($conn, "SELECT COUNT(*) c FROM siswa");
if ($r1) { $total_siswa = (int)mysqli_fetch_assoc($r1)['c']; }
$r2 = mysqli_query($conn, "SELECT COALESCE(SUM(jumlah),0) s FROM tagihan");
if ($r2) { $total_tagihan = (float)mysqli_fetch_assoc($r2)['s']; }
$r3 = mysqli_query($conn, "SELECT status, COUNT(*) c FROM tagihan GROUP BY status");
if ($r3) { while($row = mysqli_fetch_assoc($r3)){ if ($row['status']==='Sudah Bayar'){ $sudah=$row['c']; } else { $belum=$row['c']; } } }
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Dashboard Admin</title>
    <link rel="stylesheet" href="/BimbelKu/style.css?v=2">
    <style>
        /* Theme ungu khusus dashboard admin */
        body {
            font-family: Arial, sans-serif;
            margin: 20px;
            background: linear-gradient(135deg, #8b4f8d 0%, #ad6eaf 50%, #c68cc8 100%);
        }

        h2 {
            color: #e3c341;
        }

        .nav a {
            margin-right: 12px;
            position: relative;
        }

        .nav a.active {
            background: linear-gradient(135deg, #ad6eaf, #c68cc8);
            color: #ffffff;
        }

        .nav a:hover {
            background: rgba(173, 110, 175, 0.1);
            color: #8b4f8d;
        }

        .cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 16px;
            margin-top: 16px;
        }

        .card {
            border: 1px solid #e5e7eb;
            border-radius: 10px;
            padding: 16px;
            background: #ffffff;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.08);
        }

        .badge{
            display:inline-block;
            min-width:18px;
            padding:2px 6px;
            border-radius:12px;
            background:#ef4444;
            color:#fff;
            font-size:12px;
            text-align:center;
            margin-left:6px
        }

        .nbadge{
            position:relative;
            top:-8px;
            left:4px;
            display:inline-block;
            min-width:16px;
            height:16px;
            line-height:16px;
            padding:0 5px;
            border-radius:10px;
            background:#ef4444;
            color:#fff;
            font-size:11px;
            text-align:center
        }
    </style>
</head>

<body class="admin-page">
    <h2>Selamat Datang, Admin <?php echo $_SESSION['username']; ?>!</h2>
    <div class="nav">
        <a href="dashboard.php" 
            class="<?php echo $current==='dashboard.php'?'active':''; ?>">
            Dashboard
        </a>
        <a href="kelola_data.php" 
            class="<?php echo $current==='kelola_data.php'?'active':''; ?>">
            Kelola Data
        </a>
        <a href="pembelajaran.php" 
            class="<?php echo $current==='pembelajaran.php'?'active':''; ?>">
            Pembelajaran
        </a>
        <a href="pembayaran.php" 
            class="<?php echo $current==='pembayaran.php'?'active':''; ?>">
            Pembayaran
            <?php if($pending_uploads>0): ?>
                <span class="nbadge"><?php echo $pending_uploads; ?></span>
            <?php endif; ?>
        </a>
        <a href="laporan.php" 
            class="<?php echo $current==='laporan.php'?'active':''; ?>">
            Laporan
        </a>
        <a href="../logout.php" 
            class="<?php echo $current==='logout.php'?'active':''; ?>">
            Logout
        </a>
    </div>

    <div class="cards">
        <div class="card">
            <div>Total Siswa</div>
            <div><strong><?php echo $total_siswa; ?></strong></div>
        </div>
        <div class="card">
            <div>Total Tagihan</div><div><strong>Rp <?php echo number_format($total_tagihan, 2, ',', '.'); ?></strong></div>
        </div>
        <div class="card">
            <div>Sudah Bayar</div><div><strong><?php echo $sudah; ?></strong></div>
        </div>
        <div class="card">
            <div>Belum Bayar</div><div><strong><?php echo $belum; ?></strong></div>
        </div>
        <div class="card">
            <div>Upload Menunggu Verifikasi</div><div><strong><?php echo $pending_uploads; ?></strong></div>
        </div>
    </div>
</body>
</html>
