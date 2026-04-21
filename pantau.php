<?php
session_start();
require_once 'config.php';

// Inisialisasi variabel
$bayi = null;
$riwayat = [];
$imunisasi = [];
$error = '';
$search_performed = false;

// Data Standar WHO (Disalin dari dashboard untuk keperluan grafik)
$WHO_STANDARDS_JSON = '{
    "L": {
        "0": [2.5, 4.4, 46.1, 53.7], "1": [3.4, 5.7, 50.8, 58.6], "2": [4.4, 7.0, 53.6, 61.9],
        "3": [5.1, 7.9, 56.1, 64.8], "4": [5.6, 8.6, 58.4, 67.2], "5": [6.1, 9.2, 60.4, 69.4],
        "6": [6.4, 9.7, 62.1, 71.3], "7": [6.7, 10.2, 63.7, 72.9], "8": [7.0, 10.7, 65.1, 74.5],
        "9": [7.2, 11.0, 66.5, 76.0], "10": [7.5, 11.4, 67.7, 77.4], "11": [7.7, 11.7, 68.9, 78.8],
        "12": [7.8, 12.0, 70.1, 80.2], "18": [9.6, 13.9, 77.2, 88.7], "24": [10.8, 15.3, 81.9, 93.9],
        "30": [12.0, 16.9, 86.1, 98.7], "36": [13.1, 18.2, 89.4, 102.7], "42": [14.1, 19.5, 92.4, 106.5],
        "48": [14.9, 20.7, 95.3, 110.1], "54": [15.7, 21.9, 97.9, 113.6], "60": [16.5, 23.0, 100.5, 117.0]
    },
    "P": {
        "0": [2.4, 4.2, 45.4, 52.9], "1": [3.2, 5.4, 49.8, 57.6], "2": [4.0, 6.6, 52.5, 60.7],
        "3": [4.6, 7.5, 54.8, 63.5], "4": [5.1, 8.2, 56.8, 65.6], "5": [5.5, 8.7, 58.6, 67.6],
        "6": [5.8, 9.2, 60.2, 69.5], "7": [6.1, 9.6, 61.7, 71.2], "8": [6.3, 10.0, 63.1, 72.9],
        "9": [6.6, 10.4, 64.5, 74.5], "10": [6.8, 10.7, 65.7, 76.0], "11": [7.0, 11.0, 67.0, 77.5],
        "12": [7.1, 11.3, 68.2, 79.0], "18": [8.9, 13.3, 75.6, 87.2], "24": [10.2, 14.8, 80.0, 91.9],
        "30": [11.3, 16.5, 84.1, 96.6], "36": [12.4, 17.9, 87.7, 100.7], "42": [13.3, 19.2, 90.9, 104.5],
        "48": [14.1, 20.4, 94.0, 108.1], "54": [14.9, 21.6, 96.9, 111.7], "60": [15.6, 22.8, 99.6, 115.3]
    }
}';
$WHO_STANDARDS = json_decode($WHO_STANDARDS_JSON, true);

// FUNGSI BANTUAN
function hitungUmurBulan($tgl_lahir, $tgl_ukur) {
    $bday = new DateTime($tgl_lahir);
    $today = new DateTime($tgl_ukur);
    $diff = $bday->diff($today);
    return ($diff->y * 12) + $diff->m;
}

// LOGIKA PENCARIAN DATA
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $search_performed = true;
    $nama = trim($_POST['nama_bayi']);
    $tgl_lahir = $_POST['tanggal_lahir'];

    // 1. Cari Data Bayi
    $stmt = $conn->prepare("SELECT * FROM bayi WHERE nama_bayi LIKE ? AND tanggal_lahir = ?");
    $nama_param = "%" . $nama . "%";
    $stmt->bind_param("ss", $nama_param, $tgl_lahir);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $bayi = $result->fetch_assoc();
        
        // 2. Ambil Riwayat Penimbangan
        $stmt_riwayat = $conn->prepare("SELECT * FROM data_bayi WHERE bayi_id = ? ORDER BY tanggal ASC");
        $stmt_riwayat->bind_param("i", $bayi['id']);
        $stmt_riwayat->execute();
        $res_riwayat = $stmt_riwayat->get_result();
        while ($row = $res_riwayat->fetch_assoc()) {
            $row['umur_bulan'] = hitungUmurBulan($bayi['tanggal_lahir'], $row['tanggal']);
            $riwayat[] = $row;
        }

        // 3. Ambil Riwayat Imunisasi
        $stmt_imun = $conn->prepare("SELECT * FROM imunisasi WHERE bayi_id = ? ORDER BY tanggal_imunisasi ASC");
        $stmt_imun->bind_param("i", $bayi['id']);
        $stmt_imun->execute();
        $res_imun = $stmt_imun->get_result();
        while ($row = $res_imun->fetch_assoc()) {
            $imunisasi[] = $row;
        }
    } else {
        $error = "Data tidak ditemukan. Pastikan Nama dan Tanggal Lahir sesuai.";
    }
}

