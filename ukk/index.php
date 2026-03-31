<?php 
require_once 'db.php';
session_start();

// Ambil pesan flash (setelah redirect) agar tidak double submit saat refresh
$SuccesM = isset($_SESSION['flash_success']) ? $_SESSION['flash_success'] : '';
$ErrorM = isset($_SESSION['flash_error']) ? $_SESSION['flash_error'] : '';
unset($_SESSION['flash_success'], $_SESSION['flash_error']);

$KategoriResult = mysqli_query($conn, "SELECT id_kategori, ket_kategori FROM tb_kategori ORDER  BY ket_kategori");

if (isset($_POST['submit'])) {
    $nis = trim($_POST['nis']);
    $kelas = trim($_POST['kelas']);
    $IdKategori = trim($_POST['IdKategori']);
    $lokasi = trim($_POST['lokasi']);
    $ket = trim($_POST['keterangan']);

    if (empty($nis) || empty($kelas) || empty($IdKategori) || empty($lokasi) || empty($ket)) {
        $ErrorM = 'Semua field harus diisi';
    } else {
        $Aspirasi = $conn->prepare("INSERT INTO tb_siswa (nis, kelas) VALUES (?, ?) ON DUPLICATE KEY UPDATE kelas = VALUES(kelas)");
        $Aspirasi->bind_param("ss", $nis, $kelas);
        $Aspirasi->execute();
        $Aspirasi->close();

        $Aspirasi = $conn->prepare("INSERT INTO tb_input_aspirasi (nis, id_kategori, lokasi, ket) VALUES (?, ?, ?, ?)");
        $Aspirasi->bind_param("siss", $nis, $IdKategori, $lokasi, $ket);
        if ($Aspirasi->execute()) {
            $IdPelaporan = $Aspirasi->insert_id;
            $Aspirasi->close();

            $AsAdmin = $conn->prepare("INSERT INTO tb_aspirasi (id_pelaporan, status) VALUES (?, 'Menunggu')");
            $AsAdmin->bind_param("i", $IdPelaporan);
            $AsAdmin->execute();
            $AsAdmin->close();

            $_SESSION['flash_success'] = 'Aspirasi berhasil dikirim';
            header('Location: index.php');
            exit;
        } else {
            $ErrorM = 'Aspirasi gagal dikirim: ' . $Aspirasi->error;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Input Aspirasi - Sistem Pengaduan Sarana</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Quicksand:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="CSS/style.css">
</head>
<body>
    <div class="container">
        <div class="form-input">
            <div style="text-align: center; margin-bottom: 20px;">
                <i class="fas fa-comment-dots" style="font-size: 48px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);  -webkit-text-fill-color: transparent;"></i>
            </div>
            <h2>Sampaikan Aspirasi Anda</h2>
            <p class="subtitle">Isi form di bawah untuk mengirim aspirasi atau pengaduan sarana sekolah.</p>

            <div class="btn-row">
                <a href="status.php" class="btn"><i class="fas fa-search"></i> Cek Status Aspirasi</a>
            </div>

            <?php if ($SuccesM): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> <?= htmlspecialchars($SuccesM) ?>
                </div>
            <?php endif; ?>
            <?php if ($ErrorM): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($ErrorM) ?>
                </div>
            <?php endif; ?>

            <form method="post" action="">
                <label for="nis">
                    <i class="fas fa-id-card"></i> NIS
                </label>
                <input type="text" id="nis" name="nis" class="input" placeholder="Masukkan Nomor Induk Siswa" value="<?= isset($_POST['nis']) ? htmlspecialchars($_POST['nis']) : '' ?>" required>

                <label for="kelas">
                    <i class="fas fa-graduation-cap"></i> Kelas
                </label>
                <input type="text" id="kelas" name="kelas" class="input" placeholder="Contoh: XII IPA 1" value="<?= isset($_POST['kelas']) ? htmlspecialchars($_POST['kelas']) : '' ?>" required>

                <label for="IdKategori">
                    <i class="fas fa-tag"></i> Kategori
                </label>
                <select id="IdKategori" name="IdKategori" class="input" required>
                    <option value="">-- Pilih Kategori --</option>
                    <?php while ($row = mysqli_fetch_assoc($KategoriResult)): ?>
                        <option value="<?= htmlspecialchars($row['id_kategori']) ?>" <?= (isset($_POST['IdKategori']) && $_POST['IdKategori'] == $row['id_kategori']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($row['ket_kategori']) ?>
                        </option>
                    <?php endwhile; ?>
                </select>

                <label for="lokasi">
                    <i class="fas fa-map-marker-alt"></i> Lokasi
                </label>
                <input type="text" id="lokasi" name="lokasi" class="input" placeholder="Contoh: Ruang Kelas XII IPA 1, Perpustakaan, dll" value="<?= isset($_POST['lokasi']) ? htmlspecialchars($_POST['lokasi']) : '' ?>" required>

                <label for="keterangan">
                    <i class="fas fa-pen"></i> Keterangan
                </label>
                <textarea id="keterangan" name="keterangan" class="input input-textarea" placeholder="Jelaskan aspirasi atau keluhan Anda secara detail..." required><?= isset($_POST['keterangan']) ? htmlspecialchars($_POST['keterangan']) : '' ?></textarea>

                <button type="submit" name="submit" class="btn">
                    <i class="fas fa-paper-plane"></i> Kirim Aspirasi
                </button>
                <p class="subtitle admin-link">
                    <i class="fas fa-lock"></i> Admin? <a href="Admin/login.php">Login di sini</a>
                </p>
            </form>
        </div>
    </div>
</body>
</html>