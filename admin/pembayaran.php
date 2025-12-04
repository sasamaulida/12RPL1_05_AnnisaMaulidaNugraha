<?php
session_name('admin_session');
session_start(); if (!isset($_SESSION['role']) || $_SESSION['role']!='admin'){ header('Location: ../login.php'); exit; }
include '../includes/db.php';
$current = basename($_SERVER['PHP_SELF']);
// Hitung jumlah bukti pembayaran yang sudah diupload namun belum disetujui
function count_pending_uploads(){
    $dir = dirname(__DIR__).DIRECTORY_SEPARATOR.'uploads';
    $count = 0;
    global $conn;
    $rs = mysqli_query($conn, "SELECT id_tagihan, status FROM tagihan");
    if ($rs){
        while($r = mysqli_fetch_assoc($rs)){
            if ($r['status']==='Sudah Bayar') continue;
            foreach (glob($dir.DIRECTORY_SEPARATOR.'bukti_'.((int)$r['id_tagihan']).'.*') as $f){ $count++; break; }
        }
    }
    return $count;
}
$pending_uploads = count_pending_uploads();
// Handle CRUD for tagihan
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['save_tagihan'])){
    $id_tagihan = isset($_POST['id_tagihan']) && $_POST['id_tagihan']!=='' ? (int)$_POST['id_tagihan'] : 0;
    $id_siswa = (int)$_POST['id_siswa'];
    $bulan = mysqli_real_escape_string($conn, $_POST['bulan']);
    $jumlah = (float)$_POST['jumlah'];
    $status = ($_POST['status']==='Sudah Bayar') ? 'Sudah Bayar' : 'Belum Bayar';
    $tanggal_bayar = isset($_POST['tanggal_bayar']) && $_POST['tanggal_bayar']!=='' ? mysqli_real_escape_string($conn, $_POST['tanggal_bayar']) : null;
    if ($status==='Sudah Bayar' && !$tanggal_bayar) { $tanggal_bayar = date('Y-m-d'); }
    // Guard: DP harus lunas sebelum menambahkan cicilan
    $bulan_norm = strtolower(trim($bulan));
    if ($bulan_norm !== 'dp') {
        $dp_rs = mysqli_query($conn, "SELECT status FROM tagihan WHERE id_siswa=$id_siswa AND LOWER(bulan)='dp' ORDER BY id_tagihan ASC LIMIT 1");
        if ($dp_rs && ($dp = mysqli_fetch_assoc($dp_rs))){
            if (($dp['status'] ?? '') !== 'Sudah Bayar'){
                header('Location: pembayaran.php?err=dp_unpaid'); exit;
            }
        }
    }
    if ($id_tagihan>0){
        $tgl_sql = $tanggal_bayar? "'{$tanggal_bayar}'" : 'NULL';
        mysqli_query($conn, "UPDATE tagihan SET id_siswa=$id_siswa, bulan='$bulan', jumlah=$jumlah, status='$status', tanggal_bayar=$tgl_sql WHERE id_tagihan=$id_tagihan");
    } else {
        $tgl_sql = $tanggal_bayar? "'{$tanggal_bayar}'" : 'NULL';
        mysqli_query($conn, "INSERT INTO tagihan(id_siswa,bulan,jumlah,status,tanggal_bayar) VALUES($id_siswa,'$bulan',$jumlah,'$status',$tgl_sql)");
    }
    header('Location: pembayaran.php'); exit;
}
if (isset($_GET['delete'])){
    $del_id = (int)$_GET['delete'];
    mysqli_query($conn, "DELETE FROM tagihan WHERE id_tagihan=$del_id");
    header('Location: pembayaran.php'); exit;
}
// Approve/Reject keep existing behavior
if (isset($_GET['approve'])){
    $id=(int)$_GET['approve'];
    mysqli_query($conn, "UPDATE tagihan SET status='Sudah Bayar', tanggal_bayar=CURDATE() WHERE id_tagihan=$id");
    header('Location: pembayaran.php'); exit;
}
if (isset($_GET['reject'])){
    $id=(int)$_GET['reject'];
    mysqli_query($conn, "UPDATE tagihan SET status='Belum Bayar', tanggal_bayar=NULL WHERE id_tagihan=$id");
    header('Location: pembayaran.php'); exit;
}
$edit = null;
if (isset($_GET['edit'])){
    $eid = (int)$_GET['edit'];
    $eres = mysqli_query($conn, "SELECT * FROM tagihan WHERE id_tagihan=$eid");
    $edit = mysqli_fetch_assoc($eres);
}
$siswa_rs = mysqli_query($conn, "SELECT id_siswa, nama, kelas FROM siswa ORDER BY nama");
$q = mysqli_query($conn, "SELECT t.*, s.nama, s.kelas, s.bulan_daftar FROM tagihan t LEFT JOIN siswa s ON s.id_siswa=t.id_siswa ORDER BY t.id_tagihan DESC");
function find_bukti($id){
    $dir = dirname(__DIR__).DIRECTORY_SEPARATOR.'uploads';
    $matches = glob($dir.DIRECTORY_SEPARATOR.'bukti_'.((int)$id).'.*');
    if ($matches && count($matches)>0){ return basename($matches[0]); }
    $common = ['jpg','jpeg','png','pdf'];
    foreach ($common as $ex){
        $p = $dir.DIRECTORY_SEPARATOR.'bukti_'.((int)$id).'.'.$ex;
        if (file_exists($p)) return basename($p);
    }
    $noext = $dir.DIRECTORY_SEPARATOR.'bukti_'.((int)$id);
    if (file_exists($noext)) return basename($noext);
    return '';
}
// Automatic backfill: update bukti_pembayaran for missing rows if files exist
$__rs_missing = mysqli_query($conn, "SELECT id_tagihan FROM tagihan WHERE bukti_pembayaran IS NULL OR bukti_pembayaran='' LIMIT 500");
$__updated = 0;
if ($__rs_missing){
  while($__r = mysqli_fetch_assoc($__rs_missing)){
    $fid = (int)$__r['id_tagihan'];
    $fn = find_bukti($fid);
    if ($fn !== ''){
      mysqli_query($conn, "UPDATE tagihan SET bukti_pembayaran='".mysqli_real_escape_string($conn,$fn)."' WHERE id_tagihan=$fid");
      $__updated++;
    }
  }
}
// Laporan Pembayaran - parameter dan query
$rp_dari = isset($_GET['rp_dari'])? mysqli_real_escape_string($conn, $_GET['rp_dari']) : '';
$rp_sampai = isset($_GET['rp_sampai'])? mysqli_real_escape_string($conn, $_GET['rp_sampai']) : '';
$rp_status = isset($_GET['rp_status'])? mysqli_real_escape_string($conn, $_GET['rp_status']) : '';
$rp_kelas = isset($_GET['rp_kelas'])? mysqli_real_escape_string($conn, $_GET['rp_kelas']) : '';
$rp_kelas_rs = mysqli_query($conn, "SELECT DISTINCT kelas FROM siswa WHERE kelas IS NOT NULL AND kelas<>'' ORDER BY kelas");
$conds = [];
if ($rp_status!=='') { $conds[] = "t.status='".$rp_status."'"; }
if ($rp_kelas!=='') { $conds[] = "s.kelas='".$rp_kelas."'"; }
if ($rp_dari!=='' && $rp_sampai!=='') { $conds[] = "t.tanggal_bayar BETWEEN '".$rp_dari."' AND '".$rp_sampai."'"; }
elseif ($rp_dari!=='') { $conds[] = "t.tanggal_bayar >= '".$rp_dari."'"; }
elseif ($rp_sampai!=='') { $conds[] = "t.tanggal_bayar <= '".$rp_sampai."'"; }
$rp_sql_base = " FROM tagihan t LEFT JOIN siswa s ON s.id_siswa=t.id_siswa ";
$rp_where = count($conds)>0? (" WHERE ".implode(' AND ', $conds)) : '';
$rp_rows = mysqli_query($conn, "SELECT t.*, s.nama, s.kelas, s.bulan_daftar".$rp_sql_base.$rp_where." ORDER BY t.tanggal_bayar DESC, t.id_tagihan DESC");
$rp_sum = mysqli_query($conn, "SELECT SUM(t.jumlah) AS total_semua, SUM(CASE WHEN t.status='Sudah Bayar' THEN t.jumlah ELSE 0 END) AS total_terbayar".$rp_sql_base.$rp_where);
$rp_sum_row = $rp_sum? mysqli_fetch_assoc($rp_sum) : ['total_semua'=>0,'total_terbayar'=>0];

