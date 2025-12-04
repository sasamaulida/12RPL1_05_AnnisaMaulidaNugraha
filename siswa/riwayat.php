<?php
session_name('siswa_session');
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role']!='siswa'){ header('Location: ../login.php'); exit; }
include '../includes/db.php';
$username = $_SESSION['username'];
$u = mysqli_fetch_assoc(mysqli_query($conn, "SELECT id_siswa,nama,kelas,bulan_daftar FROM siswa WHERE username='".mysqli_real_escape_string($conn,$username)."' LIMIT 1"));
$id_siswa = (int)$u['id_siswa'];
$current = basename($_SERVER['PHP_SELF']);
$rows = mysqli_query($conn, "SELECT bulan, jumlah, status, tanggal_bayar, id_tagihan FROM tagihan WHERE id_siswa=$id_siswa ORDER BY id_tagihan DESC");
function find_bukti($id){
    $dir = dirname(__DIR__).DIRECTORY_SEPARATOR.'uploads';
    foreach (glob($dir.DIRECTORY_SEPARATOR.'bukti_'.$id.'.*') as $f){ return basename($f); }
    return '';
}
// Notifikasi navbar seperti di dashboard
$kelas = $u['kelas'] ?? '';
$__cnt_unpaid = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) c FROM tagihan WHERE id_siswa=".$id_siswa." AND status<>'Sudah Bayar'"));
$notif_pembayaran = (int)($__cnt_unpaid['c'] ?? 0);
$kelas = $u['kelas'] ?? '';
// Notifikasi pembelajaran: jadwal hari ini yang belum diabsen
if (function_exists('date_default_timezone_set')) { @date_default_timezone_set('Asia/Jakarta'); }
$today_en = date('l');
$map = ['Sunday'=>'Minggu','Monday'=>'Senin','Tuesday'=>'Selasa','Wednesday'=>'Rabu','Thursday'=>'Kamis','Friday'=>'Jumat','Saturday'=>'Sabtu'];
$today_id = isset($map[$today_en]) ? $map[$today_en] : $today_en;
$today_id_l = strtolower($today_id);
$today_en_l = strtolower($today_en);
$like_id = "%".$today_id_l."%";
$like_en = "%".$today_en_l."%";
$tanggal_hari_ini = date('Y-m-d');
$q_today = mysqli_query(
  $conn,
  "SELECT * FROM jadwal ".
  "WHERE kelas='".mysqli_real_escape_string($conn,$kelas)."' ".
  "AND (LOWER(hari) LIKE '".$like_id."' OR LOWER(hari) LIKE '".$like_en."') ".
  "ORDER BY jam_mulai"
);
$jadwal_rows_today = [];
if ($q_today && mysqli_num_rows($q_today)>0){
  while($r=mysqli_fetch_assoc($q_today)){ $jadwal_rows_today[]=$r; }
} else {
  $all = mysqli_query($conn, "SELECT * FROM jadwal WHERE kelas='".mysqli_real_escape_string($conn,$kelas)."' ORDER BY jam_mulai");
  if ($all){
    while($r=mysqli_fetch_assoc($all)){
      $h = strtolower(trim((string)($r['hari'] ?? '')));
      if ($h!=='' && (strpos($h,$today_id_l)!==false || strpos($h,$today_en_l)!==false)){
        $jadwal_rows_today[]=$r;
      }
    }
  }
}
$notif_pembelajaran = 0;
if (!empty($jadwal_rows_today)){
  $pending = 0;
  foreach ($jadwal_rows_today as $__j){
    $jid = (int)($__j['id_jadwal'] ?? 0);
    if ($jid>0){
      $qa = mysqli_query($conn, "SELECT 1 FROM absensi WHERE id_siswa=$id_siswa AND id_jadwal=$jid AND tanggal='".$tanggal_hari_ini."' LIMIT 1");
      if (!($qa && mysqli_num_rows($qa)>0)) { $pending++; }
    } else { $pending++; }
  }
  $notif_pembelajaran = $pending>0 ? $pending : 0;
}
?>

<!DOCTYPE html><html lang="id">
  <head>
    <meta charset="UTF-8">
    <title>Riwayat Pembayaran</title>
    <link rel="stylesheet" href="/BimbelKu/style.css?v=2">

    <style>
      body{
        font-family:Arial;
        margin:20px
      }
      .nav a{
        margin-right:12px;
        position:relative
      }
      table{
        border-collapse:collapse;
        width:100%
      }
      th,td{
        border:1px solid #e5e7eb;
        padding:8px;
        text-align:left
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
<body>

    <h2>Riwayat Pembayaran</h2>
    <div class="nav">
      <a href="dashboard.php" 
        class="<?php echo $current==='dashboard.php'?'active':''; ?>">
        Dashboard
      </a>
      
      <a href="Pembelajaran.php" 
        class="<?php echo $current==='Pembelajaran.php'?'active':''; ?>">
        Pembelajaran
        <?php if($notif_pembelajaran>0): ?>
          <span class="nbadge"><?php echo $notif_pembelajaran; ?></span>
        <?php endif; ?>
      </a>

      <a href="pembayaran.php" 
       class="<?php echo $current==='pembayaran.php'?'active':''; ?>">
       Pembayaran
       <?php if($notif_pembayaran>0): ?>
        <span class="nbadge"><?php echo $notif_pembayaran; ?></span>
      <?php endif; ?>
    </a>

      <a href="riwayat.php" 
        class="<?php echo $current==='riwayat.php'?'active':''; ?>">
        Riwayat Pembayaran
      </a>

      <a href="../logout.php" 
        class="<?php echo $current==='logout.php'?'active':''; ?>">
        Logout
      </a>
    </div>
    <div style="text-align:right;margin-top:12px">
      <a href="pembayaran_pdf.php" target="_blank" class="btn">Export PDF</a>
    </div>
<table>
  <thead>
    <tr>
      <th>Bulan</th>
      <th>Keterangan</th>
      <th>Jumlah</th>
      <th>Status</th>
      <th>Tanggal Bayar</th>
      <th>Bukti</th>
    </tr>
  </thead>
  <tbody>

  <?php while($r=mysqli_fetch_assoc($rows)): $b = find_bukti($r['id_tagihan']); $__bl = strtolower(trim($r['bulan'] ?? '')); $__bd = ucfirst(trim($u['bulan_daftar'] ?? '')); $__disp_bulan = ($__bl==='dp' && $__bd!=='')? $__bd : ($r['bulan'] ?? ''); $__ket = ($__bl==='dp'? 'DP' : ($__bl==='lunas'? 'Lunas' : 'Cicilan')); ?>
  <tr>
  <td><?php echo htmlspecialchars($__disp_bulan); ?></td>
  <td><?php echo htmlspecialchars($__ket); ?></td>
  <td><?php echo 'Rp '.number_format($r['jumlah'],2,',','.'); ?></td>
  <td>
    <?php if(($r['status'] ?? '')==='Sudah Bayar'): ?>
      <span class="badge badge-primary">Disetujui</span>
    <?php elseif($b): ?>
      <span class="badge badge-accent">Menunggu Verifikasi</span>
    <?php else: ?>
      <span class="badge badge-secondary">Belum Bayar</span>
    <?php endif; ?>
  </td>
  <td><?php echo htmlspecialchars($r['tanggal_bayar'] ?? ''); ?></td>
  <td><?php if($b): ?><a target="_blank" href="../uploads/<?php echo urlencode($b); ?>">Bukti</a><?php else: ?>-<?php endif; ?></td>

  </tr>

  <?php endwhile; ?>
</tbody></table>
</body></html>
