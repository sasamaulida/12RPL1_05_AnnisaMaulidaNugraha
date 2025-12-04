<?php
session_name('siswa_session');
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role']!='siswa'){ header('Location: ../login.php'); exit; }
include '../includes/db.php';
$username = $_SESSION['username'];
$u = mysqli_fetch_assoc(mysqli_query($conn, "SELECT id_siswa,nama,kelas,bulan_daftar FROM siswa WHERE username='".mysqli_real_escape_string($conn,$username)."' LIMIT 1"));
$id_siswa = (int)$u['id_siswa'];
$current = basename($_SERVER['PHP_SELF']);
$msg = '';
$uploadDir = dirname(__DIR__).DIRECTORY_SEPARATOR.'uploads';
if (!is_dir($uploadDir)) { @mkdir($uploadDir, 0777, true); }
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['id_tagihan'])){
    $id_tagihan = (int)$_POST['id_tagihan'];
    if (isset($_FILES['bukti']) && $_FILES['bukti']['error']===UPLOAD_ERR_OK){
        $ext = pathinfo($_FILES['bukti']['name'], PATHINFO_EXTENSION);
        $safeExt = strtolower(preg_replace('/[^a-zA-Z0-9]/','', $ext));
        $dest = $safeExt !== ''
            ? ($uploadDir.DIRECTORY_SEPARATOR.'bukti_'.$id_tagihan.'.'.$safeExt)
            : ($uploadDir.DIRECTORY_SEPARATOR.'bukti_'.$id_tagihan);
        if (move_uploaded_file($_FILES['bukti']['tmp_name'], $dest)){
            $filename_saved = basename($dest);
            mysqli_query($conn, "UPDATE tagihan SET bukti_pembayaran='".mysqli_real_escape_string($conn,$filename_saved)."' WHERE id_tagihan=".$id_tagihan);
            $msg = 'Bukti pembayaran berhasil diupload.';
        } else { $msg = 'Gagal mengupload file.'; }
    } else {
        $msg = 'Pilih file bukti pembayaran.';
    }
}
$rows = mysqli_query($conn, "SELECT * FROM tagihan WHERE id_siswa=$id_siswa ORDER BY id_tagihan DESC");
$list_for_select = mysqli_query($conn, "SELECT id_tagihan, bulan, jumlah, status FROM tagihan WHERE id_siswa=$id_siswa ORDER BY id_tagihan DESC");
$rows_hist = mysqli_query($conn, "SELECT id_tagihan, bulan, jumlah, status, tanggal_bayar FROM tagihan WHERE id_siswa=$id_siswa AND status='Sudah Bayar' ORDER BY tanggal_bayar DESC, id_tagihan DESC");
function find_bukti($id){
    $dir = dirname(__DIR__).DIRECTORY_SEPARATOR.'uploads';
    // 1) exact pattern with any extension
    $matches = glob($dir.DIRECTORY_SEPARATOR.'bukti_'.((int)$id).'.*');
    if ($matches && count($matches)>0){ return basename($matches[0]); }
    // 2) common extensions fallback (case-insensitive handled by lowercasing names)
    $common = ['jpg','jpeg','png','pdf','webp','heic','heif'];
    foreach ($common as $ex){
        $p = $dir.DIRECTORY_SEPARATOR.'bukti_'.((int)$id).'.'.$ex;
        if (file_exists($p)) return basename($p);
    }
    // 3) file without extension
    $noext = $dir.DIRECTORY_SEPARATOR.'bukti_'.((int)$id);
    if (file_exists($noext)) return basename($noext);
    return '';
}
// Notifikasi navbar
$__cnt_unpaid = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) c FROM tagihan WHERE id_siswa=".$id_siswa." AND status<>'Sudah Bayar'"));
$notif_pembayaran = (int)($__cnt_unpaid['c'] ?? 0);
$kelas = $u['kelas'] ?? '';
// Hitung notifikasi pembelajaran berdasarkan jadwal hari ini yang belum diabsen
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
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Pembayaran</title>
  <link rel="stylesheet" href="/BimbelKu/style.css?v=2">
</head>

<body>
  <h2>Pembayaran</h2>
<div class="nav" style="margin-bottom:24px">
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

