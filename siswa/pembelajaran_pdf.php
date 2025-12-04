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
$nama = $u['nama'];

$bulan = isset($_GET['bulan'])? mysqli_real_escape_string($conn,$_GET['bulan']) : date('Y-m');
$first_of_month = $bulan.'-01';
$end_of_month = date('Y-m-t', strtotime($first_of_month));

$col_exists = mysqli_fetch_assoc(mysqli_query($conn, "SELECT 1 AS x FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME='siswa' AND COLUMN_NAME='tanggal_daftar' LIMIT 1"));
$tanggal_mulai = null;
if ($col_exists){
  $tanggal_mulai = isset($u['tanggal_daftar']) && $u['tanggal_daftar']? $u['tanggal_daftar'] : null;
}
if (!$tanggal_mulai){
  $min_abs = mysqli_fetch_assoc(mysqli_query($conn, "SELECT MIN(tanggal) AS t FROM absensi WHERE id_siswa=$id_siswa"));
  $tanggal_mulai = $min_abs && $min_abs['t'] ? $min_abs['t'] : $first_of_month;
}
$periode_awal = max($first_of_month, $tanggal_mulai);
$periode_akhir = $end_of_month;

$sum = mysqli_fetch_assoc(mysqli_query($conn, "SELECT 
  SUM(CASE WHEN status='Hadir' THEN 1 ELSE 0 END) AS hadir,
  SUM(CASE WHEN status='Tidak Hadir' THEN 1 ELSE 0 END) AS tidak
  FROM absensi WHERE id_siswa=$id_siswa AND tanggal BETWEEN '$periode_awal' AND '$periode_akhir'"));
$hadir_total = $sum? (int)$sum['hadir'] : 0;
$tidak_total = $sum? (int)$sum['tidak'] : 0;
$total = $hadir_total + $tidak_total;
$pct = $total>0? round($hadir_total*100/$total,1):0;

$detail_abs = mysqli_query($conn, "SELECT a.tanggal, j.mata_pelajaran, j.jam_mulai, j.jam_selesai, a.status
  FROM absensi a 
  LEFT JOIN jadwal j ON j.id_jadwal=a.id_jadwal
  WHERE a.id_siswa=$id_siswa AND a.tanggal BETWEEN '$periode_awal' AND '$periode_akhir'
  ORDER BY a.tanggal DESC, j.jam_mulai");

$nilai_rows = mysqli_query($conn, "SELECT mata_pelajaran, nilai, keterangan FROM nilai WHERE id_siswa=$id_siswa ORDER BY id_nilai DESC");

$jadwal = mysqli_query($conn, "SELECT * FROM jadwal WHERE kelas='".mysqli_real_escape_string($conn,$kelas)."' ORDER BY FIELD(LOWER(hari),'senin','selasa','rabu','kamis','jumat','sabtu','minggu'), jam_mulai");
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Cetak Pembelajaran - AlphaPro</title>
<style>
  body{
    font-family:Arial, sans-serif; 
    color:#111827; 
    margin:24px
  }
  .header{
    border-bottom:2px solid #111827;
    padding-bottom:10px
  }
  .header-top{
    display:flex;
    align-items:center;
    justify-content:space-between
  }
  .header-left{
    flex:0 0 210px;
    display:flex;
    align-items:center
  }
  .header-left .logo{
    width:210px;
    height:auto;
    display:flex;
    align-items:center;
    justify-content:flex-start;
    border-radius:8px;
    overflow:hidden
  }
  .header-right{
    flex:0 0 190px;
    font-size:12px;
    text-align:right
  }
  .header-address{
    text-align:center;
    font-size:12px;
    color:#6b7280;
    line-height:1.4;
    margin-top:10px}
  h3{
    margin:16px 0 8px 0
  }
  table{
    border-collapse:collapse;
    width:100%
  }
  th,td{
    border:1px solid #e5e7eb;
    padding:8px;
    text-align:left;
    font-size:12px
  }
  .toolbar{
    margin:10px 0
  }
  .btn{
    padding:6px 10px;
    border:1px solid #cbd5e1;
    border-radius:8px;
    background:#f1f5f9;
    cursor:pointer
  }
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

<h3>Rincian Absensi</h3>
<table>
  <thead>
    <tr>
      <th>Tanggal</th><th>Jam</th><th>Mata Pelajaran</th><th>Status</th>
    </tr>
  </thead>
  <tbody>
    <?php if($detail_abs && mysqli_num_rows($detail_abs)>0): while($d=mysqli_fetch_assoc($detail_abs)):
      $tgl = $d['tanggal'] ?? '';
      $jm  = $d['jam_mulai'] ?? '';
      $js  = $d['jam_selesai'] ?? '';
      $mp  = $d['mata_pelajaran'] ?? '';
      $st  = $d['status'] ?? '';
      // Fallback seperti di siswa/Pembelajaran.php jika jam masih kosong
      if ($jm==='' && $js===''){
        $ts = strtotime($tgl);
        if ($ts){
          $dow = (int)date('N', $ts); // 1=Mon .. 7=Sun
          $hari_map = [1=>'senin',2=>'selasa',3=>'rabu',4=>'kamis',5=>'jumat',6=>'sabtu',7=>'minggu'];
          $hari_lower = $hari_map[$dow] ?? '';
          if ($hari_lower!==''){
            $q_j = mysqli_query($conn, "SELECT jam_mulai,jam_selesai,mata_pelajaran FROM jadwal WHERE kelas='".mysqli_real_escape_string($conn,$kelas)."' AND LOWER(hari)='".$hari_lower."' ORDER BY jam_mulai LIMIT 1");
            if ($q_j && ($jj = mysqli_fetch_assoc($q_j))){
              if (!empty($jj['jam_mulai'])){ $jm = substr((string)$jj['jam_mulai'],0,5); }
              if (!empty($jj['jam_selesai'])){ $js = substr((string)$jj['jam_selesai'],0,5); }
              if ($mp==='' && !empty($jj['mata_pelajaran'])){ $mp = (string)$jj['mata_pelajaran']; }
            }
          }
        }
      }
      $jam_tampil = ($jm!=='' && $js!=='') ? ($jm.' - '.$js) : '-';
    ?>
    <tr>
      <td><?php echo htmlspecialchars($tgl); ?></td>
      <td><?php echo htmlspecialchars($jam_tampil); ?></td>
      <td><?php echo htmlspecialchars($mp); ?></td>
      <td><?php echo htmlspecialchars($st); ?></td>
    </tr>
    <?php endwhile; else: ?>
    <tr><td colspan="4">Belum ada data absensi pada periode ini.</td></tr>
    <?php endif; ?>
  </tbody>
</table>

<h3>Nilai</h3>
<table>
  <thead>
    <tr>
      <th>Mata Pelajaran</th><th>Nilai</th><th>Keterangan</th>
    </tr>
  </thead>
  <tbody>
    <?php if($nilai_rows && mysqli_num_rows($nilai_rows)>0): while($n = mysqli_fetch_assoc($nilai_rows)): ?>
    <tr>
      <td><?php echo htmlspecialchars($n['mata_pelajaran']); ?></td>
      <td><?php echo htmlspecialchars($n['nilai']); ?></td>
      <td><?php echo htmlspecialchars($n['keterangan']); ?></td>
    </tr>
    <?php endwhile; else: ?>
    <tr><td colspan="3">Belum ada nilai.</td></tr>
    <?php endif; ?>
  </tbody>
</table>

<h3>Ringkasan Jadwal Kelas (<?php echo htmlspecialchars($kelas); ?>)</h3>
<table>
  <thead><tr><th>Hari</th><th>Mulai</th><th>Selesai</th><th>Mata Pelajaran</th></tr></thead>
  <tbody>
    <?php if($jadwal && mysqli_num_rows($jadwal)>0): while($j=mysqli_fetch_assoc($jadwal)): ?>
    <tr>
      <td><?php echo htmlspecialchars($j['hari']); ?></td>
      <td><?php echo htmlspecialchars($j['jam_mulai']); ?></td>
      <td><?php echo htmlspecialchars($j['jam_selesai']); ?></td>
      <td><?php echo htmlspecialchars($j['mata_pelajaran']); ?></td>
    </tr>
    <?php endwhile; else: ?>
    <tr><td colspan="4">Tidak ada jadwal.</td></tr>
    <?php endif; ?>
  </tbody>
</table>

<div class="section" style="font-size:12px;margin-top:8px">
  <div>Periode: <?php echo htmlspecialchars($periode_awal); ?> s/d <?php echo htmlspecialchars($periode_akhir); ?></div>
  <div>Hadir: <?php echo (int)$hadir_total; ?> pertemuan (Persentase: <?php echo $pct; ?>%)</div>
  <div>Tidak Hadir: <?php echo (int)$tidak_total; ?> pertemuan</div>
</div>

<script>
  window.addEventListener('load', function(){ setTimeout(function(){ try{ window.print(); }catch(e){} }, 300); });
</script>
</body>
</html>
