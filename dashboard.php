<?php

session_start();

require_once 'config.php';

// ==========================================
// LOGIC KHUSUS PENERIMA DATA DARI ARDUINO
// ==========================================
if (isset($_POST['iot_data']) && isset($_POST['berat_badan_iot'])) {
    // 1. Ambil data dari Arduino
    $data_iot = [
        'berat' => $_POST['berat_badan_iot'],
        'tinggi' => $_POST['tinggi_badan_iot'],
        'waktu' => date('H:i:s')
    ];

    // 2. Simpan ke file teks (sebagai jembatan)
    file_put_contents('data_sensor.json', json_encode($data_iot));

    // 3. Beri respon OK ke Arduino (agar tidak error 302)
    echo "Data diterima server";
    exit; // Stop agar Arduino tidak memuat seluruh halaman HTML
}

// Logic untuk Tombol "Terima Data IoT" di Browser
$berat_badan_iot = '';
$tinggi_badan_iot = '';
$notif_iot = '';

if (isset($_POST['ambil_data_iot'])) {
    $file_path = 'data_sensor.json';
    if (file_exists($file_path)) {
        $content = file_get_contents($file_path);
        $data = json_decode($content, true);

        $berat_badan_iot = $data['berat'];
        $tinggi_badan_iot = $data['tinggi'];
        $notif_iot = "Data diambil dari alat! (Waktu update: " . $data['waktu'] . ")";
    } else {
        $notif_iot = "Belum ada data dari alat IoT.";
    }
}

// ==========================================
// LOGIC KIRIM BROADCAST PENGINGAT (KE SEMUA ORANG TUA)
// ==========================================
if (isset($_POST['kirim_broadcast'])) {
    // 1. Ambil Token Fonnte
    $token_fonnte = "i7xYGnHBcjuULi93wUx5"; // Token Anda

    // 2. Pesan Default (Bisa diubah sesuai keinginan)
    $pesan_judul = "*PENGUMUMAN POSYANDU KELOMPOK 4*\n\n";
    $pesan_isi   = "Halo Bunda, mengingatkan bahwa *BESOK* adalah jadwal kegiatan Posyandu.\n";
    $pesan_isi  .= "Jangan lupa bawa si kecil untuk penimbangan dan imunisasi ya!\n\n";
    $pesan_isi  .= "Salam Sehat,\nKader Posyandu.";

    // 3. Ambil Semua Nomor HP dari Database
    $target_list = [];
    $sql_broadcast = "SELECT nama_ibu, no_hp FROM bayi WHERE no_hp IS NOT NULL AND no_hp != ''";
    $res_broadcast = $conn->query($sql_broadcast);

    if ($res_broadcast->num_rows > 0) {
        while ($row = $res_broadcast->fetch_assoc()) {
            // Format nomor HP (pastikan dimulai dengan 62 atau 08)
            $no_hp = $row['no_hp'];
            $nama_ibu = $row['nama_ibu'];

            // Personalisasi pesan (Opsional)
            $pesan_final = "Halo Bunda $nama_ibu,\n" . substr($pesan_isi, 12); // Trik ganti sapaan

            // Masukkan ke antrian kirim (Format Fonnte: nomor|nama_var|var2)
            // Tapi kita pakai simple send loop saja agar mudah dipahami

            $curl = curl_init();
            curl_setopt_array($curl, array(
                CURLOPT_URL => 'https://api.fonnte.com/send',
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_ENCODING => '',
                CURLOPT_MAXREDIRS => 10,
                CURLOPT_TIMEOUT => 0,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                CURLOPT_CUSTOMREQUEST => 'POST',
                CURLOPT_POSTFIELDS => array(
                    'target' => $no_hp,
                    'message' => $pesan_judul . $pesan_isi,
                ),
                CURLOPT_HTTPHEADER => array(
                    "Authorization: $token_fonnte"
                ),
            ));
            $response = curl_exec($curl);
            curl_close($curl);

            // Beri jeda 1 detik agar tidak dianggap spam
            sleep(1);
        }
        $notif_broadcast = "✅ Pesan pengingat berhasil dikirim ke semua orang tua!";
    } else {
        $notif_broadcast = "❌ Tidak ada data nomor HP di database.";
    }
}

if (!isset($_SESSION['loggedin'])) {
    header("Location: login.php");
    exit;
}

$error = $_SESSION['error'] ?? '';
$notice = $_SESSION['notice'] ?? '';
unset($_SESSION['error']);
unset($_SESSION['notice']);

$current_page = basename($_SERVER['PHP_SELF']);
$user_name = htmlspecialchars($_SESSION['username'] ?? 'Admin Posyandu');
$user_posisi = htmlspecialchars($_SESSION['posisi'] ?? 'Kader Posyandu');
$upload_dir = 'uploads/profile/';
$user_foto = $upload_dir . htmlspecialchars($_SESSION['foto_profil'] ?? 'default_avatar.png');
$sidebar_color_scheme = 'primary';
$use_icon_in_sidebar = !file_exists($user_foto) || empty($_SESSION['foto_profil']) || $_SESSION['foto_profil'] === 'default_avatar.png';

function formatPhoneNumber($phone)
{
    $phone = preg_replace('/[^0-9]/', '', $phone);

    if (substr($phone, 0, 1) === '0') {
        $phone = '62' . substr($phone, 1);
    }

    return $phone;
}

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

$WHO_STANDARDS_DATA = json_decode($WHO_STANDARDS_JSON, true);

function convertDateToSQL($d)
{
    $d = trim($d);
    if (preg_match('#^(\d{4})-(\d{2})-(\d{2})$#', $d, $m)) {
        $yy = $m[1];
        $mm = $m[2];
        $dd = $m[3];
        $date_check = "$yy-$mm-$dd";
        if (checkdate((int)$mm, (int)$dd, (int)$yy) && strtotime($date_check) <= time()) {
            return $date_check;
        }
    }
    return false;
}

function calculateAgeInMonths($birthDate, $checkDate)
{
    try {
        $bday = new DateTime($birthDate);
        $today = new DateTime($checkDate);
        $diff = $bday->diff($today);
        return $diff->y * 12 + $diff->m;
    } catch (Exception $e) {
        return 0;
    }
}

function findClosestStandardAge($targetAge, $genderStandards)
{
    $availableAges = array_keys($genderStandards);
    rsort($availableAges);
    foreach ($availableAges as $age) {
        if ($age <= $targetAge) {
            return $age;
        }
    }
    return null;
}

