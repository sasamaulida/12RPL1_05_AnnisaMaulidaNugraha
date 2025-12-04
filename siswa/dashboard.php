<?php
session_name('siswa_session');
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'siswa') {
    header('Location: ../login.php');
    exit;
}
include '../includes/db.php';
$username = $_SESSION['username'];
$u = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM siswa WHERE username='".mysqli_real_escape_string($conn,$username)."' LIMIT 1"));
$id_siswa = $u ? (int)$u['id_siswa'] : 0;
$kelas = $u ? $u['kelas'] : '';
$current = basename($_SERVER['PHP_SELF']);
// Billing summary
$sum = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) c, COALESCE(SUM(jumlah),0) total FROM tagihan WHERE id_siswa=$id_siswa AND status='Belum Bayar'"));
$belum_count = $sum ? (int)$sum['c'] : 0;
$belum_total = $sum ? (float)$sum['total'] : 0.0;
// Sudah dibayar summary
$sum_paid = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COALESCE(SUM(jumlah),0) total FROM tagihan WHERE id_siswa=$id_siswa AND status='Sudah Bayar' AND LOWER(bulan)<>'dp'"));
$sudah_total = $sum_paid ? (float)$sum_paid['total'] : 0.0;
// Tenor dari paket bulan daftar
$first_bill = mysqli_fetch_assoc(mysqli_query($conn, "SELECT bulan FROM tagihan WHERE id_siswa=$id_siswa ORDER BY id_tagihan ASC LIMIT 1"));
$bulan_daftar_txt = '';
// Prioritas gunakan snapshot di siswa jika tersedia
if (!empty($u['bulan_daftar'])){
    $bulan_daftar_txt = strtolower(trim($u['bulan_daftar']));
} else if ($first_bill){
    $tmp_bulan = strtolower(trim($first_bill['bulan']));
    // Jika tagihan pertama adalah DP, jangan jadikan bulan mulai
    if ($tmp_bulan !== 'dp'){ $bulan_daftar_txt = $tmp_bulan; }
}
$bulan_kode = $bulan_daftar_txt ? preg_replace('/[^a-z0-9]+/','', $bulan_daftar_txt) : '';

// Siapkan sumber data paket: prioritas snapshot pada siswa, jika kosong gunakan biaya_bulan
$row = null;
if (!empty($u['cicil_bulanan']) || !empty($u['cicil_bulan']) || !empty($u['paket_total'])){
    $row = [
        'total' => (int)($u['paket_total'] ?? 0),
        'dp' => (int)($u['paket_dp'] ?? 0),
        'cicil_bulanan' => (int)($u['cicil_bulanan'] ?? 0),
        'cicil_bulan' => (int)($u['cicil_bulan'] ?? 0),
        'cicil_terakhir' => (int)($u['cicil_terakhir'] ?? 0),
        'catatan' => (string)($u['paket_catatan'] ?? ''),
    ];
} else {
    $biaya_rs = mysqli_query($conn, "SELECT * FROM biaya_bulan");
    $biaya_map = [];
    if ($biaya_rs){ while($r=mysqli_fetch_assoc($biaya_rs)){ $k = preg_replace('/[^a-z0-9]+/','', strtolower(trim($r['kode']))); $biaya_map[$k]=$r; } }
    if ($bulan_kode && isset($biaya_map[$bulan_kode])){ $row = $biaya_map[$bulan_kode]; }
}

