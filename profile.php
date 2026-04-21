<?php
session_start();
require_once 'config.php'; 

if (!isset($_SESSION['loggedin'])) { 
    header("Location: login.php"); 
    exit; 
}

function refValues($arr){
    if (strnatcmp(phpversion(),'5.3') >= 0) {
        $refs = array();
        foreach($arr as $key => $value)
            $refs[$key] = &$arr[$key];
        return $refs;
    }
    return $arr;
}

global $conn;

$user_id = $_SESSION['user_id'] ?? 0; 
if ($user_id <= 0) {
    header("Location: login.php");
    exit;
}

$upload_dir = 'uploads/profile/'; 
$notice = $_SESSION['notice'] ?? ''; 
$error = $_SESSION['error'] ?? '';
unset($_SESSION['notice'], $_SESSION['error']); 

$current_page = basename($_SERVER['PHP_SELF']);
$user_name = htmlspecialchars($_SESSION['username'] ?? 'User Posyandu');
$user_posisi = htmlspecialchars($_SESSION['posisi'] ?? 'Kader Posyandu');
$user_foto_filename = htmlspecialchars($_SESSION['foto_profil'] ?? 'default_avatar.png'); 
$user_foto = $upload_dir . $user_foto_filename; 

if (!file_exists($user_foto) || $user_foto_filename === '' || !is_file($user_foto)) {
    $user_foto = $upload_dir . 'default_avatar.png'; 
}

$use_icon_in_sidebar = !file_exists($user_foto) || empty($_SESSION['foto_profil']) || $_SESSION['foto_profil'] === 'default_avatar.png';

$user_data = [
    'nama_lengkap' => $_SESSION['username'] ?? 'User Posyandu', 
    'posisi' => $_SESSION['posisi'] ?? 'Kader Posyandu', 
    'no_hp' => '', 
    'alamat' => '', 
    'foto_profil' => $user_foto_filename
];

if (!is_dir($upload_dir)) {
    if (!mkdir($upload_dir, 0777, true)) {
        $error = "Gagal membuat folder upload: {$upload_dir}. Cek izin folder server.";
    }
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nama_lengkap = trim($_POST['nama_lengkap'] ?? '');
    $posisi = trim($_POST['posisi'] ?? '');
    $no_hp = trim($_POST['no_hp'] ?? ''); 
    $alamat = trim($_POST['alamat'] ?? ''); 
    $current_photo = $_POST['current_photo'] ?? 'default_avatar.png';
    $new_photo_filename = $current_photo;
    
    // Ambil password input
    $password_baru = $_POST['password_baru'] ?? '';
    $password_konfirmasi = $_POST['password_konfirmasi'] ?? '';

    $error_internal = [];

    // --- 1. LOGIKA UPLOAD FOTO ---
    if (isset($_FILES['file_foto_profil']) && $_FILES['file_foto_profil']['error'] === UPLOAD_ERR_OK) {
        $file_tmp_name = $_FILES['file_foto_profil']['tmp_name'];
        $file_name = basename($_FILES['file_foto_profil']['name']);
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        $allowed_ext = array('jpg', 'jpeg', 'png', 'gif');

        if (!in_array($file_ext, $allowed_ext)) {
            $error_internal[] = "Format file tidak didukung. Hanya JPG, JPEG, PNG, GIF.";
        } else if ($_FILES['file_foto_profil']['size'] > 5000000) {
            $error_internal[] = "Ukuran file terlalu besar (maks 5MB).";
        } else {
            $new_photo_filename = uniqid('profile_') . '.' . $file_ext;
            $file_destination = $upload_dir . $new_photo_filename;

            if (move_uploaded_file($file_tmp_name, $file_destination)) {
                if ($current_photo != 'default_avatar.png' && file_exists($upload_dir . $current_photo)) {
                    @unlink($upload_dir . $current_photo);
                }
            } else {
                $error_internal[] = "Gagal memindahkan file yang diunggah.";
                $new_photo_filename = $current_photo;
            }
        }
    }
    
    // --- 2. LOGIKA VALIDASI & UPDATE DATABASE ---
    if (empty($error_internal)) {
        
        // Skenario A: User ingin GANTI PASSWORD
        if (!empty($password_baru)) {
            if ($password_baru !== $password_konfirmasi) {
                $_SESSION['error'] = "Password baru dan konfirmasi tidak cocok.";
                header("Location: profile.php");
                exit;
            } else if (strlen($password_baru) < 6) {
                $_SESSION['error'] = "Password minimal 6 karakter.";
                header("Location: profile.php");
                exit;
            } else {
                // Update DENGAN Password
                $hashed_password = password_hash($password_baru, PASSWORD_DEFAULT); 
                $sql = "UPDATE users SET nama_lengkap=?, posisi=?, no_hp=?, alamat=?, foto_profil=?, password=? WHERE id=?";
                $stmt = $conn->prepare($sql);
                // Urutan: ssssssi
                $stmt->bind_param("ssssssi", $nama_lengkap, $posisi, $no_hp, $alamat, $new_photo_filename, $hashed_password, $user_id);
            }
        } 
        // Skenario B: User TIDAK ganti password
        else {
            // Update TANPA Password
            $sql = "UPDATE users SET nama_lengkap=?, posisi=?, no_hp=?, alamat=?, foto_profil=? WHERE id=?";
            $stmt = $conn->prepare($sql);
            // Urutan: sssssi
            $stmt->bind_param("sssssi", $nama_lengkap, $posisi, $no_hp, $alamat, $new_photo_filename, $user_id);
        }

        // Eksekusi Query
        if ($stmt->execute()) {
            // Update Session Data
            $_SESSION['username'] = $nama_lengkap;
            $_SESSION['posisi'] = $posisi;
            $_SESSION['foto_profil'] = $new_photo_filename;
            // Note: no_hp dan alamat tidak disimpan di session default, tapi aman di DB.

            $_SESSION['notice'] = "✅ Profil berhasil diperbarui!";
        } else {
            $_SESSION['error'] = "Gagal update database: " . $stmt->error;
        }
        $stmt->close();
        
    } else {
        $_SESSION['error'] = implode("<br>", $error_internal);
    }
    
    header("Location: profile.php");
    exit;
}

