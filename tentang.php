<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Tentang Sistem - Baby Monitoring</title>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
  
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

  <style>
    :root {
      --primary: #4FACFE;
      --secondary: #00F2FE;
      --accent: #FF69B4;
      --dark: #2d3436;
      --light: #f9f9f9;
      --card-bg: #ffffff;
      --shadow: 0 10px 30px rgba(0,0,0,0.08);
    }

    * { box-sizing: border-box; }

    body {
      background: linear-gradient(135deg, #fdfbfb 0%, #ebedee 100%);
      margin: 0;
      font-family: 'Poppins', sans-serif;
      color: var(--dark);
      line-height: 1.7;
      overflow-x: hidden;
    }

    /* Animasi Muncul */
    @keyframes fadeInUp {
      from { opacity: 0; transform: translateY(20px); }
      to { opacity: 1; transform: translateY(0); }
    }

    .animate-up {
      animation: fadeInUp 0.8s ease-out forwards;
      opacity: 0; /* Mulai sembunyi */
    }
    .delay-1 { animation-delay: 0.1s; }
    .delay-2 { animation-delay: 0.2s; }
    .delay-3 { animation-delay: 0.3s; }
    .delay-4 { animation-delay: 0.4s; }

    /* Navbar Glass Effect */
    .navbar {
      background: rgba(255, 255, 255, 0.9);
      backdrop-filter: blur(10px);
      padding: 15px 5%;
      box-shadow: 0 2px 15px rgba(0,0,0,0.05);
      display: flex;
      justify-content: space-between;
      align-items: center;
      position: sticky;
      top: 0;
      z-index: 1000;
    }
    .brand {
      font-weight: 700;
      font-size: 1.4rem;
      background: linear-gradient(45deg, var(--primary), var(--accent));
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
      display: flex;
      align-items: center;
      gap: 10px;
    }
    .btn-back {
      text-decoration: none;
      color: var(--dark);
      font-weight: 600;
      padding: 8px 20px;
      border-radius: 30px;
      background: #fff;
      border: 1px solid #eee;
      transition: 0.3s;
      box-shadow: 0 2px 5px rgba(0,0,0,0.05);
    }
    .btn-back:hover {
      background: var(--primary);
      color: white;
      border-color: var(--primary);
      transform: translateY(-2px);
    }

    /* Container */
    .container {
      max-width: 1100px;
      margin: 40px auto;
      padding: 0 20px;
    }

    /* Hero Section */
    .hero-text {
      text-align: center;
      margin-bottom: 60px;
      padding: 40px 20px;
    }
    .hero-text h1 {
      font-size: 2.8rem;
      margin-bottom: 15px;
      color: var(--dark);
    }
    .hero-text span {
      color: var(--primary);
    }
    .hero-text p {
      font-size: 1.1rem;
      color: #666;
      max-width: 700px;
      margin: 0 auto;
    }

    /* Card Umum */
    .card {
      background: var(--card-bg);
      border-radius: 20px;
      padding: 40px;
      margin-bottom: 40px;
      box-shadow: var(--shadow);
      border: 1px solid rgba(0,0,0,0.03);
      position: relative;
      overflow: hidden;
    }
    
    /* Hiasan Card */
    .card::before {
      content: '';
      position: absolute;
      top: 0; left: 0;
      width: 5px; height: 100%;
      background: linear-gradient(to bottom, var(--primary), var(--accent));
    }

    .card h2 {
      margin-top: 0;
      font-size: 1.8rem;
      display: flex;
      align-items: center;
      gap: 12px;
      margin-bottom: 25px;
    }
    .card h2 i { color: var(--primary); }

    /* --- FITUR UNGGULAN (FLEXBOX CENTER) --- */
    .features-grid {
      display: flex;
      flex-wrap: wrap;
      justify-content: center;
      gap: 25px;
    }
    
    .feature-item {
      background: #fff;
      padding: 30px 20px;
      border-radius: 16px;
      text-align: center;
      border: 1px solid #eee;
      transition: all 0.3s ease;
      flex: 1 1 300px; /* Fleksibel: Min 300px width */
      max-width: 320px; /* Supaya tidak terlalu lebar jika sendirian */
      box-shadow: 0 5px 15px rgba(0,0,0,0.03);
    }

    .feature-item:hover {
      transform: translateY(-10px);
      box-shadow: 0 15px 30px rgba(0,0,0,0.1);
      border-color: var(--primary);
    }

    .icon-box {
      width: 70px;
      height: 70px;
      background: linear-gradient(135deg, #e0f7fa 0%, #e1bee7 100%);
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      margin: 0 auto 20px auto;
      color: var(--primary);
      font-size: 1.8rem;
      transition: transform 0.3s;
    }
    .feature-item:hover .icon-box {
      transform: rotate(10deg) scale(1.1);
    }

    .feature-item h3 { margin: 10px 0; font-size: 1.2rem; color: #333; }
    .feature-item p { font-size: 0.95rem; color: #666; margin: 0; }

    /* Workflow (Cara Kerja) */
    .workflow-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
      gap: 25px;
    }
    .step {
      text-align: center;
      padding: 25px;
      background: #f8fbff;
      border-radius: 16px;
      border: 1px dashed #cfd8dc;
      position: relative;
      /* Menambahkan Transisi */
      transition: all 0.3s ease;
    }

    /* Efek Hover untuk Cara Kerja */
    .step:hover {
      transform: translateY(-10px);
      box-shadow: 0 15px 30px rgba(0,0,0,0.1);
      border-color: var(--primary);
      border-style: solid; /* Mengubah garis putus-putus jadi solid saat hover */
      background: #fff;
    }

    .step-number {
      position: absolute;
      top: -15px; left: 50%;
      transform: translateX(-50%);
      background: var(--primary);
      color: white;
      width: 30px; height: 30px;
      border-radius: 50%;
      display: flex; align-items: center; justify-content: center;
      font-weight: bold;
      border: 3px solid white;
      box-shadow: 0 2px 5px rgba(0,0,0,0.1);
    }
    .step i { font-size: 2.2rem; color: var(--accent); margin: 15px 0; }
    .step h3 { font-size: 1.1rem; margin-bottom: 5px; }

    /* --- SPESIFIKASI TEKNIS --- */
    .specs-list {
      display: flex;
      flex-wrap: wrap;
      justify-content: center;
      gap: 20px;
      padding: 0; 
      list-style: none;
    }
    
    .specs-list li {
      background: #fff;
      padding: 15px 20px;
      border-radius: 12px;
      display: flex;
      align-items: center;
      gap: 15px;
      border: 1px solid #eee;
      transition: 0.3s;
      flex: 1 1 300px;
      max-width: 350px;
    }
    
    .specs-list li:hover {
      border-color: var(--primary);
      background: #f0f9ff;
      transform: translateY(-5px);
      box-shadow: 0 5px 15px rgba(0,0,0,0.05);
    }
    
    .specs-list li i {
      color: var(--primary);
      background: rgba(30, 144, 255, 0.1);
      width: 40px; height: 40px;
      display: flex; align-items: center; justify-content: center;
      border-radius: 50%;
    }

    /* --- TIM PENGEMBANG (SIMPLE NAME ONLY) --- */
    .team-container { text-align: center; margin-top: 60px; }
    
    .team-grid {
      display: flex;
      flex-wrap: wrap;
      justify-content: center;
      gap: 20px;
      margin-top: 30px;
    }
    
    .member {
      background: white;
      padding: 15px 30px;
      border-radius: 50px; /* Bentuk Pill / Kapsul */
      box-shadow: var(--shadow);
      min-width: 200px;
      transition: all 0.3s;
      text-align: center;
      border: 1px solid #eee;
    }
    
    .member:hover { 
      transform: translateY(-5px); 
      border-color: var(--primary);
      box-shadow: 0 10px 20px rgba(0,0,0,0.1);
      color: var(--primary);
    }
    
    .member h4 { 
      margin: 0; 
      color: inherit; 
      font-size: 1.1rem; 
      font-weight: 600; 
    }

    /* Footer */
    footer {
      text-align: center;
      padding: 40px 20px;
      color: #888;
      font-size: 0.9rem;
      background: white;
      margin-top: 60px;
      border-top: 1px solid #eee;
    }

    /* Responsive */
    @media (max-width: 768px) {
      .hero-text h1 { font-size: 2.2rem; }
      .card { padding: 25px; }
      .feature-item, .specs-list li { max-width: 100%; flex: 1 1 100%; }
    }
  </style>
</head>
<body>

  <nav class="navbar animate-up">
    <div class="brand">
      <i class="fas fa-baby-carriage"></i> BabyMonitor
    </div>
    <a href="index.php" class="btn-back"><i class="fas fa-home"></i> Kembali</a>
  </nav>

  <div class="container">

    <div class="hero-text animate-up delay-1">
      <h1>Monitoring Tumbuh Kembang <br><span>Cerdas & Terintegrasi</span></h1>
      <p>Teknologi IoT terkini untuk mendukung pencegahan stunting dan memastikan masa depan balita Indonesia yang lebih sehat.</p>
    </div>

    <div class="card animate-up delay-2">
      <h2><i class="fas fa-bullseye"></i> Mengapa Sistem Ini Dibuat?</h2>
      <p>
        Masa balita adalah <strong>"Golden Age"</strong> atau masa emas pertumbuhan. Pemantauan berat dan tinggi badan secara rutin dan akurat sangat krusial untuk mendeteksi dini gangguan pertumbuhan seperti <strong>Stunting</strong> dan <strong>Gizi Buruk</strong>.
      </p>
      <p>
        Sistem ini hadir untuk menggantikan pencatatan manual di Posyandu yang seringkali memakan waktu dan rentan kesalahan. Dengan integrasi sensor digital, data menjadi presisi, real-time, dan tersimpan aman secara digital.
      </p>
    </div>

    <div class="card animate-up delay-3" style="border-left-color: var(--accent);">
      <h2 style="color: var(--accent);"><i class="fas fa-star"></i> 6 Fitur Unggulan</h2>
      
      <div class="features-grid">
        <div class="feature-item">
          <div class="icon-box"><i class="fas fa-wifi"></i></div>
          <h3>IoT Real-time</h3>
          <p>Kirim data berat & tinggi otomatis dari alat ke website tanpa kabel.</p>
        </div>
        
        <div class="feature-item">
          <div class="icon-box"><i class="fas fa-chart-line"></i></div>
          <h3>Grafik KMS Digital</h3>
          <p>Visualisasi kurva pertumbuhan anak yang interaktif dan mudah dipahami.</p>
        </div>

        <div class="feature-item">
          <div class="icon-box"><i class="fas fa-user-md"></i></div>
          <h3>Analisis Cerdas</h3>
          <p>Penentuan status gizi otomatis (Normal/Stunting) berbasis standar WHO.</p>
        </div>

        <div class="feature-item">
          <div class="icon-box"><i class="fas fa-database"></i></div>
          <h3>Database Aman</h3>
          <p>Data tersimpan rapi di server, anti hilang dan mudah dicari kembali.</p>
        </div>

        <div class="feature-item">
          <div class="icon-box"><i class="fas fa-shield-alt"></i></div>
          <h3>Akurasi Tinggi</h3>
          <p>Sensor presisi tinggi meminimalisir kesalahan baca manusia.</p>
        </div>

        <div class="feature-item">
          <div class="icon-box"><i class="fas fa-mobile-alt"></i></div>
          <h3>Akses Orang Tua</h3>
          <p>Transparansi data. Orang tua bisa memantau perkembangan anak dari HP.</p>
        </div>
      </div>
    </div>

    <div class="card animate-up delay-4">
      <h2><i class="fas fa-cogs"></i> Cara Kerja Sistem</h2>
      <div class="workflow-grid">
        <div class="step">
          <div class="step-number">1</div>
          <i class="fas fa-weight-hanging"></i>
          <h3>Pengukuran</h3>
          <p>Bayi ditimbang. Sensor Load Cell & Ultrasonik membaca data.</p>
        </div>
        <div class="step">
          <div class="step-number">2</div>
          <i class="fas fa-microchip"></i>
          <h3>Proses IoT</h3>
          <p>NodeMCU ESP8266 mengirim data sensor ke server via WiFi.</p>
        </div>
        <div class="step">
          <div class="step-number">3</div>
          <i class="fas fa-server"></i>
          <h3>Database</h3>
          <p>Server menyimpan data dan menghitung status gizi (Z-Score).</p>
        </div>
        <div class="step">
          <div class="step-number">4</div>
          <i class="fas fa-laptop-medical"></i>
          <h3>Monitoring</h3>
          <p>Admin & Orang tua melihat hasil analisis di Dashboard Website.</p>
        </div>
      </div>
    </div>

    <div class="card animate-up delay-4">
      <h2><i class="fas fa-microchip"></i> Spesifikasi Teknis</h2>
      <ul class="specs-list">
        <li>
          <i class="fas fa-memory"></i>
          <div><strong>Mikrokontroler:</strong> NodeMCU ESP8266</div>
        </li>
        <li>
          <i class="fas fa-arrows-alt-v"></i>
          <div><strong>Sensor Tinggi:</strong> Ultrasonik HC-SR04</div>
        </li>
        <li>
          <i class="fas fa-weight-hanging"></i>
          <div><strong>Sensor Berat:</strong> Load Cell + HX711</div>
        </li>
        <li>
          <i class="fab fa-php"></i>
          <div><strong>Framework:</strong> PHP Native & MySQL</div>
        </li>
        <li>
          <i class="fas fa-chart-area"></i>
          <div><strong>Library Chart:</strong> Chart.js</div>
        </li>
      </ul>
    </div>

    <div class="team-container animate-up delay-4">
      <h2 style="color: var(--dark);">Tim Pengembang (Kelompok 4)</h2>
      <p style="color: #666;">Dedikasi kami untuk kesehatan anak Indonesia.</p>
      
      <div class="team-grid">
        <div class="member"><h4>Elsa Lady Dia Fatma</h4></div>
        <div class="member"><h4>Mey Risa Handayani</h4></div>
        <div class="member"><h4>Ana Zumrotu Nailir Rif Ah</h4></div>
      </div>
    </div>

  </div>

  <footer>
    <p>&copy; 2025 Baby Monitoring System. <br> Dibuat dengan ❤️ oleh Kelompok 4. <br> Politeknik Elektronika Negeri Surabaya.</p>
  </footer>

</body>
</html>