// Persiapan Data Grafik
$labels_grafik = [];
$data_bb_grafik = [];
$data_tb_grafik = [];
$data_who_bb = [];

if (!empty($riwayat) && $bayi) {
    $jk = strtoupper(substr($bayi['jenis_kelamin'], 0, 1)); // L atau P
    
    foreach ($riwayat as $r) {
        $umur = $r['umur_bulan'];
        $labels_grafik[] = "Bulan ke-" . $umur;
        $data_bb_grafik[] = $r['berat_badan'];
        $data_tb_grafik[] = $r['tinggi_badan'];

        // Ambil standar WHO
        $closest_age = 0;
        foreach (array_keys($WHO_STANDARDS[$jk]) as $age_key) {
            if ($age_key <= $umur) $closest_age = $age_key;
        }
        $data_who_bb[] = $WHO_STANDARDS[$jk][$closest_age][0]; // BB Min (-2SD)
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pantau Perkembangan Anak - Orang Tua</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Quicksand:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Quicksand', sans-serif; background-color: #f0fdf4; }
    </style>
</head>
<body class="min-h-screen flex flex-col items-center p-4">

    <header class="w-full max-w-4xl flex justify-between items-center mb-8 pt-4">
        <div class="flex items-center gap-2">
            <div class="bg-green-500 text-white p-2 rounded-full"><i class="fas fa-baby fa-lg"></i></div>
            <h1 class="text-2xl font-bold text-green-700">PantauAnak</h1>
        </div>
        <a href="index.php" class="text-green-600 hover:underline">Kembali ke Beranda</a>
    </header>

    <?php if (!$bayi): ?>
    <div class="bg-white p-8 rounded-2xl shadow-xl w-full max-w-md border-t-4 border-green-500">
        <h2 class="text-xl font-bold text-center text-gray-800 mb-2">Cek Perkembangan Anak</h2>
        <p class="text-center text-gray-500 mb-6 text-sm">Masukkan data anak untuk melihat grafik pertumbuhan & riwayat imunisasi.</p>
        
        <?php if ($error): ?>
            <div class="bg-red-100 text-red-700 p-3 rounded-lg mb-4 text-center text-sm border border-red-200">
                <i class="fas fa-exclamation-circle mr-1"></i> <?= $error ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="" class="space-y-4">
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Nama Lengkap Anak</label>
                <input type="text" name="nama_bayi" required placeholder="Contoh: Putri Ayu" 
                       class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-green-400 focus:border-green-400 outline-none transition">
            </div>
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Tanggal Lahir</label>
                <input type="date" name="tanggal_lahir" required 
                       class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-green-400 focus:border-green-400 outline-none transition">
            </div>
            <button type="submit" class="w-full bg-green-500 hover:bg-green-600 text-white font-bold py-3 rounded-xl transition shadow-lg transform hover:-translate-y-1">
                Lihat Data Anak <i class="fas fa-arrow-right ml-2"></i>
            </button>
        </form>
    </div>
    <?php endif; ?>

    <?php if ($bayi): ?>
    <div class="w-full max-w-5xl space-y-6">
        
        <div class="bg-white rounded-2xl shadow-lg p-6 flex flex-col md:flex-row items-center gap-6 border-l-4 border-blue-500 relative overflow-hidden">
            
            <div class="absolute top-0 right-0 p-4 opacity-5 text-blue-500 pointer-events-none">
                <i class="fas fa-shapes text-9xl"></i>
            </div>

            <?php 
                $inisial = strtoupper(substr($bayi['nama_bayi'], 0, 1));
                $bg_avatar = ($bayi['jenis_kelamin'] == 'L') ? 'bg-blue-500' : 'bg-pink-500';
            ?>
            <div class="w-24 h-24 rounded-full <?= $bg_avatar ?> flex items-center justify-center text-white text-5xl font-bold shadow-md border-4 border-white ring-2 ring-gray-100 flex-shrink-0">
                <?= $inisial ?>
            </div>

            <div class="text-center md:text-left z-10 w-full">
                <div class="flex flex-col md:flex-row justify-between items-center mb-2">
                    <h2 class="text-3xl font-bold text-gray-800 tracking-tight"><?= htmlspecialchars($bayi['nama_bayi']) ?></h2>
                    
                    <a href="pantau.php" class="mt-2 md:mt-0 text-sm text-red-500 hover:text-white hover:bg-red-500 border border-red-200 px-4 py-1 rounded-full transition duration-300">
                        <i class="fas fa-sign-out-alt mr-1"></i> Ganti Data Anak
                    </a>
                </div>

                <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mt-4 text-sm">
                    <div class="bg-gray-50 p-3 rounded-lg border border-gray-100">
                        <span class="block text-gray-400 text-xs uppercase font-bold">Jenis Kelamin</span>
                        <span class="font-semibold <?= ($bayi['jenis_kelamin'] == 'L') ? 'text-blue-600' : 'text-pink-600' ?>">
                            <i class="<?= ($bayi['jenis_kelamin'] == 'L') ? 'fas fa-mars' : 'fas fa-venus' ?> mr-1"></i>
                            <?= ($bayi['jenis_kelamin'] == 'L') ? 'Laki-laki' : 'Perempuan' ?>
                        </span>
                    </div>
                    <div class="bg-gray-50 p-3 rounded-lg border border-gray-100">
                        <span class="block text-gray-400 text-xs uppercase font-bold">Tanggal Lahir</span>
                        <span class="font-semibold text-gray-700">
                            <i class="fas fa-birthday-cake text-yellow-500 mr-1"></i>
                            <?= date('d M Y', strtotime($bayi['tanggal_lahir'])) ?>
                        </span>
                    </div>
                    <div class="bg-gray-50 p-3 rounded-lg border border-gray-100">
                        <span class="block text-gray-400 text-xs uppercase font-bold">Nama Ibu</span>
                        <span class="font-semibold text-gray-700">
                            <i class="fas fa-female text-purple-500 mr-1"></i>
                            <?= htmlspecialchars($bayi['nama_ibu']) ?>
                        </span>
                    </div>
                    <div class="bg-gray-50 p-3 rounded-lg border border-gray-100">
                        <span class="block text-gray-400 text-xs uppercase font-bold">Usia Sekarang</span>
                        <span class="font-semibold text-green-600">
                            <i class="fas fa-hourglass-half mr-1"></i>
                            <?php 
                                // Hitung usia on-the-fly untuk display
                                $bday = new DateTime($bayi['tanggal_lahir']);
                                $today = new DateTime();
                                $diff = $bday->diff($today);
                                echo $diff->y . " Th " . $diff->m . " Bln";
                            ?>
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            
            <div class="md:col-span-1 space-y-6">
                <div class="bg-white rounded-xl shadow p-5">
                    <h3 class="font-bold text-gray-700 border-b pb-2 mb-3"><i class="fas fa-heartbeat text-red-500 mr-2"></i>Status Terakhir</h3>
                    <?php if (!empty($riwayat)): $last = end($riwayat); ?>
                        <div class="space-y-3">
                            <div class="flex justify-between items-center">
                                <span class="text-sm text-gray-500">Tanggal</span>
                                <span class="font-semibold"><?= date('d M Y', strtotime($last['tanggal'])) ?></span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-sm text-gray-500">Berat Badan</span>
                                <span class="font-bold text-lg text-blue-600"><?= $last['berat_badan'] ?> Kg</span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-sm text-gray-500">Tinggi Badan</span>
                                <span class="font-bold text-lg text-green-600"><?= $last['tinggi_badan'] ?> Cm</span>
                            </div>
                        </div>
                    <?php else: ?>
                        <p class="text-sm text-gray-400 italic">Belum ada data pengukuran.</p>
                    <?php endif; ?>
                </div>

                <div class="bg-white rounded-xl shadow p-5">
                    <h3 class="font-bold text-gray-700 border-b pb-2 mb-3"><i class="fas fa-syringe text-purple-500 mr-2"></i>Riwayat Imunisasi</h3>
                    <?php if (!empty($imunisasi)): ?>
                        <ul class="space-y-3">
                        <?php foreach($imunisasi as $im): ?>
                            <li class="flex items-start gap-3">
                                <div class="mt-1 min-w-[10px] h-[10px] rounded-full bg-purple-400"></div>
                                <div>
                                    <p class="font-semibold text-gray-800 text-sm"><?= $im['jenis_imunisasi'] ?></p>
                                    <p class="text-xs text-gray-500"><?= date('d M Y', strtotime($im['tanggal_imunisasi'])) ?></p>
                                </div>
                            </li>
                        <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <p class="text-sm text-gray-400 italic">Belum ada data imunisasi.</p>
                    <?php endif; ?>
                </div>
            </div>

            <div class="md:col-span-2">
                <div class="bg-white rounded-xl shadow p-5 h-full">
                    <h3 class="font-bold text-gray-700 mb-4"><i class="fas fa-chart-line text-blue-500 mr-2"></i>Grafik Pertumbuhan</h3>
                    
                    <?php if (!empty($riwayat)): ?>
                        <div class="relative h-80 w-full">
                            <canvas id="parentChart"></canvas>
                        </div>
                        <p class="text-xs text-gray-400 mt-2 text-center">*Garis putus-putus adalah batas minimal standar WHO (-2 SD).</p>
                    <?php else: ?>
                        <div class="h-64 flex items-center justify-center bg-gray-50 rounded-lg border-dashed border-2 border-gray-200">
                            <p class="text-gray-400">Belum cukup data untuk menampilkan grafik.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

        </div>

        <div class="bg-white rounded-xl shadow overflow-hidden">
            <div class="p-4 bg-gray-50 border-b">
                <h3 class="font-bold text-gray-700"><i class="fas fa-list text-gray-500 mr-2"></i>Riwayat Pengukuran Lengkap</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left text-gray-500">
                    <thead class="text-xs text-gray-700 uppercase bg-gray-100">
                        <tr>
                            <th class="px-6 py-3">Tanggal</th>
                            <th class="px-6 py-3">Umur</th>
                            <th class="px-6 py-3">BB (Kg)</th>
                            <th class="px-6 py-3">TB (Cm)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach (array_reverse($riwayat) as $row): ?>
                        <tr class="bg-white border-b hover:bg-gray-50">
                            <td class="px-6 py-4"><?= date('d/m/Y', strtotime($row['tanggal'])) ?></td>
                            <td class="px-6 py-4"><?= $row['umur_bulan'] ?> Bulan</td>
                            <td class="px-6 py-4 font-semibold text-blue-600"><?= $row['berat_badan'] ?></td>
                            <td class="px-6 py-4 font-semibold text-green-600"><?= $row['tinggi_badan'] ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
    <?php endif; ?>

    <footer class="mt-10 text-center text-xs text-gray-400 pb-4">
        &copy; 2025 Posyandu Digital - Pemantauan Mandiri Orang Tua
    </footer>

    <?php if ($bayi && !empty($riwayat)): ?>
    <script>
        const ctx = document.getElementById('parentChart').getContext('2d');
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: <?= json_encode($labels_grafik) ?>,
                datasets: [
                    {
                        label: 'Berat Badan Anak (Kg)',
                        data: <?= json_encode($data_bb_grafik) ?>,
                        borderColor: '#2563eb', // Blue
                        backgroundColor: 'rgba(37, 99, 235, 0.1)',
                        borderWidth: 3,
                        tension: 0.3,
                        pointRadius: 5,
                        fill: true
                    },
                    {
                        label: 'Standar Min WHO (-2SD)',
                        data: <?= json_encode($data_who_bb) ?>,
                        borderColor: '#9ca3af', // Grey
                        borderWidth: 2,
                        borderDash: [5, 5],
                        pointRadius: 0,
                        fill: false
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom' }
                },
                scales: {
                    y: { beginAtZero: false, title: { display: true, text: 'Berat (Kg)' } }
                }
            }
        });
    </script>
    <?php endif; ?>

</body>
</html>