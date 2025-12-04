<?php
session_name('siswa_session');
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role']!='siswa'){ header('Location: ../login.php'); exit; }
include '../includes/db.php';

$username = $_SESSION['username'];
$u = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM siswa WHERE username='".mysqli_real_escape_string($conn,$username)."' LIMIT 1"));
if(!$u){ die('Akun tidak ditemukan'); }
$id_siswa = (int)$u['id_siswa'];
$kelas = $u['kelas'];

$bulan = isset($_GET['bulan'])? mysqli_real_escape_string($conn,$_GET['bulan']) : date('Y-m');
$first_of_month = $bulan.'-01';
$end_of_month = date('Y-m-t', strtotime($first_of_month));

// Cek apakah kolom tanggal_daftar ada
$col_exists = mysqli_fetch_assoc(mysqli_query($conn, "SELECT 1 AS x FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME='siswa' AND COLUMN_NAME='tanggal_daftar' LIMIT 1"));
$tanggal_mulai = null;
if ($col_exists){
  $tanggal_mulai = isset($u['tanggal_daftar']) && $u['tanggal_daftar']? $u['tanggal_daftar'] : null;
}
if (!$tanggal_mulai){
  $min_abs = mysqli_fetch_assoc(mysqli_query($conn, "SELECT MIN(tanggal) AS t FROM absensi WHERE id_siswa=$id_siswa"));
  $tanggal_mulai = $min_abs && $min_abs['t'] ? $min_abs['t'] : $first_of_month; // fallback
}
$periode_awal = max($first_of_month, $tanggal_mulai);
$periode_akhir = $end_of_month;

// Ambil rekap ringkas
$sum = mysqli_fetch_assoc(mysqli_query($conn, "SELECT 
  SUM(CASE WHEN status='Hadir' THEN 1 ELSE 0 END) AS hadir,
  SUM(CASE WHEN status='Tidak Hadir' THEN 1 ELSE 0 END) AS tidak
  FROM absensi WHERE id_siswa=$id_siswa AND tanggal BETWEEN '$periode_awal' AND '$periode_akhir'"));
$hadir_total = $sum? (int)$sum['hadir'] : 0;
$tidak_total = $sum? (int)$sum['tidak'] : 0;
$total = $hadir_total + $tidak_total;
$pct = $total>0? round($hadir_total*100/$total,1):0;

// Detail per hari & jadwal
$detail = mysqli_query($conn, "SELECT a.tanggal, j.mata_pelajaran, j.jam_mulai, j.jam_selesai, a.status
  FROM absensi a 
  LEFT JOIN jadwal j ON j.id_jadwal=a.id_jadwal
  WHERE a.id_siswa=$id_siswa AND a.tanggal BETWEEN '$periode_awal' AND '$periode_akhir'
  ORDER BY a.tanggal DESC, j.jam_mulai");
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Absensi Saya</title>
  <link rel="stylesheet" href="/BimbelKu/style.css?v=2">
</head>
<body>
  <h2>Absensi Saya</h2>
  <div class="nav">
    <a href="dashboard.php">
      Dashboard
    </a>
    <a href="jadwal.php">
      Jadwal
    </a>
    <a href="nilai.php">
      Nilai
    </a>
    <a href="pembayaran.php">
      Pembayaran
    </a>
    <a href="riwayat.php">
      Riwayat Pembayaran
    </a>
    <a href="materi.php">
      Materi Belajar
    </a>
    <a href="../logout.php">
      Logout
    </a>
  </div>

  <form method="get" style="margin:10px 0">
    <label>Bulan</label>
    <input type="month" name="bulan" value="<?php echo htmlspecialchars($bulan); ?>">
    <button type="submit">Terapkan</button>
    <div class="muted">
      Periode ditampilkan: 
      <?php echo htmlspecialchars($periode_awal); ?> 
      s/d 
      <?php echo htmlspecialchars($periode_akhir); ?> 
        (mulai dari tanggal daftar pertama kali tercatat)
    </div>
  </form>

  <div style="margin:10px 0">
    <strong>Ringkasan:</strong>
    <span class="badge hadir">Hadir: <?php echo $hadir_total; ?></span>
    <span class="badge tidak" style="margin-left:8px">Tidak Hadir: <?php echo $tidak_total; ?></span>
    <span style="margin-left:8px">Persentase Hadir: <strong><?php echo $pct; ?>%</strong></span>
  </div>

  <table>
    <thead>
      <tr>
        <th>Tanggal</th>
        <th>Jam</th>
        <th>Mata Pelajaran</th>
        <th>Status</th>
      </tr>
    </thead>
    <tbody>
      <?php if($detail && mysqli_num_rows($detail)>0): while($d=mysqli_fetch_assoc($detail)): ?>
      <tr>
        <td><?php echo htmlspecialchars($d['tanggal']); ?></td>
        <td><?php echo htmlspecialchars(substr($d['jam_mulai'],0,5).' - '.substr($d['jam_selesai'],0,5)); ?></td>
        <td><?php echo htmlspecialchars($d['mata_pelajaran']); ?></td>
        <td>
          <?php if($d['status']==='Hadir'): ?><span class="badge hadir">Hadir</span>
          <?php else: ?><span class="badge tidak">Tidak Hadir</span>
          <?php endif; ?>
        </td>
      </tr>
      <?php endwhile; else: ?>
      <tr><td colspan="4">Belum ada data absensi pada periode ini.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</body>
</html>
