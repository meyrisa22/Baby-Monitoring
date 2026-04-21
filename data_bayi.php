<?php
session_start();
require_once 'config.php'; 

// Cek login
if (!isset($_SESSION['loggedin'])) { 
    header("Location: login.php"); 
    exit; 
}

// --- Data untuk Sidebar ---
$current_page = basename($_SERVER['PHP_SELF']);
$user_name = htmlspecialchars($_SESSION['username'] ?? 'User Posyandu');
$user_posisi = htmlspecialchars($_SESSION['posisi'] ?? 'Kader Posyandu');
$user_foto_filename = htmlspecialchars($_SESSION['foto_profil'] ?? 'default_avatar.png'); 

// Tentukan path foto profil
$upload_dir = 'uploads/profile/'; 
$user_foto = $upload_dir . $user_foto_filename; 

if (!file_exists($user_foto) || $user_foto_filename === '' || !is_file($user_foto)) {
    $user_foto = $upload_dir . 'default_avatar.png'; 
}

$use_icon_in_sidebar = !file_exists($user_foto) || empty($_SESSION['foto_profil']) || $_SESSION['foto_profil'] === 'default_avatar.png';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Data Bayi - Sistem Posyandu</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

<style>
/* --- GAYA DASAR (Sama seperti profile.php) --- */
* { box-sizing: border-box; }
body {
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    background: linear-gradient(120deg, #FFEBF0, #E8F4FF);
    margin: 0; padding: 0; min-height: 100vh; display: flex;
}

/* --- LAYOUT --- */
#main-layout { display: flex; min-height: 100vh; width: 100%; }

/* --- SIDEBAR --- */
#sidebar {
    position: fixed; top: 0; left: 0; height: 100vh;
    width: 280px; background: linear-gradient(180deg, #FFC0DB 0%, #FF85B3 100%);
    color: #fff; padding: 20px 0; z-index: 10;
    overflow-y: auto; transition: all 0.3s;
    box-shadow: 2px 0 15px rgba(0,0,0,0.1);
    display: flex; flex-direction: column;
}

.sidebar-header { padding: 20px; text-align: center; }
.profile-info { display: flex; flex-direction: column; align-items: center; }
.profile-avatar {
    width: 100px; height: 100px; border-radius: 50%;
    background: linear-gradient(135deg, #B8E3FF 0%, #FFC0DB 100%);
    display: flex; align-items: center; justify-content: center;
    margin-bottom: 15px; border: 4px solid rgba(255,255,255,0.5);
}
.profile-avatar img { width: 100%; height: 100%; border-radius: 50%; object-fit: cover; }
.profile-avatar i { font-size: 50px; color: rgba(255,255,255,0.9); }
.profile-text strong { display: block; font-size: 1.2em; margin-bottom: 5px; }
.profile-text small { font-size: 0.9em; color: rgba(255,255,255,0.85); }

#sidebar ul { list-style: none; padding: 10px 15px; margin: 0; }
#sidebar ul li { margin-bottom: 8px; }
#sidebar ul li a {
    display: flex; align-items: center; padding: 14px 18px;
    color: #fff; text-decoration: none; font-weight: 500;
    border-radius: 12px; background: rgba(255,255,255,0.15);
    transition: all 0.3s;
}
#sidebar ul li a:hover { background: rgba(255,255,255,0.25); transform: translateX(5px); }
#sidebar ul li a i { margin-right: 12px; width: 24px; text-align: center; font-size: 1.1em; }
#sidebar ul li.active a { background: #1E90FF; box-shadow: 0 4px 10px rgba(30,144,255,0.4); }

.sidebar-footer { margin-top: auto; padding: 15px 20px; text-align: center; }
.btn-logout-sidebar {
    background: rgba(255,255,255,0.25); color: #fff; padding: 12px;
    border-radius: 12px; text-decoration: none; display: block; font-weight: 600;
    border: 2px solid rgba(255,255,255,0.3); transition: all 0.3s;
}
.btn-logout-sidebar:hover { background: rgba(255,255,255,0.4); }

/* --- KONTEN UTAMA --- */
#content {
    margin-left: 280px; flex-grow: 1; padding: 30px;
    transition: margin-left 0.3s; background-color: #f7f9fc;
}