mysqli_query($conn, "CREATE TABLE IF NOT EXISTS pengingat (
  id_pengingat INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  id_siswa INT NOT NULL,
  id_tagihan INT DEFAULT NULL,
  judul VARCHAR(100) NOT NULL,
  pesan TEXT,
  status_kirim ENUM('Terkirim') DEFAULT 'Terkirim',
  status_baca ENUM('Belum Dibaca','Dibaca') DEFAULT 'Belum Dibaca',
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci");
if (isset($_GET['pg_delete'])){
    $id=(int)$_GET['pg_delete'];
    mysqli_query($conn, "DELETE FROM pengingat WHERE id_pengingat=$id");
    header('Location: pembayaran.php#pengingat'); exit;
}
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['__form']) && $_POST['__form']==='pengingat'){
    $pg_id_siswa = (int)$_POST['id_siswa'];
    $pg_id_tagihan = isset($_POST['id_tagihan']) && $_POST['id_tagihan']!=='' ? (int)$_POST['id_tagihan'] : 'NULL';
    $pg_judul = mysqli_real_escape_string($conn, $_POST['judul']);
    $pg_pesan = mysqli_real_escape_string($conn, $_POST['pesan']);
    $pg_status = 'Terkirim';
    mysqli_query($conn, "INSERT INTO pengingat(id_siswa,id_tagihan,judul,pesan,status_kirim) VALUES($pg_id_siswa,$pg_id_tagihan,'$pg_judul','$pg_pesan','$pg_status')");
    header('Location: pembayaran.php#pengingat'); exit;
}
$pg_siswa = mysqli_query($conn, "SELECT id_siswa,nama,kelas FROM siswa ORDER BY nama");
$__dp_rs = mysqli_query($conn, "SELECT id_siswa, paket_dp FROM siswa");
$dp_map = [];
if ($__dp_rs){ while($__r = mysqli_fetch_assoc($__dp_rs)){ $dp_map[(int)$__r['id_siswa']] = (float)$__r['paket_dp']; } }
$pg_tagihan = mysqli_query($conn, "SELECT t.id_tagihan, s.nama, s.kelas, t.bulan, t.jumlah FROM tagihan t LEFT JOIN siswa s ON s.id_siswa=t.id_siswa ORDER BY t.id_tagihan DESC");
$pg_list = mysqli_query($conn, "SELECT p.*, s.nama, s.kelas, t.bulan FROM pengingat p LEFT JOIN siswa s ON s.id_siswa=p.id_siswa LEFT JOIN tagihan t ON t.id_tagihan=p.id_tagihan ORDER BY p.id_pengingat DESC");
// Nonaktifkan notifikasi Pembelajaran pada halaman ini
$notif_pembelajaran = 0;
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Verifikasi Pembayaran</title>
  <link rel="stylesheet" href="/BimbelKu/style.css?v=2">
