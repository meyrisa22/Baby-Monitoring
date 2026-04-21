<?php
session_start();
require_once 'config.php'; // Koneksi ke database dan fungsi-fungsi
if (!isset($_SESSION['loggedin'])) { header("Location: login.php"); exit; }

// ==========================
// BACA DAN HAPUS SESSION PESAN (Flash Messages)
// ==========================
$error = $_SESSION['error'] ?? '';
$notice = $_SESSION['notice'] ?? '';
unset($_SESSION['error']);
unset($_SESSION['notice']);

// --- LOGIC PROFIL DAN SIDEBAR ACTIVE ---
$current_page = basename($_SERVER['PHP_SELF']); // imunisasi.php
$user_name = htmlspecialchars($_SESSION['username'] ?? 'Admin Posyandu');
$user_posisi = htmlspecialchars($_SESSION['posisi'] ?? 'Kader Posyandu');
$upload_dir = 'uploads/profile/'; 
$user_foto = $upload_dir . htmlspecialchars($_SESSION['foto_profil'] ?? 'default_avatar.png'); 
$sidebar_color_scheme = 'primary'; // Menggunakan skema warna biru
$use_icon_in_sidebar = !file_exists($user_foto) || empty($_SESSION['foto_profil']) || $_SESSION['foto_profil'] === 'default_avatar.png';
// ----------------------------------------------------

// ==========================
// FUNGSI STANDAR DAN KONVERSI (Disalin dari dashboard.php)
// ==========================

function convertDateToIndo($d) {
    if (!$d || $d === '0000-00-00') return '-';
    // Format YYYY-MM-DD
    $timestamp = strtotime($d);
    if ($timestamp === false) return '-'; // Tanggal tidak valid
    
    $bulan = [
        'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];
    $tgl = date('d', $timestamp);
    $bln = $bulan[date('n', $timestamp) - 1]; // 'n' adalah 1-12
    $thn = date('Y', $timestamp);
    return "$tgl $bln $thn";
}

// ==========================
// LOGIC: TAMBAH DATA IMUNISASI
// ==========================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'tambah_imunisasi') {
    $id_balita = $_POST['id_balita'] ?? '';
    $jenis_imunisasi = $_POST['jenis_imunisasi'] ?? '';
    $tanggal_imunisasi = $_POST['tanggal_imunisasi'] ?? '';
    $petugas = $_POST['petugas'] ?? $user_name; // Default petugas adalah user yang login
    $keterangan = $_POST['keterangan'] ?? '';

    // Validasi data
    if (empty($id_balita) || empty($jenis_imunisasi) || empty($tanggal_imunisasi)) {
        $_SESSION['error'] = "Data Imunisasi gagal ditambahkan. Pastikan ID Balita, Jenis Imunisasi, dan Tanggal terisi.";
        header("Location: imunisasi.php");
        exit;
    }

    try {
        // Query INSERT ke tabel imunisasi
        $stmt = $conn->prepare("INSERT INTO imunisasi (id_balita, jenis_imunisasi, tanggal_imunisasi, petugas, keterangan) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("issss", $id_balita, $jenis_imunisasi, $tanggal_imunisasi, $petugas, $keterangan);
        
        if ($stmt->execute()) {
            $_SESSION['notice'] = "Data Imunisasi $jenis_imunisasi untuk Balita ID $id_balita berhasil ditambahkan!";
        } else {
            throw new Exception("Error saat eksekusi query: " . $stmt->error);
        }
        $stmt->close();
    } catch (Exception $e) {
        $_SESSION['error'] = "Gagal menyimpan data imunisasi: " . $e->getMessage();
    }
    header("Location: imunisasi.php");
    exit;
}

// ==========================
// LOGIC: AMBIL SEMUA DATA IMUNISASI
// ==========================
$data_imunisasi = [];
try {
    // Join dengan tabel balita untuk mendapatkan nama balita
    $sql = "SELECT i.*, b.nama_balita 
            FROM imunisasi i 
            JOIN balita b ON i.id_balita = b.id_balita
            ORDER BY i.tanggal_imunisasi DESC";
    $result = $conn->query($sql);

    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $data_imunisasi[] = $row;
        }
    }
} catch (Exception $e) {
    $error = "Gagal mengambil data imunisasi: " . $e->getMessage();
}