function getWhoStatus($birthDate, $checkDate, $weight, $height, $gender, $WHO_STANDARDS)
{

    $ageMonths = calculateAgeInMonths($birthDate, $checkDate);
    $genderKey = strtoupper(substr($gender, 0, 1));

    $result = [
        'age_months' => $ageMonths,
        'bb_status' => 'Tidak Terdeteksi',
        'tb_status' => 'Tidak Terdeteksi',
        'is_normal' => false,
        'age_data' => null,
        'age_lookup' => null
    ];

    if (!isset($WHO_STANDARDS[$genderKey])) {
        $result['bb_status'] = $result['tb_status'] = 'Jenis kelamin tidak valid.';
        return $result;
    }

    $ageLookup = findClosestStandardAge($ageMonths, $WHO_STANDARDS[$genderKey]);
    if ($ageLookup === null || $ageLookup > 60) {
        $result['bb_status'] = $result['tb_status'] = 'Usia di luar rentang standar (0-60 bln).';
        return $result;
    }

    $standard = $WHO_STANDARDS[$genderKey][$ageLookup];
    $result['age_data'] = $standard;
    $result['age_lookup'] = $ageLookup;

    $bb_min = $standard[0];
    $bb_max = $standard[1];
    $tb_min = $standard[2];
    $tb_max = $standard[3];

    if ($weight >= $bb_min && $weight <= $bb_max) {
        $result['bb_status'] = 'Normal';
    } elseif ($weight < $bb_min) {
        $result['bb_status'] = 'Gizi Kurang';
    } elseif ($weight > $bb_max) {
        $result['bb_status'] = 'Gizi Lebih';
    }

    if ($height >= $tb_min && $height <= $tb_max) {
        $result['tb_status'] = 'Normal';
    } elseif ($height < $tb_min) {
        $result['tb_status'] = 'Pendek (Stunting)';
    } elseif ($height > $tb_max) {
        $result['tb_status'] = 'Tinggi';
    }

    if ($result['bb_status'] === 'Normal' && $result['tb_status'] === 'Normal') {
        $result['is_normal'] = true;
    }
    return $result;
}


global $conn;
global $WHO_STANDARDS_DATA;

$selected_id_bayi = null;
$timbangan_data = [];
$timbangan_status_who = null;
$bayi_data_selected = null;
$list_bayi = [];
$gender_display = 'Bayi belum dipilih';

// LOGIKA HAPUS BAYI
if (isset($_POST['delete_bayi']) && isset($_POST['delete_id_bayi'])) {
    $id_hapus = (int)$_POST['delete_id_bayi'];

    if ($id_hapus > 0) {
        $conn->begin_transaction();
        try {
            // 1. Hapus riwayat penimbangan dulu (Child)
            $stmt_del_timbang = $conn->prepare("DELETE FROM data_bayi WHERE bayi_id = ?");
            $stmt_del_timbang->bind_param("i", $id_hapus);
            $stmt_del_timbang->execute();
            $stmt_del_timbang->close();

            // 2. Hapus data imunisasi (Child)
            $stmt_del_imun = $conn->prepare("DELETE FROM imunisasi WHERE bayi_id = ?");
            $stmt_del_imun->bind_param("i", $id_hapus);
            $stmt_del_imun->execute();
            $stmt_del_imun->close();

            // 3. Baru hapus data profil bayi (Parent)
            $stmt_del_profile = $conn->prepare("DELETE FROM bayi WHERE id = ?");
            $stmt_del_profile->bind_param("i", $id_hapus);
            $stmt_del_profile->execute();
            $stmt_del_profile->close();

            $conn->commit();

            // Hapus session pilihan bayi agar dashboard bersih kembali
            unset($_SESSION['selected_id_bayi']);

            $_SESSION['notice'] = "Data bayi dan seluruh riwayatnya berhasil dihapus.";
            header("Location: dashboard.php");
            exit;
        } catch (Exception $e) {
            $conn->rollback();
            $error = "Gagal menghapus data: " . $e->getMessage();
        }
    }
}

try {
    $stmt_list = $conn->prepare("SELECT id AS bayi_id, nama_bayi AS nama, tanggal_lahir, jenis_kelamin FROM bayi ORDER BY nama_bayi ASC");
    $stmt_list->execute();
    $result_list = $stmt_list->get_result();
    while ($row = $result_list->fetch_assoc()) {
        $row['tgl_lahir'] = $row['tanggal_lahir'];
        unset($row['tanggal_lahir']);
        $list_bayi[] = $row;
    }
    $stmt_list->close();
} catch (Exception $e) {
    $error = "Gagal mengambil daftar bayi: " . $e->getMessage();
}

if (isset($_POST['select_bayi']) && isset($_POST['bayi_id']) && is_numeric($_POST['bayi_id'])) {
    $selected_id_bayi = (int)$_POST['bayi_id'];
    $_SESSION['selected_id_bayi'] = $selected_id_bayi;
}

if (isset($_SESSION['selected_id_bayi'])) {
    $selected_id_bayi = (int)$_SESSION['selected_id_bayi'];
    try {
        $stmt_bayi = $conn->prepare("SELECT id AS bayi_id, nama_bayi AS nama, tanggal_lahir AS tgl_lahir, jenis_kelamin, nama_ibu, nama_ayah, alamat, no_hp FROM bayi WHERE id = ?");
        $stmt_bayi->bind_param("i", $selected_id_bayi);
        $stmt_bayi->execute();
        $result_bayi = $stmt_bayi->get_result();
        if ($result_bayi->num_rows == 1) {
            $bayi_data_selected = $result_bayi->fetch_assoc();
            $gender_display = $bayi_data_selected['jenis_kelamin'] == 'L' ? 'Laki-laki' : 'Perempuan';
        } else {
            unset($_SESSION['selected_id_bayi']);
            $selected_id_bayi = null;
        }
        $stmt_bayi->close();
    } catch (Exception $e) {
        $error = "Gagal mengambil data bayi: " . $e->getMessage();
    }
}


