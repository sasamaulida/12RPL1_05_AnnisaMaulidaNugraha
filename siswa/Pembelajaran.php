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
$current = basename($_SERVER['PHP_SELF']);

// Hitung jadwal hari ini untuk badge notifikasi
if (function_exists('date_default_timezone_set')) { @date_default_timezone_set('Asia/Jakarta'); }
$today_en = date('l');
$map = ['Sunday'=>'Minggu','Monday'=>'Senin','Tuesday'=>'Selasa','Wednesday'=>'Rabu','Thursday'=>'Kamis','Friday'=>'Jumat','Saturday'=>'Sabtu'];
$today_id = isset($map[$today_en]) ? $map[$today_en] : $today_en;
$today_id_l = strtolower($today_id);
$today_en_l = strtolower($today_en);
$like_id = "%".$today_id_l."%";
$like_en = "%".$today_en_l."%";
$tanggal_hari_ini = date('Y-m-d');
// Query terpisah agar tidak mengganggu $jadwal utama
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

// ----- JADWAL -----
$jadwal = mysqli_query($conn, "SELECT * FROM jadwal WHERE kelas='".mysqli_real_escape_string($conn,$kelas)."' ORDER BY FIELD(LOWER(hari),'senin','selasa','rabu','kamis','jumat','sabtu','minggu'), jam_mulai");

// ----- ABSENSI (ringkas + detail bulan) -----
$bulan = isset($_GET['bulan'])? mysqli_real_escape_string($conn,$_GET['bulan']) : date('Y-m');
$first_of_month = $bulan.'-01';
$end_of_month = date('Y-m-t', strtotime($first_of_month));

// Coba tentukan tanggal_mulai seperti pada siswa/absensi.php agar tidak menampilkan sebelum pendaftaran
$col_exists = mysqli_fetch_assoc(mysqli_query($conn, "SELECT 1 AS x FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME='siswa' AND COLUMN_NAME='tanggal_daftar' LIMIT 1"));
$tanggal_mulai = null;
if ($col_exists){
  $tanggal_mulai = isset($u['tanggal_daftar']) && $u['tanggal_daftar']? $u['tanggal_daftar'] : null;
}
// Ambil tanggal mulai paling awal dari jadwal untuk kelas siswa (jika ada)
$jd_mulai_row = mysqli_fetch_assoc(mysqli_query($conn, "SELECT MIN(tanggal_mulai) AS t FROM jadwal WHERE kelas='".mysqli_real_escape_string($conn,$kelas)."' AND tanggal_mulai IS NOT NULL"));
$kelas_mulai = $jd_mulai_row && $jd_mulai_row['t'] ? $jd_mulai_row['t'] : null;
if (!$tanggal_mulai){
  $min_abs = mysqli_fetch_assoc(mysqli_query($conn, "SELECT MIN(tanggal) AS t FROM absensi WHERE id_siswa=$id_siswa"));
  $tanggal_mulai = $min_abs && $min_abs['t'] ? $min_abs['t'] : null; // fallback nanti ke $first_of_month
}
// Tentukan periode awal sebagai maksimum dari kandidat yang tersedia
$candidates = [$first_of_month];
if ($tanggal_mulai) { $candidates[] = $tanggal_mulai; }
if ($kelas_mulai) { $candidates[] = $kelas_mulai; }
$periode_awal = max($candidates);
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

// ----- NILAI -----
$nilai_rows = mysqli_query($conn, "SELECT mata_pelajaran, nilai, keterangan FROM nilai WHERE id_siswa=$id_siswa ORDER BY id_nilai DESC");

