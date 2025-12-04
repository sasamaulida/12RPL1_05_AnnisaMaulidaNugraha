<?php
session_name('admin_session');
session_start(); if (!isset($_SESSION['role']) || $_SESSION['role']!='admin'){ header('Location: ../login.php'); exit; }
include '../includes/db.php';
$current = basename($_SERVER['PHP_SELF']);

$uploadDir = dirname(__DIR__).DIRECTORY_SEPARATOR.'uploads'.DIRECTORY_SEPARATOR.'materi';
if (!is_dir($uploadDir)) { @mkdir($uploadDir, 0777, true); }

mysqli_query($conn, "CREATE TABLE IF NOT EXISTS materi (
  id_materi INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  kelas VARCHAR(100) NOT NULL,
  judul VARCHAR(200) NOT NULL,
  filename VARCHAR(255) NOT NULL,
  uploaded_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci");

mysqli_query($conn, "CREATE TABLE IF NOT EXISTS absensi (
  id_absensi INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  id_jadwal INT NOT NULL,
  id_siswa INT NOT NULL,
  tanggal DATE NOT NULL,
  status ENUM('Hadir','Tidak Hadir') DEFAULT 'Hadir',
  keterangan VARCHAR(255) DEFAULT NULL,
  UNIQUE KEY uniq_absen (id_jadwal,id_siswa,tanggal)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci");

$jd_editing=false;$jd_edit=null;
// Pastikan kolom tanggal_mulai ada di tabel jadwal
$col = mysqli_fetch_assoc(mysqli_query($conn, "SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME='jadwal' AND COLUMN_NAME='tanggal_mulai'"));
if (!$col){ @mysqli_query($conn, "ALTER TABLE jadwal ADD COLUMN tanggal_mulai DATE NULL AFTER kelas"); }
if (isset($_GET['jd_delete'])){ $id=(int)$_GET['jd_delete']; mysqli_query($conn,"DELETE FROM jadwal WHERE id_jadwal=$id"); header('Location: pembelajaran.php#jadwal'); exit; }
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['__form']) && $_POST['__form']==='jadwal'){
    $kelas=mysqli_real_escape_string($conn,$_POST['kelas']);
    $tgl_mulai = isset($_POST['tanggal_mulai']) && $_POST['tanggal_mulai']!==''? mysqli_real_escape_string($conn,$_POST['tanggal_mulai']) : null;
    $hari=mysqli_real_escape_string($conn,$_POST['hari']);
    $jam_mulai=mysqli_real_escape_string($conn,$_POST['jam_mulai']);
    $jam_selesai=mysqli_real_escape_string($conn,$_POST['jam_selesai']);
    $mapel=mysqli_real_escape_string($conn,$_POST['mata_pelajaran']);
    if (!empty($_POST['id_jadwal'])){ $id=(int)$_POST['id_jadwal']; mysqli_query($conn,"UPDATE jadwal SET kelas='$kelas', tanggal_mulai=".($tgl_mulai? "'$tgl_mulai'":"NULL").", hari='$hari', jam_mulai='$jam_mulai', jam_selesai='$jam_selesai', mata_pelajaran='$mapel' WHERE id_jadwal=$id"); }
    else { mysqli_query($conn,"INSERT INTO jadwal(kelas,tanggal_mulai,hari,jam_mulai,jam_selesai,mata_pelajaran) VALUES('$kelas',".($tgl_mulai? "'$tgl_mulai'":"NULL").",'$hari','$jam_mulai','$jam_selesai','$mapel')"); }
    header('Location: pembelajaran.php#jadwal'); exit;
}
if (isset($_GET['jd_edit'])){ $jd_editing=true; $id=(int)$_GET['jd_edit']; $res=mysqli_query($conn,"SELECT * FROM jadwal WHERE id_jadwal=$id"); $jd_edit=mysqli_fetch_assoc($res); }
$jd_rows=mysqli_query($conn,"SELECT * FROM jadwal ORDER BY id_jadwal DESC");
$jd_kelas=mysqli_query($conn,"SELECT DISTINCT kelas FROM siswa ORDER BY kelas");