.content-card {
    background: white; border-radius: 12px; padding: 30px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.08);
}
h1 { color: #1E90FF; border-bottom: 2px solid #1E90FF; padding-bottom: 10px; margin-bottom: 20px; }

/* --- TABEL DATA --- */
.table-container { overflow-x: auto; }
table { width: 100%; border-collapse: collapse; margin-top: 10px; }
th, td { padding: 12px 15px; text-align: left; border-bottom: 1px solid #ddd; }
th { background-color: #1E90FF; color: white; }
tr:hover { background-color: #f1f1f1; }
.btn-action { padding: 5px 10px; border-radius: 5px; color: white; text-decoration: none; font-size: 0.9em; margin-right: 5px; }
.btn-edit { background-color: #FFC107; }
.btn-delete { background-color: #FF69B4; }
.btn-add { 
    background-color: #1E90FF; color: white; padding: 10px 20px; 
    text-decoration: none; border-radius: 8px; display: inline-block; margin-bottom: 20px; 
}

/* RESPONSIVE */
.toggle-btn-mobile { display: none; position: absolute; top: 20px; right: 20px; background: transparent; border: none; color: white; font-size: 1.5em; cursor: pointer; }
@media(max-width: 800px) {
    #sidebar { height: auto; width: 100%; position: static; padding: 0; }
    #content { margin-left: 0; padding: 15px; }
    .profile-info { flex-direction: row; padding: 15px; justify-content: flex-start; }
    .profile-avatar { width: 50px; height: 50px; margin: 0 15px 0 0; }
    .profile-avatar i { font-size: 25px; }
    .sidebar-footer { padding-bottom: 20px; }
    .toggle-btn-mobile { display: block; }
    #sidebar ul { display: none; } 
    #sidebar.show-menu ul { display: block; } /* Class JS untuk toggle menu */
}
</style>
</head>
<body>

<div id="main-layout">
    <!-- SIDEBAR -->
    <nav id="sidebar">
        <div class="sidebar-header">
            <div class="profile-info">
                <div class="profile-avatar">
                    <?php if ($use_icon_in_sidebar): ?>
                        <i class="fa-solid fa-user-circle"></i>
                    <?php else: ?>
                        <img src="<?= htmlspecialchars($user_foto) ?>" alt="Profil">
                    <?php endif; ?>
                </div>
                <div class="profile-text">
                    <strong><?= $user_name ?></strong>
                    <small><?= $user_posisi ?></small>
                </div>
            </div>
            <button class="toggle-btn-mobile" onclick="document.getElementById('sidebar').classList.toggle('show-menu')">
                <i class="fa-solid fa-bars"></i>
            </button>
        </div>
        
        <ul>
            <li class="<?= ($current_page == 'dashboard.php') ? 'active' : '' ?>">
                <a href="dashboard.php"><i class="fa-solid fa-chart-line"></i>Dashboard</a>
            </li>
            <li class="<?= ($current_page == 'profile.php') ? 'active' : '' ?>">
                <a href="profile.php"><i class="fa-solid fa-user-pen"></i>Edit Profil</a>
            </li>
            <!-- Menu Data Bayi Aktif -->
            <li class="<?= ($current_page == 'data_bayi.php') ? 'active' : '' ?>">
                <a href="data_bayi.php"><i class="fa-solid fa-baby"></i>Data Bayi</a>
            </li>
            <li>
                <a href="#"><i class="fa-solid fa-weight-scale"></i>Penimbangan</a>
            </li>
            <li>
                <a href="#"><i class="fa-solid fa-clipboard-list"></i>Riwayat Detail</a>
            </li>
        </ul>
        
        <div class="sidebar-footer">
            <a class="btn-logout-sidebar" href="logout.php">
                <i class="fa-solid fa-sign-out-alt"></i> Keluar
            </a>
        </div>
    </nav>

    <!-- KONTEN -->
    <div id="content">
        <div class="content-card">
            <h1><i class="fa-solid fa-baby"></i> Data Bayi & Balita</h1>
            
            <a href="#" class="btn-add"><i class="fa-solid fa-plus"></i> Tambah Data Bayi</a>

            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama Bayi</th>
                            <th>Jenis Kelamin</th>
                            <th>Tgl Lahir</th>
                            <th>Nama Ibu</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <!-- Contoh Data Statis (Nanti diganti dengan PHP dari Database) -->
                        <tr>
                            <td>1</td>
                            <td>Ahmad Zaky</td>
                            <td>Laki-laki</td>
                            <td>2023-05-12</td>
                            <td>Siti Aminah</td>
                            <td>
                                <a href="#" class="btn-action btn-edit"><i class="fa-solid fa-pen"></i></a>
                                <a href="#" class="btn-action btn-delete"><i class="fa-solid fa-trash"></i></a>
                            </td>
                        </tr>
                        <tr>
                            <td>2</td>
                            <td>Putri Ayu</td>
                            <td>Perempuan</td>
                            <td>2023-08-20</td>
                            <td>Dewi Sartika</td>
                            <td>
                                <a href="#" class="btn-action btn-edit"><i class="fa-solid fa-pen"></i></a>
                                <a href="#" class="btn-action btn-delete"><i class="fa-solid fa-trash"></i></a>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            
            <p style="margin-top: 20px; color: #666;">* Data di atas hanya contoh tampilan.</p>
        </div>
    </div>
</div>

</body>
</html>