$tenor_text = '';
$tenor_text_remain = '';
$sisa_dari_paket = null;
$next_payment_amount = null;
$next_payment_month = '';
$perkiraan_lunas_bulan = '';
if ($row){
    if (!empty($row['catatan'])) { $tenor_text = $row['catatan']; }
    else {
        $n = (int)$row['cicil_bulan'];
        $bulanan_int = (int)$row['cicil_bulanan'];
        $bulanan_fmt = number_format($bulanan_int,0,',','.');
        $last = isset($row['cicil_terakhir']) ? (int)$row['cicil_terakhir'] : 0;
        // Tenor paket awal (untuk referensi)
        if ($n>0 || $last>0){
            if ($last>0) { $tenor_text = 'Rp '.$bulanan_fmt.' × '.$n.' bulan, terakhir '.number_format($last,0,',','.').' × 1 bulan'; }
            else { $tenor_text = 'Rp '.$bulanan_fmt.' × '.$n.' bulan'; }
        }
        // Hitung sisa dari paket berdasarkan pembayaran yang telah disetujui
        $initial_remaining = max(0, (int)$row['total'] - (int)$row['dp']);
        $paid_against_remaining = min($initial_remaining, (int)$sudah_total);
        $remain_amount = max(0, $initial_remaining - $paid_against_remaining);
        $sisa_dari_paket = $remain_amount;
        // Bentuk daftar angsuran: [bulanan ...] kemudian [last jika ada]
        $installs = [];
        if ($n>0){ for($i=0;$i<$n;$i++){ $installs[] = $bulanan_int; } }
        if ($last>0){ $installs[] = $last; }
        // Kurangi pembayaran terhadap daftar angsuran dari depan
        $paid_left = $paid_against_remaining;
        $remaining_installs = $installs;
        foreach ($installs as $idx=>$amt){
            if ($paid_left >= $amt){ $paid_left -= $amt; unset($remaining_installs[$idx]); }
            else { break; }
        }
        // Tentukan pembayaran berikutnya dan bulan estimasi
        $months_seq = ['januari','februari','maret','april','mei','juni','juli','agustus','september','oktober','november','desember'];
        $start_idx = array_search($bulan_kode, $months_seq);
        if ($start_idx === false){ $start_idx = 0; }
        $paid_install_count = count($installs) - count($remaining_installs);
        // Cicilan dimulai bulan setelah bulan_daftar (DP dibayar di bulan_daftar)
        $next_idx = ($start_idx + 1 + $paid_install_count) % 12;
        if (!empty($remaining_installs)){
            $next_payment_amount = reset($remaining_installs);
            $next_payment_month = ucfirst($months_seq[$next_idx]);
        }
        $total_install_count = count($installs);
        if ($total_install_count>0){
            // Jika start di bulan setelah bulan_daftar, maka akhir = start_idx + 1 + (total_install_count - 1)
            $last_install_idx = ($start_idx + 1 + $total_install_count - 1) % 12;
            $perkiraan_lunas_bulan = ucfirst($months_seq[$last_install_idx]);
            if ($remain_amount<=0){ $perkiraan_lunas_bulan = 'Lunas'; }
        }
        // Ringkas sisa angsuran menjadi teks
        if ($remain_amount <= 0){
            $tenor_text_remain = 'Lunas';
        } else {
            $count_full = 0; $has_last = false; $last_val = $last;
            // hitung berapa yang tersisa bernilai cicil_bulanan
            foreach ($remaining_installs as $i=>$v){ if ($v === $bulanan_int) $count_full++; }
            // apakah last belum terbayar?
            if ($last>0){
                $keys = array_keys($remaining_installs);
                if (!empty($keys)){
                    $last_key = max($keys);
                    if ($remaining_installs[$last_key] === $last){ $has_last = true; }
                }
            }
            if ($has_last && $count_full>0){
                $tenor_text_remain = 'Rp '.$bulanan_fmt.' × '.$count_full.' bulan, terakhir '.number_format($last,0,',','.').' × 1 bulan';
            } elseif ($has_last && $count_full===0){
                $tenor_text_remain = 'Terakhir '.number_format($last,0,',','.').' × 1 bulan';
            } else {
                $tenor_text_remain = 'Rp '.$bulanan_fmt.' × '.$count_full.' bulan';
            }
        }
    }
}
// Today's schedule
// Pastikan timezone lokal agar hari sesuai (menghindari pergeseran UTC)
if (function_exists('date_default_timezone_set')) { @date_default_timezone_set('Asia/Jakarta'); }
$today_en = date('l');
$map = ['Sunday'=>'Minggu','Monday'=>'Senin','Tuesday'=>'Selasa','Wednesday'=>'Rabu','Thursday'=>'Kamis','Friday'=>'Jumat','Saturday'=>'Sabtu'];
$today_id = isset($map[$today_en]) ? $map[$today_en] : $today_en;
// Normalisasi perbandingan hari agar tahan terhadap perbedaan spasi/huruf besar-kecil
$today_id_l = strtolower($today_id);
$today_en_l = strtolower($today_en);
$like_id = "%".$today_id_l."%";
$like_en = "%".$today_en_l."%";
$jadwal = mysqli_query(
    $conn,
    "SELECT * FROM jadwal ".
    "WHERE kelas='".mysqli_real_escape_string($conn,$kelas)."' ".
    "AND (LOWER(hari) LIKE '".$like_id."' OR LOWER(hari) LIKE '".$like_en."') ".
    "ORDER BY jam_mulai LIMIT 5"
);
// Fallback: jika hasil kosong atau query gagal, lakukan filter di PHP
$jadwal_rows = [];
if ($jadwal && mysqli_num_rows($jadwal) > 0){
    while($r = mysqli_fetch_assoc($jadwal)){ $jadwal_rows[] = $r; }
} else {
    $all = mysqli_query($conn, "SELECT * FROM jadwal WHERE kelas='".mysqli_real_escape_string($conn,$kelas)."' ORDER BY jam_mulai");
    if ($all){
        while($r = mysqli_fetch_assoc($all)){
            $h = strtolower(trim((string)($r['hari'] ?? '')));
            if ($h!=='' && (strpos($h, $today_id_l)!==false || strpos($h, $today_en_l)!==false)){
                $jadwal_rows[] = $r;
            }
        }
    }
}
// Today's date for attendance
$tanggal_hari_ini = date('Y-m-d');
// Recent materials: prefer DB table 'materi', fallback to filesystem ../materi/{kelas}
$materi_db = mysqli_query($conn, "SELECT * FROM materi WHERE kelas='".mysqli_real_escape_string($conn,$kelas)."' ORDER BY uploaded_at DESC, id_materi DESC LIMIT 5");
$materi_db_has = ($materi_db && mysqli_num_rows($materi_db)>0);
$materi_dir = dirname(__DIR__).DIRECTORY_SEPARATOR.'materi'.DIRECTORY_SEPARATOR.$kelas;
$materi_files = [];
if (!$materi_db_has && is_dir($materi_dir)) {
    foreach (array_slice(array_reverse(glob($materi_dir.DIRECTORY_SEPARATOR.'*')),0,5) as $f) {
        $materi_files[] = basename($f);
    }
}
// Latest admin reminders
$reminders = mysqli_query($conn, "SELECT p.*, t.bulan FROM pengingat p LEFT JOIN tagihan t ON t.id_tagihan=p.id_tagihan WHERE p.id_siswa=$id_siswa AND p.status_kirim='Terkirim' AND (t.id_tagihan IS NULL OR t.status <> 'Sudah Bayar') ORDER BY p.created_at DESC LIMIT 5");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Dashboard Siswa</title>
    <link rel="stylesheet" href="/BimbelKu/style.css?v=2">