// ----- MATERI -----
$db_rows = mysqli_query($conn, "SELECT * FROM materi WHERE kelas='".mysqli_real_escape_string($conn,$kelas)."' ORDER BY uploaded_at DESC, id_materi DESC");
$use_db = ($db_rows && mysqli_num_rows($db_rows)>0);
$materi_dir = dirname(__DIR__).DIRECTORY_SEPARATOR.'materi'.DIRECTORY_SEPARATOR.$kelas;
$files = [];
if (!$use_db && is_dir($materi_dir)){
  foreach (glob($materi_dir.DIRECTORY_SEPARATOR.'*') as $f){ if(is_file($f)) $files[] = basename($f); }
  rsort($files);
}
// Hitung notifikasi navbar
$__cnt_unpaid = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) c FROM tagihan WHERE id_siswa=".$id_siswa." AND status<>'Sudah Bayar'"));
$notif_pembayaran = (int)($__cnt_unpaid['c'] ?? 0);
// Notifikasi pembelajaran: jumlah jadwal hari ini yang belum ada absensi (tanpa short-circuit)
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
  <title>Pembelajaran</title>
  <link rel="stylesheet" href="/BimbelKu/style.css?v=2">
  <style>
    .nav a{
      margin-right:12px;
      position:relative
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
  </style>
</head>
<body>
  <h2>Pembelajaran</h2>
  <div class="nav">
    <a href="dashboard.php" 
      class="<?php echo $current==='dashboard.php'?'active':''; ?>">
      Dashboard
    </a>

    <a href="Pembelajaran.php" 
      class="<?php echo $current==='Pembelajaran.php'?'active':''; ?>">
      Pembelajaran
      <?php if($notif_pembelajaran>0): ?>
        <span class="nbadge">
          <?php echo $notif_pembelajaran; ?></span>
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

  <!-- JADWAL -->
  <h3>Jadwal Kelas: <?php echo htmlspecialchars($kelas); ?></h3>

  <table>
    <thead>
      <tr>
        <th>Hari</th>
        <th>Mulai</th>
        <th>Selesai</th>
        <th>Mata Pelajaran</th>
      </tr>
    </thead>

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

  <!-- ABSENSI -->
  <h3 style="margin-top:14px">Absensi Bulanan</h3>

  <form method="get" class="inline-form">
    <label>Pilih Bulan</label>
    <input 
      type="month" 
      name="bulan" 
      value="<?php echo htmlspecialchars($bulan); ?>"
    >
    <button type="submit">Terapkan</button>

    <div class="warn">
      Periode: 
      <?php echo htmlspecialchars($periode_awal); ?> 
      s/d 
      <?php echo htmlspecialchars($periode_akhir); ?>
    </div>

  </form>
  
  <div 
    class="toolbar" 
    style="background:transparent;
    box-shadow:none;
    border:0;
    padding:0;
    margin-top:6px;
    margin-bottom:10px
    "
  >
    <span class="badge b-paid">
      Hadir: <?php echo $hadir_total; ?>
    </span>

    <span class="badge b-unpaid">
      Tidak Hadir: <?php echo $tidak_total; ?>
    </span>

    <span class="warn">
      Persentase Hadir: <strong><?php echo $pct; ?>%</strong>
    </span>

    <form 
      action="pembelajaran_pdf.php" 
      method="get" 
      target="_blank" 
      style="
        display:inline-block;
        margin-left:8px;
        background:transparent;
        box-shadow:none;
        border:0;
        padding:0;
        margin:0
      "
    >
      <input 
        type="hidden" 
        name="bulan" 
        value="<?php echo htmlspecialchars($bulan); ?>"
      >
      <button type="submit" class="btn">Export PDF</button>
    </form>
  </div>

  <table>
    <thead>
      <tr>
        <th>Tanggal</th>
        <th>Jam</th>
        <th>Mata Pelajaran</th>
        <th>Status</th>
      </tr>
    </thead>

    <tbody>
      <?php if($detail_abs && mysqli_num_rows($detail_abs)>0): while($d=mysqli_fetch_assoc($detail_abs)): ?>
        <tr>
          <td><?php echo htmlspecialchars($d['tanggal']); ?></td>
          <?php
            $jm = (isset($d['jam_mulai']) && $d['jam_mulai']!==null)? substr((string)$d['jam_mulai'],0,5) : '';
            $js = (isset($d['jam_selesai']) && $d['jam_selesai']!==null)? substr((string)$d['jam_selesai'],0,5) : '';
            $mapel_val = isset($d['mata_pelajaran']) && $d['mata_pelajaran']!==null ? (string)$d['mata_pelajaran'] : '';
            if ($jm==='' && $js===''){
              $ts = strtotime($d['tanggal']);
              $dow = (int)date('N', $ts); // 1=Mon .. 7=Sun
              $hari_map = [1=>'senin',2=>'selasa',3=>'rabu',4=>'kamis',5=>'jumat',6=>'sabtu',7=>'minggu'];
              $hari_lower = $hari_map[$dow] ?? '';
              if ($hari_lower!==''){
                $q_j = mysqli_query($conn, "SELECT jam_mulai,jam_selesai,mata_pelajaran FROM jadwal WHERE kelas='".mysqli_real_escape_string($conn,$kelas)."' AND LOWER(hari)='".$hari_lower."' ORDER BY jam_mulai LIMIT 1");
                if ($q_j && ($jj = mysqli_fetch_assoc($q_j))){
                  if (!empty($jj['jam_mulai'])){ $jm = substr((string)$jj['jam_mulai'],0,5); }
                  if (!empty($jj['jam_selesai'])){ $js = substr((string)$jj['jam_selesai'],0,5); }
                  if ($mapel_val==='\0' || $mapel_val===''){
                    if (!empty($jj['mata_pelajaran'])){ $mapel_val = (string)$jj['mata_pelajaran']; }
                  }
                }
              }
            }
            $jam_tampil = ($jm!=='' && $js!=='')? ($jm.' - '.$js) : '- - -';
          ?>
          <td><?php echo htmlspecialchars($jam_tampil); ?></td>
          <td><?php echo htmlspecialchars($mapel_val); ?></td>
          <td><?php if($d['status']==='Hadir'): ?><span class="badge b-paid">Hadir</span><?php else: ?><span class="badge b-unpaid">Tidak Hadir</span><?php endif; ?></td>
        </tr>
      <?php endwhile; else: ?>
        <tr><td colspan="4">Belum ada data absensi pada periode ini.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>

  <!-- NILAI -->
  <h3 style="margin-top:14px">Nilai Saya - <?php echo htmlspecialchars($u['nama']); ?> (<?php echo htmlspecialchars($u['kelas']); ?>)</h3>
  <table>
    <thead><tr><th>Mata Pelajaran</th><th>Nilai</th><th>Keterangan</th></tr></thead>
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

  <!-- MATERI -->
  <h3 style="margin-top:14px">Materi Terbaru (<?php echo htmlspecialchars($kelas); ?>)</h3>
  <?php if($use_db): ?>
    <ul style="padding-left:18px">
      <?php while($m=mysqli_fetch_assoc($db_rows)): ?>
        <li><a target="_blank" href="../uploads/materi/<?php echo urlencode($m['filename']); ?>"><?php echo htmlspecialchars($m['judul']); ?></a></li>
      <?php endwhile; ?>
    </ul>
  <?php elseif(count($files)==0): ?>
    <p>Tidak ada materi.</p>
  <?php else: ?>
    <ul style="padding-left:18px">
      <?php foreach($files as $f): ?>
        <li><a target="_blank" href="../materi/<?php echo rawurlencode($kelas).'/'.rawurlencode($f); ?>"><?php echo htmlspecialchars($f); ?></a></li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</body>
</html>