$sql = "SELECT nama_lengkap, posisi, no_hp, alamat, foto_profil FROM users WHERE id = ?";
$stmt = $conn->prepare($sql);
if ($stmt) {
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $user_data = array_merge($user_data, $result->fetch_assoc());
    } else {
            header("Location: logout.php");
        exit;
    }
    $stmt->close();
} else {
    $error .= (empty($error) ? '' : '<br>') . "Gagal memuat data dari database: " . $conn->error;
}

$full_photo_path = $upload_dir . $user_data['foto_profil'];
if (!file_exists($full_photo_path) || $user_data['foto_profil'] === '' || !is_file($full_photo_path)) {
    $full_photo_path = $upload_dir . 'default_avatar.png';
    $user_data['foto_profil'] = 'default_avatar.png'; 
}

$user_foto_sidebar = $full_photo_path; 

?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Edit Profil - <?= htmlspecialchars($user_data['nama_lengkap']) ?></title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

<style>
* { box-sizing: border-box; }

body {
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    background: linear-gradient(120deg, #FFEBF0, #E8F4FF);
    margin: 0;
    padding: 0;
    min-height: 100vh;
    display: flex;
}

h1 { margin: 0 0 12px; color: #1E90FF; }
h3 { color: #333; border-bottom: 2px solid #eee; padding-bottom: 5px; margin-top: 25px; }

.btn {
    padding: 8px 12px;
    border-radius: 8px;
    border: none;
    cursor: pointer;
    font-weight: 600;
    transition: transform 0.1s, box-shadow 0.1s;
}
.btn:active { transform: translateY(1px); }

.btn-primary {
    background: #1E90FF;
    color: #fff;
}
.btn-primary:hover { box-shadow: 0 3px 6px rgba(0, 0, 0, 0.15); }

input[type="text"], input[type="password"], textarea, select {
    padding: 10px 12px;
    border-radius: 8px;
    border: 1px solid #cfd8e3;
    width: 100%;
    box-sizing: border-box;
    transition: border-color 0.2s;
}

input:focus, select:focus, textarea:focus { 
    border-color: #1E90FF; 
    outline: none; 
}

.small { font-size: 13px; color: #666; display: block; margin-bottom: 4px; }

#main-layout {
    display: flex;
    min-height: 100vh;
    width: 100%;
}

#sidebar {
    position: fixed;
    top: 0;
    left: 0;
    height: 100vh;
    overflow-y: auto;
    width: 280px;
    min-width: 280px;
    background: linear-gradient(180deg, #FFC0DB 0%, #FF85B3 100%);
    color: #fff;
    transition: all 0.3s;
    box-shadow: 2px 0 15px rgba(0, 0, 0, 0.1);
    display: flex;
    flex-direction: column;
    z-index: 10;
    padding: 20px 0;
}

#content {
    margin-left: 280px;
    flex-grow: 1;
    padding: 25px 30px;
    overflow-y: auto;
    transition: margin-left 0.3s;
    background-color: #f7f9fc;
}

.sidebar-header {
    padding: 20px 20px 30px;
    text-align: center;
    border-bottom: none;
}

.profile-info {
    display: flex;
    flex-direction: column;
    align-items: center;
    padding: 0;
}

.profile-avatar {
    width: 100px;
    height: 100px;
    border-radius: 50%;
    background: linear-gradient(135deg, #B8E3FF 0%, #FFC0DB 100%);
    display: flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 15px;
    border: 4px solid rgba(255, 255, 255, 0.5);
    box-shadow: 0 4px 10px rgba(0, 0, 0, 0.15);
}

.profile-avatar img {
    width: 100%;
    height: 100%;
    border-radius: 50%;
    object-fit: cover;
}

.profile-avatar i {
    font-size: 50px;
    color: rgba(255, 255, 255, 0.9);
}

.profile-text {
    text-align: center;
}

.profile-text strong {
    display: block;
    font-size: 1.2em;
    color: #fff;
    line-height: 1.3;
    margin-bottom: 5px;
    font-weight: 600;
}

.profile-text small {
    display: block;
    font-size: 0.9em;
    color: rgba(255, 255, 255, 0.85);
}

#sidebar ul {
    list-style: none;
    padding: 10px 15px;
    margin: 0;
}

#sidebar ul li {
    margin-bottom: 8px;
}

#sidebar ul li a {
    display: flex;
    align-items: center;
    padding: 14px 18px;
    color: #fff;
    text-decoration: none;
    transition: all 0.3s;
    font-weight: 500;
    border-radius: 12px;
    background: rgba(255, 255, 255, 0.15);
}

