<?php
session_name('siswa_session');
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role']!='siswa'){ header('Location: ../login.php'); exit; }
include '../includes/db.php';
$username = $_SESSION['username'];
$u = mysqli_fetch_assoc(mysqli_query($conn, "SELECT id_siswa,nama FROM siswa WHERE username='".mysqli_real_escape_string($conn,$username)."' LIMIT 1"));
$id_siswa = (int)$u['id_siswa'];
if (isset($_GET['read'])){
  $id=(int)$_GET['read'];
  mysqli_query($conn, "UPDATE pengingat SET status_baca='Dibaca' WHERE id_pengingat=$id AND id_siswa=$id_siswa");
  header('Location: notifikasi.php'); exit;
}
$rs = mysqli_query($conn, "SELECT p.*, t.bulan FROM pengingat p LEFT JOIN tagihan t ON t.id_tagihan=p.id_tagihan WHERE p.id_siswa=$id_siswa ORDER BY p.created_at DESC");
?>
<!DOCTYPE html><html lang="id">
  <head>
    <meta charset="UTF-8">
    <title>Notifikasi</title>
    <link rel="stylesheet" href="/BimbelKu/style.css?v=2"><style>body{font-family:Arial;margin:20px}table{border-collapse:collapse;width:100%}th,td{border:1px solid #e5e7eb;padding:8px;text-align:left} .badge{padding:2px 6px;border-radius:6px;background:#eef}</style>
  </head>
  
  <body>
    <h2>Notifikasi Pembayaran</h2>
    <div>
    <a href="dashboard.php">Dashboard</a>
    <a href="jadwal.php">Jadwal</a>
    <a href="nilai.php">Nilai</a>
    <a href="pembayaran.php">Pembayaran</a>
    <a href="riwayat.php">Riwayat Pembayaran</a>
    <a href="materi.php">Materi Belajar</a>
    <a href="notifikasi.php">Notifikasi</a>
    <a href="../logout.php">Logout</a>

  </div>
  <table>
  <thead>
    <tr>
      <th>Waktu</th>
      <th>Judul</th>
      <th>Pesan</th>
      <th>Tagihan</th>
      <th>Status</th>
      <th>Aksi</th>
    </tr>
  </thead>
  <tbody>
    <?php while($p=mysqli_fetch_assoc($rs)): ?>
    <tr>
      <td><?php echo htmlspecialchars($p['created_at']); ?></td>
      <td><?php echo htmlspecialchars($p['judul']); ?></td>
      <td><?php echo nl2br(htmlspecialchars($p['pesan'])); ?></td>
      <td><?php echo htmlspecialchars($p['bulan']?:'-'); ?></td>
      <td><?php echo htmlspecialchars($p['status_baca']); ?></td>
      <td>
        <?php if ($p['status_baca']!=='Dibaca'): ?>
          <a href="notifikasi.php?read=<?php echo $p['id_pengingat']; ?>">Tandai Dibaca</a>
        <?php else: ?> - <?php endif; ?>
      </td>
    </tr>
    <?php endwhile; ?>
  </tbody>
</table>
</body></html>
