<?php
session_name('admin_session');
session_start(); if (!isset($_SESSION['role']) || $_SESSION['role']!='admin'){ header('Location: ../login.php'); exit; }
include '../includes/db.php';
$dari = isset($_GET['dari']) ? $_GET['dari'] : '';
$sampai = isset($_GET['sampai']) ? $_GET['sampai'] : '';
$filters = [];
$where_paid = "WHERE t.status='Sudah Bayar'";
if ($dari !== '' && $sampai !== ''){
    $dari_sql = mysqli_real_escape_string($conn, $dari);
    $sampai_sql = mysqli_real_escape_string($conn, $sampai);
    $where_paid .= " AND DATE(t.tanggal_bayar) BETWEEN '$dari_sql' AND '$sampai_sql'";
    $filters[] = "Periode: $dari s/d $sampai";
}

// Ringkasan
$sum_paid_rs = mysqli_query($conn, "SELECT COUNT(*) c, COALESCE(SUM(jumlah),0) total FROM tagihan t $where_paid");
$sum_paid = $sum_paid_rs ? mysqli_fetch_assoc($sum_paid_rs) : ['c'=>0,'total'=>0];
$unpaid_rs = mysqli_query($conn, "SELECT COUNT(*) c, COALESCE(SUM(jumlah),0) total FROM tagihan WHERE status <> 'Sudah Bayar'");
$unpaid = $unpaid_rs ? mysqli_fetch_assoc($unpaid_rs) : ['c'=>0,'total'=>0];

// Rincian transaksi terbayar
$detail = mysqli_query($conn, "SELECT t.id_tagihan, s.nama, s.kelas, s.bulan_daftar, t.bulan, t.jumlah, t.tanggal_bayar FROM tagihan t LEFT JOIN siswa s ON s.id_siswa=t.id_siswa $where_paid ORDER BY t.tanggal_bayar DESC, t.id_tagihan DESC");

// Tanggal untuk tanda tangan (format Indonesia)
$bulan_indo = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
$hari_ini = (int)date('d');
$bulan_ini = (int)date('n');
$tahun_ini = date('Y');
$tanggal_indo = $hari_ini.' '.$bulan_indo[$bulan_ini-1].' '.$tahun_ini;
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Laporan Pembayaran - AlphaPro</title>
<style>
  /* Layout & Typography */
  @page{ 
    size:A4; 
    margin: 20mm 
  }
  body{ 
    font-family: Arial, Helvetica, sans-serif; 
    color:#111827; 
    margin:0; 
    font-size:12pt; 
  }
  .header{ 
    border-bottom:2px solid #111827; 
    padding-bottom:10px; 
  }
  .header-top{ 
    display:flex; 
    align-items:center; 
    justify-content:space-between; 
  }
  .header-left{ 
    flex:0 0 210px; 
    display:flex; 
    align-items:center; 
  }
  .header-left .logo{ 
    width:260px; 
    height:auto; 
    display:flex; 
    align-items:center; 
    justify-content:flex-start; 
    border-radius:8px; 
    overflow:hidden; 
  }
  .header-right{ 
    flex:0 0 190px; 
    font-size:11px; 
    text-align:right; 
  }
  .header-address{ 
    text-align:center; 
    font-size:11px; 
    color:#374151; 
    line-height:1.4; 
    margin-top:10px; 
  }
  .doc-title{ 
    text-align:center; 
    font-weight:700; 
    margin:12px auto 4px; 
    font-size:16px; 
  }
  .section{ 
    margin-top:14px 
  }
  .filters{ 
    font-size:11px; 
    color:#374151 
  }

  /* Summary rows (no boxes) */
  .summary{ 
    margin-top:6px 
  }
  .summary .row{ 
    display:flex; 
    gap:12px; 
    align-items:baseline; 
    padding:4px 0; 
    border-bottom:1px solid #e5e7eb 
  }
  .summary .label{ 
    min-width:260px; 
    color:#111827; 
    font-size:12pt; 
    font-weight:600 
  }
  .summary .value{ 
    font-weight:700; 
    font-size:12pt 
  }

  /* Table */
  table{ 
    border-collapse:collapse; 
    width:100%; 
    margin:10px auto 0 
  }
  th,td{ 
    border:1px solid #111827; 
    padding:8px 10px; 
    text-align:left; 
    font-size:11pt 
  }
  thead th{ 
    background:#f3f4f6 
  }
  tfoot td{ 
    font-weight:700 
  }

  /* Signatures */
  .sign{ 
    display:flex; 
    justify-content:space-between; 
    margin-top:36px 
  }
  .sign .box{ 
    width:260px; 
    text-align:center 
  }
  .sign .line{
    margin-top:64px;
    border-top:1px solid #111827;
    padding-top:4px;
    width:140px;
    margin-left:auto;
    margin-right:auto;
  }
  .note{ 
    font-size:10pt; 
    color:#374151; 
    margin-top:6px }

  /* Container */
  .container{ padding:10mm 16mm 16mm }
  @media print{ body{ margin:0 } }