#sidebar ul li a:hover {
    background: rgba(255, 255, 255, 0.25);
    transform: translateX(5px);
}

#sidebar ul li a i {
    margin-right: 12px;
    width: 24px;
    text-align: center;
    font-size: 1.1em;
    color: #fff;
}

#sidebar ul li.active a {
    background: #1E90FF;
    color: #fff;
    box-shadow: 0 4px 10px rgba(30, 144, 255, 0.4);
}

#sidebar ul li.active a i {
    color: #fff;
}

.sidebar-footer {
    margin-top: auto;
    padding: 15px 20px;
    text-align: center;
    border-top: none;
}

.btn-logout-sidebar {
    background: rgba(255, 255, 255, 0.25);
    color: #fff;
    padding: 12px 16px;
    border-radius: 12px;
    text-decoration: none;
    display: block;
    width: 100%;
    box-sizing: border-box;
    transition: all 0.3s;
    font-weight: 600;
    border: 2px solid rgba(255, 255, 255, 0.3);
}

.btn-logout-sidebar:hover {
    background: rgba(255, 255, 255, 0.4);
    border-color: rgba(255, 255, 255, 0.5);
}

.profile-card {
    background-color: #fff;
    border-radius: 12px;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
    padding: 30px;
    max-width: 900px;
    margin: 0 auto;
}

.profile-card h1 {
    color: #1E90FF;
    border-bottom: 2px solid #1E90FF;
    padding-bottom: 10px;
    margin-bottom: 25px;
    font-size: 1.8em;
}

.form-group {
    margin-bottom: 20px;
}

.form-group label {
    display: block;
    font-weight: bold;
    margin-bottom: 8px;
    color: #1E90FF;
}

.profile-photo-section {
    display: flex;
    align-items: center;
    gap: 30px;
    margin-bottom: 30px;
    padding: 20px;
    border: 1px dashed #ddd;
    border-radius: 8px;
}