</head>
<body class="siswa-dashboard">
    <h2>Selamat Datang, <?php echo htmlspecialchars($username); ?>!</h2>
    <?php
      $row_cnt = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) c FROM tagihan WHERE id_siswa=$id_siswa AND status<>'Sudah Bayar'"));
      $notif_pembayaran_siswa = (int)($row_cnt['c'] ?? 0);
      // Badge pembelajaran: jumlah jadwal hari ini yang belum diabsen (tanpa mematikan jika sebagian sudah diabsen)
      $notif_pembelajaran = 0;
      if (!empty($jadwal_rows)){
          $pending = 0;
          foreach ($jadwal_rows as $__j){
              $jid = (int)($__j['id_jadwal'] ?? 0);
              if ($jid>0){
                  $qa = mysqli_query($conn, "SELECT 1 FROM absensi WHERE id_siswa=$id_siswa AND id_jadwal=$jid AND tanggal='".$tanggal_hari_ini."' LIMIT 1");
                  if (!($qa && mysqli_num_rows($qa)>0)) { $pending++; }
              } else { $pending++; }
          }
          $notif_pembelajaran = $pending>0 ? $pending : 0;
      }
    ?>
    <div class="nav">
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
            <?php if($notif_pembayaran_siswa>0): ?>
                <span class="nbadge"><?php echo $notif_pembayaran_siswa; ?></span>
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
    
    <div class="cards">
        <div class="card">
            <div>Tagihan Belum Dibayar</div>
            <div><strong><?php echo $belum_count; ?> item</strong></div>
            <div>Total: <strong>Rp <?php echo number_format($belum_total,2,',','.'); ?></strong></div>
        </div>
        <div class="card">
            <div>Total Dibayar</div>
            <div><strong>Rp <?php echo number_format($sudah_total,2,',','.'); ?></strong></div>
        </div>
        <div class="card">
            <div>Tenor Pembayaran<?php echo $bulan_daftar_txt? ' (Mulai: '.htmlspecialchars(ucfirst($bulan_daftar_txt)).')' : ''; ?></div>
            <div><strong><?php echo $tenor_text? htmlspecialchars($tenor_text) : '-'; ?></strong></div>
            <?php if($tenor_text_remain): ?>
              <div style="margin-top:6px;font-size:13px;color:#374151">Sisa: <strong><?php echo htmlspecialchars($tenor_text_remain); ?></strong></div>
            <?php endif; ?>
            <?php if($next_payment_amount!==null): ?>
              <div style="margin-top:6px;font-size:13px;color:#374151">Pembayaran berikutnya: <strong>Rp <?php echo number_format($next_payment_amount,0,',','.'); ?></strong> pada <strong><?php echo htmlspecialchars($next_payment_month); ?></strong></div>
            <?php endif; ?>
            <?php if($perkiraan_lunas_bulan): ?>
              <div style="margin-top:6px;font-size:13px;color:#374151">Perkiraan Lunas: <strong><?php echo htmlspecialchars($perkiraan_lunas_bulan); ?></strong></div>
            <?php endif; ?>
        </div>
        <div class="card">
            <div>Jadwal Hari Ini (<?php echo htmlspecialchars($kelas); ?>)</div>
            <table>
                <thead><tr><th>Jam</th><th>Mapel</th><th>Hadir</th></tr></thead>
                <tbody>
                <?php if (!empty($jadwal_rows)): foreach($jadwal_rows as $j):
                    $hadir='';
                    $id_j=(int)$j['id_jadwal'];
                    $abs = mysqli_query($conn, "SELECT status FROM absensi WHERE id_jadwal=$id_j AND id_siswa=$id_siswa AND tanggal='".$tanggal_hari_ini."' LIMIT 1");
                    if($abs && mysqli_num_rows($abs)>0){ $ar=mysqli_fetch_assoc($abs); $hadir=$ar['status']; }
                    // Fallback: jika tidak ada record berdasarkan id_jadwal, cek absensi siswa pada tanggal hari ini (tanpa filter id_jadwal)
                    if($hadir===''){
                        // Tidak mengisi status dari absensi lain; biarkan kosong agar tampil '-'
                    }
                ?>
                    <tr>
                        <td><?php echo htmlspecialchars(substr($j['jam_mulai'],0,5).' - '.substr($j['jam_selesai'],0,5)); ?></td>
                        <td><?php echo htmlspecialchars($j['mata_pelajaran']); ?></td>
                        <td>
                            <?php if($hadir==='Hadir'): ?><span class="badge hadir">Hadir</span>
                            <?php elseif($hadir==='Tidak Hadir'): ?><span class="badge tidak">Tidak Hadir</span>
                            <?php else: ?><span class="badge">-</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; else: ?>
                    <tr><td colspan="3">Tidak ada jadwal hari ini.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="card">
            <div>Materi Terbaru (<?php echo htmlspecialchars($kelas); ?>)</div>
            <ul class="list">
                <?php if ($materi_db_has): while($m=mysqli_fetch_assoc($materi_db)): ?>
                    <li><a target="_blank" href="../uploads/materi/<?php echo urlencode($m['filename']); ?>"><?php echo htmlspecialchars($m['judul']); ?></a></li>
                <?php endwhile; elseif (count($materi_files)>0): foreach($materi_files as $f): ?>
                    <li><a target="_blank" href="../materi/<?php echo rawurlencode($kelas).'/'.rawurlencode($f); ?>"><?php echo htmlspecialchars($f); ?></a></li>
                <?php endforeach; else: ?>
                    <li>Belum ada materi.</li>
                <?php endif; ?>
            </ul>
        </div>
        <div class="card">
            <div>Pengingat dari Admin</div>
            <ul class="list">
                <?php if ($reminders && mysqli_num_rows($reminders)>0): while($p=mysqli_fetch_assoc($reminders)): ?>
                    <li>
                        <strong><?php echo htmlspecialchars($p['judul']); ?></strong>
                        <div style="font-size:12px;color:#6b7280;">&nbsp;<?php echo htmlspecialchars($p['created_at']); ?><?php echo $p['bulan']? ' • Tagihan: '.htmlspecialchars($p['bulan']) : ''; ?></div>
                        <div><?php echo nl2br(htmlspecialchars($p['pesan'])); ?></div>
                    </li>
                <?php endwhile; else: ?>
                    <li>Tidak ada pengingat terbaru.</li>
                <?php endif; ?>
            </ul>
            <div style="margin-top:8px;"><a href="pembayaran.php">Lihat pembayaran</a></div>
        </div>
    </div>
</body>
</html>