if (isset($_POST['add_bayi'])) {
    $nama = trim($_POST['nama']);
    $tgl_lahir_form = trim($_POST['tgl_lahir']);
    $jenis_kelamin = trim($_POST['jenis_kelamin']);
    $nama_ibu = trim($_POST['nama_ibu']);
    $nama_ayah = trim($_POST['nama_ayah']);
    $alamat = trim($_POST['alamat']);

    $no_hp = trim($_POST['no_tel']);

    $tgl_lahir_sql = convertDateToSQL($tgl_lahir_form);

    if (empty($nama) || $tgl_lahir_sql === false || empty($jenis_kelamin) || empty($nama_ibu) || empty($nama_ayah) || empty($alamat)) {
        $error = "Semua field harus diisi. Tgl lahir harus valid dan tidak di masa depan.";
    } else {
        try {
            $stmt = $conn->prepare("INSERT INTO bayi (nama_bayi, tanggal_lahir, jenis_kelamin, nama_ibu, nama_ayah, alamat, no_hp) VALUES (?, ?, ?, ?, ?, ?, ?)");

            // KRITIS: Tambahkan 's' dan variabel $no_hp ke bind_param
            $stmt->bind_param("sssssss", $nama, $tgl_lahir_sql, $jenis_kelamin, $nama_ibu, $nama_ayah, $alamat, $no_hp);

            if ($stmt->execute()) {
                $_SESSION['notice'] = "Data bayi berhasil ditambahkan.";
                header("Location: dashboard.php");
                exit;
            } else {
                $error = "Gagal menyimpan data: " . $stmt->error;
            }
            $stmt->close();
        } catch (Exception $e) {
            $error = "Terjadi kesalahan database: " . $e->getMessage();
        }
    }
}
// 4. PROSES INPUT PENIMBANGAN & IMUNISASI
if (isset($_POST['add_timbangan']) && $selected_id_bayi !== null && $bayi_data_selected !== null) {
    $tgl_timbang_form = trim($_POST['tgl_timbang']);
    $berat_badan = (float)$_POST['berat_badan'];
    $tinggi_badan = (float)$_POST['tinggi_badan'];
    // --- PERBAIKAN LOGIKA MULTIPLE IMUNISASI ---
    $imunisasi_array = $_POST['jenis_imunisasi'] ?? []; // Ambil array checkbox
    $imunisasi_lainnya = trim($_POST['imunisasi_lainnya_text'] ?? ''); // Ambil text input lainnya

    // Cek apakah ada 'Lainnya' yang dicentang
    if (in_array('Lainnya', $imunisasi_array)) {
        // Hapus kata 'Lainnya' dari array, ganti dengan isi teks manual
        $imunisasi_array = array_diff($imunisasi_array, ['Lainnya']);
        if (!empty($imunisasi_lainnya)) {
            $imunisasi_array[] = $imunisasi_lainnya;
        }
    }

    // Gabungkan semua pilihan menjadi satu kalimat dipisah koma
    // Contoh hasil: "BCG, Polio 1, Vitamin A"
    $jenis_imunisasi = empty($imunisasi_array) ? 'Tidak Ada' : implode(", ", $imunisasi_array);

    // --- AKHIR PERBAIKAN ---

    $tgl_timbang_sql = convertDateToSQL($tgl_timbang_form);

    if ($tgl_timbang_sql === false || $berat_badan <= 0 || $tinggi_badan <= 0 || empty($jenis_imunisasi)) {
        $error = "Input tidak valid. Semua field BB, TB, Tgl Timbang, dan Imunisasi harus diisi/valid.";
    } elseif (strtotime($tgl_timbang_sql) < strtotime($bayi_data_selected['tgl_lahir'])) {
        $error = "Tanggal timbang tidak boleh sebelum tanggal lahir bayi.";
    } else {
        $conn->begin_transaction();
        try {
            // A. INSERT DATA PENIMBANGAN
            $stmt_timbang = $conn->prepare("INSERT INTO data_bayi (bayi_id, tanggal, berat_badan, tinggi_badan) VALUES (?, ?, ?, ?)");
            $stmt_timbang->bind_param("isdd", $selected_id_bayi, $tgl_timbang_sql, $berat_badan, $tinggi_badan);
            $stmt_timbang->execute();
            $stmt_timbang->close();

            // B. INSERT DATA IMUNISASI (jika bukan 'Tidak Ada')
            if ($jenis_imunisasi !== 'Tidak Ada') {
                $stmt_imun = $conn->prepare("INSERT INTO imunisasi (bayi_id, jenis_imunisasi, tanggal_imunisasi) VALUES (?, ?, ?)");
                $stmt_imun->bind_param("iss", $selected_id_bayi, $jenis_imunisasi, $tgl_timbang_sql);
                $stmt_imun->execute();
                $stmt_imun->close();
            }

            $conn->commit();
            // ==========================================
            // FITUR KIRIM WA (FONNTE) - MULAI
            // ==========================================
            $target_no_hp = $bayi_data_selected['no_hp'] ?? '';

            // Pastikan nomor HP ada dan tidak kosong
            if (!empty($target_no_hp)) {
                $token_fonnte = "i7xYGnHBcjuULi93wUx5"; // Token dari file api.php Anda

                // Susun Pesan
                $pesan_wa = "Halo Bunda " . $bayi_data_selected['nama_ibu'] . ",\n\n";
                $pesan_wa .= "Laporan Posyandu Terbaru untuk:\n";
                $pesan_wa .= "👶 Nama: " . $bayi_data_selected['nama'] . "\n";
                $pesan_wa .= "📅 Tanggal: " . date('d-m-Y', strtotime($tgl_timbang_sql)) . "\n";
                $pesan_wa .= "⚖️ Berat: " . $berat_badan . " Kg\n";
                $pesan_wa .= "📏 Tinggi: " . $tinggi_badan . " Cm\n";
                $pesan_wa .= "💉 Imunisasi: " . $jenis_imunisasi . "\n\n";
                $pesan_wa .= "Terima kasih telah memantau tumbuh kembang anak!";

                $curl = curl_init();

                curl_setopt_array($curl, array(
                    CURLOPT_URL => 'https://api.fonnte.com/send',
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_ENCODING => '',
                    CURLOPT_MAXREDIRS => 10,
                    CURLOPT_TIMEOUT => 0,
                    CURLOPT_FOLLOWLOCATION => true,
                    CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                    CURLOPT_CUSTOMREQUEST => 'POST',
                    CURLOPT_POSTFIELDS => array(
                        'target' => $target_no_hp,
                        'message' => $pesan_wa,
                    ),
                    CURLOPT_HTTPHEADER => array(
                        "Authorization: $token_fonnte"
                    ),
                ));

                $response_wa = curl_exec($curl);
                // curl_close($curl); // Opsional: tutup koneksi, tapi biarkan jalan di background
            }
            // ==========================================
            // FITUR KIRIM WA (FONNTE) - SELESAI
            // ==========================================

            $_SESSION['notice'] = "Data Penimbangan dan Imunisasi ({$jenis_imunisasi}) berhasil ditambahkan. (WA Terkirim)";
            header("Location: dashboard.php");
            exit;
            $_SESSION['notice'] = "Data Penimbangan dan Imunisasi ({$jenis_imunisasi}) berhasil ditambahkan.";
            header("Location: dashboard.php");
            exit;
        } catch (Exception $e) {
            $conn->rollback();
            $error = "Terjadi kesalahan database saat input: " . $e->getMessage();
        }
    }
}