// ==========================
// LOGIC: AMBIL DATA BALITA UNTUK FORM DROPDOWN
// ==========================
$data_balita = [];
try {
    $sql_balita = "SELECT id_balita, nama_balita FROM balita ORDER BY nama_balita ASC";
    $result_balita = $conn->query($sql_balita);
    if ($result_balita) {
        while ($row = $result_balita->fetch_assoc()) {
            $data_balita[] = $row;
        }
    }
} catch (Exception $e) {
    $error .= " | Gagal mengambil data balita: " . $e->getMessage();
}

// Daftar standar jenis imunisasi (untuk dropdown)
$jenis_imunisasi_list = [
    'BCG', 'Polio 0', 'DPT-HB-HiB 1', 'Polio 1', 'DPT-HB-HiB 2', 
    'Polio 2', 'DPT-HB-HiB 3', 'Polio 3', 'Campak', 'PCV', 'Rotavirus'
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Imunisasi - Aplikasi Posyandu Digital</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #f4f7f9; }
        .sidebar { transition: transform 0.3s ease-in-out; }
        .sidebar:not(.collapsed-mobile) { transform: translateX(0); }
        .sidebar.collapsed-mobile { transform: translateX(-100%); }
        @media (min-width: 768px) {
            .sidebar.collapsed-mobile { transform: translateX(0); }
            .content-area { margin-left: 280px; transition: margin-left 0.3s ease-in-out; }
        }
        .text-primary-600 { color: #2563eb; } /* Blue color for consistency */
        .bg-primary-600 { background-color: #2563eb; }
        .hover\:bg-primary-700:hover { background-color: #1d4ed8; }
        
        .table-auto-scroll {
            display: block;
            width: 100%;
            overflow-x: auto;
            white-space: nowrap;
        }
        .table-auto-scroll::-webkit-scrollbar {
            height: 8px;
        }
        .table-auto-scroll::-webkit-scrollbar-thumb {
            background-color: #cbd5e1;
            border-radius: 4px;
        }
    </style>
</head>
<body class="flex min-h-screen">

    <!-- Sidebar (Menggunakan skema warna primary/blue) -->
    <aside id="sidebar" class="sidebar fixed z-40 h-full w-70 bg-white shadow-xl flex flex-col md:translate-x-0">
        <div class="p-6 flex items-center justify-between border-b border-blue-100">
            <h1 class="text-xl font-bold text-primary-600">Posyandu App</h1>
            <button onclick="toggleSidebarMobile()" class="md:hidden text-gray-500 hover:text-gray-700">
                <i class="fas fa-times"></i>
            </button>
        </div>
        
        <!-- Info Profil Sidebar -->
        <div class="p-6 flex items-center space-x-4 border-b border-gray-100">
            <?php if ($use_icon_in_sidebar): ?>
                <div class="w-12 h-12 flex items-center justify-center rounded-full bg-blue-100 text-primary-600 text-xl font-bold">
                    <i class="fas fa-user-circle"></i>
                </div>
            <?php else: ?>
                <img class="w-12 h-12 rounded-full object-cover border-2 border-primary-600" src="<?php echo $user_foto; ?>" alt="Foto Profil">
            <?php endif; ?>
            <div>
                <p class="font-semibold text-gray-800"><?php echo $user_name; ?></p>
                <p class="text-sm text-gray-500"><?php echo $user_posisi; ?></p>
            </div>
        </div>

        <!-- Navigasi Sidebar -->
        <nav class="flex-grow p-4">
            <ul class="space-y-2">
                <li>
                    <a href="dashboard.php" class="flex items-center space-x-3 p-3 rounded-lg text-gray-700 hover:bg-blue-50">
                        <i class="fas fa-tachometer-alt w-5"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                <li>
                    <a href="data_balita.php" class="flex items-center space-x-3 p-3 rounded-lg text-gray-700 hover:bg-blue-50">
                        <i class="fas fa-child w-5"></i>
                        <span>Data Balita</span>
                    </a>
                </li>
                <li>
                    <a href="imunisasi.php" class="flex items-center space-x-3 p-3 rounded-lg bg-blue-50 text-primary-600 font-semibold border-l-4 border-primary-600">
                        <i class="fas fa-syringe w-5"></i>
                        <span>Data Imunisasi</span>
                    </a>
                </li>
                <li>
                    <a href="laporan.php" class="flex items-center space-x-3 p-3 rounded-lg text-gray-700 hover:bg-blue-50">
                        <i class="fas fa-chart-line w-5"></i>
                        <span>Laporan</span>
                    </a>
                </li>
                <li>
                    <a href="profile.php" class="flex items-center space-x-3 p-3 rounded-lg text-gray-700 hover:bg-blue-50">
                        <i class="fas fa-user-edit w-5"></i>
                        <span>Edit Profil</span>
                    </a>
                </li>
            </ul>
        </nav>

        <!-- Footer Sidebar -->
        <div class="p-4 border-t border-blue-100">
            <a href="logout.php" class="flex items-center justify-center space-x-3 p-3 rounded-lg text-red-600 hover:bg-red-50 transition duration-150">
                <i class="fas fa-sign-out-alt"></i>
                <span>Keluar</span>
            </a>
        </div>
    </aside>

    <!-- Area Konten Utama -->
    <div class="content-area flex-grow md:ml-70 p-4 md:p-8">
        
        <!-- Header Mobile (Untuk toggle sidebar) -->
        <header class="md:hidden bg-white shadow-md p-4 mb-4 flex items-center justify-between rounded-lg">
            <h2 class="text-xl font-semibold text-gray-700">Imunisasi</h2>
            <button onclick="toggleSidebarMobile()" class="text-primary-600 p-2 rounded-lg hover:bg-blue-50">
                <i class="fas fa-bars text-xl"></i>
            </button>
        </header>

        <!-- Main Content -->
        <main>
            <h1 class="text-3xl font-bold text-gray-800 mb-6 hidden md:block">Data Imunisasi</h1>

            <!-- Notifikasi Flash Message -->
            <?php if ($notice): ?>
                <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-6 rounded-lg" role="alert">
                    <p class="font-bold">Berhasil!</p>
                    <p><?php echo htmlspecialchars($notice); ?></p>
                </div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded-lg" role="alert">
                    <p class="font-bold">Error!</p>
                    <p><?php echo htmlspecialchars($error); ?></p>
                </div>
            <?php endif; ?>
            
            <!-- Card Data Imunisasi -->
            <div class="bg-white p-6 rounded-xl shadow-lg">
                <div class="flex justify-between items-center mb-6">
                    <h2 class="text-2xl font-semibold text-gray-700">Riwayat Pemberian Imunisasi</h2>
                    <button onclick="showModal('addImunisasiModal')" class="bg-primary-600 hover:bg-primary-700 text-white font-bold py-2 px-4 rounded-lg transition duration-150 shadow-md">
                        <i class="fas fa-plus mr-2"></i> Tambah Data Imunisasi
                    </button>
                </div>

                <!-- Tabel Data Imunisasi -->
                <div class="table-auto-scroll">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">No.</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Nama Balita</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Jenis Imunisasi</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tanggal</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Petugas</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Keterangan</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php if (empty($data_imunisasi)): ?>
                                <tr>
                                    <td colspan="7" class="px-6 py-4 whitespace-nowrap text-center text-sm font-medium text-gray-500">
                                        Belum ada data imunisasi yang tercatat.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php $no = 1; foreach ($data_imunisasi as $data): ?>
                                    <tr>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900"><?php echo $no++; ?>.</td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?php echo htmlspecialchars($data['nama_balita']); ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?php echo htmlspecialchars($data['jenis_imunisasi']); ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?php echo convertDateToIndo($data['tanggal_imunisasi']); ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?php echo htmlspecialchars($data['petugas']); ?></td>
                                        <td class="px-6 py-4 whitespace-normal text-sm text-gray-500 max-w-xs overflow-hidden text-ellipsis"><?php echo htmlspecialchars($data['keterangan']); ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                            <!-- Tombol Aksi (Edit/Hapus) -->
                                            <button title="Edit" class="text-indigo-600 hover:text-indigo-900 mr-2"><i class="fas fa-edit"></i></button>
                                            <button title="Hapus" class="text-red-600 hover:text-red-900"><i class="fas fa-trash"></i></button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

            </div>
        </main>
        
        <!-- Footer -->
        <footer class="mt-8 pt-4 border-t text-center text-sm text-gray-500">
            &copy; 2024 Aplikasi Posyandu Digital.
        </footer>
    </div>
    
    <!-- Modal Tambah Data Imunisasi -->
    <div id="addImunisasiModal" class="fixed inset-0 bg-gray-600 bg-opacity-75 flex items-center justify-center z-50 hidden">
        <div class="bg-white rounded-lg shadow-2xl p-6 w-full max-w-lg mx-4">
            <div class="flex justify-between items-center pb-3 border-b">
                <h3 class="text-xl font-semibold text-gray-800">Tambah Data Imunisasi Baru</h3>
                <button onclick="hideModal('addImunisasiModal')" class="text-gray-400 hover:text-gray-600">&times;</button>
            </div>
            
            <form method="POST" action="imunisasi.php" class="mt-4 space-y-4">
                <input type="hidden" name="action" value="tambah_imunisasi">
                
                <!-- ID Balita (Dropdown) -->
                <div>
                    <label for="id_balita" class="block text-sm font-medium text-gray-700">Nama Balita</label>
                    <select id="id_balita" name="id_balita" required class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                        <option value="">-- Pilih Balita --</option>
                        <?php foreach ($data_balita as $balita): ?>
                            <option value="<?php echo htmlspecialchars($balita['id_balita']); ?>">
                                <?php echo htmlspecialchars($balita['nama_balita']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <!-- Jenis Imunisasi (Dropdown) -->
                <div>
                    <label for="jenis_imunisasi" class="block text-sm font-medium text-gray-700">Jenis Imunisasi</label>
                    <select id="jenis_imunisasi" name="jenis_imunisasi" required class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                        <option value="">-- Pilih Jenis Imunisasi --</option>
                        <?php foreach ($jenis_imunisasi_list as $jenis): ?>
                            <option value="<?php echo htmlspecialchars($jenis); ?>">
                                <?php echo htmlspecialchars($jenis); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Tanggal Imunisasi -->
                <div>
                    <label for="tanggal_imunisasi" class="block text-sm font-medium text-gray-700">Tanggal Imunisasi</label>
                    <input type="date" id="tanggal_imunisasi" name="tanggal_imunisasi" required class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                </div>
                
                <!-- Petugas (Optional, default: user yang login) -->
                <div>
                    <label for="petugas" class="block text-sm font-medium text-gray-700">Nama Petugas</label>
                    <input type="text" id="petugas" name="petugas" value="<?php echo $user_name; ?>" class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 bg-gray-50 sm:text-sm" readonly>
                </div>

                <!-- Keterangan -->
                <div>
                    <label for="keterangan" class="block text-sm font-medium text-gray-700">Keterangan (Opsional)</label>
                    <textarea id="keterangan" name="keterangan" rows="3" class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm"></textarea>
                </div>

                <div class="flex justify-end space-x-3 pt-2">
                    <button type="button" onclick="hideModal('addImunisasiModal')" class="px-4 py-2 text-sm font-medium text-gray-700 bg-gray-200 rounded-lg hover:bg-gray-300 transition duration-150">Batal</button>
                    <button type="submit" class="px-4 py-2 text-sm font-medium text-white bg-primary-600 rounded-lg hover:bg-primary-700 transition duration-150 shadow-md">Simpan Data</button>
                </div>
            </form>
        </div>
    </div>

<script>
// ====================================================
// FUNGSI JAVASCRIPT
// ====================================================

// FUNGSI KHUSUS MOBILE: Toggle Sidebar (Hamburger)
function toggleSidebarMobile(){
    const sidebar = document.getElementById('sidebar');
    sidebar.classList.toggle('collapsed-mobile');
}

// FUNGSI UNTUK MENAMPILKAN MODAL
function showModal(id) {
    document.getElementById(id).classList.remove('hidden');
}

// FUNGSI UNTUK MENYEMBUNYIKAN MODAL
function hideModal(id) {
    document.getElementById(id).classList.add('hidden');
}

// Event listener untuk menutup modal jika mengklik di luar area modal
document.addEventListener('click', (event) => {
    const modal = document.getElementById('addImunisasiModal');
    // Jika modal terlihat dan klik terjadi di area backdrop modal
    if (!modal.classList.contains('hidden') && event.target === modal) {
        hideModal('addImunisasiModal');
    }
});

// Pastikan sidebar disembunyikan di mobile saat pertama kali dimuat (kecuali di desktop)
document.addEventListener('DOMContentLoaded', () => {
    if (window.innerWidth < 768) {
        const sidebar = document.getElementById('sidebar');
        sidebar.classList.add('collapsed-mobile');
    }
});
</script>
</body>
</html>