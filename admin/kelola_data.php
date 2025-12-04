<?php
session_name('admin_session');
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') { header('Location: ../login.php'); exit; }
include '../includes/db.php';
$current = basename($_SERVER['PHP_SELF']);

$months_seq = ['januari','februari','maret','april','mei','juni','juli','agustus','september','oktober','november','desember'];
function finance_overview($conn, $s){
    $id = (int)$s['id_siswa'];
    $sum_paid = 0;
    $rs = mysqli_query($conn, "SELECT COALESCE(SUM(jumlah),0) t FROM tagihan WHERE id_siswa=$id AND status='Sudah Bayar' AND LOWER(bulan)<>'dp'");
    if ($rs){ $sum_paid = (int)mysqli_fetch_assoc($rs)['t']; }
    $total = (int)($s['paket_total'] ?? 0);
    $dp    = (int)($s['paket_dp'] ?? 0);
    $bulanan = (int)($s['cicil_bulanan'] ?? 0);
    $n_bulan = (int)($s['cicil_bulan'] ?? 0);
    $last    = (int)($s['cicil_terakhir'] ?? 0);
    $start_txt = strtolower(trim($s['bulan_daftar'] ?? ''));
    $initial_remaining = max(0, $total - $dp);
    $paid_against_remaining = min($initial_remaining, $sum_paid);
    $remain_amount = max(0, $initial_remaining - $paid_against_remaining);
    $installs = [];
    if ($n_bulan>0){ for($i=0;$i<$n_bulan;$i++){ $installs[] = $bulanan; } }
    if ($last>0){ $installs[] = $last; }
    $paid_left = $paid_against_remaining;
    $remaining_installs = $installs;
    foreach ($installs as $idx=>$amt){ if ($paid_left >= $amt){ $paid_left -= $amt; unset($remaining_installs[$idx]); } else { break; } }
    global $months_seq;
    $bulan_lunas = '';
    if ($start_txt){
        $start_idx = array_search(preg_replace('/[^a-z0-9]+/','', $start_txt), array_map(function($m){return preg_replace('/[^a-z0-9]+/','', $m);}, $months_seq));
        if ($start_idx===false) $start_idx = 0;
        $total_install_count = count($installs);
        // Cicilan dimulai pada bulan setelah bulan_daftar, sehingga bulan lunas = start_idx + total_install_count
        if ($total_install_count>0){ $last_idx = ($start_idx + $total_install_count) % 12; $bulan_lunas = ucfirst($months_seq[$last_idx]); }
    }
    $count_full = 0; $has_last=false;
    foreach ($remaining_installs as $v){ if ($v===$bulanan) $count_full++; }
    if ($last>0){
        $keys = array_keys($remaining_installs);
        if (!empty($keys)){
            $last_key = max($keys);
            if ($remaining_installs[$last_key] === $last){ $has_last=true; }
        }
    }
    if ($remain_amount<=0){ $tenor_remain='Lunas'; }
    else if ($has_last && $count_full>0){ $tenor_remain = 'Rp '.number_format($bulanan,0,',','.').' × '.$count_full.' bln, terakhir '.number_format($last,0,',','.'); }
    else if ($has_last && $count_full===0){ $tenor_remain = 'Terakhir '.number_format($last,0,',','.'); }
    else { $tenor_remain = 'Rp '.number_format($bulanan,0,',','.').' × '.$count_full.' bln'; }
    return [
        'sisa' => $remain_amount,
        'bulan_lunas' => $remain_amount<=0? 'Lunas' : ($bulan_lunas?:'-'),
        'tenor_remain' => $tenor_remain,
    ];
}

