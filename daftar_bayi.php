<?php
session_start();
require_once 'config.php';
if (!isset($_SESSION['loggedin'])) {
  header("Location: login.php");
  exit;
}

if (isset($_GET['hapus_id'])) {
  $id = intval($_GET['hapus_id']);
  $stmt = $conn->prepare("DELETE FROM bayi WHERE id=?");
  $stmt->bind_param("i", $id);
  $stmt->execute();
  $stmt->close();
  header("Location: daftar_bayi.php");
  exit;
}

// ambil daftar bayi
$bayi_list = [];
$res = $conn->query("SELECT id,nama_bayi,tanggal_lahir,nama_ibu,alamat FROM bayi ORDER BY nama_bayi ASC");
if ($res) {
  while ($r = $res->fetch_assoc()) $bayi_list[] = $r;
  $res->free();
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Daftar Bayi</title>
  <style>
    body {
      font-family: Arial, sans-serif;
      background: #f4f6ff;
      margin: 0;
      padding: 20px
    }

    .wrap {
      max-width: 900px;
      margin: auto;
      background: #fff;
      padding: 20px;
      border-radius: 12px;
      box-shadow: 0 10px 30px rgba(0, 0, 0, .08)
    }

    h1 {
      margin: 0 0 12px;
      color: #1E90FF
    }

    table {
      width: 100%;
      border-collapse: collapse
    }

    th,
    td {
      padding: 8px;
      border: 1px solid #eee;
      text-align: left
    }

    th {
      background: #fafafa
    }

    .btn {
      padding: 6px 10px;
      border: none;
      border-radius: 6px;
      cursor: pointer
    }

    .btn-danger {
      background: #d9534f;
      color: #fff
    }

    .btn-info {
      background: #1E90FF;
      color: #fff
    }
  </style>
</head>

<body>
  <div class="wrap">
    <h1>Daftar Bayi</h1>
    <a href="dashboard.php">Kembali ke Dashboard</a>
    <table>
      <thead>
        <tr>
          <th>Nama Bayi</th>
          <th>Tanggal Lahir</th>
          <th>Umur</th>
          <th>Nama Ibu</th>
          <th>Alamat</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($bayi_list as $b): ?>
          <tr>
            <td><?= htmlspecialchars($b['nama_bayi']) ?></td>
            <td><?= date("d/m/Y", strtotime($b['tanggal_lahir'])) ?></td>
            <td><?php $dob = new DateTime($b['tanggal_lahir']);
                $diff = $dob->diff(new DateTime());
                echo $diff->y . ' thn ' . $diff->m . ' bln'; ?></td>
            <td><?= htmlspecialchars($b['nama_ibu']) ?></td>
            <td><?= htmlspecialchars($b['alamat']) ?></td>
            <td>
              <a class="btn btn-info" href="detailbayi.php?bayi_id=<?= $b['id'] ?>">Detail</a>
              <a class="btn btn-danger" href="?hapus_id=<?= $b['id'] ?>" onclick="return confirm('Hapus bayi ini?')">Hapus</a>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</body>

</html>