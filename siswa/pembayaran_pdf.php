<?php
session_name('siswa_session');
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role']!='siswa'){ header('Location: ../login.php'); exit; }
include '../includes/db.php';

$username = $_SESSION['username'];
$u = mysqli_fetch_assoc(mysqli_query($conn, "SELECT id_siswa,nama,kelas,bulan_daftar FROM siswa WHERE username='".mysqli_real_escape_string($conn,$username)."' LIMIT 1"));
if(!$u){ die('Akun tidak ditemukan'); }
$id_siswa = (int)$u['id_siswa'];
$nama = $u['nama'];
$kelas = $u['kelas'];

// Baca filter
$dari = isset($_GET['dari']) && $_GET['dari']!=='' ? mysqli_real_escape_string($conn, $_GET['dari']) : '';
$sampai = isset($_GET['sampai']) && $_GET['sampai']!=='' ? mysqli_real_escape_string($conn, $_GET['sampai']) : '';
$paid_only = isset($_GET['paid_only']) && $_GET['paid_only'] ? true : false;
$date_filter = '';
if ($dari!=='' && $sampai!==''){
  $date_filter = " AND DATE(tanggal_bayar) BETWEEN '$dari' AND '$sampai'";
}

// Ambil tagihan sesuai filter
if ($paid_only || $date_filter !== ''){
  // Tampilkan hanya transaksi Sudah Bayar dan terapkan filter tanggal jika ada
  $rows = mysqli_query($conn, "SELECT id_tagihan, bulan, jumlah, status, tanggal_bayar FROM tagihan WHERE id_siswa=$id_siswa AND status='Sudah Bayar' $date_filter ORDER BY tanggal_bayar DESC, id_tagihan DESC");
} else {
  // Tanpa filter -> tampilkan semua
  $rows = mysqli_query($conn, "SELECT id_tagihan, bulan, jumlah, status, tanggal_bayar FROM tagihan WHERE id_siswa=$id_siswa ORDER BY id_tagihan DESC");
}

// Ringkasan
$sum_paid_rs = mysqli_query($conn, "SELECT COUNT(*) c, COALESCE(SUM(jumlah),0) total FROM tagihan WHERE id_siswa=$id_siswa AND status='Sudah Bayar'".$date_filter);
$sum_paid = $sum_paid_rs ? mysqli_fetch_assoc($sum_paid_rs) : ['c'=>0,'total'=>0];
$sum_unpaid_rs = mysqli_query($conn, "SELECT COUNT(*) c, COALESCE(SUM(jumlah),0) total FROM tagihan WHERE id_siswa=$id_siswa AND status <> 'Sudah Bayar'");
$sum_unpaid = $sum_unpaid_rs ? mysqli_fetch_assoc($sum_unpaid_rs) : ['c'=>0,'total'=>0];

