<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Informasi Bimbel - BimbelKuu</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/BimbelKu/style.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            line-height: 1.6;
            color: #333;
            background: #f5f7fb; /* netralkan background global */
            overflow-x: hidden;
        }

        /* Matikan overlay background dari style.css di halaman ini */
        body::before{ display:none !important; }

        /* Timpa aturan global style.css agar tidak ada gutter putih di kiri/kanan */
        body:not(.login-page){
            padding: 0 !important;
            max-width: none !important;
            margin: 0 !important;
        }

        /* Ukuran dasar */
        :root{ --header-height: 76px; }

        /* Header */
        .header {
            background: #ffffff;
            color: #2c3e50;
            padding: 0.75rem 0;
            position: fixed;
            top: 0;
            width: 100%;
            z-index: 1000;
            box-shadow: 0 4px 20px rgba(30, 60, 114, 0.15);
        }

        .header.header-scrolled {
            box-shadow: 0 6px 24px rgba(30, 60, 114, 0.25);
        }

        .header-content {
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0 2rem;
        }

        .logo-section {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .logo {
            width: 210px;
            height: auto;
            display: flex;
            align-items: center;
            justify-content: flex-start;
            border-radius: 18px;
            overflow: hidden;
        }

        .logo img {
            display: block;
            width: 100%;
            height: auto;
        }

        .brand-text h1 {
            font-size: 1.8rem;
            font-weight: bold;
            margin-bottom: 0.2rem;
        }

        .brand-text p {
            font-size: 0.9rem;
            opacity: 0.8;
        }

        .nav-menu {
            display: flex;
            list-style: none;
            gap: 2rem;
        }

        .nav-menu li {
            position: relative;
        }

        .nav-menu a {
            color: #2c3e50;
            text-decoration: none;
            font-weight: 500;
            transition: color 0.3s;
        }

        .nav-menu a:hover {
            color: #e3c341;
        }

        /* Tampilkan panah hanya untuk item dengan dropdown */
        .nav-menu li.dropdown > a::after {
            content: '▼';
            margin-left: 0.5rem;
            font-size: 0.7rem;
        }

        .login-btn {
            background: linear-gradient(135deg, #ad6eaf, #c68cc8);
            color: white;
            padding: 0.8rem 1.5rem;
            border: none;
            border-radius: 25px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s;
            box-shadow: 0 4px 15px rgba(173, 110, 175, 0.4);
        }

        .login-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(173, 110, 175, 0.6);
            background: linear-gradient(135deg, #9b5ea0, #b77bbd);
        }

        /* Hero Section */
        .hero {
            background: #ad6eaf;
            background-size: cover;
            background-position: center;
            min-height: calc(100vh - var(--header-height));
            padding-top: calc(var(--header-height) + 16px); /* offset header fixed */
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
            color: white;
        }

        .hero-content h1 {
            font-size: 48px;
            font-weight: 700;
            margin-bottom: 20px;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
        }

        .hero-content h3 {
            font-size: 22px;
            font-weight: 600;
            margin-bottom: 25px;
        }

        .hero-content p {
            font-size: 18px;
            line-height: 1.8;
            max-width: 850px;
            margin: 0 auto 25px auto;
        }

        .hero-buttons {
            display: flex;
            gap: 1rem;
            justify-content: center;
            margin-top: 2rem;
        }

        .btn-primary {
            background: #e3c341;
            color: white;
            padding: 1rem 2rem;
            border: none;
            border-radius: 30px;
            text-decoration: none;
            font-weight: 600;
            font-size: 1.1rem;
            transition: all 0.3s;
            box-shadow: 0 4px 15px rgba(227, 195, 65, 0.4);
        }

        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 20px rgba(227, 195, 65, 0.6);
            background: #d1b338;
        }

        .btn-secondary {
            background: linear-gradient(135deg, #1e3c72, #2a5298);
            color: white;
            padding: 1rem 2rem;
            border: none;
            border-radius: 30px;
            text-decoration: none;
            font-weight: 600;
            font-size: 1.1rem;
            transition: all 0.3s;
            box-shadow: 0 4px 15px rgba(30, 60, 114, 0.3);
        }

        .btn-secondary:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 20px rgba(30, 60, 114, 0.4);
            background: linear-gradient(135deg, #2a5298, #4a90e2);
        }

        /* Content Section */
        .content {
            background: rgba(255, 255, 255, 0.8);
            padding: 4rem 0;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 2rem;
        }

        .info-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 1.5rem;
            margin-top: 2rem;
            max-width: 1100px;
            margin-left: auto;
            margin-right: auto;
        }

        .info-card {
            background: rgba(255, 255, 255, 0.9);
            padding: 2.5rem;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(135, 206, 235, 0.1);
            text-align: center;
            transition: transform 0.3s, box-shadow 0.3s;
            border: 1px solid rgba(135, 206, 235, 0.2);
        }

        .info-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 40px rgba(135, 206, 235, 0.2);
        }

        .card-icon {
            width: 80px;
            height: 80px;
            margin: 0 auto 1.5rem;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            color: white;
        }

        .icon-tentang {
            background: linear-gradient(45deg, #e67e22, #d35400);
        }

        .icon-biaya {
            background: linear-gradient(135deg, #e3c341, #f1da6b);
            color: white;
        }

        .icon-kontak {
            background: linear-gradient(135deg, #4a90e2, #6bb6ff);
            color: white;
        }

        .card-title {
            font-size: 1.5rem;
            font-weight: bold;
            margin-bottom: 1rem;
            color: #2c3e50;
        }

        .card-description {
            color: #7f8c8d;
            line-height: 1.6;
            margin-bottom: 1.5rem;
        }

        .card-button {
            background: linear-gradient(135deg, #1e3c72, #2a5298);
            color: white;
            padding: 0.8rem 1.5rem;
            border: none;
            border-radius: 25px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s;
            display: inline-block;
            box-shadow: 0 4px 15px rgba(30, 60, 114, 0.3);
        }

        .card-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(30, 60, 114, 0.4);
            background: linear-gradient(135deg, #2a5298, #4a90e2);
        }

        /* Footer */
        .footer {
            background: linear-gradient(135deg, #1e3c72, #2a5298);
            color: white;
            text-align: center;
            padding: 2rem 0;
        }

        /* New Content Sections */
        .content-sections {
            background: rgba(255, 255, 255, 0.8);
            padding: 4rem 0;
        }

        /* Offset for fixed header so anchors are not cut off */
        #tentang, #program, #goals, #materi, #kontak { scroll-margin-top: 110px; }

        .section-title {
            font-size: 2.5rem;
            font-weight: bold;
            text-align: center;
            margin-bottom: 3rem;
            color: #2c3e50;
            position: relative;
        }

        .section-title::after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 50%;
            transform: translateX(-50%);
            width: 80px;
            height: 4px;
            background:rgb(0, 123, 139);
            border-radius: 2px;
        }

        .sections-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 2rem;
            margin-bottom: 3rem;
        }

        .section-card {
            background: white;
            color: #2c3e50;
            padding: 2.5rem;
            border-radius: 15px;
            box-shadow: 0 8px 25px rgba(30, 60, 114, 0.15);
            border-left: 5px solid #ad6eaf;
        }

        .section-card h3 {
            font-size: 1.8rem;
            font-weight: bold;
            margin-bottom: 1.5rem;
            color: #1e3c72;
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .section-card h3 i {
            color: #e3c341;
            font-size: 1.5rem;
        }

        .section-list {
            list-style: none;
            padding: 0;
        }

        .sections-grid .section-card:nth-child(3) .section-list {
            margin-top: 0.5rem;
        }

        .section-list li {
            padding: 0.8rem 0;
            border-bottom: 1px solid #e9ecef;
            display: flex;
            align-items: flex-start;
            gap: 1rem;
            transition: all 0.3s;
            color: #2c3e50;
        }

        .section-list li:hover {
            background: linear-gradient(135deg, rgba(173, 110, 175, 0.12), rgba(173, 110, 175, 0.18));
            color: #ad6eaf;
            padding-left: 1rem;
            border-radius: 8px;
        }

        .section-list li:last-child {
            border-bottom: none;
        }

        .section-list li::before {
            content: '✓';
            background: #27ae60;
            color: white;
            width: 25px;
            height: 25px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 0.9rem;
            flex-shrink: 0;
        }

        .goals-section {
            background: linear-gradient(135deg, #e3c341, #f1da6b);
            color: white;
            padding: 3rem;
            border-radius: 15px;
            margin-bottom: 3rem;
            box-shadow: 0 8px 25px rgba(227, 195, 65, 0.4);
        }

        .goals-section h3 {
            color: white;
            margin-bottom: 2rem;
        }

        .goals-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 2rem;
        }

        .goal-category {
            background: rgba(255, 255, 255, 0.1);
            padding: 2rem;
            border-radius: 10px;
            backdrop-filter: blur(10px);
        }

        .goal-category h4 {
            font-size: 1.3rem;
            font-weight: bold;
            margin-bottom: 1rem;
            color: white;
        }

        .goal-category p {
            line-height: 1.6;
            opacity: 0.9;
        }

        .materials-section {
            background: linear-gradient(135deg, #ad6eaf, #c68cc8);
            color: white;
            padding: 3rem;
            border-radius: 15px;
            box-shadow: 0 8px 25px rgba(173, 110, 175, 0.3);
        }

        .materials-section h3 {
            color: white;
            margin-bottom: 2rem;
        }

        .materials-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 2rem;
        }

        .material-category {
            background: rgba(255, 255, 255, 0.1);
            padding: 2rem;
            border-radius: 10px;
            backdrop-filter: blur(10px);
        }

        .material-category h4 {
            font-size: 1.3rem;
            font-weight: bold;
            margin-bottom: 1rem;
            color: white;
        }

        .material-category p {
            line-height: 1.6;
            opacity: 0.9;
        }

        /* Responsive */
        @media (max-width: 768px) {
            :root{ --header-height: 68px; }
            .header-content {
                flex-direction: column;
                gap: 1rem;
            }

            .nav-menu {
                flex-wrap: wrap;
                justify-content: center;
                gap: 1rem;
            }

            .hero-content h1 { font-size: 36px; line-height: 1.2; }

            .hero-content h3 {
                font-size: 18px !important;
                line-height: 1.3 !important;
            }

            .hero-content p {
                font-size: 16px !important;
                line-height: 1.6 !important;
            }

            .hero-buttons {
                flex-direction: column;
                align-items: center;
            }

            .info-cards { grid-template-columns: 1fr; }

            .sections-grid {
                grid-template-columns: 1fr;
            }

            .goals-grid, .materials-grid { grid-template-columns: 1fr; }
        }

    </style>
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="header-content">
            <div class="logo-section">
                <div class="logo">
                    <img src="/BimbelKu/assets/logo-alphapro.png" alt="AlphaPro" loading="lazy">
                </div>
            </div>
            <nav>
                <ul class="nav-menu">
                    <li><a href="#tentang">Tentang Kami</a></li>
                    <li><a href="#program">Program</a></li>
                    <li><a href="#goals">Goals Siswa</a></li>
                    <li><a href="#materi">Pembelajaran</a></li>
                    <li><a href="#kontak">Kontak</a></li>
                </ul>
            </nav>
            <a href="login.php" class="login-btn">Login / Daftar</a>
        </div>
    </header>

    <!-- Hero Section -->
    <section class="hero" id="tentang">
        <div class="hero-content">
            <h1>Hai! Selamat datang di Bimbelkuu 🎓</h1>
            <h3>Tempat belajar yang seru, nyaman, dan mendukung siswa untuk mencapai prestasi terbaiknya.</h3>

            <p>
            Di Bimbelkuu, kami percaya setiap anak punya cara belajar yang berbeda.  
            Pengajar kami siap mendampingi dengan sabar dan metode yang menyenangkan,  
            agar pelajaran terasa lebih mudah dipahami.
            </p>

            <p>
            Dengan sistem pembayaran yang praktis dan transparan,  
            orang tua bisa lebih tenang memantau perkembangan belajar anak.
            </p>

            <div class="hero-buttons">
                <a href="#info" class="btn-primary">Lihat Informasi Lengkap</a>
                <a href="register.php" class="btn-secondary">Daftar Sekarang</a>
            </div>
        </div>
    </section>

    <!-- Content Section -->
    <section class="content" id="info">
        <div class="container">
            <div class="info-cards">
                <!-- Rincian Biaya Card -->
                <div class="info-card">
                    <div class="card-icon icon-biaya">
                        <i class="fas fa-calculator"></i>
                    </div>
                    <h3 class="card-title">Rincian Biaya</h3>
                    <p class="card-description">
                        Biaya bimbingan belajar yang terjangkau dengan kualitas terbaik. 
                        Paket pembelajaran lengkap mulai dari SD, SMP, hingga SMA dengan 
                        berbagai pilihan program sesuai kebutuhan.
                    </p>
                    <a href="rincian_biaya.php" class="card-button">Lihat Rincian Biaya</a>
                </div>

                <!-- Kontak Admin Card -->
                <div class="info-card" id="kontak">
                    <div class="card-icon icon-kontak">
                        <i class="fas fa-phone"></i>
                    </div>
                    <h3 class="card-title">Kontak Admin</h3>
                    <p class="card-description">
                        Hubungi admin kami untuk informasi lebih lanjut tentang program bimbingan belajar, 
                        pendaftaran, atau pertanyaan lainnya. Kami siap membantu Anda 24/7.
                    </p>
                    <a href="#kontak" class="card-button">Hubungi Sekarang</a>
                </div>
            </div>
        </div>
    </section>

    <!-- New Content Sections -->
    <section class="content-sections" id="program">
        <div class="container">
            <h2 class="section-title">Program & Fasilitas BimbelKuu</h2>
            
            <!-- Academic Activities and Learning Methods -->
            <div class="sections-grid">
                <!-- Kegiatan Akademik -->
                <div class="section-card">
                    <h3><i class="fas fa-graduation-cap"></i>Kegiatan Akademik</h3>
                    <ul class="section-list">
                        <li>KBM Reguler + Post Test</li>
                        <li>Belajar Kelompok Mandiri</li>
                        <li>TO UTBK dan Review Assessment</li>
                        <li>Kelas Praktek</li>
                        <li>Pendidikan Karakter</li>
                        <li>Kelas UTBK</li>
                        <li>Konsultasi PTN</li>
                    </ul>
                </div>

                <!-- Metode Pembelajaran -->
                <div class="section-card">
                    <h3><i class="fas fa-chalkboard-teacher"></i>Metode Pembelajaran</h3>
                    <ul class="section-list">
                        <li>Reguler Learning</li>
                        <li>Outdoor Learning</li>
                        <li>Audio Visual Learning</li>
                        <li>Flash Card Learning</li>
                    </ul>
                </div>

                <!-- Fasilitas -->
                <div class="section-card">
                    <h3><i class="fas fa-star"></i>Fasilitas</h3>
                    <ul class="section-list">
                        <li>Kelas kecil (10-15 orang)</li>
                        <li>Wifi penunjang pembelajaran</li>
                        <li>Konsultasi PR</li>
                        <li>Jadwal belajar intensif</li>
                        <li>Konsultasi PTN</li>
                        <li>Konsultasi beasiswa</li>
                    </ul>
                </div>
            </div>

            <!-- Goals Siswa -->
            <div class="goals-section" id="goals">
                <h3><i class="fas fa-target"></i>Goals Siswa</h3>
                <div class="goals-grid">
                    <div class="goal-category">
                        <h4>PTN</h4>
                        <p>(SNBP, SNBT, SPAN, PTKIN, PMDKPN)</p>
                    </div>
                    <div class="goal-category">
                        <h4>KEDINASAN</h4>
                        <p>(DIKDN BN, BIN, BMKG, BPS, BSSN, IPDN, STTD, STAN, Kemenkumham)</p>
                    </div>
                    <div class="goal-category">
                        <h4>BEASISWA LUAR NEGERI</h4>
                        <p>(MEXT, KGSP, CGS, BDGS, TB)</p>
                    </div>
                </div>
            </div>

            <!-- Materi Pembelajaran -->
            <div class="materials-section" id="materi">
                <h3><i class="fas fa-book"></i>Materi Pembelajaran</h3>
                <div class="materials-grid">
                    <div class="material-category">
                        <h4>Pelajaran SMP</h4>
                        <p>Matematika, Bahasa Indonesia, Bahasa Inggris, Fisika, Biologi.</p>
                    </div>
                    <div class="material-category">
                        <h4>Pelajaran SMA (menyesuaikan paket)</h4>
                        <p>Matematika, Bahasa Indonesia, Bahasa Inggris, Fisika, Biologi. Kimia, Ekonomi, Sosiologi, Geografi, Penyesuaian Produktif, TPS (Pengetahuan Matematika, Penalaran Kuantitatif Literasi Indonesia, Literasi Inggris, Kognitif Analitis, Kognitif Logis, Pengetahuan Figural.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <p>&copy; 2024 BimbelKuu. Semua hak dilindungi.</p>
        </div>
    </footer>

    <script>
        // Smooth scrolling for navigation links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });

        // Optional: simple scroll effect to add shadow class (lebih ringan)
        window.addEventListener('scroll', function() {
            const header = document.querySelector('.header');
            if (!header) return;
            if (window.scrollY > 100) {
                header.classList.add('header-scrolled');
            } else {
                header.classList.remove('header-scrolled');
            }
        });
    </script>
</body>
</html>
