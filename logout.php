<?php
// Hapus session admin
session_name('admin_session');
session_start();
session_destroy();

// Hapus session siswa
session_name('siswa_session');
session_start();
session_destroy();

header("Location: login.php");
exit;
?>