function find_bukti_name($id){
  $dir = dirname(__DIR__).DIRECTORY_SEPARATOR.'uploads';
  foreach (glob($dir.DIRECTORY_SEPARATOR.'bukti_'.((int)$id).'.*') as $f){ return basename($f); }
  return '';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Laporan Pembayaran Siswa - AlphaPro</title>
<style>
  body{font-family:Arial, sans-serif; color:#111827; margin:24px}
  .header{border-bottom:2px solid #111827;padding-bottom:10px}
  .header-top{display:flex;align-items:center;justify-content:space-between}
  .header-left{flex:0 0 210px;display:flex;align-items:center}
  .header-left .logo{width:210px;height:auto;display:flex;align-items:center;justify-content:flex-start;border-radius:8px;overflow:hidden}
  .header-right{flex:0 0 190px;font-size:12px;text-align:right}
  .header-address{text-align:center;font-size:12px;color:#6b7280;line-height:1.4;margin-top:10px}
  .section{margin-top:16px}
  .rincian-title{text-align:center;margin-top:20px;margin-bottom:4px}
  table{border-collapse:collapse;width:100%; margin-top:12px}
  th,td{border:1px solid #e5e7eb;padding:8px;text-align:left;font-size:12px}
  .toolbar{margin:10px 0}
  .btn{padding:6px 10px;border:1px solid #cbd5e1;border-radius:8px;background:#f1f5f9;cursor:pointer}
  @media print{
    @page{size:A4;margin:16mm}
    .toolbar{display:none}
    body{margin:0}
  }
</style>
</head>
<body>
<div class="toolbar">
  <button class="btn" onclick="window.print()">Cetak / Simpan PDF</button>
</div>

<?php if($paid_only || $dari!=='' || $sampai!==''): ?>
  <div class="section" style="font-size:12px;color:#374151">
  Filter: 
  <?php if ($dari!=='' && $sampai!==''): ?>
    Periode <?php echo htmlspecialchars($dari); ?> s/d <?php echo htmlspecialchars($sampai); ?>
  <?php else: ?>
    Semua Periode
  <?php endif; ?>

  <?php echo $paid_only? ' | Hanya Sudah Bayar' : ' | Semua Status'; ?>
  
  <?php if(!$paid_only && $date_filter!==''): ?>
    <div class="note">
      Catatan: Periode hanya diterapkan pada transaksi berstatus "Sudah Bayar" 
      karena tanggal bayar hanya tersedia untuk transaksi tersebut.
    </div>

  <?php endif; ?>

</div>

<?php endif; ?>
<div class="header">
  <div class="header-top">
    <div class="header-left">
      <div class="logo">
        <img src="/BimbelKu/assets/logo-alphapro.png" alt="AlphaPro" style="width:100%;height:auto;display:block;">
      </div>
    </div>
    <div class="header-right">
      Dicetak: <?php echo date('Y-m-d H:i'); ?><br>
      Siswa: <?php echo htmlspecialchars($nama); ?> (<?php echo htmlspecialchars($kelas); ?>)
    </div>
  </div>
  <div class="header-address">
    Jl. KH. Mas'ud Ruko Simpang Lima, Sasak Tiga Tridaya Sakti<br>
    Tambun Selatan, Kab. Bekasi, Jawa Barat
  </div>
</div>
<div class="section">
  <h3 class="rincian-title">Rincian Tagihan</h3>
  <table>
    <thead>
      <tr>
        <th>ID</th>
        <th>Bulan</th>
        <th>Keterangan</th>
        <th>Jumlah</th>
        <th>Status</th>
        <th>Tanggal Bayar</th>
      </tr>
    </thead>
    <tbody>
      <?php if($rows && mysqli_num_rows($rows)>0): $grand=0.0; while($r=mysqli_fetch_assoc($rows)): $grand += (float)$r['jumlah']; $__bl = strtolower(trim($r['bulan'] ?? '')); $__bd = ucfirst(trim($u['bulan_daftar'] ?? '')); $__disp_bulan = ($__bl==='dp' && $__bd!=='')? $__bd : ($r['bulan'] ?? ''); $__ket = ($__bl==='dp'? 'DP' : ($__bl==='lunas'? 'Lunas' : 'Cicilan')); ?>
      <tr>
        <td><?php echo (int)$r['id_tagihan']; ?></td>
        <td><?php echo htmlspecialchars($__disp_bulan); ?></td>
        <td><?php echo htmlspecialchars($__ket); ?></td>
        <td><?php echo 'Rp '.number_format((float)$r['jumlah'],2,',','.'); ?></td>
        <td><?php echo htmlspecialchars($r['status']); ?></td>
        <td><?php echo htmlspecialchars($r['tanggal_bayar'] ?? ''); ?></td>
      </tr>
      <?php endwhile; else: ?>
      <tr><td colspan="6">Tidak ada data tagihan.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>
<script>
  window.addEventListener('load', function(){ setTimeout(function(){ try{ window.print(); }catch(e){} }, 300); });
</script>
</body>
</html>