</style>
</head>
<body>
<div class="container">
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
<div class="doc-title">Laporan Pembayaran</div>
<div class="section">
  <div class="filters">
    <?php echo count($filters)>0? implode(' | ', array_map('htmlspecialchars',$filters)) : 'Periode: Semua'; ?>
  </div>
  
</div>
<div class="section">
  <h3>Rincian Transaksi Sudah Bayar</h3>
  <table>
    <thead>
      <tr>
        <th>ID</th><th>Nama</th><th>Kelas</th><th>Bulan</th><th>Keterangan</th><th>Jumlah</th><th>Tanggal Bayar</th>
      </tr>
    </thead>
    <tbody>
      <?php $grand=0.0; if ($detail && mysqli_num_rows($detail)>0): while($r=mysqli_fetch_assoc($detail)): $grand += (float)$r['jumlah']; $__bl = strtolower(trim($r['bulan'] ?? '')); $__bd = ucfirst(trim($r['bulan_daftar'] ?? '')); $__disp_bulan = ($__bl==='dp' && $__bd!=='')? $__bd : ($r['bulan'] ?? ''); $__ket = ($__bl==='dp'? 'DP' : ($__bl==='lunas'? 'Lunas' : 'Cicilan')); ?>
      <tr>
        <td><?php echo (int)$r['id_tagihan']; ?></td>
        <td><?php echo htmlspecialchars($r['nama']); ?></td>
        <td><?php echo htmlspecialchars($r['kelas']); ?></td>
        <td><?php echo htmlspecialchars($__disp_bulan); ?></td>
        <td><?php echo htmlspecialchars($__ket); ?></td>
        <td><?php echo 'Rp '.number_format((float)$r['jumlah'],2,',','.'); ?></td>
        <td><?php echo htmlspecialchars($r['tanggal_bayar']); ?></td>
      </tr>
      <?php endwhile; ?>
      <tr>
        <td colspan="5" style="font-weight:700; text-align:left;">Total</td>
        <td colspan="2" style="font-weight:700; text-align:right;">Rp <?php echo number_format($grand,2,',','.'); ?></td>
      </tr>
      <?php else: ?>
      <tr><td colspan="7">Tidak ada transaksi pada periode ini.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
  <div class="note">Catatan: Laporan ini memuat transaksi berstatus "Sudah Bayar"<?php echo $dari&&$sampai? ' pada periode yang dipilih.':' untuk seluruh periode.'; ?></div>
</div>
<div class="section sign">
  <div class="box">
    Mengetahui,<br>
    Kepala Cabang<br>
    <div class="line">&nbsp;</div>
  </div>
  <div class="box">
    Bekasi, <?php echo htmlspecialchars($tanggal_indo); ?><br>
    Admin<br>
    <div class="line">&nbsp;</div>
  </div>
</div>
</div>
<script>
  // Auto open print dialog on load for convenience
  window.addEventListener('load', function(){
    setTimeout(function(){ try{ window.print(); }catch(e){} }, 300);
  });
  </script>
</body>
</html>
