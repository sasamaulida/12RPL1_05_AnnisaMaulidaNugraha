<?php
session_name('admin_session');
session_start(); if (!isset($_SESSION['role']) || $_SESSION['role']!='admin'){ header('Location: ../login.php'); exit; }
include '../includes/db.php';
// Create table if not exists
mysqli_query($conn, "CREATE TABLE IF NOT EXISTS absensi (
  id_absensi INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  id_jadwal INT NOT NULL,
  id_siswa INT NOT NULL,
  tanggal DATE NOT NULL,
  status ENUM('Hadir','Tidak Hadir') DEFAULT 'Hadir',
  keterangan VARCHAR(255) DEFAULT NULL,
  UNIQUE KEY uniq_absen (id_jadwal,id_siswa,tanggal)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci");

$msg = '';
// Handle save attendance
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['save_absen'])){
  $tanggal = mysqli_real_escape_string($conn, $_POST['tanggal']);
  $id_jadwal = (int)$_POST['id_jadwal'];
  if (isset($_POST['status']) && is_array($_POST['status'])){
    foreach($_POST['status'] as $id_siswa => $st){
      $id_siswa = (int)$id_siswa; $st = ($st==='Hadir')? 'Hadir':'Tidak Hadir';
      // Upsert
      $exists = mysqli_query($conn, "SELECT id_absensi FROM absensi WHERE id_jadwal=$id_jadwal AND id_siswa=$id_siswa AND tanggal='$tanggal' LIMIT 1");
      if ($exists && mysqli_num_rows($exists)>0){
        mysqli_query($conn, "UPDATE absensi SET status='$st' WHERE id_jadwal=$id_jadwal AND id_siswa=$id_siswa AND tanggal='$tanggal'");
      } else {
        mysqli_query($conn, "INSERT INTO absensi(id_jadwal,id_siswa,tanggal,status) VALUES($id_jadwal,$id_siswa,'$tanggal','$st')");
      }
    }
    $msg = 'Absensi berhasil disimpan.';
  }
}

// Filters
$kelas = isset($_GET['kelas'])? mysqli_real_escape_string($conn, $_GET['kelas']) : '';
$tanggal = isset($_GET['tanggal'])? mysqli_real_escape_string($conn, $_GET['tanggal']) : date('Y-m-d');
$bulan = isset($_GET['bulan'])? mysqli_real_escape_string($conn, $_GET['bulan']) : date('Y-m');
$kelas_rs = mysqli_query($conn, "SELECT DISTINCT kelas FROM siswa WHERE kelas IS NOT NULL AND kelas<>'' ORDER BY kelas");
$jadwal_q = "SELECT * FROM jadwal".
            ($kelas!==''? " WHERE kelas='".$kelas."'" : '').
            " ORDER BY hari, jam_mulai";
$jadwal_rs = mysqli_query($conn, $jadwal_q);
$id_jadwal = isset($_GET['id_jadwal'])? (int)$_GET['id_jadwal'] : 0;

