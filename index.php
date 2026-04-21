<?php
// index.php - Halaman utama Monitoring Perkembangan Bayi
?>

<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Baby Monitoring</title>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;800&display=swap" rel="stylesheet">

  <style>
    :root{
      --bg1:#fff9f0;
      --bg2:#f0fbff;
      --accent:#ff7aa2;
      --muted:#6b7280;
    }
    *{box-sizing:border-box; margin:0; padding:0;}
    body{
      background: linear-gradient(120deg, #fdd2f3, #a0e1ff);
      margin:0;
      font-family: 'Inter', system-ui, -apple-system, 'Segoe UI', Roboto, 'Helvetica Neue', Arial;
      min-height:100vh;
      display:flex;
      flex-direction:column;
      justify-content:center;
      align-items:center;
      overflow:hidden;
      text-align: center;
      padding: 0 10px;
    }

    .hero-title {
      font-size: clamp(3rem, 9vw, 6rem);
      font-weight: 900;
      text-align: center;
      line-height: 1.1;
      margin-bottom: 20px;
      width: 100%;
      overflow: visible;
      position: relative;
    }
    .hero-title span {
      display: inline-block;
      background: linear-gradient(90deg, #ff7aa2, #ff9ecf, #b5e48c, #00bbf9, #ff7aa2);
      background-size: 400% 400%;
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
      animation: gradientShift 8s linear infinite;
      opacity: 0;
      position: relative;
    }
    .hero-title .baby {
      transform: translateY(100px);
      animation: slideUp 1.2s ease-out forwards;
    }
    .hero-title .monitoring {
      transform: translateY(-100px);
      animation: slideDown 1.2s ease-out forwards;
      animation-delay: 0.3s;
    }

    @keyframes slideUp {
      0% { transform: translateY(100px); opacity: 0; }
      70% { transform: translateY(-10px); opacity: 1; }
      100% { transform: translateY(0); opacity: 1; }
    }
    @keyframes slideDown {
      0% { transform: translateY(-100px); opacity: 0; }
      70% { transform: translateY(10px); opacity: 1; }
      100% { transform: translateY(0); opacity: 1; }
    }
    @keyframes gradientShift {
      0% { background-position: 0% 50%; }
      50% { background-position: 100% 50%; }
      100% { background-position: 0% 50%; }
    }

    .desc {
      color: var(--muted);
      max-width: 720px;
      margin: 0 auto 10px auto;
      font-size: 16px;
      line-height: 1.4;
    }

    .cta{
      display:flex;
      gap:16px;
      justify-content:center;
      flex-wrap: wrap;
    }
    .btn{
      background:linear-gradient(90deg,var(--accent), #ff9ecf);
      color:white;
      padding:14px 22px;
      border-radius:12px;
      border:0;
      cursor:pointer;
      font-weight:700;
      font-size:16px;
      box-shadow:0 6px 18px rgba(255,122,162,0.28);
      transition: transform .18s ease, box-shadow .18s ease;
      text-decoration:none;
      display:inline-flex;
      align-items:center;
      gap:10px;
    }
    .btn:hover{ transform:translateY(-4px); box-shadow:0 18px 36px rgba(255,122,162,0.18)}

    .secondary{
      background:transparent;
      padding:12px 18px;
      border-radius:10px;
      border:1px solid rgba(15,23,42,0.12);
      color:var(--muted);
      font-weight:600;
      text-decoration:none;
    }

    .baby-img {
    width: 260px;
    height: 260px;
    object-fit: contain;
    margin-top: 30px;
    margin-bottom: 40px;
    animation: float 5s ease-in-out infinite;
    border-radius: 20px;

    }

    @keyframes float {
      0% { transform: translateY(0); }
      50% { transform: translateY(-15px); }
      100% { transform: translateY(0); }
    }

    footer {
      position: fixed;
      bottom: 10px;
      left: 50%;
      transform: translateX(-50%);
      font-size: 10px;
      color: rgba(15,23,42,0.6);
      text-align: center;
    }
  </style>
</head>

<body>

  <h1 class="title hero-title">
    <span class="baby">Baby</span>
    <span class="monitoring">Monitoring</span>
  </h1>

  <img src="image/babyimage.png" alt="Foto Bayi" class="baby-img">

  <p class="desc">
    Selamat datang di web Monitoring Perkembangan Bayi — Platform sederhana untuk merekam dan memantau berat, panjang, imunisasi, serta milestone perkembangan bayi. Data dikumpulkan otomatis dari perangkat IoT atau dapat diinput secara manual oleh orang tua / tenaga medis.
  </p>

  <div class="cta">
    <a class="btn" href="login.php" role="button">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 3H21V9"/><path d="M10 14L21 3"/><path d="M21 21H3V3"/></svg>
      Login Petugas
    </a>

    <a class="btn" href="pantau.php" style="background: linear-gradient(90deg, #10b981, #34d399); box-shadow: 0 6px 18px rgba(16, 185, 129, 0.28);">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
      Orang Tua
    </a>

    <a class="secondary" href="tentang.php">Tentang</a>
  </div>

  <footer>© 2025 Kelompok 4 - Baby Monitoring</footer>
</body>
</html>