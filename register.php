<?php
include __DIR__ . '/includes/db.php';
$success = false; $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama'] ?? '');
    $kelas = trim($_POST['kelas'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $no_hp = trim($_POST['no_hp'] ?? '');
    $tanggal_daftar = trim($_POST['tanggal_daftar'] ?? '');
    $tanggal_keluar = trim($_POST['tanggal_keluar'] ?? '');

    if ($nama === '' || $kelas === '' || $username === '' || $password === '' || $tanggal_daftar === '') {
        $error = 'Semua field bertanda * wajib diisi.';
    } else {
        $nama = mysqli_real_escape_string($conn, $nama);
        $kelas = mysqli_real_escape_string($conn, $kelas);
        $username = mysqli_real_escape_string($conn, $username);
        $password = mysqli_real_escape_string($conn, $password);
        $no_hp = mysqli_real_escape_string($conn, $no_hp);
        $tanggal_daftar = mysqli_real_escape_string($conn, $tanggal_daftar);
        $tanggal_keluar = $tanggal_keluar !== '' ? mysqli_real_escape_string($conn, $tanggal_keluar) : null;

        // Tentukan kode bulan dari tanggal_daftar untuk mengambil paket di biaya_bulan
        $bulan_num = (int)date('n', strtotime($tanggal_daftar));
        $bulan_map = [1=>'januari',2=>'februari',3=>'maret',4=>'april',5=>'mei',6=>'juni',7=>'juli',8=>'agustus',9=>'september',10=>'oktober',11=>'november',12=>'desember'];
        $bulan_daftar = $bulan_map[$bulan_num] ?? '';
        $bulan_kode = preg_replace('/[^a-z0-9]+/','', strtolower($bulan_daftar));
        // Ambil baris paket yang kodenya cocok (fleksibel): coba LIKE berdasarkan nama bulan, jika tidak ada fallback ke normalisasi kode
        $pkg = null;
        if ($bulan_daftar !== ''){
            $bulan_like = mysqli_real_escape_string($conn, $bulan_daftar);
            $res_like = mysqli_query($conn, "SELECT * FROM biaya_bulan WHERE LOWER(kode) LIKE '%".strtolower($bulan_like)."%'");
            if ($res_like && mysqli_num_rows($res_like) > 0){
                while($rp = mysqli_fetch_assoc($res_like)) { $pkg = $rp; } // ambil baris terakhir sebagai kandidat terbaru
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
        $snap_total = $pkg? (int)$pkg['total'] : 0;
        $snap_dp = $pkg? (int)$pkg['dp'] : 0;
        $snap_cicil_bulanan = $pkg? (int)$pkg['cicil_bulanan'] : 0;
        $snap_cicil_bulan = $pkg? (int)$pkg['cicil_bulan'] : 0;
        $snap_cicil_terakhir = $pkg && isset($pkg['cicil_terakhir'])? (int)$pkg['cicil_terakhir'] : 0;
        $snap_catatan = $pkg? mysqli_real_escape_string($conn, (string)$pkg['catatan']) : '';

        // Cek username unik
        $cek = mysqli_query($conn, "SELECT 1 FROM siswa WHERE username='$username' LIMIT 1");
        if ($cek && mysqli_num_rows($cek) > 0) {
            $error = 'Username sudah dipakai, silakan pilih yang lain.';
        } else {
            $tgl_keluar_sql = $tanggal_keluar ? "'{$tanggal_keluar}'" : 'NULL';
            $q = "INSERT INTO siswa(
                    nama, kelas, username, password, no_hp,
                    tanggal_daftar, tanggal_keluar,
                    bulan_daftar, paket_total, paket_dp, cicil_bulanan, cicil_bulan, cicil_terakhir, paket_catatan
                 ) VALUES (
                    '$nama', '$kelas', '$username', '$password', '$no_hp',
                    '$tanggal_daftar', $tgl_keluar_sql,
                    '$bulan_daftar', $snap_total, $snap_dp, $snap_cicil_bulanan, $snap_cicil_bulan, $snap_cicil_terakhir, '$snap_catatan'
                 )";
            if (mysqli_query($conn, $q)) {
                $success = true;
            } else {
                $error = 'Terjadi kesalahan saat menyimpan data.';
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Daftar Bimbel - BimbelKuu</title>
  <link rel="stylesheet" href="/BimbelKu/style.css?v=2">
  <style>
    body { 
      font-family:Arial, sans-serif; 
      background:#f8fafc; 
      margin:0; 
      padding:0; 
    }
    .container { 
      max-width: 480px;
      margin: 36px auto; 
      background:#fff; 
      border:1px solid #e5e7eb; 
      border-radius:12px; 
      box-shadow:0 10px 30px rgba(0,0,0,0.05);
     }
    .header { 
      padding: 18px 22px;
      border-bottom:1px solid #e5e7eb; 
    }
    .header h2 { 
      margin:0; 
      font-size: 28px; 
    }
    .content { 
      padding: 20px 22px; 
    }
    .field { 
      margin-bottom: 12px; 
      display:flex; 
      flex-direction:column; 
    }
    label { 
      margin-bottom: 6px; 
      font-weight:600; 
      font-size:13px; 
    }
    input, select { 
      padding: 8px 12px; 
      border:1px solid #cbd5e1; 
      border-radius:8px; 
      font-size:13px; 
    }
    .actions { 
      margin-top: 14px; 
      display:flex; 
      gap:10px; 
      align-items:center; 
    }
    .btn { 
      border:none; 
      padding: 9px 12px; 
      border-radius:8px; 
      cursor:pointer; 
      font-weight:600; 
      font-size:13px; 
    }
    .btn-primary { 
      background:#2563eb; 
      color:#fff; 
    }
    .btn-secondary { 
      background:#e2e8f0;
      color:#111827; 
      text-decoration:none; 
      display:inline-block; 
    }
    .alert { 
      padding:10px 12px; 
      border-radius:8px; 
      margin-bottom:14px; 
      font-size:14px; 
    }
    .alert-error { 
      background:#fee2e2; 
      color:#991b1b; 
      border:1px solid #fecaca; 
    }
    .alert-success { 
      background:#dcfce7; 
      color:#166534; 
      border:1px solid #bbf7d0; 
    }
    .note { 
      font-size:12px; 
      color:#64748b; 
      margin-top:4px; 
    }
    /* Override floating-label styles from global stylesheet on this page */
    .no-float .field { 
      position: static; 
    }
    .no-float .field > label {
      position: static;
      top: auto;
      left: auto;
      transform: none;
      background: transparent;
      color: inherit;
      padding: 0;
      pointer-events: auto;
    }
    .no-float .field > input,
    .no-float .field > select,
    .no-float .field > textarea {
      padding-top: 10px;
      padding-bottom: 10px;
    }
  </style>
</head>
<body>
  <div class="container no-float">
    <div class="header">
      <h2>Daftar Bimbel</h2>
    </div>
    <div class="content">
      <?php if ($error !== ''): ?>
        <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
      <?php endif; ?>

      <?php if ($success): ?>
        <div class="alert alert-success">Pendaftaran berhasil! Silakan login untuk masuk ke dashboard siswa.</div>
        <div class="actions">
          <a class="btn btn-secondary" href="login.php">Ke Halaman Login</a>
          <a class="btn btn-secondary" href="info_bimbel.php">Kembali ke Info</a>
        </div>
      <?php else: ?>
        <form method="post" novalidate autocomplete="off">
          <div class="field">
            <label>Nama Lengkap*</label>
            <input name="nama" required value="">
          </div>
          <div class="field">
            <label>Kelas*</label>
            <input name="kelas" required placeholder="Contoh: 7A, 8B, 12 IPA">
            <div class="note">Isi sesuai kelas saat ini.</div>
          </div>
          <div class="field">
            <label>Username*</label>
            <input name="username" required value="" autocomplete="off">
          </div>
          <div class="field">
            <label>Password*</label>
            <input type="password" name="password" required autocomplete="new-password">
          </div>
          <div class="field">
            <label>No HP</label>
            <input name="no_hp" value="" placeholder="08xxxxxxxxxx" autocomplete="off">
          </div>
          <div class="field">
            <label>Tanggal Daftar*</label>
            <input type="date" name="tanggal_daftar" required>
          </div>
          <div class="actions">
            <button class="btn btn-primary" type="submit">Daftar</button>
            <a class="btn btn-secondary" href="login.php">Sudah punya akun?</a>
            <a class="btn btn-secondary" href="info_bimbel.php">Batal</a>
          </div>
        </form>
      <?php endif; ?>
    </div>
  </div>
</body>
</html>