.profile-avatar-preview {
    width: 100px;
    height: 100px;
    border-radius: 50%;
    object-fit: cover;
    border: 4px solid #FF69B4;
    box-shadow: 0 0 10px rgba(255, 105, 180, 0.4);
}

.custom-file-upload {
    background-color: #1E90FF;
    color: white;
    padding: 8px 15px;
    border-radius: 5px;
    cursor: pointer;
    text-align: center;
    transition: background-color 0.3s;
    display: inline-block;
}

.custom-file-upload:hover {
    background-color: #1a75c2;
}

.file-input-wrapper input[type="file"] {
    display: none;
}

.btn-save {
    background-color: #FF69B4;
    color: white;
    padding: 12px 25px;
    border: none;
    border-radius: 50px;
    font-weight: bold;
    cursor: pointer;
    transition: transform 0.2s, box-shadow 0.2s;
}

.btn-save:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(255, 105, 180, 0.5);
}

.alert {
    padding: 15px;
    margin-bottom: 20px;
    border-radius: 8px;
    font-weight: bold;
}
.alert-success {
    background-color: #d4edda;
    color: #155724;
    border: 1px solid #c3e6cb;
}
.alert-danger {
    background-color: #f8d7da;
    color: #721c24;
    border: 1px solid #f5c6cb;
}
.alert-warning {
    background-color: #fff3cd;
    color: #856404;
    border: 1px solid #ffeeba;
}

.toggle-btn-mobile {
    display: none;
    position: absolute;
    top: 20px;
    right: 20px;
    background: rgba(255, 255, 255, 0.3);
    color: #fff;
    border: none;
    cursor: pointer;
    font-size: 1.5em;
    padding: 8px 12px;
    border-radius: 8px;
}

@media(max-width: 800px) {
    #main-layout { flex-direction: column; }
    
    #sidebar {
        position: static;
        height: auto;
        max-height: 80px;
        width: 100%;
        min-width: 100%;
        overflow: hidden;
        transition: max-height 0.3s ease-out;
        order: -1;
        padding: 0;
    }
    
    #content {
        margin-left: 0;
        padding: 15px;
    }
    
    .sidebar-header {
        display: flex;
        align-items: center;
        padding: 15px 20px;
        min-height: 70px;
        position: relative;
    }

    .profile-info {
        flex-direction: row;
        justify-content: flex-start;
    }

    .profile-avatar {
        width: 50px;
        height: 50px;
        margin-bottom: 0;
        margin-right: 15px;
        border-width: 2px;
    }

    .profile-avatar i {
        font-size: 25px;
    }

    .profile-text {
        text-align: left;
    }

    .profile-text strong {
        font-size: 1em;
        margin-bottom: 2px;
    }

    .profile-text small {
        font-size: 0.8em;
    }
    
    .toggle-btn-mobile {
        display: block;
    }
    
    #sidebar.collapsed-mobile { 
        max-height: 600px; 
    }
    
    #sidebar ul { 
        border-top: 1px solid rgba(255, 255, 255, 0.2);
        padding: 15px;
    }
    
    #sidebar ul li a { 
        border-left: none;
    }
    
    .sidebar-footer { 
        margin-top: 0;
        padding: 15px 20px 20px;
    }
    
    .profile-photo-section {
        flex-direction: column;
        text-align: center;
    }
}
</style>
</head>
<body>

