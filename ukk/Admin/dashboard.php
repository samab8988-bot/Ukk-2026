<?php
session_start();
require_once __DIR__ . '/../db.php';

if (!isset($_SESSION['admin'])) {
    header('Location: login.php');
    exit;
}

$adminName = $_SESSION['admin'];

$SuccesM = isset($_SESSION['flash_success']) ? $_SESSION['flash_success'] : '';
$ErrorM = isset($_SESSION['flash_error']) ? $_SESSION['flash_error'] : '';
unset($_SESSION['flash_success'], $_SESSION['flash_error']);

if (isset($_POST['update']) && isset($_POST['id_pelaporan'])) {
    $idPelaporan = (int) $_POST['id_pelaporan'];
    $status = isset($_POST['status']) ? trim($_POST['status']) : '';
    $feedback = isset($_POST['feedback']) ? trim($_POST['feedback']) : '';

    $allowed = ['Menunggu', 'Diproses', 'Selesai', 'Ditolak'];
    if ($idPelaporan <= 0 || !in_array($status, $allowed, true)) {
        $_SESSION['flash_error'] = 'Data update tidak valid.';
        header('Location: dashboard.php');
        exit;
    }

    $stmt = $conn->prepare("UPDATE tb_aspirasi SET status = ?, feedback = ? WHERE id_pelaporan = ?");
    if ($stmt) {
        $stmt->bind_param("ssi", $status, $feedback, $idPelaporan);
        if ($stmt->execute()) {
            $_SESSION['flash_success'] = 'Aspirasi berhasil diupdate.';
        } else {
            $_SESSION['flash_error'] = 'Gagal update aspirasi.';
        }
        $stmt->close();
    } else {
        $_SESSION['flash_error'] = 'Gagal menyiapkan query update.';
    }

    header('Location: dashboard.php');
    exit;
}

$fNis = isset($_GET['nis']) ? trim($_GET['nis']) : '';
$fKategori = isset($_GET['kategori']) ? (int) $_GET['kategori'] : 0;
$fStatus = isset($_GET['status']) ? trim($_GET['status']) : '';

$kategoriList = [];
$resK2 = mysqli_query($conn, "SELECT id_kategori, ket_kategori FROM tb_kategori ORDER BY ket_kategori");
while ($resK2 && ($row = mysqli_fetch_assoc($resK2))) {
    $kategoriList[] = $row;
}

$daftarAspirasi = [];
$sql = "
    SELECT ia.id_pelaporan, ia.nis, ia.lokasi, ia.ket, ia.id_kategori,
           k.ket_kategori, s.kelas,
           a.status, a.feedback
    FROM tb_input_aspirasi ia
    LEFT JOIN tb_kategori k ON k.id_kategori = ia.id_kategori
    LEFT JOIN tb_siswa s ON s.nis = ia.nis
    LEFT JOIN tb_aspirasi a ON a.id_pelaporan = ia.id_pelaporan
    WHERE 1=1
";

$types = "";
$params = [];

if ($fNis !== "") {
    $sql .= " AND ia.nis LIKE ?";
    $types .= "s";
    $params[] = "%" . $fNis . "%";
}
if ($fKategori > 0) {
    $sql .= " AND ia.id_kategori = ?";
    $types .= "i";
    $params[] = $fKategori;
}
if ($fStatus !== "") {
    $sql .= " AND a.status = ?";
    $types .= "s";
    $params[] = $fStatus;
}

$sql .= " ORDER BY ia.id_pelaporan DESC LIMIT 200";

$stmtList = $conn->prepare($sql);
if ($stmtList) {
    if ($types !== "") {
        $bind = [];
        $bind[] = &$types;
        foreach ($params as $k => $v) {
            $bind[] = &$params[$k];
        }
        call_user_func_array([$stmtList, 'bind_param'], $bind);
    }
    $stmtList->execute();
    $resList = $stmtList->get_result();
    while ($resList && ($row = $resList->fetch_assoc())) {
        $daftarAspirasi[] = $row;
    }
    $stmtList->close();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - Sistem Pengaduan Sarana</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Quicksand:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../CSS/style.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 20px;
        }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 24px;
        }
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 16px;
            text-align: center;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        .stat-card i {
            font-size: 32px;
            margin-bottom: 10px;
        }
        .stat-number {
            font-size: 28px;
            font-weight: bold;
            color: #2d3748;
        }
        .stat-label {
            color: #718096;
            font-size: 0.85rem;
        }
    </style>