<style>
  body{
    font-family:Arial;
    margin:20px
  }
  body:not(.login-page){
    padding-left:32px;
    padding-right:32px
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
  .form-row>*{
    margin-right:8px;
    margin-bottom:6px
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
  .nav{
    margin-bottom:8px
  }
  .nav a{
    position:relative;
    margin-right:12px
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
  .section{
    margin-top:12px;
    padding-top:12px;
    border-top:1px solid #e5e7eb
  }
  h3{
    margin-top:8px;
    margin-bottom:12px
  }
  form{
    gap:10px
  }
  .field{
    margin-bottom:10px
  }
  .field>input,.field>select,.field>textarea{
    padding-left:22px;
    padding-right:22px;
    padding-top:12px;
    padding-bottom:10px
    }
</style>
</head>
<body class="admin-page">

<h2>Verifikasi Pembayaran & Kelola Tagihan
  <?php if($pending_uploads>0): ?>
    <span class="badge"><?php echo $pending_uploads; ?>
  </span><?php endif; ?></h2>

<div class="nav">
    <a href="dashboard.php" 
      class="\<?php echo $current==='dashboard.php'?'active':''; ?>">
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
    Logout</a>
</div>

<?php if(isset($_GET['err']) && $_GET['err']==='dp_unpaid'): ?>
  <div style="background:#fff7ed;color:#9a3412;border:1px solid #fed7aa;padding:8px 12px;border-radius:8px;margin:10px 0">
    DP belum lunas untuk siswa ini. Harap lunaskan DP terlebih dahulu sebelum menambahkan cicilan.
  </div>
<?php endif; ?>
<h3><?php echo $edit? 'Edit Tagihan' : 'Tambah Tagihan'; ?></h3>
<form method="post" id="form-tagihan">
  <div class="form-row">
    <input type="hidden" name="id_tagihan" value="<?php echo $edit? (int)$edit['id_tagihan'] : ''; ?>">
    <div class="field always-float">
      <select name="id_siswa" required>
        <option value="">Pilih Siswa</option>
        <?php mysqli_data_seek($siswa_rs,0); while($s=mysqli_fetch_assoc($siswa_rs)): ?>
          <option value="<?php echo $s['id_siswa']; ?>" <?php echo ($edit && $edit['id_siswa']==$s['id_siswa'])? 'selected':''; ?>><?php echo htmlspecialchars($s['nama'].' - '.$s['kelas']); ?></option>
        <?php endwhile; ?>
      </select>
      <label>Siswa</label>
    </div>
    <div class="field always-float">
      <input name="bulan" placeholder=" " required value="<?php echo $edit? htmlspecialchars($edit['bulan']) : ''; ?>">
      <label>Bulan</label>
    </div>
    <div class="field always-float">
      <input name="jumlah" type="number" step="0.01" min="0" placeholder=" " required value="<?php echo $edit? htmlspecialchars($edit['jumlah']) : ''; ?>">
      <label>Jumlah</label>
    </div>
    <div class="field always-float">
      <select name="status">
        <option value="Belum Bayar" <?php echo ($edit && $edit['status']==='Belum Bayar')? 'selected':''; ?>>Belum Bayar</option>
        <option value="Sudah Bayar" <?php echo ($edit && $edit['status']==='Sudah Bayar')? 'selected':''; ?>>Sudah Bayar</option>
      </select>
      <label>Status</label>
    </div>
    <div class="field always-float">
      <input type="date" name="tanggal_bayar" placeholder=" " value="<?php echo $edit? htmlspecialchars($edit['tanggal_bayar']) : ''; ?>">
      <label>Tanggal Bayar</label>
    </div>
    <button type="submit" name="save_tagihan" value="1"><?php echo $edit? 'Update' : 'Tambah'; ?></button>
    <?php if($edit): ?><a href="pembayaran.php">Batal</a><?php endif; ?>
  </div>
  <div style="font-size:12px;color:#6b7280;margin-bottom:10px">Jika status "Sudah Bayar" dan tanggal kosong, otomatis diisi tanggal hari ini.</div>
</form>
<script>
(function(){
  window.__dpMap = <?php echo json_encode($dp_map, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES); ?>;
})();
</script>
 
<div id="pengingat" style="margin:16px 0">
  <h3>Buat Pengingat Baru</h3>
  <form method="post">
    <input type="hidden" name="__form" value="pengingat">
    <div class="field always-float">
      <select name="id_siswa" required>
        <option value="">Pilih Siswa</option>
        <?php if($pg_siswa){ while($s=mysqli_fetch_assoc($pg_siswa)): ?>
          <option value="<?php echo $s['id_siswa']; ?>"><?php echo htmlspecialchars($s['nama'].' - '.$s['kelas']); ?></option>
        <?php endwhile; } ?>
      </select>
      <label>Siswa</label>
    </div>
    <div class="field always-float">
      <select name="id_tagihan">
        <option value="">- Tidak Ditautkan -</option>
        <?php if($pg_tagihan){ while($t=mysqli_fetch_assoc($pg_tagihan)): ?>
          <option value="<?php echo $t['id_tagihan']; ?>"><?php echo htmlspecialchars(($t['nama']??'').' - '.($t['kelas']??'').' - '.($t['bulan']??'').' - Rp '.number_format($t['jumlah'],2,',','.')); ?></option>
        <?php endwhile; } ?>
      </select>
      <label>Tagihan (opsional)</label>
    </div>
    <div class="field always-float">
      <input type="text" name="judul" placeholder=" " required>
      <label>Judul</label>
    </div>
    <div class="field always-float">
      <textarea name="pesan" placeholder=" " required style="width:100%;height:90px"></textarea>
      <label>Pesan pengingat</label>
    </div>
    <div class="field always-float">
      <select name="status_kirim">
        <option value="Terkirim">Terkirim</option>
      </select>
      <label>Status</label>
    </div>
    <button type="submit">Simpan</button>
  </form>
  <h3 style="margin-top:12px">Daftar Pengingat</h3>
  <table>
    <thead><tr><th>ID</th><th>Waktu</th><th>Siswa</th><th>Kelas</th><th>Tagihan</th><th>Judul</th><th>Status Kirim</th><th>Aksi</th></tr></thead>
    <tbody>
      <?php if($pg_list){ while($p=mysqli_fetch_assoc($pg_list)): ?>
      <tr>
        <td><?php echo $p['id_pengingat']; ?></td>
        <td><?php echo htmlspecialchars($p['created_at'] ?? ''); ?></td>
        <td><?php echo htmlspecialchars($p['nama'] ?? ''); ?></td>
        <td><?php echo htmlspecialchars($p['kelas'] ?? ''); ?></td>
        <td><?php echo htmlspecialchars(($p['bulan'] ?? '-')?:'-'); ?></td>
        <td><?php echo htmlspecialchars($p['judul'] ?? ''); ?></td>
        <td><?php echo htmlspecialchars($p['status_kirim'] ?? ''); ?></td>
        <td><a href="pembayaran.php?pg_delete=<?php echo $p['id_pengingat']; ?>#pengingat" onclick="return confirm('Hapus pengingat ini?')">Hapus</a></td>
      </tr>
      <?php endwhile; } ?>
    </tbody>
  </table>
</div>
<table><thead><tr><th>ID</th><th>Nama</th><th>Kelas</th><th>Bulan</th><th>Keterangan</th><th>Jumlah</th><th>Status</th><th>Tanggal Bayar</th><th>Bukti</th><th>Aksi</th></tr></thead><tbody>
<?php while($r=mysqli_fetch_assoc($q)): $bukti = ($r['bukti_pembayaran'] ?? '') ?: find_bukti($r['id_tagihan']); ?>
<tr>
<td><?php echo $r['id_tagihan']; ?></td>
<td><?php echo htmlspecialchars($r['nama']); ?></td>
<td><?php echo htmlspecialchars($r['kelas']); ?></td>
<?php $__bl = strtolower(trim($r['bulan'] ?? '')); $__bd = ucfirst(trim($r['bulan_daftar'] ?? '')); $__disp_bulan = ($__bl==='dp' && $__bd!=='')? $__bd : ($r['bulan'] ?? ''); $__ket = ($__bl==='dp'? 'DP' : ($__bl==='lunas'? 'Lunas' : 'Cicilan')); ?>
<td><?php echo htmlspecialchars($__disp_bulan); ?></td>
<td><?php echo htmlspecialchars($__ket); ?></td>
<td><?php echo 'Rp '.number_format($r['jumlah'],2,',','.'); ?></td>
<td><?php echo htmlspecialchars($r['status']); ?></td>
<td><?php echo htmlspecialchars($r['tanggal_bayar'] ?? ''); ?></td>
<td>
    <?php if($bukti): ?>
        <a href="../uploads/<?php echo urlencode($bukti); ?>" target="_blank">Lihat</a>
    <?php else: ?>
        -
    <?php endif; ?>
</td>
<td>
    <a href="pembayaran.php?delete=<?php echo $r['id_tagihan']; ?>" onclick="return confirm('Hapus tagihan ini?')">Hapus</a>
    <?php if($r['status']!=='Sudah Bayar'): ?> | <a href="pembayaran.php?approve=<?php echo $r['id_tagihan']; ?>">Setujui</a>
    <?php else: ?> | <a href="pembayaran.php?reject=<?php echo $r['id_tagihan']; ?>">Batalkan</a>
    <?php endif; ?>
</td>
</tr>
<?php endwhile; ?>
  </tbody></table>

</body>
</html>
