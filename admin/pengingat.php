<?php
session_name('admin_session');
session_start(); if (!isset($_SESSION['role']) || $_SESSION['role']!='admin'){ header('Location: ../login.php'); exit; }
include '../includes/db.php';
// Ensure table exists
mysqli_query($conn, "CREATE TABLE IF NOT EXISTS pengingat (
  id_pengingat INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  id_siswa INT NOT NULL,
  id_tagihan INT DEFAULT NULL,
  judul VARCHAR(100) NOT NULL,
  pesan TEXT,
  status_kirim ENUM('Draf','Terkirim') DEFAULT 'Terkirim',
  status_baca ENUM('Belum Dibaca','Dibaca') DEFAULT 'Belum Dibaca',
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci");

$msg = '';
if (isset($_GET['delete'])){
    $id=(int)$_GET['delete'];
    mysqli_query($conn, "DELETE FROM pengingat WHERE id_pengingat=$id");
    header('Location: pengingat.php'); exit;
}
if ($_SERVER['REQUEST_METHOD']==='POST'){
    $id_siswa = (int)$_POST['id_siswa'];
    $id_tagihan = isset($_POST['id_tagihan']) && $_POST['id_tagihan']!=='' ? (int)$_POST['id_tagihan'] : 'NULL';
    $judul = mysqli_real_escape_string($conn, $_POST['judul']);
    $pesan = mysqli_real_escape_string($conn, $_POST['pesan']);
    $status_kirim = isset($_POST['status_kirim']) && $_POST['status_kirim']==='Draf' ? 'Draf' : 'Terkirim';
    mysqli_query($conn, "INSERT INTO pengingat(id_siswa,id_tagihan,judul,pesan,status_kirim) VALUES($id_siswa,$id_tagihan,'$judul','$pesan','$status_kirim')");
    header('Location: pengingat.php'); exit;
}
$siswa = mysqli_query($conn, "SELECT id_siswa,nama,kelas FROM siswa ORDER BY nama");
$tagihan = mysqli_query($conn, "SELECT t.id_tagihan, s.nama, s.kelas, t.bulan, t.jumlah FROM tagihan t LEFT JOIN siswa s ON s.id_siswa=t.id_siswa ORDER BY t.id_tagihan DESC");
$list = mysqli_query($conn, "SELECT p.*, s.nama, s.kelas, t.bulan FROM pengingat p LEFT JOIN siswa s ON s.id_siswa=p.id_siswa LEFT JOIN tagihan t ON t.id_tagihan=p.id_tagihan ORDER BY p.id_pengingat DESC");
?>

<!DOCTYPE html><html lang="id">
    <head>
        <meta charset="UTF-8">
        <title>Pengingat Pembayaran</title>

        <link rel="stylesheet" href="/BimbelKu/style.css?v=2">
        <style>
            body {
                font-family:Arial;margin:20px
            }
            table {
                border-collapse:collapse;width:100%
            }
            th,td {
                border:1px solid #e5e7eb;
                padding:8px;
                text-align:left
            }
            textarea {
                width:100%;height:90px
            }
            select,input {
                margin:6px 0;padding:6px
            }
        </style>
    </head>
<body class="admin-page">
        <h2>Pengingat Pembayaran</h2>
<div>
    <a href="dashboard.php">
        Dashboard
    </a>
    <a href="siswa.php">
        Data Siswa
    </a>
    <a href="jadwal.php">
        Jadwal
    </a>
    <a href="nilai.php">
        Nilai
    </a>
    <a href="pembayaran.php">
        Verifikasi Pembayaran
    </a>
    <a href="pengingat.php">
        Pengingat
    </a>
    <a href="laporan.php">
        Laporan
    </a>
    <a href="../logout.php">
        Logout
    </a>
</div>

<h3>Buat Pengingat Baru</h3>

<form method="post">
    <label>Siswa</label>
    <select name="id_siswa" required>
        <option value="">Pilih Siswa</option>
        <?php while($s=mysqli_fetch_assoc($siswa)): ?>
            <option value="<?php echo $s['id_siswa']; ?>">
                <?php echo htmlspecialchars($s['nama'].' - '.$s['kelas']); ?>
            </option>
        <?php endwhile; ?>
    </select>

    <label>Tagihan (opsional)</label>
    <select name="id_tagihan">
        <option value="">- Tidak Ditautkan -</option>
        <?php while($t=mysqli_fetch_assoc($tagihan)): ?>
            <option value="<?php echo $t['id_tagihan']; ?>">
                <?php echo htmlspecialchars($t['nama'].' - '.$t['kelas'].' - '.$t['bulan'].' - Rp '.number_format($t['jumlah'],2,',','.')); ?>
            </option>
        <?php endwhile; ?>
    </select>

    <input type="text" name="judul" placeholder="Judul" required>

    <textarea name="pesan" placeholder="Pesan pengingat..." required></textarea>
    
    <label>Status</label>
    <select name="status_kirim">
        <option value="Terkirim">Terkirim</option>
        <option value="Draf">Draf</option>
    </select>
    <button type="submit">Simpan</button>
</form>

<h3>Daftar Pengingat</h3>
<table>
    <thead>
        <tr>
            <th>ID</th>
            <th>Waktu</th>
            <th>Siswa</th>
            <th>Kelas</th>
            <th>Tagihan</th>
            <th>Judul</th>
            <th>Status Kirim</th>
            <th>Aksi</th>
        </tr>
    </thead>
    <tbody>
        <?php while($p=mysqli_fetch_assoc($list)): ?>
        <tr>
            <td>
                <?php echo $p['id_pengingat']; ?>
            </td>
            <td>
                <?php echo htmlspecialchars($p['created_at']); ?>
            </td>
            <td>
                <?php echo htmlspecialchars($p['nama']); ?>
            </td>
            <td>
                <?php echo htmlspecialchars($p['kelas']); ?>
            </td>
            <td>
                <?php echo htmlspecialchars($p['bulan']?:'-'); ?>
            </td>
            <td>
                <?php echo htmlspecialchars($p['judul']); ?>
            </td>
            <td>
                <?php echo htmlspecialchars($p['status_kirim']); ?>
            </td>
            <td>
                <a href="pengingat.php?delete=<?php echo $p['id_pengingat']; ?>" onclick="return confirm('Hapus pengingat ini?')">Hapus</a>
            </td>
        </tr>
        <?php endwhile; ?>
    </tbody>
</table>
</body></html>