$mt_msg='';
if (isset($_GET['mt_delete'])){
  $id=(int)$_GET['mt_delete'];
  $row = mysqli_fetch_assoc(mysqli_query($conn, "SELECT filename FROM materi WHERE id_materi=$id"));
  mysqli_query($conn, "DELETE FROM materi WHERE id_materi=$id");
  if ($row && !empty($row['filename'])){ @unlink($uploadDir.DIRECTORY_SEPARATOR.$row['filename']); }
  header('Location: pembelajaran.php#materi'); exit;
}
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['__form']) && $_POST['__form']==='materi'){
  $kelas = mysqli_real_escape_string($conn, $_POST['kelas']);
  $judul = mysqli_real_escape_string($conn, $_POST['judul']);
  if (!isset($_FILES['file']) || $_FILES['file']['error']!==UPLOAD_ERR_OK){
    $mt_msg = 'Pilih file terlebih dahulu.';
  } else {
    $allowed = ['pdf','doc','docx'];
    $ext = strtolower(pathinfo($_FILES['file']['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed)){
      $mt_msg = 'Format file harus PDF/DOC/DOCX.';
    } else {
      mysqli_query($conn, "INSERT INTO materi(kelas,judul,filename) VALUES('$kelas','$judul','')");
      $id = mysqli_insert_id($conn);
      $safeName = 'materi_'.$id.'.'.$ext;
      $dest = $uploadDir.DIRECTORY_SEPARATOR.$safeName;
      if (move_uploaded_file($_FILES['file']['tmp_name'], $dest)){
        mysqli_query($conn, "UPDATE materi SET filename='".mysqli_real_escape_string($conn,$safeName)."' WHERE id_materi=$id");
        $mt_msg = 'Materi berhasil diupload.';
      } else {
        mysqli_query($conn, "DELETE FROM materi WHERE id_materi=$id");
        $mt_msg = 'Gagal menyimpan file.';
      }
      header('Location: pembelajaran.php#materi'); exit;
    }
  }
}
$mt_kelas = mysqli_query($conn, "SELECT DISTINCT kelas FROM siswa WHERE kelas IS NOT NULL AND kelas<>'' ORDER BY kelas");
$mt_rows = mysqli_query($conn, "SELECT * FROM materi ORDER BY uploaded_at DESC, id_materi DESC");

if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['__form']) && $_POST['__form']==='nilai'){
    $nl_id_siswa=(int)$_POST['id_siswa'];
    $nl_mapel=mysqli_real_escape_string($conn,$_POST['mata_pelajaran']);
    $nl_nilai=(float)$_POST['nilai'];
    $nl_ket=mysqli_real_escape_string($conn,$_POST['keterangan']);
    mysqli_query($conn,"INSERT INTO nilai(id_siswa,mata_pelajaran,nilai,keterangan) VALUES($nl_id_siswa,'$nl_mapel',$nl_nilai,'$nl_ket')");
    header('Location: pembelajaran.php#nilai'); exit;
}
$nl_kelas_filter = isset($_GET['nl_kelas'])? mysqli_real_escape_string($conn, $_GET['nl_kelas']) : '';
$nl_siswa = mysqli_query($conn, "SELECT id_siswa,nama,kelas FROM siswa ORDER BY nama");
$nl_q = "SELECT n.*, s.nama, s.kelas FROM nilai n JOIN siswa s ON s.id_siswa=n.id_siswa";
if ($nl_kelas_filter!==''){ $nl_q .= " WHERE s.kelas='$nl_kelas_filter'"; }
$nl_q .= " ORDER BY n.id_nilai DESC";
$nl_rows = mysqli_query($conn, $nl_q);
$nl_kelas_rs = mysqli_query($conn, "SELECT DISTINCT kelas FROM siswa ORDER BY kelas");