$siswa_rs = null; $absen_map = [];
if ($kelas!==''){
  $siswa_rs = mysqli_query($conn, "SELECT id_siswa,nama,kelas FROM siswa WHERE kelas='".$kelas."' ORDER BY nama");
}
if ($id_jadwal>0){
  $abs = mysqli_query($conn, "SELECT id_siswa,status FROM absensi WHERE id_jadwal=$id_jadwal AND tanggal='$tanggal'");
  while($a = mysqli_fetch_assoc($abs)){ $absen_map[(int)$a['id_siswa']] = $a['status']; }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Absensi</title>
  <link rel="stylesheet" href="/BimbelKu/style.css?v=2">
  
  <style>
    body{
    font-family:Arial;
    margin:20px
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
    .row>*{
        margin-right:8px;
        margin-bottom:6px
  }
  </style>
</head>
<body class="admin-page">

<h2>Absensi Siswa</h2>
<div>
  <a href="dashboard.php">Dashboard</a>
  <a href="siswa.php">Data Siswa</a>
  <a href="jadwal.php">Jadwal</a>
  <a href="nilai.php">Nilai</a>
  <a href="pembayaran.php">Verifikasi Pembayaran</a>
  <a href="pengingat.php">Pengingat</a>
  <a href="absensi.php">Absensi</a>
  <a href="laporan.php">Laporan</a>
  <a href="../logout.php">Logout</a>
</div>
<form method="get" class="row">
  <label>Kelas</label>
  <select name="kelas" onchange="this.form.submit()">
    <option value="">Pilih Kelas</option>
    <?php while($k = mysqli_fetch_assoc($kelas_rs)): ?>
      <option value="<?php echo htmlspecialchars($k['kelas']); ?>" <?php echo ($kelas===$k['kelas'])? 'selected':''; ?>><?php echo htmlspecialchars($k['kelas']); ?></option>
    <?php endwhile; ?>
  </select>
  <label>Tanggal</label>
  <input type="date" name="tanggal" value="<?php echo htmlspecialchars($tanggal); ?>">
  <label>Jadwal</label>
  <select name="id_jadwal">
    <option value="0">Pilih</option>
    <?php while($j = mysqli_fetch_assoc($jadwal_rs)): ?>
      <option value="<?php echo $j['id_jadwal']; ?>" <?php echo ($id_jadwal===$j['id_jadwal'])?'selected':''; ?>><?php echo htmlspecialchars($j['hari'].' '.$j['jam_mulai'].'-'.$j['jam_selesai'].' • '.$j['kelas'].' • '.$j['mata_pelajaran']); ?></option>
    <?php endwhile; ?>
  </select>
  <button type="submit">Terapkan</button>
</form>
<?php if($kelas!=='' && $id_jadwal>0): ?>
<form method="post">
  <input type="hidden" name="tanggal" value="<?php echo htmlspecialchars($tanggal); ?>">
  <input type="hidden" name="id_jadwal" value="<?php echo (int)$id_jadwal; ?>">
  <table>
    <thead><tr><th>Nama</th><th>Kelas</th><th>Status</th></tr></thead>
    <tbody>
      <?php if($siswa_rs && mysqli_num_rows($siswa_rs)>0): while($s= mysqli_fetch_assoc($siswa_rs)): $sid=(int)$s['id_siswa']; $st = isset($absen_map[$sid])? $absen_map[$sid] : 'Hadir'; ?>
      <tr>
        <td><?php echo htmlspecialchars($s['nama']); ?></td>
        <td><?php echo htmlspecialchars($s['kelas']); ?></td>
        <td>
          <label><input type="radio" name="status[<?php echo $sid; ?>]" value="Hadir" <?php echo ($st==='Hadir')?'checked':''; ?>> Hadir</label>
          <label style="margin-left:10px"><input type="radio" name="status[<?php echo $sid; ?>]" value="Tidak Hadir" <?php echo ($st==='Tidak Hadir')?'checked':''; ?>> Tidak Hadir</label>
        </td>
      </tr>
      <?php endwhile; else: ?>
      <tr><td colspan="3">Tidak ada siswa pada kelas ini.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
  <button type="submit" name="save_absen" value="1">Simpan Absensi</button>
</form>
<hr>
<?php
  // Rekap per bulan untuk kelas+jadwal
  $first_day = $bulan.'-01';
  $last_day = date('Y-m-t', strtotime($first_day));
  $rekap = [];
  if ($kelas!=='' && $id_jadwal>0){
    $rs = mysqli_query($conn,
      "SELECT s.id_siswa, s.nama,
              SUM(CASE WHEN a.status='Hadir' THEN 1 ELSE 0 END) AS hadir,
              SUM(CASE WHEN a.status='Tidak Hadir' THEN 1 ELSE 0 END) AS tidak
       FROM siswa s
       LEFT JOIN absensi a ON a.id_siswa=s.id_siswa AND a.id_jadwal=$id_jadwal AND a.tanggal BETWEEN '".$first_day."' AND '".$last_day."'
       WHERE s.kelas='".$kelas."'
       GROUP BY s.id_siswa, s.nama
       ORDER BY s.nama");
    if ($rs){ while($row = mysqli_fetch_assoc($rs)){ $rekap[] = $row; } }
  }
?>
<form method="get" class="row" style="margin-top:10px">
  <input type="hidden" name="kelas" value="<?php echo htmlspecialchars($kelas); ?>">
  <input type="hidden" name="id_jadwal" value="<?php echo (int)$id_jadwal; ?>">
  <label>Rekap Bulan</label>
  <input type="month" name="bulan" value="<?php echo htmlspecialchars($bulan); ?>">
  <button type="submit">Tampilkan Rekap</button>
  <div style="opacity:.7">Periode: <?php echo htmlspecialchars($first_day); ?> s/d <?php echo htmlspecialchars($last_day); ?></div>
</form>
<table style="margin-top:8px">
  <thead>
    <tr>
      <th>Nama</th>
      <th>Hadir</th>
      <th>Tidak Hadir</th>
      <th>% Hadir</th>
    </tr>
  </thead>
  <tbody>
    <?php if(count($rekap)>0): foreach($rekap as $r): $total = (int)$r['hadir'] + (int)$r['tidak']; $pct = $total>0? round($r['hadir']*100/$total,1):0; ?>
      <tr>
        <td>
          <?php echo htmlspecialchars($r['nama']); ?>
        </td>
        <td>
          <?php echo (int)$r['hadir']; ?>
        </td>
        <td>
          <?php echo (int)$r['tidak']; ?>
        </td>
        <td>
          <?php echo $pct; ?>%
        </td>
      </tr>
    <?php endforeach; else: ?>
      <tr><td colspan="4">Belum ada data rekap untuk periode ini.</td></tr>
    <?php endif; ?>
  </tbody>
</table>
<?php else: ?>
<p>Pilih kelas, tanggal, dan jadwal untuk melakukan absensi.</p>
<?php endif; ?>
</body></html>

