<?php
session_start();
require_once 'config.php';
if (!isset($_SESSION['loggedin'])) { header("Location: login.php"); exit; }

$bayi_id = intval($_GET['bayi_id'] ?? 0);
if($bayi_id <= 0){ header("Location: daftar_bayi.php"); exit; }

// Ambil data bayi (nama, ibu, alamat)
$stmt = $conn->prepare("SELECT nama_bayi, nama_ibu, alamat FROM bayi WHERE id=?");
$stmt->bind_param("i",$bayi_id);
$stmt->execute();
$stmt->bind_result($nama_bayi, $nama_ibu, $alamat);
if(!$stmt->fetch()){ $stmt->close(); header("Location: daftar_bayi.php"); exit; }
$stmt->close();

// Ambil riwayat penimbangan
$labels=[]; $berat_data=[]; $tinggi_data=[]; $riwayat=[];
$stmt = $conn->prepare("SELECT tanggal, berat_badan, tinggi_badan FROM data_bayi WHERE bayi_id=? ORDER BY tanggal ASC");
$stmt->bind_param("i",$bayi_id);
$stmt->execute();
$res = $stmt->get_result();
while($row=$res->fetch_assoc()){
    $tgl_show = date("d/m/Y", strtotime($row['tanggal']));
    $labels[] = $tgl_show;
    $berat_data[] = $row['berat_badan'] !== null ? floatval($row['berat_badan']) : null;
    $tinggi_data[] = $row['tinggi_badan'] !== null ? floatval($row['tinggi_badan']) : null;
    $riwayat[] = [
        'tanggal'=>$tgl_show,
        'berat'=>$row['berat_badan'],
        'tinggi'=>$row['tinggi_badan']
    ];
}
$stmt->close();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Detail <?= htmlspecialchars($nama_bayi) ?> - Baby Monitoring</title>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<style>
body{font-family:Arial,sans-serif;background:#f0f4f8;margin:0;padding:20px;}
.wrap{max-width:900px;margin:auto;background:#fff;padding:20px;border-radius:12px;box-shadow:0 5px 20px rgba(0,0,0,.1);}
h2{color:#1E90FF;margin-bottom:12px;}
table{width:100%;border-collapse:collapse;margin-top:12px;}
th,td{padding:8px;border:1px solid #ddd;text-align:left;}
th{background:#fafafa;}
a.btn{display:inline-block;margin-top:12px;padding:8px 12px;background:#FF69B4;color:#fff;border-radius:8px;text-decoration:none;}
</style>
</head>
<body>
<div class="wrap">
<h2>Detail Bayi: <?= htmlspecialchars($nama_bayi) ?></h2>

<p><strong>Nama Ibu:</strong> <?= htmlspecialchars($nama_ibu) ?></p>
<p><strong>Alamat:</strong> <?= htmlspecialchars($alamat) ?></p>
<hr style="margin:15px 0;">

<canvas id="beratChart" height="100"></canvas>
<canvas id="tinggiChart" height="100" style="margin-top:20px;"></canvas>

<h3>Riwayat Penimbangan</h3>
<?php if(empty($riwayat)): ?>
<p>Belum ada data penimbangan.</p>
<?php else: ?>
<table>
<thead><tr><th>Tanggal</th><th>Berat (kg)</th><th>Tinggi (cm)</th></tr></thead>
<tbody>
<?php foreach($riwayat as $r): ?>
<tr>
<td><?= htmlspecialchars($r['tanggal']) ?></td>
<td><?= htmlspecialchars(is_null($r['berat'])?'-':number_format($r['berat'],2)) ?></td>
<td><?= htmlspecialchars(is_null($r['tinggi'])?'-':number_format($r['tinggi'],1)) ?></td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
<?php endif; ?>

<a class="btn" href="daftar_bayi.php">Kembali ke Daftar Bayi</a>
</div>

<script>
const labels = <?= json_encode($labels) ?>;
const beratData = <?= json_encode($berat_data) ?>;
const tinggiData = <?= json_encode($tinggi_data) ?>;

if(labels.length){
new Chart(document.getElementById('beratChart'),{
    type:'line',
    data:{labels:labels,datasets:[{label:'Berat (kg)',data:beratData,borderColor:'#FF69B4',backgroundColor:'rgba(255,105,180,0.2)',fill:true,tension:0.3}]},
    options:{responsive:true,plugins:{title:{display:true,text:'Grafik Berat Badan'}}}
});
new Chart(document.getElementById('tinggiChart'),{
    type:'line',
    data:{labels:labels,datasets:[{label:'Tinggi (cm)',data:tinggiData,borderColor:'#1E90FF',backgroundColor:'rgba(30,144,255,0.2)',fill:true,tension:0.3}]},
    options:{responsive:true,plugins:{title:{display:true,text:'Grafik Tinggi Badan'}}}
});
}
</script>
</body>
</html>