<?php
session_name('admin_session');
session_start(); if (!isset($_SESSION['role']) || $_SESSION['role']!='admin'){ header('Location: ../login.php'); exit; }
include '../includes/db.php';

$r_kelas = '';
// Semester params
$nowMonth = (int)date('n');
$default_type = ($nowMonth <= 6) ? 'genap' : 'ganjil';
$default_year = (int)date('Y');
$s_type = isset($_GET['s_type']) ? ($_GET['s_type']==='ganjil'?'ganjil':'genap') : $default_type;
$s_year = isset($_GET['s_year']) ? (int)$_GET['s_year'] : $default_year;
if ($s_type==='genap'){
  $r_from = sprintf('%04d-01-01',$s_year);
  $r_last = date('Y-m-t', strtotime(sprintf('%04d-06-01',$s_year)));
  $semester_label = 'Genap '.$s_year;
} else {
  $r_from = sprintf('%04d-07-01',$s_year);
  $r_last = date('Y-m-t', strtotime(sprintf('%04d-12-01',$s_year)));
  $semester_label = 'Ganjil '.$s_year;
}
$r_start = null;
$rekap_all = [];
$where_kelas = ($r_kelas!=='') ? "WHERE s.kelas='".$r_kelas."'" : "";
$rs = mysqli_query($conn,
  "SELECT s.id_siswa, s.nama, s.kelas,
          SUM(CASE WHEN a.status='Hadir' THEN 1 ELSE 0 END) AS hadir,
          SUM(CASE WHEN a.status='Tidak Hadir' THEN 1 ELSE 0 END) AS tidak
   FROM siswa s
   LEFT JOIN absensi a ON a.id_siswa=s.id_siswa AND a.tanggal BETWEEN '".$r_from."' AND '".$r_last."' 
   " . $where_kelas . "
   GROUP BY s.id_siswa, s.nama, s.kelas
   ORDER BY s.kelas, s.nama");
if ($rs){ while($row=mysqli_fetch_assoc($rs)){ $rekap_all[]=$row; } }
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Rekap Absensi Siswa - AlphaPro</title>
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
    border-radius:8px;
    display:flex;
    align-items:center;
    justify-content:flex-start;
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
    margin-top:10px
  }
  .section{
    margin-top:16px
  }
  .filters{
    font-size:12px; 
    color:#374151
  }
  table{
    border-collapse:collapse;
    width:100%; 
    margin-top:12px
  }
  th,td{
    border:1px solid #e5e7eb;
    padding:8px;
    text-align:left;
    font-size:12px
  }
  tfoot td{
    font-weight:700
  }
  .toolbar{
    margin:10px 0
  }
  .btn{
    padding:6px 10px;
    border:1px solid #cbd5e1;
    border-radius:8px;
    background:#f1f5f9;
    cursor:pointer;
    text-decoration:none;
    color:#111827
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
      Admin: <?php echo htmlspecialchars($_SESSION['username'] ?? ''); ?>
    </div>
  </div>
  <div class="header-address">
    Jl. KH. Mas'ud Ruko Simpang Lima, Sasak Tiga Tridaya Sakti<br>
    Tambun Selatan, Kab. Bekasi, Jawa Barat
  </div>
</div>
<div class="section">
  <div class="filters">
    Semester: <strong><?php echo htmlspecialchars($semester_label); ?></strong> |
    Periode: <strong><?php echo htmlspecialchars($r_from); ?> s/d <?php echo htmlspecialchars($r_last); ?></strong>
  </div>
  <table>
    <thead>
      <tr>
        <th>Nama</th>
        <th>Kelas</th>
        <th>Semester</th>
        <th>Hadir</th>
        <th>Tidak Hadir</th>
        <th>% Hadir</th>
      </tr>
    </thead>
    <tbody>
      <?php if(count($rekap_all)==0){ ?>
        <tr><td colspan="6">Belum ada data rekap untuk periode ini.</td></tr>
      <?php } else { foreach($rekap_all as $r){ $total=(int)$r['hadir'] + (int)$r['tidak']; $pct=$total>0? round($r['hadir']*100/$total,1):0; ?>
        <tr>
          <td><?php echo htmlspecialchars($r['nama']); ?></td>
          <td><?php echo htmlspecialchars($r['kelas'] ?? ''); ?></td>
          <td><?php echo htmlspecialchars($semester_label); ?></td>
          <td><?php echo (int)$r['hadir']; ?></td>
          <td><?php echo (int)$r['tidak']; ?></td>
          <td>
            <?php echo $pct; ?>%
          </td>
        </tr>
      <?php } } ?>
    </tbody>
  </table>
</div>
<script>
  // Otomatis buka dialog cetak saat dibuka
  window.addEventListener('load', function(){ setTimeout(function(){ try{ window.print(); }catch(e){} }, 300); });
</script>
</body>
</html>