<div id="main-layout">
    <nav id="sidebar">
        <div class="sidebar-header">
            <div class="profile-info">
                <div class="profile-avatar">
                    <?php if ($use_icon_in_sidebar): ?>
                        <i class="fa-solid fa-user-circle"></i>
                    <?php else: ?>
                        <img src="<?= htmlspecialchars($user_foto_sidebar) ?>" alt="Profil">
                    <?php endif; ?>
                </div>
                <div class="profile-text">
                    <strong><?= $user_name ?></strong>
                    <small><?= $user_posisi ?></small>
                </div>
            </div>
            <button class="toggle-btn-mobile" onclick="toggleSidebarMobile()"><i class="fa-solid fa-bars"></i></button>
        </div>
        
        <ul>
            <li class="<?= ($current_page == 'dashboard.php') ? 'active' : '' ?>">
                <a href="dashboard.php">
                    <i class="fa-solid fa-chart-line"></i>Dashboard
                </a>
            </li>
            <li class="<?= ($current_page == 'profile.php') ? 'active' : '' ?>">
                <a href="profile.php">
                    <i class="fa-solid fa-user-pen"></i>Edit Profil
                </a>
            </li>
        
        <div class="sidebar-footer">
            <a class="btn-logout-sidebar" href="logout.php">
                <i class="fa-solid fa-sign-out-alt"></i> Keluar
            </a>
        </div>
    </nav>
    <div id="content">
        <div class="profile-card">
            <h1><i class="fas fa-user-circle"></i> Edit Profil Pengguna</h1>

            <?php if (!empty($notice)): ?>
                <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= $notice ?></div>
            <?php endif; ?>
            
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger"><i class="fas fa-exclamation-triangle"></i> <?= $error ?></div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data">

                <div class="profile-photo-section">
                    <img id="profile_avatar_preview" src="<?= htmlspecialchars($full_photo_path) ?>" onerror="this.src='<?= $upload_dir ?>default_avatar.png'" alt="Foto Profil" class="profile-avatar-preview">
                    
                    <div class="file-input-wrapper">
                        <label class="custom-file-upload" for="file_foto_profil">
                            <i class="fas fa-upload"></i> Ganti Foto
                        </label>
                        <input type="file" name="file_foto_profil" id="file_foto_profil" accept="image/*" onchange="previewImage()">
                        <input type="hidden" name="current_photo" value="<?= htmlspecialchars($user_data['foto_profil']) ?>">
                        <small class="text-muted" style="display: block; margin-top: 10px; color: #666;">Maks. 5MB, format JPG/PNG.</small>
                    </div>
                </div>

                <div class="form-group">
                    <label for="nama_lengkap"><i class="fas fa-signature"></i> Nama Lengkap</label>
                    <input type="text" id="nama_lengkap" name="nama_lengkap" value="<?= htmlspecialchars($user_data['nama_lengkap']) ?>" required>
                </div>

                <div class="form-group">
                    <label for="posisi"><i class="fas fa-user-tag"></i> Posisi/Jabatan</label>
                    <input type="text" id="posisi" name="posisi" value="<?= htmlspecialchars($user_data['posisi']) ?>" required>
                </div>

                <div class="form-group">
                    <label for="no_hp"><i class="fas fa-phone"></i> Nomor HP</label>
                    <input type="text" id="no_hp" name="no_hp" value="<?= htmlspecialchars($user_data['no_hp']) ?>">
                </div>

                <div class="form-group">
                    <label for="alamat"><i class="fas fa-map-marker-alt"></i> Alamat</label>
                    <textarea id="alamat" name="alamat" rows="3"><?= htmlspecialchars($user_data['alamat']) ?></textarea>
                </div>
                
                <h3><i class="fas fa-lock"></i> Ubah Password</h3>
                 <div class="form-group">
                    <label for="password_baru"><i class="fas fa-key"></i> Password Baru</label>
                    <input type="password" id="password_baru" name="password_baru" placeholder="Kosongkan jika tidak ingin diubah">
                </div>
                 <div class="form-group">
                    <label for="password_konfirmasi"><i class="fas fa-key"></i> Konfirmasi Password Baru</label>
                    <input type="password" id="password_konfirmasi" name="password_konfirmasi">
                </div>

                <button type="submit" class="btn-save"><i class="fas fa-save"></i> Simpan Perubahan</button>
        </form>

    </div>
</div>
</div>
<script>
function toggleSidebarMobile(){
    const sidebar = document.getElementById('sidebar');
    sidebar.classList.toggle('collapsed-mobile');
}

function previewImage() {
    const fileInput = document.getElementById('file_foto_profil');
    const imgPreview = document.getElementById('profile_avatar_preview');
    
    if (fileInput.files && fileInput.files[0]) {
        const reader = new FileReader(); 
        
        reader.onload = function(e) {
            imgPreview.src = e.target.result;
        }
        
        reader.readAsDataURL(fileInput.files[0]);
    }
}

document.addEventListener('DOMContentLoaded', () => {
    const fileInput = document.getElementById('file_foto_profil');
    if (fileInput) {
        fileInput.addEventListener('change', previewImage);
    }
});

</script>
</body>
</html>