</head>
<body>
    <div class="dashboard-wrap">
        <header class="dashboard-header">
            <div>
                <h1><i class="fas fa-tachometer-alt"></i> Dashboard Admin</h1>
                <span class="user"><i class="fas fa-user-circle"></i> <?= htmlspecialchars($adminName) ?></span>
            </div>
            <a href="logout.php" class="btn-logout"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </header>

        <?php
        $total = count($daftarAspirasi);
        $menunggu = count(array_filter($daftarAspirasi, fn($item) => ($item['status'] ?? 'Menunggu') === 'Menunggu'));
        $diproses = count(array_filter($daftarAspirasi, fn($item) => ($item['status'] ?? '') === 'Diproses'));
        $selesai = count(array_filter($daftarAspirasi, fn($item) => ($item['status'] ?? '') === 'Selesai'));
        ?>
        
        <div class="stats-grid">
            <div class="stat-card">
                <i class="fas fa-inbox" style="color: #667eea;"></i>
                <div class="stat-number"><?= $total ?></div>
                <div class="stat-label">Total Aspirasi</div>
            </div>
            <div class="stat-card">
                <i class="fas fa-clock" style="color: #f59e0b;"></i>
                <div class="stat-number"><?= $menunggu ?></div>
                <div class="stat-label">Menunggu</div>
            </div>
            <div class="stat-card">
                <i class="fas fa-spinner" style="color: #3b82f6;"></i>
                <div class="stat-number"><?= $diproses ?></div>
                <div class="stat-label">Diproses</div>
            </div>
            <div class="stat-card">
                <i class="fas fa-check-circle" style="color: #22c55e;"></i>
                <div class="stat-number"><?= $selesai ?></div>
                <div class="stat-label">Selesai</div>
            </div>
        </div>

        <section class="section-card">
            <h2><i class="fas fa-list-ul"></i> Manajemen Aspirasi</h2>

            <?php if ($SuccesM): ?>
                <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= htmlspecialchars($SuccesM) ?></div>
            <?php endif; ?>
            <?php if ($ErrorM): ?>
                <div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($ErrorM) ?></div>
            <?php endif; ?>

            <form method="get" action="dashboard.php" style="margin-bottom: 16px;">
                <div class="filters">
                    <div>
                        <label for="nis"><i class="fas fa-id-card"></i> NIS</label>
                        <input id="nis" name="nis" class="input" value="<?= htmlspecialchars($fNis) ?>" placeholder="Cari NIS...">
                    </div>
                    <div>
                        <label for="kategori"><i class="fas fa-tag"></i> Kategori</label>
                        <select id="kategori" name="kategori" class="input">
                            <option value="0">Semua</option>
                            <?php foreach ($kategoriList as $k): ?>
                                <option value="<?= (int)$k['id_kategori'] ?>" <?= $fKategori === (int)$k['id_kategori'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($k['ket_kategori']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label for="status"><i class="fas fa-chart-line"></i> Status</label>
                        <select id="status" name="status" class="input">
                            <option value="">Semua</option>
                            <option value="Menunggu" <?= $fStatus === 'Menunggu' ? 'selected' : '' ?>>Menunggu</option>
                            <option value="Diproses" <?= $fStatus === 'Diproses' ? 'selected' : '' ?>>Diproses</option>
                            <option value="Selesai" <?= $fStatus === 'Selesai' ? 'selected' : '' ?>>Selesai</option>
                            <option value="Ditolak" <?= $fStatus === 'Ditolak' ? 'selected' : '' ?>>Ditolak</option>
                        </select>
                    </div>
                    <div class="actions">
                        <button type="submit" class="btn"><i class="fas fa-filter"></i> Terapkan Filter</button>
                        <a href="dashboard.php" class="btn" style="background: linear-gradient(135deg, #718096 0%, #4a5568 100%);"><i class="fas fa-sync-alt"></i> Reset</a>
                    </div>
                </div>
            </form>

            <div class="table-wrap">
                <?php if (count($daftarAspirasi) > 0): ?>
                <table class="tbl">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>NIS</th>
                            <th>Kelas</th>
                            <th>Kategori</th>
                            <th>Lokasi</th>
                            <th>Keterangan</th>
                            <th>Status</th>
                            <th>Umpan Balik</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($daftarAspirasi as $i => $r): ?>
                        <?php
                            $st = $r['status'] ?? 'Menunggu';
                            $cls = 'p-baru';
                            if ($st === 'Diproses') $cls = 'p-diproses';
                            if ($st === 'Selesai') $cls = 'p-selesai';
                            if ($st === 'Ditolak') $cls = 'p-ditolak';
                        ?>
                        <tr>
                            <td><strong>#<?= (int)$r['id_pelaporan'] ?></strong></td>
                            <td><?= htmlspecialchars($r['nis']) ?></td>
                            <td><?= htmlspecialchars($r['kelas'] ?? '—') ?></td>
                            <td><?= htmlspecialchars($r['ket_kategori'] ?? '—') ?></td>
                            <td><?= htmlspecialchars($r['lokasi']) ?></td>
                            <td class="ket-cell" title="<?= htmlspecialchars($r['ket']) ?>"><?= htmlspecialchars($r['ket']) ?></td>
                            <td><span class="pill <?= $cls ?>"><?= htmlspecialchars($st) ?></span></td>
                            <td class="ket-cell" title="<?= htmlspecialchars($r['feedback'] ?? '') ?>"><?= htmlspecialchars($r['feedback'] ?? '—') ?></td>
                            <td>
                                <form method="post" action="dashboard.php" style="display:grid; gap:8px; min-width: 220px;">
                                    <input type="hidden" name="id_pelaporan" value="<?= (int)$r['id_pelaporan'] ?>">
                                    <select name="status" class="mini" required>
                                        <option value="Menunggu" <?= $st === 'Menunggu' ? 'selected' : '' ?>>Menunggu</option>
                                        <option value="Diproses" <?= $st === 'Diproses' ? 'selected' : '' ?>>Diproses</option>
                                        <option value="Selesai" <?= $st === 'Selesai' ? 'selected' : '' ?>>Selesai</option>
                                        <option value="Ditolak" <?= $st === 'Ditolak' ? 'selected' : '' ?>>Ditolak</option>
                                    </select>
                                    <textarea name="feedback" class="mini mini-area" placeholder="Berikan feedback..."><?= htmlspecialchars($r['feedback'] ?? '') ?></textarea>
                                    <button type="submit" name="update" value="1" class="btn" style="margin-top:0; padding: 8px;"><i class="fas fa-save"></i> Simpan</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php else: ?>
                    <p class="empty-msg"><i class="fas fa-folder-open"></i> Belum ada data aspirasi.</p>
                <?php endif; ?>
            </div>
        </section>
    </div>
</body>
</html>