// 5. AMBIL DATA PENIMBANGAN, IMUNISASI, & HITUNG STATUS WHO (Logic Modified to Combine Data)
if ($selected_id_bayi !== null && $bayi_data_selected !== null) {

    // ------------------------------------------------------------
    // A. Ambil Data Imunisasi dan index-kan berdasarkan tanggal
    // ------------------------------------------------------------
    $imunisasi_by_date = [];
    try {
        $stmt_imunisasi = $conn->prepare("SELECT jenis_imunisasi, tanggal_imunisasi FROM imunisasi WHERE bayi_id = ?");
        $stmt_imunisasi->bind_param("i", $selected_id_bayi);
        $stmt_imunisasi->execute();
        $result_imunisasi = $stmt_imunisasi->get_result();
        while ($row = $result_imunisasi->fetch_assoc()) {
            // Group multiple immunizations on the same day
            $imunisasi_by_date[$row['tanggal_imunisasi']][] = $row['jenis_imunisasi'];
        }
        $stmt_imunisasi->close();
    } catch (Exception $e) {
        $error = "Gagal mengambil data imunisasi: " . $e->getMessage();
    }

    // ------------------------------------------------------------
    // B. Ambil Data Penimbangan, Hitung Status, dan Gabungkan dengan Imunisasi
    // ------------------------------------------------------------
    $latest_timbangan = null; // Inisialisasi

    try {
        // PERBAIKAN: Hapus id_timbang dari SELECT
        $stmt_timbang = $conn->prepare("SELECT tanggal AS tgl_timbang, berat_badan, tinggi_badan FROM data_bayi WHERE bayi_id = ? ORDER BY tanggal ASC");
        $stmt_timbang->bind_param("i", $selected_id_bayi);
        $stmt_timbang->execute();
        $result_timbang = $stmt_timbang->get_result();

        while ($row = $result_timbang->fetch_assoc()) {
            $tgl_timbang = $row['tgl_timbang'];

            // Hitung Status WHO untuk entry ini
            $status_who_for_entry = getWhoStatus(
                $bayi_data_selected['tgl_lahir'],
                $tgl_timbang,
                (float)$row['berat_badan'],
                (float)$row['tinggi_badan'],
                $bayi_data_selected['jenis_kelamin'],
                $WHO_STANDARDS_DATA
            );

            $row['bb_status'] = $status_who_for_entry['bb_status'];
            $row['tb_status'] = $status_who_for_entry['tb_status'];
            $row['age_months'] = $status_who_for_entry['age_months'];

            // Gabungkan Data Imunisasi dari array yang sudah diindeks
            $imun_list = $imunisasi_by_date[$tgl_timbang] ?? ['-'];
            $row['imunisasi'] = implode(', ', $imun_list);

            $timbangan_data[] = $row;
            $latest_timbangan = $row; // Simpan data timbangan terbaru
        }
        $stmt_timbang->close();

        if ($latest_timbangan && $bayi_data_selected) {
            // Set status WHO terbaru untuk display ringkasan
            $timbangan_status_who = getWhoStatus(
                $bayi_data_selected['tgl_lahir'],
                $latest_timbangan['tgl_timbang'],
                $latest_timbangan['berat_badan'],
                $latest_timbangan['tinggi_badan'],
                $bayi_data_selected['jenis_kelamin'],
                $WHO_STANDARDS_DATA
            );
        }
    } catch (Exception $e) {
        $error = "Gagal mengambil data riwayat: " . $e->getMessage();
    }
}

// 6. CHART DATA PREPARATION (LOGIKA KURVA PERTUMBUHAN)
// =======================================================
$labels = [];
$dataBB = [];
$dataTB = [];
$standard_bb_minus_2sd = [];
$standard_tb_minus_2sd = [];

if ($bayi_data_selected && !empty($timbangan_data)) {

    $gender = strtoupper(substr($bayi_data_selected['jenis_kelamin'], 0, 1));
    $birthDate = $bayi_data_selected['tgl_lahir'];

    foreach ($timbangan_data as $data) {
        $checkDate = $data['tgl_timbang'];
        $berat_badan = (float)$data['berat_badan'];
        $tinggi_badan = (float)$data['tinggi_badan'];

        $ageMonths = calculateAgeInMonths($birthDate, $checkDate);

        // Data Anak
        $labels[] = date('d/m/y', strtotime($checkDate)) . " ({$ageMonths} bln)";
        $dataBB[] = $berat_badan;
        $dataTB[] = $tinggi_badan;

        // Data Standar WHO (-2 SD)
        if (isset($WHO_STANDARDS_DATA[$gender])) {
            $ageLookup = findClosestStandardAge($ageMonths, $WHO_STANDARDS_DATA[$gender]);
            if ($ageLookup !== null) {
                $standard = $WHO_STANDARDS_DATA[$gender][$ageLookup];
                $standard_bb_minus_2sd[] = (float)$standard[0]; // BB -2SD
                $standard_tb_minus_2sd[] = (float)$standard[2]; // TB -2SD
            } else {
                $standard_bb_minus_2sd[] = null;
                $standard_tb_minus_2sd[] = null;
            }
        } else {
            $standard_bb_minus_2sd[] = null;
            $standard_tb_minus_2sd[] = null;
        }
    }
}

// Konversi ke JSON untuk JavaScript
$dataBB_json = json_encode($dataBB);
$dataTB_json = json_encode($dataTB);
$labels_json = json_encode($labels);
$standard_bb_minus_2sd_json = json_encode($standard_bb_minus_2sd);
$standard_tb_minus_2sd_json = json_encode($standard_tb_minus_2sd);