$a_kelas = isset($_GET['a_kelas'])? mysqli_real_escape_string($conn, $_GET['a_kelas']) : '';
$a_tanggal = isset($_GET['a_tanggal'])? mysqli_real_escape_string($conn, $_GET['a_tanggal']) : date('Y-m-d');
$a_bulan = isset($_GET['a_bulan'])? mysqli_real_escape_string($conn, $_GET['a_bulan']) : date('Y-m');
$a_kelas_rs = mysqli_query($conn, "SELECT DISTINCT kelas FROM siswa WHERE kelas IS NOT NULL AND kelas<>'' ORDER BY kelas");
$a_jadwal_q = "SELECT * FROM jadwal".($a_kelas!==''? " WHERE kelas='".$a_kelas."'" : '')." ORDER BY hari, jam_mulai";
$a_jadwal_rs = mysqli_query($conn, $a_jadwal_q);
$a_id_jadwal = isset($_GET['a_id_jadwal'])? (int)$_GET['a_id_jadwal'] : 0;
$a_siswa_rs = null; $a_absen_map = [];
if ($a_kelas!==''){
  $a_siswa_rs = mysqli_query($conn, "SELECT id_siswa,nama,kelas FROM siswa WHERE kelas='".$a_kelas."' ORDER BY nama");
}
// Tentukan tanggal mulai dari jadwal terpilih atau minimal tanggal mulai kelas
$a_start_jadwal = null; $a_start_class = null; $a_min_date = '';
if ($a_kelas!==''){
  $row_min = mysqli_fetch_assoc(mysqli_query($conn, "SELECT MIN(tanggal_mulai) AS t FROM jadwal WHERE kelas='".$a_kelas."' AND tanggal_mulai IS NOT NULL"));
  if ($row_min && $row_min['t']){ $a_start_class = $row_min['t']; }
}
if ($a_id_jadwal>0){
  $row_jd = mysqli_fetch_assoc(mysqli_query($conn, "SELECT tanggal_mulai FROM jadwal WHERE id_jadwal=".(int)$a_id_jadwal." LIMIT 1"));
  if ($row_jd && $row_jd['tanggal_mulai']){ $a_start_jadwal = $row_jd['tanggal_mulai']; }
  $a_abs = mysqli_query($conn, "SELECT id_siswa,status FROM absensi WHERE id_jadwal=$a_id_jadwal AND tanggal='".$a_tanggal."'");
  while($a = mysqli_fetch_assoc($a_abs)){ $a_absen_map[(int)$a['id_siswa']] = $a['status']; }
}
$a_min_date = $a_start_jadwal ? $a_start_jadwal : ($a_start_class ? $a_start_class : '');
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['__form']) && $_POST['__form']==='absensi' && isset($_POST['save_absen'])){
  $pa_tanggal = mysqli_real_escape_string($conn, $_POST['tanggal']);
  $pa_id_jadwal = (int)$_POST['id_jadwal'];
  if (isset($_POST['status']) && is_array($_POST['status'])){
    foreach($_POST['status'] as $sid => $st){
      $sid = (int)$sid; $st = ($st==='Hadir')? 'Hadir':'Tidak Hadir';
      $exists = mysqli_query($conn, "SELECT id_absensi FROM absensi WHERE id_jadwal=$pa_id_jadwal AND id_siswa=$sid AND tanggal='".$pa_tanggal."' LIMIT 1");
      if ($exists && mysqli_num_rows($exists)>0){
        mysqli_query($conn, "UPDATE absensi SET status='$st' WHERE id_jadwal=$pa_id_jadwal AND id_siswa=$sid AND tanggal='".$pa_tanggal."'");
      } else {
        mysqli_query($conn, "INSERT INTO absensi(id_jadwal,id_siswa,tanggal,status) VALUES($pa_id_jadwal,$sid,'".$pa_tanggal."','$st')");
      }
    }
  }
  header('Location: pembelajaran.php#a_absensi'); exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Pembelajaran</title>
  <link rel="stylesheet" href="/BimbelKu/style.css?v=2"><style>body{font-family:Arial;margin:20px} body:not(.login-page){padding-left:32px;padding-right:32px}table{border-collapse:collapse;width:100%}th,td{border:1px solid #e5e7eb;padding:8px;text-align:left}.row>*{margin-right:8px;margin-bottom:6px}.nav{margin-bottom:8px}.nav a{margin-right:8px}.section{margin-top:12px;padding-top:12px;border-top:1px solid #e5e7eb}h3{margin-top:8px;margin-bottom:12px}form{gap:10px}.field{margin-bottom:10px}.field>input,.field>select,.field>textarea{padding-left:22px;padding-right:22px;padding-top:12px;padding-bottom:10px}</style>
</head>
<body class="admin-page">
<h2>Data Pembelajaran</h2>
<div class="nav">
  <a href="dashboard.php" class="<?php echo $current==='dashboard.php'?'active':''; ?>">Dashboard</a>
  <a href="kelola_data.php" class="<?php echo $current==='kelola_data.php'?'active':''; ?>">Kelola Data</a>
  <a href="pembelajaran.php" class="<?php echo $current==='pembelajaran.php'?'active':''; ?>">Pembelajaran</a>
  <a href="pembayaran.php" class="<?php echo $current==='pembayaran.php'?'active':''; ?>">Pembayaran</a>
  <a href="laporan.php" class="<?php echo $current==='laporan.php'?'active':''; ?>">Laporan</a>
  <a href="../logout.php" class="<?php echo $current==='logout.php'?'active':''; ?>">Logout</a>
</div>

<div class="section" id="jadwal">
  <h3><?php echo $jd_editing? 'Edit Jadwal':'Input Jadwal'; ?></h3>
  <form method="post">
    <input type="hidden" name="__form" value="jadwal">
    <input type="hidden" name="id_jadwal" value="<?php echo $jd_editing? $jd_edit['id_jadwal']:''; ?>">
    <div class="field always-float">
      <select name="kelas" required>
        <option value="">-- Pilih Kelas --</option>
        <?php while($k=mysqli_fetch_assoc($jd_kelas)): $val=$k['kelas']; ?>
        <option value="<?php echo htmlspecialchars($val); ?>" <?php echo ($jd_editing && $jd_edit['kelas']==$val)?'selected':''; ?>><?php echo htmlspecialchars($val); ?></option>
        <?php endwhile; ?>
      </select>
      <label>Kelas</label>
    </div>
    <div class="field always-float">
      <input type="date" name="tanggal_mulai" placeholder=" " value="<?php echo $jd_editing && !empty($jd_edit['tanggal_mulai'])? htmlspecialchars($jd_edit['tanggal_mulai']):''; ?>">
      <label>Tanggal Mulai</label>
    </div>
    <div class="field always-float">
      <input name="hari" placeholder=" " required value="<?php echo $jd_editing? htmlspecialchars($jd_edit['hari']):''; ?>">
      <label>Hari</label>
    </div>
    <div class="field always-float">
      <input name="jam_mulai" placeholder=" " required value="<?php echo $jd_editing? htmlspecialchars($jd_edit['jam_mulai']):''; ?>">
      <label>Jam Mulai (HH:MM:SS)</label>
    </div>
    <div class="field always-float">
      <input name="jam_selesai" placeholder=" " required value="<?php echo $jd_editing? htmlspecialchars($jd_edit['jam_selesai']):''; ?>">
      <label>Jam Selesai (HH:MM:SS)</label>
    </div>
    <div class="field always-float">
      <input name="mata_pelajaran" placeholder=" " required value="<?php echo $jd_editing? htmlspecialchars($jd_edit['mata_pelajaran']):''; ?>">
      <label>Mata Pelajaran</label>
    </div>
    <button type="submit"><?php echo $jd_editing?'Update':'Simpan'; ?></button>
    <?php if($jd_editing): ?><a href="pembelajaran.php#jadwal">Batal</a><?php endif; ?>
  </form>
  <table><thead><tr><th>ID</th><th>Kelas</th><th>Tgl Mulai</th><th>Hari</th><th>Mulai</th><th>Selesai</th><th>Mapel</th><th>Aksi</th></tr></thead><tbody>
  <?php while($r=mysqli_fetch_assoc($jd_rows)): ?>
  <tr>
    <td><?php echo $r['id_jadwal']; ?></td>
    <td><?php echo htmlspecialchars($r['kelas']); ?></td>
    <td><?php echo htmlspecialchars(isset($r['tanggal_mulai'])? $r['tanggal_mulai']:''); ?></td>
    <td><?php echo htmlspecialchars($r['hari']); ?></td>
    <td><?php echo htmlspecialchars($r['jam_mulai']); ?></td>
    <td><?php echo htmlspecialchars($r['jam_selesai']); ?></td>
    <td><?php echo htmlspecialchars($r['mata_pelajaran']); ?></td>
    <td><a href="pembelajaran.php?jd_edit=<?php echo $r['id_jadwal']; ?>#jadwal">Edit</a> <a href="pembelajaran.php?jd_delete=<?php echo $r['id_jadwal']; ?>#jadwal" onclick="return confirm('Hapus jadwal ini?')">Hapus</a></td>
  </tr>
  <?php endwhile; ?>
  </tbody></table>
</div>

<div class="section" id="materi">
  <h3>Upload Materi (PDF/Word)</h3>
  <?php if($mt_msg): ?><div style="color:green;margin:10px 0;"><?php echo htmlspecialchars($mt_msg); ?></div><?php endif; ?>
  <form method="post" enctype="multipart/form-data" class="row">
    <input type="hidden" name="__form" value="materi">
    <div class="field always-float">
      <select name="kelas" required>
        <option value="">Pilih Kelas</option>
        <?php while($k=mysqli_fetch_assoc($mt_kelas)): ?>
          <option value="<?php echo htmlspecialchars($k['kelas']); ?>"><?php echo htmlspecialchars($k['kelas']); ?></option>
        <?php endwhile; ?>
      </select>
      <label>Kelas</label>
    </div>
    <div class="field always-float">
      <input type="text" name="judul" required placeholder=" ">
      <label>Judul</label>
    </div>
    <div class="field always-float">
      <input type="file" name="file" accept="application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document" required>
      <label>File</label>
    </div>
    <button type="submit">Upload</button>
  </form>
  <h3>Daftar Materi</h3>
  <table>
    <thead><tr><th>ID</th><th>Kelas</th><th>Judul</th><th>File</th><th>Diunggah</th><th>Aksi</th></tr></thead>
    <tbody>
      <?php while($m=mysqli_fetch_assoc($mt_rows)): ?>
      <tr>
        <td><?php echo $m['id_materi']; ?></td>
        <td><?php echo htmlspecialchars($m['kelas']); ?></td>
        <td><?php echo htmlspecialchars($m['judul']); ?></td>
        <td><a target="_blank" href="../uploads/materi/<?php echo urlencode($m['filename']); ?>">Unduh</a></td>
        <td><?php echo htmlspecialchars($m['uploaded_at']); ?></td>
        <td><a href="pembelajaran.php?mt_delete=<?php echo $m['id_materi']; ?>#materi" onclick="return confirm('Hapus materi ini?')">Hapus</a></td>
      </tr>
      <?php endwhile; ?>
    </tbody>
  </table>
</div>

<div class="section" id="nilai">
  <h3>Input Nilai</h3>
  <form method="post">
    <input type="hidden" name="__form" value="nilai">
    <div class="field always-float">
      <select name="id_siswa" required>
        <option value="">Pilih Siswa</option>
        <?php while($s = mysqli_fetch_assoc($nl_siswa)): ?>
        <option value="<?php echo $s['id_siswa']; ?>"><?php echo htmlspecialchars($s['nama'].' - '.$s['kelas']); ?></option>
        <?php endwhile; ?>
      </select>
      <label>Siswa</label>
    </div>
    <div class="field always-float">
      <input name="mata_pelajaran" placeholder=" " required>
      <label>Mata Pelajaran</label>
    </div>
    <div class="field always-float">
      <input name="nilai" type="number" step="0.01" placeholder=" " required>
      <label>Nilai</label>
    </div>
    <div class="field always-float">
      <input name="keterangan" placeholder=" ">
      <label>Keterangan</label>
    </div>
    <button type="submit">Simpan</button>
  </form>
  <h3>Daftar Nilai</h3>
  <form method="get">
    <input type="hidden" name="anchor" value="nilai">
    <label>Filter Kelas:</label>
    <select name="nl_kelas" onchange="this.form.submit()">
      <option value="">Semua</option>
      <?php while($k = mysqli_fetch_assoc($nl_kelas_rs)): ?>
        <option value="<?php echo htmlspecialchars($k['kelas']); ?>" <?php echo ($nl_kelas_filter===$k['kelas'])?'selected':''; ?>><?php echo htmlspecialchars($k['kelas']); ?></option>
      <?php endwhile; ?>
    </select>
  </form>
  <table><thead><tr><th>ID</th><th>Nama</th><th>Kelas</th><th>Mapel</th><th>Nilai</th><th>Keterangan</th></tr></thead><tbody>
    <?php while($n = mysqli_fetch_assoc($nl_rows)): ?>
    <tr>
      <td><?php echo $n['id_nilai']; ?></td>
      <td><?php echo htmlspecialchars($n['nama']); ?></td>
      <td><?php echo htmlspecialchars($n['kelas']); ?></td>
      <td><?php echo htmlspecialchars($n['mata_pelajaran']); ?></td>
      <td><?php echo htmlspecialchars($n['nilai']); ?></td>
      <td><?php echo htmlspecialchars($n['keterangan']); ?></td>
    </tr>
    <?php endwhile; ?>
  </tbody></table>
</div>

<div class="section" id="a_absensi">
  <h3>Absensi Siswa</h3>
  <form method="get" class="row">
    <label>Kelas</label>
    <select name="a_kelas" onchange="this.form.submit()">
      <option value="">Pilih Kelas</option>
      <?php while($k = mysqli_fetch_assoc($a_kelas_rs)): ?>
        <option value="<?php echo htmlspecialchars($k['kelas']); ?>" <?php echo ($a_kelas===$k['kelas'])? 'selected':''; ?>><?php echo htmlspecialchars($k['kelas']); ?></option>
      <?php endwhile; ?>
    </select>
    <label>Tanggal</label>
    <input type="date" name="a_tanggal" value="<?php echo htmlspecialchars($a_tanggal); ?>" <?php echo ($a_min_date? 'min="'.htmlspecialchars($a_min_date).'"':''); ?>>
    <label>Jadwal</label>
    <select name="a_id_jadwal">
      <option value="0">Pilih</option>
      <?php while($j = mysqli_fetch_assoc($a_jadwal_rs)): ?>
        <option value="<?php echo $j['id_jadwal']; ?>" <?php echo ($a_id_jadwal===$j['id_jadwal'])?'selected':''; ?>><?php echo htmlspecialchars($j['hari'].' '.$j['jam_mulai'].'-'.$j['jam_selesai'].' • '.$j['kelas'].' • '.$j['mata_pelajaran'].($j['tanggal_mulai']? ' • Mulai: '.$j['tanggal_mulai'] : '')); ?></option>
      <?php endwhile; ?>
    </select>
    <button type="submit">Terapkan</button>
    <?php if($a_start_jadwal || $a_start_class): ?>
      <div style="opacity:.7">
        <?php if($a_start_jadwal): ?>Tanggal mulai jadwal: <?php echo htmlspecialchars($a_start_jadwal); ?><?php if($a_start_class && $a_start_class!=$a_start_jadwal) echo ' • Tanggal mulai kelas: '.htmlspecialchars($a_start_class); ?>
        <?php else: ?>Tanggal mulai kelas: <?php echo htmlspecialchars($a_start_class); ?><?php endif; ?>
      </div>
    <?php endif; ?>
  </form>
  <?php if($a_kelas!=='' && $a_id_jadwal>0): ?>
  <form method="post">
    <input type="hidden" name="__form" value="absensi">
    <input type="hidden" name="tanggal" value="<?php echo htmlspecialchars($a_tanggal); ?>">
    <input type="hidden" name="id_jadwal" value="<?php echo (int)$a_id_jadwal; ?>">
    <table>
      <thead><tr><th>Nama</th><th>Kelas</th><th>Status</th></tr></thead>
      <tbody>
        <?php if($a_siswa_rs && mysqli_num_rows($a_siswa_rs)>0): while($s= mysqli_fetch_assoc($a_siswa_rs)): $sid=(int)$s['id_siswa']; $st = isset($a_absen_map[$sid])? $a_absen_map[$sid] : 'Hadir'; ?>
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
  <?php
    $first_day = $a_bulan.'-01';
    $last_day = date('Y-m-t', strtotime($first_day));
    $rekap = [];
    if ($a_kelas!=='' && $a_id_jadwal>0){
      $rs = mysqli_query($conn,
        "SELECT s.id_siswa, s.nama,
                SUM(CASE WHEN a.status='Hadir' THEN 1 ELSE 0 END) AS hadir,
                SUM(CASE WHEN a.status='Tidak Hadir' THEN 1 ELSE 0 END) AS tidak
         FROM siswa s
         LEFT JOIN absensi a ON a.id_siswa=s.id_siswa AND a.id_jadwal=$a_id_jadwal AND a.tanggal BETWEEN '".$first_day."' AND '".$last_day."'
         WHERE s.kelas='".$a_kelas."'
         GROUP BY s.id_siswa, s.nama
         ORDER BY s.nama");
      if ($rs){ while($row = mysqli_fetch_assoc($rs)){ $rekap[] = $row; } }
    }
  ?>
  <form method="get" class="row" style="margin-top:10px">
    <input type="hidden" name="a_kelas" value="<?php echo htmlspecialchars($a_kelas); ?>">
    <input type="hidden" name="a_id_jadwal" value="<?php echo (int)$a_id_jadwal; ?>">
    <label>Rekap Bulan</label>
    <input type="month" name="a_bulan" value="<?php echo htmlspecialchars($a_bulan); ?>">
    <button type="submit">Tampilkan Rekap</button>
    <div style="opacity:.7">Periode: <?php echo htmlspecialchars($first_day); ?> s/d <?php echo htmlspecialchars($last_day); ?></div>
  </form>
  <table style="margin-top:8px">
    <thead>
      <tr><th>Nama</th><th>Hadir</th><th>Tidak Hadir</th><th>% Hadir</th></tr>
    </thead>
    <tbody>
      <?php if(count($rekap)>0): foreach($rekap as $r): $total = (int)$r['hadir'] + (int)$r['tidak']; $pct = $total>0? round($r['hadir']*100/$total,1):0; ?>
        <tr>
          <td><?php echo htmlspecialchars($r['nama']); ?></td>
          <td><?php echo (int)$r['hadir']; ?></td>
          <td><?php echo (int)$r['tidak']; ?></td>
          <td><?php echo $pct; ?>%</td>
        </tr>
      <?php endforeach; else: ?>
        <tr><td colspan="4">Belum ada data rekap untuk periode ini.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
  <?php else: ?>
  <p>Pilih kelas, tanggal, dan jadwal untuk melakukan absensi.</p>
  <?php endif; ?>
</div>

</div>

<div class="section" id="rekap_absensi">
  <h3>Rekap Absensi (Per Kelas & Bulan)</h3>
  <?php
    $r_kelas = isset($_GET['r_kelas'])? mysqli_real_escape_string($conn, $_GET['r_kelas']) : '';
    $r_bulan = isset($_GET['r_bulan'])? mysqli_real_escape_string($conn, $_GET['r_bulan']) : date('Y-m');
    $r_first = $r_bulan.'-01';
    $r_last  = date('Y-m-t', strtotime($r_first));
    $r_kelas_rs = mysqli_query($conn, "SELECT DISTINCT kelas FROM siswa WHERE kelas IS NOT NULL AND kelas<>'' ORDER BY kelas");
    // Gunakan tanggal_mulai paling awal dari jadwal kelas sebagai batas bawah
    $r_from = $r_first; $r_start = null;
    if ($r_kelas!==''){
      $min_jd = mysqli_fetch_assoc(mysqli_query($conn, "SELECT MIN(tanggal_mulai) AS t FROM jadwal WHERE kelas='".$r_kelas."' AND tanggal_mulai IS NOT NULL"));
      if ($min_jd && $min_jd['t']){ $r_start = $min_jd['t']; $r_from = max($r_first, $r_start); }
    }
    $rekap_all = [];
    if ($r_kelas!==''){
      $rs = mysqli_query($conn,
        "SELECT s.id_siswa, s.nama,
                SUM(CASE WHEN a.status='Hadir' THEN 1 ELSE 0 END) AS hadir,
                SUM(CASE WHEN a.status='Tidak Hadir' THEN 1 ELSE 0 END) AS tidak
         FROM siswa s
         LEFT JOIN absensi a ON a.id_siswa=s.id_siswa AND a.tanggal BETWEEN '".$r_from."' AND '".$r_last."'
         WHERE s.kelas='".$r_kelas."'
         GROUP BY s.id_siswa, s.nama
         ORDER BY s.nama");
      if ($rs){ while($row=mysqli_fetch_assoc($rs)){ $rekap_all[]=$row; } }
    }
  ?>
  <form method="get" class="row">
    <div class="field always-float">
      <select name="r_kelas">
        <option value="">Pilih Kelas</option>
        <?php while($k=mysqli_fetch_assoc($r_kelas_rs)): ?>
          <option value="<?php echo htmlspecialchars($k['kelas']); ?>" <?php echo ($r_kelas===$k['kelas'])? 'selected':''; ?>><?php echo htmlspecialchars($k['kelas']); ?></option>
        <?php endwhile; ?>
      </select>
      <label>Kelas</label>
    </div>
    <div class="field always-float">
      <input type="month" name="r_bulan" value="<?php echo htmlspecialchars($r_bulan); ?>" placeholder=" ">
      <label>Bulan</label>
    </div>
    <button type="submit">Tampilkan</button>
    <div style="opacity:.7">Periode: <?php echo htmlspecialchars($r_from); ?> s/d <?php echo htmlspecialchars($r_last); ?><?php if($r_start){ echo " • Tanggal mulai les: ".htmlspecialchars($r_start); } ?></div>
  </form>
  <table style="margin-top:8px">
    <thead>
      <tr><th>Nama</th><th>Hadir</th><th>Tidak Hadir</th><th>% Hadir</th></tr>
    </thead>
    <tbody>
      <?php if($r_kelas==='' ){ ?>
        <tr><td colspan="4">Silakan pilih kelas untuk melihat rekap.</td></tr>
      <?php } elseif(count($rekap_all)==0){ ?>
        <tr><td colspan="4">Belum ada data rekap untuk periode ini.</td></tr>
      <?php } else { foreach($rekap_all as $r){ $total=(int)$r['hadir'] + (int)$r['tidak']; $pct=$total>0? round($r['hadir']*100/$total,1):0; ?>
        <tr>
          <td><?php echo htmlspecialchars($r['nama']); ?></td>
          <td><?php echo (int)$r['hadir']; ?></td>
          <td><?php echo (int)$r['tidak']; ?></td>
          <td><?php echo $pct; ?>%</td>
        </tr>
      <?php } } ?>
    </tbody>
  </table>
</div>

</body>
</html>