<div class="section">
  <div class="p-3">

    <?php if($msg): ?><div class="alert alert-success mb-3"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>

    <div class="card card-hover mb-4">
      <div class="card-body">
        <div class="muted mb-2">Kirim bukti pembayaran secara cepat melalui form ini, atau klik baris tagihan pada tabel di bawah.</div>
        <form method="post" enctype="multipart/form-data" class="form-row">
          <div>
            <label>Pilih Tagihan</label>
            <select name="id_tagihan" required>
              <option value="">Pilih Tagihan</option>
              <?php while($opt = mysqli_fetch_assoc($list_for_select)): ?>
                <option value="<?php echo $opt['id_tagihan']; ?>">
                  <?php echo htmlspecialchars($opt['bulan'].' - Rp '.number_format($opt['jumlah'],2,',','.').' ('.$opt['status'].')'); ?>
                </option>
              <?php endwhile; ?>
            </select>
          </div>
          <div>
            <label>Upload Bukti</label>
            <input type="file" name="bukti" accept="image/*,application/pdf" required>
          </div>
          <div style="align-self:end">
            <button class="btn" type="submit">Upload</button>
          </div>
        </form>
      </div>
    </div>

    <div class="table-responsive">
      <table>
        <thead><tr><th>Bulan</th><th>Keterangan</th><th>Jumlah</th><th>Status</th><th>Bukti</th></tr></thead><tbody>
<?php while($r = mysqli_fetch_assoc($rows)): $b = ($r['bukti_pembayaran'] ?? '') ?: find_bukti($r['id_tagihan']); ?>
<tr>
  <?php $__bl = strtolower(trim($r['bulan'] ?? '')); $__bd = ucfirst(trim($u['bulan_daftar'] ?? '')); $__disp_bulan = ($__bl==='dp' && $__bd!=='')? $__bd : ($r['bulan'] ?? ''); $__ket = ($__bl==='dp'? 'DP' : ($__bl==='lunas'? 'Lunas' : 'Cicilan')); ?>
  <td><?php echo htmlspecialchars($__disp_bulan); ?></td>
  <td><?php echo htmlspecialchars($__ket); ?></td>
  <td><?php echo 'Rp '.number_format($r['jumlah'],2,',','.'); ?></td>
  <td>
    <?php if($r['status']==='Sudah Bayar'): ?>
      <span class="badge badge-primary">Disetujui</span>
    <?php elseif($b): ?>
      <span class="badge badge-accent">Menunggu Verifikasi</span>
    <?php else: ?>
      <span class="badge badge-secondary">Belum Bayar</span>
    <?php endif; ?>
  </td>
  <td>
    <?php if($b): ?>
      <a href="../uploads/<?php echo urlencode($b); ?>" target="_blank">Lihat Bukti</a>
    <?php else: ?>
      -
    <?php endif; ?>
  </td>
</tr>
<?php endwhile; ?>
        </tbody></table>
    </div>
    <div class="muted mt-2">Keterangan: <span class="badge badge-accent">Menunggu Verifikasi</span> = bukti sudah diupload dan menunggu persetujuan admin. <span class="badge badge-primary">Disetujui</span> = pembayaran sudah diverifikasi. <span class="badge badge-secondary">Belum Bayar</span> = belum ada bukti atau pembayaran belum dilakukan.</div>

    <h3 class="mt-4">Riwayat Pembayaran (Sudah Bayar)</h3>
    <div class="table-responsive">
    <table>
  <thead>
    <tr>
      <th>Bulan</th><th>Keterangan</th><th>Jumlah</th><th>Status</th><th>Tanggal Bayar</th><th>Bukti</th>
    </tr>
  </thead>
  <tbody>
    <?php if($rows_hist && mysqli_num_rows($rows_hist)>0): while($r=mysqli_fetch_assoc($rows_hist)): $b = ($r['bukti_pembayaran'] ?? '') ?: find_bukti($r['id_tagihan']); $__bl = strtolower(trim($r['bulan'] ?? '')); $__bd = ucfirst(trim($u['bulan_daftar'] ?? '')); $__disp_bulan = ($__bl==='dp' && $__bd!=='')? $__bd : ($r['bulan'] ?? ''); $__ket = ($__bl==='dp'? 'DP' : ($__bl==='lunas'? 'Lunas' : 'Cicilan')); ?>
    <tr>
      <td><?php echo htmlspecialchars($__disp_bulan); ?></td>
      <td><?php echo htmlspecialchars($__ket); ?></td>
      <td><?php echo 'Rp '.number_format($r['jumlah'],2,',','.'); ?></td>
      <td><span class="badge badge-primary"><?php echo htmlspecialchars($r['status']); ?></span></td>
      <td><?php echo htmlspecialchars($r['tanggal_bayar']); ?></td>
      <td><?php if($b): ?><a href="../uploads/<?php echo urlencode($b); ?>" target="_blank" class="btn btn-accent">Lihat Bukti</a><?php else: ?>-<?php endif; ?></td>
    </tr>
    <?php endwhile; else: ?>
    <tr><td colspan="6">Belum ada riwayat pembayaran.</td></tr>
    <?php endif; ?>
  </tbody>
</table>

</div>
  </div>
</div>

</body></html>