// ---------------- Siswa CRUD (same behavior as admin/siswa.php) ----------------
$editing_siswa = false; $edit_siswa = null;
if (isset($_GET['delete_siswa'])) {
    $id = (int)$_GET['delete_siswa'];
    mysqli_query($conn, "DELETE FROM siswa WHERE id_siswa=$id");
    header('Location: kelola_data.php'); exit;
}
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['__form']) && $_POST['__form']==='siswa') {
    $nama = mysqli_real_escape_string($conn, $_POST['nama']);
    $kelas = mysqli_real_escape_string($conn, $_POST['kelas']);
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = mysqli_real_escape_string($conn, $_POST['password']);
    $no_hp = mysqli_real_escape_string($conn, $_POST['no_hp']);
    $tanggal_daftar = mysqli_real_escape_string($conn, $_POST['tanggal_daftar'] ?? '');
    $tanggal_keluar = '';
    if (isset($_POST['id_siswa']) && $_POST['id_siswa']!=='') {
        $id = (int)$_POST['id_siswa'];
        $tgl_daftar_sql = $tanggal_daftar!==''? "'{$tanggal_daftar}'" : 'NULL';
        $tgl_keluar_sql = 'NULL';
        mysqli_query($conn, "UPDATE siswa SET nama='$nama', kelas='$kelas', username='$username', password='$password', no_hp='$no_hp', tanggal_daftar=$tgl_daftar_sql, tanggal_keluar=$tgl_keluar_sql WHERE id_siswa=$id");
        header('Location: kelola_data.php'); exit;
    } else {
        // Snapshot paket berdasarkan tanggal_daftar (mirroring register.php)
        $tgl_daftar_sql = $tanggal_daftar!==''? "'{$tanggal_daftar}'" : 'NULL';
        $tgl_keluar_sql = 'NULL';
        $bulan_daftar = '';
        $snap_total = 0; $snap_dp = 0; $snap_cicil_bulanan = 0; $snap_cicil_bulan = 0; $snap_cicil_terakhir = 0; $snap_catatan = '';
        if ($tanggal_daftar !== '') {
            $bulan_num = (int)date('n', strtotime($tanggal_daftar));
            $bulan_map = [1=>'januari',2=>'februari',3=>'maret',4=>'april',5=>'mei',6=>'juni',7=>'juli',8=>'agustus',9=>'september',10=>'oktober',11=>'november',12=>'desember'];
            $bulan_daftar = $bulan_map[$bulan_num] ?? '';
            $bulan_kode = preg_replace('/[^a-z0-9]+/','', strtolower($bulan_daftar));
            // Ambil paket biaya_bulan yang cocok berdasarkan bulan
            $pkg = null;
            if ($bulan_daftar !== ''){
                $bulan_like = mysqli_real_escape_string($conn, $bulan_daftar);
                $res_like = mysqli_query($conn, "SELECT * FROM biaya_bulan WHERE LOWER(kode) LIKE '%".strtolower($bulan_like)."%'");
                if ($res_like && mysqli_num_rows($res_like) > 0){
                    while($rp = mysqli_fetch_assoc($res_like)) { $pkg = $rp; }
                }
            }
            if (!$pkg && $bulan_kode !== ''){
                $res_pkg = mysqli_query($conn, "SELECT * FROM biaya_bulan");
                if ($res_pkg){
                    while($rp = mysqli_fetch_assoc($res_pkg)){
                        $k = preg_replace('/[^a-z0-9]+/','', strtolower(trim($rp['kode'])));
                        if ($k === $bulan_kode){ $pkg = $rp; break; }
                    }
                }
            }
            if ($pkg){
                $snap_total = (int)$pkg['total'];
                $snap_dp = (int)$pkg['dp'];
                $snap_cicil_bulanan = (int)$pkg['cicil_bulanan'];
                $snap_cicil_bulan = (int)$pkg['cicil_bulan'];
                $snap_cicil_terakhir = isset($pkg['cicil_terakhir']) ? (int)$pkg['cicil_terakhir'] : 0;
                $snap_catatan = mysqli_real_escape_string($conn, (string)$pkg['catatan']);
            }
        }
        $q = "INSERT INTO siswa(
                nama, kelas, username, password, no_hp,
                tanggal_daftar, tanggal_keluar,
                bulan_daftar, paket_total, paket_dp, cicil_bulanan, cicil_bulan, cicil_terakhir, paket_catatan
            ) VALUES (
                '$nama', '$kelas', '$username', '$password', '$no_hp',
                ".$tgl_daftar_sql.", ".$tgl_keluar_sql.",
                '".$bulan_daftar."', $snap_total, $snap_dp, $snap_cicil_bulanan, $snap_cicil_bulan, $snap_cicil_terakhir, '".$snap_catatan."'
            )";
        if (mysqli_query($conn, $q)){
            $new_id = mysqli_insert_id($conn);
            if ($new_id && $snap_dp>0){
                $bulan_dp = 'DP';
                $jumlah_dp = (float)$snap_dp;
                mysqli_query($conn, "INSERT INTO tagihan(id_siswa,bulan,jumlah,status,tanggal_bayar) VALUES($new_id,'$bulan_dp',$jumlah_dp,'Belum Bayar',NULL)");
            }
        }
        header('Location: kelola_data.php'); exit;
    }
}
if (isset($_GET['edit_siswa'])) {
    $editing_siswa = true; $id = (int)$_GET['edit_siswa'];
    $res = mysqli_query($conn, "SELECT * FROM siswa WHERE id_siswa=$id");
    $edit_siswa = mysqli_fetch_assoc($res);
}
$siswa_rows = mysqli_query($conn, "SELECT * FROM siswa ORDER BY id_siswa DESC");

