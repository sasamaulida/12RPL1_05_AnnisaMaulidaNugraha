<?php
session_name('admin_session');
session_start(); if (!isset($_SESSION['role']) || $_SESSION['role']!='admin'){ header('Location: ../login.php'); exit; }
include '../includes/db.php';
$current = basename($_SERVER['PHP_SELF']);
// Hitung jumlah bukti pembayaran yang sudah diupload namun belum disetujui
function count_pending_uploads(){
    $dir = dirname(__DIR__).DIRECTORY_SEPARATOR.'uploads';
    $count = 0;
    // Ambil id_tagihan dan status untuk dicek file buktinya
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
$summary = mysqli_query($conn, "SELECT status, COUNT(*) c, COALESCE(SUM(jumlah),0) total FROM tagihan GROUP BY status");
$list = mysqli_query($conn, "SELECT t.*, s.nama, s.kelas FROM tagihan t LEFT JOIN siswa s ON s.id_siswa=t.id_siswa ORDER BY t.id_tagihan DESC");
?>

<!DOCTYPE html><html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan</title>
    <link rel="stylesheet" href="/BimbelKu/style.css?v=2"></head><body class="admin-page">
    <h2>Laporan<?php if($pending_uploads>0): ?><span 
      class="badge"><?php echo $pending_uploads; ?></span><?php endif; ?>
    </h2>
<div class="nav">
    <a href="dashboard.php"
     class="<?php echo $current==='dashboard.php'?'active':''; ?>">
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
    </a>
    <a href="laporan.php" 
      class="<?php echo $current==='laporan.php'?'active':''; ?>">
      Laporan
    </a>

    <a href="../logout.php" 
      class="<?php echo $current==='logout.php'?'active':''; ?>">
      Logout
  </a>
</div>

<div class="cards">
<?php while($s = mysqli_fetch_assoc($summary)): ?>
    <div class="card">
        <div>Status: <strong><?php echo htmlspecialchars($s['status']); ?></strong></div>
        <div>Jumlah Tagihan: <strong><?php echo $s['c']; ?></strong></div>
        <div>Total: <strong>Rp <?php echo number_format($s['total'],2,',','.'); ?></strong></div>
    </div>
<?php endwhile; ?>
</div>
  <div class="section" id="laporan_pembayaran_admin" style="margin-top:20px">
    <h3>Laporan Pembayaran</h3>
    <?php
      // Parameter & query laporan pembayaran (dipindahkan dari admin/pembayaran.php)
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
    ?>
    <form method="get" class="row">
      <div class="field always-float">
        <input type="date" name="rp_dari" value="<?php echo htmlspecialchars($rp_dari); ?>" placeholder=" ">
        <label>Dari</label>
      </div>
      <div class="field always-float">
        <input type="date" name="rp_sampai" value="<?php echo htmlspecialchars($rp_sampai); ?>" placeholder=" ">
        <label>Sampai</label>
      </div>
      <div class="field always-float">
        <select name="rp_status">
          <option value="">Semua</option>
          <option value="Sudah Bayar" <?php echo ($rp_status==='Sudah Bayar')? 'selected':''; ?>>Sudah Bayar</option>
          <option value="Belum Bayar" <?php echo ($rp_status==='Belum Bayar')? 'selected':''; ?>>Belum Bayar</option>
        </select>
        <label>Status</label>
      </div>
      <div class="field always-float">
        <select name="rp_kelas">
          <option value="">Semua</option>
          <?php if($rp_kelas_rs){ while($k=mysqli_fetch_assoc($rp_kelas_rs)): ?>
            <option value="<?php echo htmlspecialchars($k['kelas']); ?>" <?php echo ($rp_kelas===$k['kelas'])? 'selected':''; ?>><?php echo htmlspecialchars($k['kelas']); ?></option>
          <?php endwhile; } ?>
        </select>
        <label>Kelas</label>
      </div>
      <button type="submit">Terapkan</button>
      <?php if($rp_dari!=='' || $rp_sampai!=='' || $rp_status!=='' || $rp_kelas!==''): ?><a href="laporan.php#laporan_pembayaran_admin" style="margin-left:8px">Reset</a><?php endif; ?>
      <div class="mt-1" style="font-size:12px;color:#6b7280">Gunakan tanggal bayar untuk periode laporan.</div>
      <div class="mt-1">
        <strong>Total Tagihan:</strong> <?php echo 'Rp '.number_format((float)($rp_sum_row['total_semua']??0),2,',','.'); ?>
        &nbsp;&nbsp;
        <strong>Total Terbayar:</strong> <?php echo 'Rp '.number_format((float)($rp_sum_row['total_terbayar']??0),2,',','.'); ?>
        &nbsp;&nbsp;
        <strong>Sisa:</strong> <?php $sisa=((float)($rp_sum_row['total_semua']??0))-((float)($rp_sum_row['total_terbayar']??0)); echo 'Rp '.number_format($sisa,2,',','.'); ?>
      </div>
      <div class="mt-1">
        <?php $pdf_q = 'laporan_pdf.php'; $qs = [];
          if($rp_dari!==''){ $qs[] = 'dari='.urlencode($rp_dari); }
          if($rp_sampai!==''){ $qs[] = 'sampai='.urlencode($rp_sampai); }
          if(count($qs)>0){ $pdf_q .= '?'.implode('&',$qs); }
        ?>
        <a href="<?php echo $pdf_q; ?>" target="_blank" class="btn" style="padding:6px 10px;border-radius:8px;">Export PDF</a>
      </div>
    </form>
    <table style="margin-top:10px">
      <thead><tr><th>ID</th><th>Nama</th><th>Kelas</th><th>Bulan</th><th>Keterangan</th><th>Jumlah</th><th>Status</th><th>Tanggal Bayar</th></tr></thead>
      <tbody>
        <?php if($rp_rows){ while($rr = mysqli_fetch_assoc($rp_rows)): ?>
        <tr>
          <td><?php echo $rr['id_tagihan']; ?></td>
          <td><?php echo htmlspecialchars($rr['nama'] ?? ''); ?></td>
          <td><?php echo htmlspecialchars($rr['kelas'] ?? ''); ?></td>
          <?php $__bl = strtolower(trim($rr['bulan'] ?? '')); $__bd = ucfirst(trim($rr['bulan_daftar'] ?? '')); $__disp_bulan = ($__bl==='dp' && $__bd!=='')? $__bd : ($rr['bulan'] ?? ''); $__ket = ($__bl==='dp'? 'DP' : ($__bl==='lunas'? 'Lunas' : 'Cicilan')); ?>
          <td><?php echo htmlspecialchars($__disp_bulan); ?></td>
          <td><?php echo htmlspecialchars($__ket); ?></td>
          <td><?php echo 'Rp '.number_format($rr['jumlah'],2,',','.'); ?></td>
          <td><?php echo htmlspecialchars($rr['status']); ?></td>
          <td><?php echo htmlspecialchars($rr['tanggal_bayar'] ?? ''); ?></td>
        </tr>
        <?php endwhile; } ?>
      </tbody>
    </table>
  </div>
 

<div class="section" id="rekap_absensi_admin" style="margin-top:16px">
  <h3>Rekap Absensi Siswa (Semester)</h3>
  <?php
    $r_kelas = '';
    // Default semester/year berdasarkan tanggal saat ini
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
    $r_start = null; // not used for semester mode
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
  <form method="get" class="row" style="gap:8px;align-items:flex-start;justify-content:flex-start;text-align:left">
    <div class="field always-float">
      <select name="s_type">
        <option value="ganjil" <?php echo $s_type==='ganjil'?'selected':''; ?>>Semester Ganjil</option>
        <option value="genap" <?php echo $s_type==='genap'?'selected':''; ?>>Semester Genap</option>
      </select>
      <label>Semester</label>
    </div>
    <div class="field always-float">
      <input type="number" name="s_year" value="<?php echo htmlspecialchars($s_year); ?>" min="2000" max="2100" placeholder=" ">
      <label>Tahun</label>
    </div>
    <button type="submit">Tampilkan</button>
    <a class="btn" target="_blank" href="laporan_absensi_pdf.php?s_type=<?php echo urlencode($s_type); ?>&s_year=<?php echo urlencode($s_year); ?>">Export PDF Rekap Absensi</a>
    <div class="print-header" style="margin-left:8px;display:block">Periode: <strong><?php echo htmlspecialchars($r_from); ?></strong> s/d <strong><?php echo htmlspecialchars($r_last); ?></strong> • <strong><?php echo htmlspecialchars($semester_label); ?></strong></div>
  </form>
  <table style="margin-top:8px">
    <thead>
      <tr><th>Nama</th><th>Kelas</th><th>Semester</th><th>Hadir</th><th>Tidak Hadir</th><th>% Hadir</th></tr>
    </thead>
    <tbody>
      <?php if(count($rekap_all)==0){ ?>
        <tr><td colspan="6">Belum ada data rekap untuk periode ini.</td></tr>
      <?php } else { foreach($rekap_all as $r){ $total=(int)$r['hadir'] + (int)$r['tidak']; $pct=$total>0? round($r['hadir']*100/$total,1):0; $badge = ($pct<75)?'badge-secondary':(($pct<90)?'badge-accent':'badge-primary'); ?>
        <tr>
          <td><?php echo htmlspecialchars($r['nama']); ?></td>
          <td><?php echo htmlspecialchars($r['kelas'] ?? ''); ?></td>
          <td><?php echo htmlspecialchars($semester_label); ?></td>
          <td><?php echo (int)$r['hadir']; ?></td>
          <td><?php echo (int)$r['tidak']; ?></td>
          <td><span class="badge <?php echo $badge; ?>"><?php echo $pct; ?>%</span></td>
        </tr>
      <?php } } ?>
    </tbody>
  </table>
</div>
</body></html>
