<?php
require_once 'db.php';
session_start();

$daftar = [];
$nisCek = isset($_GET['nis']) ? trim($_GET['nis']) : '';

if ($nisCek !== '') {
    $sql = "
        SELECT ia.id_pelaporan, ia.nis, ia.lokasi, ia.ket, k.ket_kategori,
               a.status, a.feedback
        FROM tb_input_aspirasi ia
        LEFT JOIN tb_kategori k ON k.id_kategori = ia.id_kategori
        LEFT JOIN tb_aspirasi a ON a.id_pelaporan = ia.id_pelaporan
        WHERE ia.nis = ?
        ORDER BY ia.id_pelaporan DESC
    ";
    $stmt = $conn->prepare($sql);
    if ($stmt) {
        $stmt->bind_param("s", $nisCek);
        $stmt->execute();
        $res = $stmt->get_result();
        while ($row = $res->fetch_assoc()) {
            $daftar[] = $row;
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cek Status Aspirasi - Sistem Pengaduan Sarana</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Quicksand:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="CSS/style.css">
    <style>
        .status-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 20px;
            border-radius: 16px;
            margin-bottom: 20px;
            color: white;
        }
        .status-stats {
            display: flex;
            gap: 15px;
            margin-top: 10px;
            flex-wrap: wrap;
        }
        .stat-badge {
            background: rgba(255,255,255,0.2);
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 0.85rem;
        }
        .back-link {
            display: inline-block;
            margin-bottom: 20px;
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
        }
        .back-link:hover {
            color: #764ba2;
        }
    </style>
</head>
<body>
    <div class="container" style="max-width: 1200px;">
        <div class="form-input">
            <div style="text-align: center; margin-bottom: 20px;">
                <i class="fas fa-clipboard-list" style="font-size: 48px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); -webkit-text-fill-color: transparent;"></i>
            </div>
            <h2>Cek Status Aspirasi</h2>
            <p class="subtitle">
                <a href="index.php" class="back-link"><i class="fas fa-arrow-left"></i> Kembali ke input aspirasi</a>
            </p>

            <form method="get" action="status.php" style="margin-bottom: 1.5rem;">
                <label for="nis">
                    <i class="fas fa-id-card"></i> Masukkan NIS
                </label>
                <div style="display: flex; gap: 10px;">
                    <input type="text" id="nis" name="nis" class="input" placeholder="Contoh: 12345" value="<?= htmlspecialchars($nisCek) ?>" required style="margin-bottom: 0;">
                    <button type="submit" class="btn" style="width: auto; padding: 12px 24px;">
                        <i class="fas fa-search"></i> Cek
                    </button>
                </div>
            </form>

            <?php if ($nisCek !== ''): ?>
                <?php if (count($daftar) > 0): ?>
                    <div class="status-card">
                        <i class="fas fa-chart-line"></i> <strong>Ringkasan</strong>
                        <div class="status-stats">
                            <span class="stat-badge"><i class="fas fa-tasks"></i> Total: <?= count($daftar) ?> aspirasi</span>
                            <span class="stat-badge"><i class="fas fa-clock"></i> Menunggu: <?= count(array_filter($daftar, fn($item) => ($item['status'] ?? 'Menunggu') === 'Menunggu')) ?></span>
                            <span class="stat-badge"><i class="fas fa-check-circle"></i> Selesai: <?= count(array_filter($daftar, fn($item) => ($item['status'] ?? '') === 'Selesai')) ?></span>
                        </div>
                    </div>
                    
                    <p><strong><i class="fas fa-history"></i> Riwayat aspirasi untuk NIS <?= htmlspecialchars($nisCek) ?>:</strong></p>
                    <div class="table-wrap">
                        <table class="tbl">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Kategori</th>
                                    <th>Lokasi</th>
                                    <th>Status</th>
                                    <th>Feedback</th>
                                    <th>Keterangan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($daftar as $r): ?>
                                <?php
                                    $st = $r['status'] ?? 'Menunggu';
                                    $cls = 'p-baru';
                                    if ($st === 'Diproses') $cls = 'p-diproses';
                                    if ($st === 'Selesai') $cls = 'p-selesai';
                                    if ($st === 'Ditolak') $cls = 'p-ditolak';
                                ?>
                                <tr>
                                    <td><strong>#<?= (int)$r['id_pelaporan'] ?></strong></td>
                                    <td><?= htmlspecialchars($r['ket_kategori'] ?? '-') ?></td>
                                    <td><?= htmlspecialchars($r['lokasi']) ?></td>
                                    <td><span class="pill <?= $cls ?>"><?= htmlspecialchars($st) ?></span></td>
                                    <td><?= isset($r['feedback']) && $r['feedback'] !== '' ? htmlspecialchars($r['feedback']) : '<em style="color: #a0aec0;">—</em>' ?></td>
                                    <td><?= htmlspecialchars($r['ket']) ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-triangle"></i> Tidak ada data aspirasi untuk NIS <strong><?= htmlspecialchars($nisCek) ?></strong>.
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>