// ==========================
// HTML DAN TAMPILAN
// ==========================
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width,initial-scale=1" />
    <title>Dashboard Posyandu Kelompok 4</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
    <style>
        /* ======================== */
        /* UPDATED SIDEBAR DESIGN */
        /* ======================== */
        * {
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(120deg, #FFEBF0, #E8F4FF);
            margin: 0;
            padding: 0;
        }

        h1 {
            margin: 0 0 12px;
            color: #1E90FF
        }

        h3 {
            color: #333;
            border-bottom: 2px solid #eee;
            padding-bottom: 5px;
            margin-top: 25px
        }

        .btn {
            padding: 8px 12px;
            border-radius: 8px;
            border: none;
            cursor: pointer;
            font-weight: 600;
            transition: transform 0.1s, box-shadow 0.1s
        }

        .btn:active {
            transform: translateY(1px)
        }

        .btn-primary {
            background: #1E90FF;
            color: #fff;
            margin-top: 5px;
        }

        .btn-primary:hover {
            box-shadow: 0 3px 6px rgba(0, 0, 0, 0.15)
        }

        .btn-ghost {
            background: transparent;
            border: 1px solid #cfd8e3;
            color: #333
        }

        .btn-ghost:hover {
            background: #f0f0f0
        }

        .btn-danger {
            background: #dc3545;
            color: white;
        }

        .btn-danger:hover {
            background: #bd2130;
            box-shadow: 0 3px 6px rgba(220, 53, 69, 0.3);
        }

        input[type="text"],
        input[type="number"],
        input[type="date"],
        select,
        input[type="email"],
        input[type="password"],
        textarea {
            padding: 10px 12px;
            border-radius: 8px;
            border: 1px solid #cfd8e3;
            width: 100%;
            box-sizing: border-box;
            transition: border-color 0.2s
        }

        input:focus,
        select:focus,
        textarea:focus {
            border-color: #1E90FF;
            outline: none;
        }

        .small {
            font-size: 13px;
            color: #666;
            display: block;
            margin-bottom: 4px
        }

        .notice {
            background: #e6ffef;
            color: #05683a;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 15px;
            border: 1px solid #b3e6c9
        }

        .error {
            background: #ffe9e9;
            color: #8a1414;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 15px;
            border: 1px solid #f9bdbd
        }

        #main-layout {
            display: flex;
            min-height: 100vh;
            width: 100%;
        }

        /* ======================== */
        /* SIDEBAR DESIGN - PINK/BLUE SCHEME */
        /* ======================== */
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

        /* Profile Section */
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

        /* Menu Items */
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

        /* Active Menu Item - BLUE */
        #sidebar ul li.active a {
            background: #1E90FF;
            color: #fff;
            box-shadow: 0 4px 10px rgba(30, 144, 255, 0.4);
        }

        #sidebar ul li.active a i {
            color: #fff;
        }

        /* Sidebar Footer */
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

        /* ======================== */
        /* CONTENT AREA */
        /* ======================== */
        .card-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 25px;
        }

        .card-grid-full {
            grid-template-columns: 1fr;
            margin-top: 25px;
        }

        .card {
            background: #fff;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
        }

        .card h4 {
            margin-top: 0;
            color: #1E90FF;
            border-bottom: 1px solid #eee;
            padding-bottom: 10px;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-inline {
            display: flex;
            gap: 10px;
            align-items: flex-end;
        }

        .form-inline .form-group {
            flex-grow: 1;
            margin-bottom: 0;
        }

        .status-box {
            margin-top: 15px;
            padding: 15px;
            border-radius: 8px;
            border: 1px solid #eee;
            font-weight: 500;
        }

        /* CSS Kelas Status Diperbarui */
        .status-bb.normal {
            background: #e6ffef;
            border-color: #05683a;
            color: #05683a;
            padding: 2px 5px;
            border-radius: 4px;
        }

        .status-bb.kurang,
        .status-bb.gizikurang {
            background: #fff3cd;
            border-color: #ffc107;
            color: #856404;
            padding: 2px 5px;
            border-radius: 4px;
        }

        .status-bb.lebih {
            background: #f8d7da;
            border-color: #dc3545;
            color: #721c24;
            padding: 2px 5px;
            border-radius: 4px;
        }

        .status-tb.normal {
            background: #e6ffef;
            border-color: #05683a;
            color: #05683a;
            padding: 2px 5px;
            border-radius: 4px;
        }

        .status-tb.pendekstunting {
            background: #ffe9e9;
            border-color: #8a1414;
            color: #8a1414;
            padding: 2px 5px;
            border-radius: 4px;
        }

        .status-tb.tinggi {
            background: #f0f0f0;
            border-color: #999;
            color: #333;
            padding: 2px 5px;
            border-radius: 4px;
        }

        .data-timbangan-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
            font-size: 14px;
        }

        .data-timbangan-table th,
        .data-timbangan-table td {
            border: 1px solid #eee;
            padding: 8px 12px;
            text-align: left;
        }

        .data-timbangan-table th {
            background-color: #f5f5f5;
            color: #333;
        }

        /* Chart Specific Style */
        #growthChart {
            max-height: 400px;
        }

        .chart-container {
            padding: 10px;
        }

        /* Styling untuk bagian IoT */
        .iot-section {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 25px;
            border: 2px solid #dee2e6;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }

        .iot-section h5 {
            color: #1E90FF;
            margin-bottom: 15px;
            font-size: 1.1em;
        }

        .iot-notification {
            background: #d4edda;
            border: 1px solid #c3e6cb;
            color: #155724;
            padding: 10px 15px;
            border-radius: 5px;
            margin-bottom: 15px;
            font-size: 14px;
        }

        /* ======================== */
        /* MOBILE RESPONSIVE */
        /* ======================== */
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
            #main-layout {
                flex-direction: column;
            }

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
                            <img src="<?= htmlspecialchars($user_foto) ?>" alt="Profil">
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
            <div class="wrap">
                <?php if (!empty($notice)): ?><div class="notice"><?= htmlspecialchars($notice) ?></div><?php endif; ?>
                <?php if (!empty($error)): ?><div class="error"><?= htmlspecialchars($error) ?></div><?php endif; ?>

                <h1 style="margin-bottom: 20px;">Selamat Datang di Dashboard Posyandu</h1>
                <div class="card-grid">
                    <div class="card" style="margin-top: 25px; border-left: 5px solid #25D366;">
                        <h4 style="color: #075E54; margin-bottom: 10px;">
                            <i class="fa-brands fa-whatsapp"></i> Broadcast Pengingat Jadwal
                        </h4>

                        <p class="small" style="margin-bottom: 15px;">
                            Klik tombol di bawah ini untuk mengirim pesan WhatsApp otomatis ke <b>SEMUA</b> orang tua yang terdaftar, mengingatkan jadwal penimbangan besok.
                        </p>

                        <?php if (isset($notif_broadcast)): ?>
                            <div style="background: #dcf8c6; color: #075E54; padding: 10px; border-radius: 5px; margin-bottom: 10px;">
                                <?= $notif_broadcast ?>
                            </div>
                        <?php endif; ?>

                        <form method="POST" onsubmit="return confirm('Yakin ingin mengirim pesan massal ke semua orang tua?');">
                            <input type="hidden" name="kirim_broadcast" value="1">
                            <button type="submit" class="btn" style="background-color: #25D366; color: white; width: 100%; padding: 12px; font-size: 16px;">
                                <i class="fa-solid fa-paper-plane"></i> Kirim Pengingat Sekarang
                            </button>
                        </form>
                    </div>
                </div>
                
                <div class="card-grid">
                    <div class="card" id="input_nama">
                        <h4><i class="fa-solid fa-plus-circle"></i> Input Bayi Baru</h4>
                        <form method="POST" action="#input_nama" autocomplete="off">
                            <input type="hidden" name="add_bayi" value="1">

                            <div class="form-group">
                                <label class="small" for="nama">Nama Lengkap Bayi</label>
                                <input type="text" name="nama" id="nama" required>
                            </div>
                            <div class="form-group">
                                <label class="small" for="tgl_lahir">Tanggal Lahir</label>
                                <input type="date" name="tgl_lahir" id="tgl_lahir" required max="<?= date('Y-m-d') ?>">
                            </div>
                            <div class="form-group">
                                <label class="small" for="jenis_kelamin">Jenis Kelamin</label>
                                <select name="jenis_kelamin" id="jenis_kelamin" required>
                                    <option value="">Pilih</option>
                                    <option value="L">Laki-laki</option>
                                    <option value="P">Perempuan</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="small" for="nama_ibu">Nama Lengkap Ibu</label>
                                <input type="text" name="nama_ibu" id="nama_ibu" required>
                            </div>
                            <div class="form-group">
                                <label class="small" for="nama_ayah">Nama Lengkap Ayah</label>
                                <input type="text" name="nama_ayah" id="nama_ayah" required>
                            </div>
                            <div class="form-group">
                                <label class="small" for="alamat">Alamat Lengkap</label>
                                <textarea name="alamat" id="alamat" rows="2" required></textarea>
                            </div>
                            <div class="contact-buttons">
                                <label class="small" for="no_tel">No.HP Orang Tua</label>
                                <input type="text" name="no_tel" id="no_tel" required>
                                </a>
                            </div>
                            <button type="submit" class="btn btn-primary"><i class="fa-solid fa-save"></i> Simpan Bayi Baru</button>
                        </form>
                    </div>

                    <div class="card" id="daftar">
                        <h4><i class="fa-solid fa-baby-carriage"></i> Pilih Bayi Aktif</h4>
                        <form method="POST" action="#daftar" class="form-inline" style="margin-bottom: 20px;">
                            <input type="hidden" name="select_bayi" value="1">
                            <div class="form-group">
                                <label class="small" for="bayi_id">Pilih Bayi</label>
                                <select name="bayi_id" id="bayi_id" required>
                                    <option value="">-- Pilih Bayi --</option>
                                    <?php foreach ($list_bayi as $bayi): ?>
                                        <option value="<?= $bayi['bayi_id'] ?>" <?= ($selected_id_bayi == $bayi['bayi_id']) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($bayi['nama']) ?> (<?= $bayi['jenis_kelamin'] ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <button type="submit" class="btn btn-ghost" style="flex-shrink: 0; white-space: nowrap;"><i class="fa-solid fa-check"></i> Pilih</button>
                        </form>

                        <?php if ($bayi_data_selected): ?>
                            <hr style="margin-top: 0; margin-bottom: 20px; border-style: dotted;">
                            <h4 style="color: #FF85B3; border-bottom: none; margin-bottom: 5px;">Status Terkini</h4>

                            <div style="background: #f8f9fa; padding: 15px; border-radius: 8px; border-left: 4px solid #1E90FF; margin-bottom: 15px;">
                                <h5 style="margin: 0 0 10px 0; color: #1E90FF; font-size: 1.1em;">
                                    <?= htmlspecialchars($bayi_data_selected['nama']) ?>
                                    <span style="font-size: 0.8em; color: #666;">(<?= $bayi_data_selected['jenis_kelamin'] == 'L' ? 'Laki-laki' : 'Perempuan' ?>)</span>
                                </h5>

                                <div style="display: grid; grid-template-columns: 110px 1fr; gap: 8px; font-size: 13px;">
                                    <div style="color: #666;">Tanggal Lahir:</div>
                                    <div style="font-weight: 600;"><?= date('d M Y', strtotime($bayi_data_selected['tgl_lahir'])) ?></div>

                                    <div style="color: #666;">Nama Ibu:</div>
                                    <div style="font-weight: 600;"><?= htmlspecialchars($bayi_data_selected['nama_ibu']) ?></div>

                                    <div style="color: #666;">Nama Ayah:</div>
                                    <div style="font-weight: 600;"><?= htmlspecialchars($bayi_data_selected['nama_ayah']) ?></div>

                                    <div style="color: #666;">No. HP:</div>
                                    <div style="font-weight: 600;"><?= htmlspecialchars($bayi_data_selected['no_hp']) ?></div>

                                    <div style="color: #666;">Alamat:</div>
                                    <div style="font-weight: 600;"><?= htmlspecialchars($bayi_data_selected['alamat']) ?></div>
                                </div>
                            </div>

                            <?php if ($timbangan_status_who):
                                $bb_class = strtolower(str_replace([' ', 'Gizi'], ['', 'gizi'], $timbangan_status_who['bb_status']));
                                $tb_class = strtolower(str_replace([' ', '(', ')'], ['', 'stunting', ''], $timbangan_status_who['tb_status']));
                            ?>
                                <div class="status-box" style="border-color: #1E90FF;">
                                    <div style="margin-bottom: 5px; border-bottom: 1px solid #eee; padding-bottom: 5px;">
                                        <strong>Usia Saat Ini:</strong> <span style="font-size: 1.2em; color: #1E90FF;"><?= $timbangan_status_who['age_months'] ?> Bulan</span>
                                    </div>
                                    <div style="margin-top: 5px;">BB/U Status: <span class="status-bb <?= $bb_class ?>"><?= htmlspecialchars($timbangan_status_who['bb_status']) ?></span></div>
                                    <div style="margin-top: 5px;">TB/U Status: <span class="status-tb <?= $tb_class ?>"><?= htmlspecialchars($timbangan_status_who['tb_status']) ?></span></div>
                                </div>

                            <?php else: ?>
                                <div class="notice" style="margin-top: 10px; font-size: 13px;">
                                    <i class="fa-solid fa-info-circle"></i> Biodata lengkap. Belum ada data penimbangan untuk dihitung status gizinya.
                                </div>
                            <?php endif; ?>

                            <form method="POST" onsubmit="return confirm('PERINGATAN: Menghapus data <?= htmlspecialchars($bayi_data_selected['nama']) ?> akan menghapus seluruh riwayat timbangan dan imunisasinya secara permanen. Lanjutkan?');" style="margin-top: 20px; border-top: 1px dashed #ccc; padding-top: 15px;">
                                <input type="hidden" name="delete_bayi" value="1">
                                <input type="hidden" name="delete_id_bayi" value="<?= $selected_id_bayi ?>">
                                <button type="submit" class="btn btn-danger btn-sm" style="width: 100%; background-color: #dc3545; border: none; padding: 10px;">
                                    <i class="fa-solid fa-trash-can"></i> Hapus Data Bayi Ini
                                </button>
                            </form>

                        <?php else: ?>
                            <p class="small" style="text-align: center; color: #888; padding: 20px;">
                                <i class="fa-solid fa-arrow-up"></i><br>
                                Silakan pilih bayi dari daftar di atas untuk melihat biodata lengkap dan status perkembangannya.
                            </p>
                        <?php endif; ?>
                    </div>
                </div>



                <div class="card-grid">
                    <div class="card card-grid-full" id="input_timbang">
                        <h4><i class="fa-solid fa-weight-scale"></i> Input Penimbangan & Imunisasi Baru</h4>
                        <?php if ($selected_id_bayi === null): ?>
                            <div class="error">Silakan **pilih bayi aktif** terlebih dahulu di bagian atas untuk menginput data penimbangan.</div>
                        <?php else: ?>
                            <p class="small">Input untuk bayi: <?= htmlspecialchars($bayi_data_selected['nama'] ?? 'Error') ?></p>

                            <!-- BAGIAN BARU: INPUT DATA DARI IOT -->
                            <div class="iot-section">
                                <h5 style="margin-top: 0; color: #1E90FF; display: flex; align-items: center; gap: 8px;">
                                    <i class="fa-solid fa-microchip"></i> Input dari Alat IoT
                                </h5>

                                <?php if ($notif_iot): ?>
                                    <div style="background: #d1e7dd; color: #0f5132; padding: 10px; border-radius: 5px; margin-bottom: 10px;">
                                        <i class="fa-solid fa-check"></i> <?= $notif_iot ?>
                                    </div>
                                <?php endif; ?>

                                <form method="POST" action="#input_timbang" style="margin-bottom: 15px;">
                                    <input type="hidden" name="ambil_data_iot" value="1">
                                    <button type="submit" class="btn btn-primary" style="background: #10b981; border: none; width: 100%;">
                                        <i class="fa-solid fa-download"></i> Klik Disini: Tarik Data Terbaru dari Alat
                                    </button>
                                </form>

                                <div class="form-inline" style="margin-bottom: 10px;">
                                    <div class="form-group">
                                        <label class="small">Berat Badan IoT (Kg)</label>
                                        <input type="text" value="<?= htmlspecialchars($berat_badan_iot) ?>"
                                            style="background: #e9ecef; font-weight: bold;" readonly>
                                    </div>

                                    <div class="form-group">
                                        <label class="small">Tinggi Badan IoT (Cm)</label>
                                        <input type="text" value="<?= htmlspecialchars($tinggi_badan_iot) ?>"
                                            style="background: #e9ecef; font-weight: bold;" readonly>
                                    </div>
                                </div>

                                <div style="font-size: 12px; color: #666;">
                                    * Tekan tombol hijau di atas untuk memperbarui angka.
                                </div>
                            </div>

                            <!-- FORM PENIMBANGAN YANG SUDAH ADA (dengan auto-fill dari IoT) -->
                            <form method="POST" action="#input_timbang" autocomplete="off">
                                <input type="hidden" name="add_timbangan" value="1">

                                <div class="form-group">
                                    <label class="small" for="tgl_timbang">Tanggal Penimbangan</label>
                                    <input type="date" name="tgl_timbang" id="tgl_timbang" required max="<?= date('Y-m-d') ?>">
                                </div>

                                <div class="form-inline">
                                    <div class="form-group">
                                        <label class="small" for="berat_badan">Berat Badan (Kg)</label>
                                        <input type="number" name="berat_badan" id="berat_badan" step="0.01" min="0"
                                            value="<?= htmlspecialchars($berat_badan_iot) ?>" required>
                                    </div>
                                    <div class="form-group">
                                        <label class="small" for="tinggi_badan">Tinggi Badan (Cm)</label>
                                        <input type="number" name="tinggi_badan" id="tinggi_badan" step="0.01" min="0"
                                            value="<?= htmlspecialchars($tinggi_badan_iot) ?>" required>
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label class="small">Imunisasi Diberikan (Bisa pilih lebih dari satu)</label>

                                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; background: #fff; padding: 10px; border: 1px solid #cfd8e3; border-radius: 8px;">
                                        <label><input type="checkbox" name="jenis_imunisasi[]" value="BCG"> BCG</label>
                                        <label><input type="checkbox" name="jenis_imunisasi[]" value="Hepatitis B-1"> Hepatitis B-1</label>
                                        <label><input type="checkbox" name="jenis_imunisasi[]" value="DPT-HB-Hib 1"> DPT-HB-Hib 1</label>
                                        <label><input type="checkbox" name="jenis_imunisasi[]" value="Polio 1"> Polio 1</label>
                                        <label><input type="checkbox" name="jenis_imunisasi[]" value="DPT-HB-Hib 2"> DPT-HB-Hib 2</label>
                                        <label><input type="checkbox" name="jenis_imunisasi[]" value="Polio 2"> Polio 2</label>
                                        <label><input type="checkbox" name="jenis_imunisasi[]" value="DPT-HB-Hib 3"> DPT-HB-Hib 3</label>
                                        <label><input type="checkbox" name="jenis_imunisasi[]" value="Polio 3"> Polio 3</label>
                                        <label><input type="checkbox" name="jenis_imunisasi[]" value="Campak"> Campak</label>

                                        <label style="color: #1E90FF; font-weight: bold;">
                                            <input type="checkbox" name="jenis_imunisasi[]" value="Lainnya" id="chk_lainnya" onclick="toggleInputLainnya()"> Lainnya...
                                        </label>
                                    </div>

                                    <div id="box_lainnya" style="display: none; margin-top: 10px;">
                                        <label class="small">Isi Nama Imunisasi Lainnya:</label>
                                        <input type="text" name="imunisasi_lainnya_text" placeholder="Contoh: Vitamin A, Obat Cacing, dll">
                                    </div>
                                </div>
                                <button type="submit" class="btn btn-primary"><i class="fa-solid fa-save"></i> Simpan Data Penimbangan</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="card card-grid-full" id="riwayat_detail">
                    <h4><i class="fa-solid fa-clipboard-list"></i> Riwayat Penimbangan dan Imunisasi</h4>
                    <?php if ($selected_id_bayi === null): ?>
                        <div class="error">Pilih bayi untuk menampilkan riwayat detail.</div>
                    <?php elseif (empty($timbangan_data)): ?>
                        <div class="notice">Belum ada riwayat penimbangan yang tercatat untuk bayi ini.</div>
                    <?php else: ?>
                        <table class="data-timbangan-table">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Tanggal Timbang</th>
                                    <th>Usia (Bulan)</th>
                                    <th>BB (Kg)</th>
                                    <th>TB (Cm)</th>
                                    <th>Status BB/U</th>
                                    <th>Status TB/U</th>
                                    <th>Imunisasi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $i = 1;
                                foreach (array_reverse($timbangan_data) as $row): ?>
                                    <?php
                                    $bb_class = strtolower(str_replace([' ', 'Gizi'], ['', 'gizi'], $row['bb_status']));
                                    $tb_class = strtolower(str_replace([' ', '(', ')'], ['', 'stunting', ''], $row['tb_status']));
                                    ?>
                                    <tr>
                                        <td><?= $i++ ?></td>
                                        <td><?= date('d M Y', strtotime($row['tgl_timbang'])) ?></td>
                                        <td><?= $row['age_months'] ?></td>
                                        <td><?= number_format($row['berat_badan'], 1) ?></td>
                                        <td><?= number_format($row['tinggi_badan'], 1) ?></td>
                                        <td><span class="status-bb <?= $bb_class ?>"><?= $row['bb_status'] ?></span></td>
                                        <td><span class="status-tb <?= $tb_class ?>"><?= $row['tb_status'] ?></span></td>
                                        <td><?= $row['imunisasi'] ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
                <div class="card card-grid-full" id="kurva_pertumbuhan">
                    <h4><i class="fa-solid fa-chart-line"></i> Kurva Pertumbuhan Anak</h4>
                    <?php if ($selected_id_bayi === null || empty($timbangan_data)): ?>
                        <div class="error">Pilih bayi dan input data penimbangan untuk menampilkan kurva pertumbuhan.</div>
                    <?php else: ?>
                        <div class="chart-container">
                            <canvas id="growthChart"></canvas>
                        </div>
                        <p class="small" style="text-align: center; margin-top: 15px;">Kurva membandingkan data anak dengan garis **Standar WHO (-2SD)**.</p>
                    <?php endif; ?>
                </div>

            </div>
        </div>
    </div>

    <script>
        // Fungsi untuk menampilkan/menyembunyikan input manual
        function toggleInputLainnya() {
            var checkbox = document.getElementById("chk_lainnya");
            var inputBox = document.getElementById("box_lainnya");

            if (checkbox.checked) {
                inputBox.style.display = "block";
                document.getElementsByName("imunisasi_lainnya_text")[0].required = true; // Wajib diisi jika dicentang
            } else {
                inputBox.style.display = "none";
                document.getElementsByName("imunisasi_lainnya_text")[0].required = false; // Tidak wajib jika tidak dicentang
                document.getElementsByName("imunisasi_lainnya_text")[0].value = ""; // Kosongkan jika batal
            }
        }
        // Logic untuk toggle sidebar di mobile
        function toggleSidebarMobile() {
            document.getElementById('sidebar').classList.toggle('collapsed-mobile');
        }

        // =================================================================
        // CHART.JS LOGIC
        // =================================================================
        const labels = <?= $labels_json ?>;
        const dataBB = <?= $dataBB_json ?>;
        const dataTB = <?= $dataTB_json ?>;
        const standardBB = <?= $standard_bb_minus_2sd_json ?>;
        const standardTB = <?= $standard_tb_minus_2sd_json ?>;

        if (document.getElementById('growthChart')) {
            const ctx = document.getElementById('growthChart').getContext('2d');

            const growthChart = new Chart(ctx, {
                type: 'line',
                data: {
                    labels: labels,
                    datasets: [{
                            label: 'Berat Badan Anak (Kg)',
                            data: dataBB,
                            borderColor: '#1E90FF',
                            backgroundColor: 'rgba(30, 144, 255, 0.2)',
                            borderWidth: 3,
                            tension: 0.3,
                            yAxisID: 'y_bb',
                            pointRadius: 6,
                            pointStyle: 'circle',
                            pointBackgroundColor: '#1E90FF',
                        },
                        {
                            label: 'WHO BB (-2SD)',
                            data: standardBB,
                            borderColor: 'rgba(30, 144, 255, 0.5)',
                            backgroundColor: 'transparent',
                            borderWidth: 1,
                            borderDash: [5, 5],
                            tension: 0.3,
                            yAxisID: 'y_bb',
                            pointRadius: 0,
                            pointHoverRadius: 0
                        },
                        {
                            label: 'Tinggi Badan Anak (Cm)',
                            data: dataTB,
                            borderColor: '#FF85B3',
                            backgroundColor: 'rgba(255, 133, 179, 0.2)',
                            borderWidth: 3,
                            tension: 0.3,
                            yAxisID: 'y_tb',
                            pointRadius: 6,
                            pointStyle: 'rectRot',
                            pointBackgroundColor: '#FF85B3',
                        },
                        {
                            label: 'WHO TB (-2SD)',
                            data: standardTB,
                            borderColor: 'rgba(255, 133, 179, 0.5)',
                            backgroundColor: 'transparent',
                            borderWidth: 1,
                            borderDash: [5, 5],
                            tension: 0.3,
                            yAxisID: 'y_tb',
                            pointRadius: 0,
                            pointHoverRadius: 0
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: {
                        mode: 'index',
                        intersect: false,
                    },
                    plugins: {
                        title: {
                            display: true,
                            text: 'Kurva Berat & Tinggi Badan Berdasarkan Usia'
                        }
                    },
                    scales: {
                        x: {
                            title: {
                                display: true,
                                text: 'Tanggal Penimbangan (Usia dalam Bulan)'
                            }
                        },
                        y_bb: {
                            type: 'linear',
                            display: true,
                            position: 'left',
                            title: {
                                display: true,
                                text: 'Berat Badan (Kg)',
                                color: '#1E90FF'
                            },
                            min: 0,
                            ticks: {
                                color: '#1E90FF'
                            }
                        },
                        y_tb: {
                            type: 'linear',
                            display: true,
                            position: 'right',
                            title: {
                                display: true,
                                text: 'Tinggi Badan (Cm)',
                                color: '#FF85B3'
                            },
                            min: 40,
                            grid: {
                                drawOnChartArea: false,
                            },
                            ticks: {
                                color: '#FF85B3'
                            }
                        }
                    }
                }
            });
        }

        function connectToIoTDevice() {
            //const ws = new WebSocket('ws://your-iot-device-ip:port');

            ws.onopen = function() {
                console.log('Terhubung dengan perangkat IoT');
            };

            ws.onmessage = function(event) {
                const data = JSON.parse(event.data);

                if (data.type === 'weight_height') {
                    document.getElementById('berat_badan_iot').value = data.weight;
                    document.getElementById('tinggi_badan_iot').value = data.height;

                    showIoTNotification(`Data IoT diterima: BB ${data.weight}kg, TB ${data.height}cm`);
                }
            };

            ws.onerror = function(error) {
                console.error('Koneksi IoT error:', error);
            };
        }

        function showIoTNotification(message) {
            const notification = document.createElement('div');
            notification.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        background: #1E90FF;
        color: white;
        padding: 15px;
        border-radius: 8px;
        z-index: 1000;
        box-shadow: 0 4px 12px rgba(0,0,0,0.3);
    `;
            notification.innerHTML = `<i class="fa-solid fa-microchip"></i> ${message}`;

            document.body.appendChild(notification);

            setTimeout(() => {
                notification.remove();
            }, 3000);
        }
    </script>
</body>

</html>