// ---------------- Admin CRUD (generic via DESCRIBE admin) ----------------
$admin_meta = [];
$admin_pk = null;
$desc = mysqli_query($conn, "DESCRIBE admin");
if ($desc) {
    while($row = mysqli_fetch_assoc($desc)){
        $admin_meta[] = $row; // Field, Type, Null, Key, Default, Extra
        if (($row['Key'] ?? '') === 'PRI') { $admin_pk = $row['Field']; }
    }
}
if (!$admin_pk && !empty($admin_meta)) { $admin_pk = $admin_meta[0]['Field']; }

$editing_admin = false; $edit_admin = null;
if ($admin_pk && isset($_GET['delete_admin'])) {
    $id = mysqli_real_escape_string($conn, $_GET['delete_admin']);
    mysqli_query($conn, "DELETE FROM admin WHERE `$admin_pk`='$id'");
    header('Location: kelola_data.php#admin'); exit;
}
if ($admin_pk && $_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['__form']) && $_POST['__form']==='admin') {
    $fields = [];
    foreach ($admin_meta as $col) {
        $f = $col['Field'];
        if ($f === $admin_pk) continue;
        $val = isset($_POST[$f]) ? mysqli_real_escape_string($conn, $_POST[$f]) : '';
        $fields[$f] = $val;
    }
    if (isset($_POST[$admin_pk]) && $_POST[$admin_pk] !== '') {
        $id = mysqli_real_escape_string($conn, $_POST[$admin_pk]);
        $sets = [];
        foreach ($fields as $f=>$v){ $sets[] = "`$f`='".$v."'"; }
        $sql = "UPDATE admin SET ".implode(',', $sets)." WHERE `$admin_pk`='".$id."'";
        mysqli_query($conn, $sql);
        header('Location: kelola_data.php#admin'); exit;
    } else {
        $cols = array_map(function($f){ return "`".$f."`"; }, array_keys($fields));
        $vals = array_map(function($v){ return "'".$v."'"; }, array_values($fields));
        $sql = "INSERT INTO admin(".implode(',', $cols).") VALUES(".implode(',', $vals).")";
        mysqli_query($conn, $sql);
        header('Location: kelola_data.php#admin'); exit;
    }
}
if ($admin_pk && isset($_GET['edit_admin'])) {
    $editing_admin = true; $id = mysqli_real_escape_string($conn, $_GET['edit_admin']);
    $res = mysqli_query($conn, "SELECT * FROM admin WHERE `$admin_pk`='".$id."'");
    $edit_admin = mysqli_fetch_assoc($res);
}
$admin_rows = mysqli_query($conn, "SELECT * FROM admin ORDER BY ".($admin_pk? ("`".$admin_pk."` DESC") : '1'));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kelola Data</title>
    <link rel="stylesheet" href="/BimbelKu/style.css?v=2"><style>body{font-family:Arial;margin:20px} body:not(.login-page){padding-left:32px;padding-right:32px} table{border-collapse:collapse;width:100%}th,td{border:1px solid #e5e7eb;padding:8px;text-align:left} .nav{margin-bottom:8px} .nav a{margin-right:8px} .section{margin-top:8px;padding-top:8px;border-top:1px solid #e5e7eb} h3{margin-top:4px;margin-bottom:12px} form{gap:10px} .field{margin-bottom:10px} .field>input,.field>select,.field>textarea{padding-left:22px;padding-right:22px;padding-top:12px;padding-bottom:10px}</style>
    </head>
    
<body class="admin-page">
<h2>Kelola Data</h2>
<div class="nav">
    <a href="dashboard.php" class="<?php echo $current==='dashboard.php'?'active':''; ?>">Dashboard</a>
    <a href="kelola_data.php" class="<?php echo $current==='kelola_data.php'?'active':''; ?>">Kelola Data</a>
    <a href="pembelajaran.php" class="<?php echo $current==='pembelajaran.php'?'active':''; ?>">Pembelajaran</a>
    <a href="pembayaran.php" class="<?php echo $current==='pembayaran.php'?'active':''; ?>">Pembayaran</a>
    <a href="laporan.php" class="<?php echo $current==='laporan.php'?'active':''; ?>">Laporan</a>
    <a href="../logout.php" class="<?php echo $current==='logout.php'?'active':''; ?>">Logout</a>
</div>

<div class="section" id="siswa">
    <h3><?php echo $editing_siswa? 'Edit Siswa' : 'Tambah Siswa'; ?></h3>
    <form method="post">
        <input type="hidden" name="__form" value="siswa">
        <input type="hidden" name="id_siswa" value="<?php echo $editing_siswa? $edit_siswa['id_siswa'] : ''; ?>">
        <div class="field always-float">
          <input name="nama" required placeholder=" " value="<?php echo $editing_siswa? htmlspecialchars($edit_siswa['nama']) : ''; ?>">
          <label>Nama</label>
        </div>
        <div class="field always-float">
          <input name="kelas" required placeholder=" " value="<?php echo $editing_siswa? htmlspecialchars($edit_siswa['kelas']) : ''; ?>">
          <label>Kelas</label>
        </div>
        <div class="field always-float">
          <input name="username" required placeholder=" " value="<?php echo $editing_siswa? htmlspecialchars($edit_siswa['username']) : ''; ?>">
          <label>Username</label>
        </div>
        <div class="field always-float">
          <input name="password" required placeholder=" " value="<?php echo $editing_siswa? htmlspecialchars($edit_siswa['password']) : ''; ?>">
          <label>Password</label>
        </div>
        <div class="field always-float">
          <input name="no_hp" placeholder=" " value="<?php echo $editing_siswa? htmlspecialchars($edit_siswa['no_hp']) : ''; ?>">
          <label>No HP</label>
        </div>
        <div class="field always-float">
          <input type="date" name="tanggal_daftar" placeholder=" " value="<?php echo $editing_siswa? htmlspecialchars($edit_siswa['tanggal_daftar'] ?? '') : ''; ?>">
          <label>Tanggal Daftar</label>
        </div>
        <button type="submit"><?php echo $editing_siswa? 'Update' : 'Tambah'; ?></button>
        <?php if($editing_siswa): ?><a href="kelola_data.php#siswa">Batal</a><?php endif; ?>
    </form>
    <table>
        <thead><tr><th>ID</th><th>Nama</th><th>Kelas</th><th>Username</th><th>No HP</th><th>Tgl Masuk</th><th>Sisa Cicilan</th><th>Bulan Lunas</th><th>Aksi</th></tr></thead>
        <tbody>
            <?php while($r = mysqli_fetch_assoc($siswa_rows)): $fv = finance_overview($conn, $r); ?>
            <tr>
                <td><?php echo $r['id_siswa']; ?></td>
                <td><?php echo htmlspecialchars($r['nama']); ?></td>
                <td><?php echo htmlspecialchars($r['kelas']); ?></td>
                <td><?php echo htmlspecialchars($r['username']); ?></td>
                <td><?php echo htmlspecialchars($r['no_hp']); ?></td>
                <td><?php echo htmlspecialchars($r['tanggal_daftar'] ?? ''); ?></td>
                <td><?php echo 'Rp '.number_format($fv['sisa'],0,',','.'); ?><div style="font-size:12px;color:#6b7280;">(<?php echo htmlspecialchars($fv['tenor_remain']); ?>)</div></td>
                <td><?php echo htmlspecialchars($fv['bulan_lunas']); ?></td>
                <td>
                    <a href="kelola_data.php?edit_siswa=<?php echo $r['id_siswa']; ?>#siswa">Edit</a>
                    <a href="kelola_data.php?delete_siswa=<?php echo $r['id_siswa']; ?>#siswa" onclick="return confirm('Hapus siswa ini?')">Hapus</a>
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>

<div class="section" id="admin">
    <h3><?php echo $editing_admin? 'Edit Admin' : 'Tambah Admin'; ?></h3>
    <?php if(!$admin_pk): ?>
        <div style="color:#b91c1c">Tabel admin tidak ditemukan atau tidak memiliki skema yang dapat dibaca.</div>
    <?php else: ?>
    <form method="post">
        <input type="hidden" name="__form" value="admin">
        <input type="hidden" name="<?php echo htmlspecialchars($admin_pk); ?>" value="<?php echo $editing_admin && isset($edit_admin[$admin_pk])? htmlspecialchars($edit_admin[$admin_pk]) : ''; ?>">
        <?php foreach ($admin_meta as $col): $f=$col['Field']; if ($f===$admin_pk) continue; $label = ucfirst(str_replace('_',' ',$f)); ?>
          <div class="field always-float">
            <input name="<?php echo htmlspecialchars($f); ?>" placeholder=" " value="<?php echo $editing_admin && isset($edit_admin[$f])? htmlspecialchars($edit_admin[$f]) : ''; ?>">
            <label><?php echo htmlspecialchars($label); ?></label>
          </div>
        <?php endforeach; ?>
        <button type="submit"><?php echo $editing_admin? 'Update' : 'Tambah'; ?></button>
        <?php if($editing_admin): ?><a href="kelola_data.php#admin">Batal</a><?php endif; ?>
    </form>
    <?php endif; ?>

    <table>
        <thead>
            <tr>
                <?php if(!empty($admin_meta)) { foreach ($admin_meta as $c){ echo '<th>'.htmlspecialchars($c['Field']).'</th>'; } } ?>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php if($admin_rows){ while($r = mysqli_fetch_assoc($admin_rows)): ?>
            <tr>
                <?php if(!empty($admin_meta)) { foreach ($admin_meta as $c){ $f=$c['Field']; echo '<td>'.htmlspecialchars($r[$f] ?? '').'</td>'; } } ?>
                <td>
                    <?php if($admin_pk): ?>
                        <a href="kelola_data.php?edit_admin=<?php echo urlencode($r[$admin_pk] ?? ''); ?>#admin">Edit</a>
                        <a href="kelola_data.php?delete_admin=<?php echo urlencode($r[$admin_pk] ?? ''); ?>#admin" onclick="return confirm('Hapus admin ini?')">Hapus</a>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endwhile; } ?>
        </tbody>
    </table>
</div>

</body>
</html>
