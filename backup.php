<?php
/**
 * Automatic Database Backup Script - Bimbel Abdi Negara
 *
 * Script ini membuat backup dari seluruh database dan menyimpannya sebagai file SQL terkompresi.
 * Dapat dijalankan secara manual atau otomatis melalui cron job / task scheduler.
 *
 * @version 1.0.0
 */

// Set zona waktu untuk menghindari warning
date_default_timezone_set('Asia/Jakarta');

// Tingkatkan batas waktu eksekusi dan memori untuk database besar
ini_set('max_execution_time', 300); // 5 menit
ini_set('memory_limit', '256M');

// --- Konfigurasi ---
require_once __DIR__ . '/includes/config.php';

// Direktori backup (relatif terhadap script ini)
$backupDir = __DIR__ . '/backups';

// Jumlah hari untuk menyimpan backup (0 untuk menyimpan selamanya)
$daysToKeep = 7;

// --- Logika Utama ---

echo "Memulai backup database untuk '" . DB_NAME . "'...\n";

// 1. Buat direktori backup jika belum ada
if (!is_dir($backupDir)) {
    if (!mkdir($backupDir, 0755, true)) {
        die("Error: Gagal membuat direktori backup di $backupDir\n");
    }
    // Tambahkan file .htaccess untuk keamanan
    $htaccessContent = "Options -Indexes\nDeny from all";
    file_put_contents($backupDir . '/.htaccess', $htaccessContent);
    echo "Direktori backup dibuat dan diamankan.\n";
}

// 2. Hubungkan ke database
try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    echo "Koneksi database berhasil.\n";
} catch (PDOException $e) {
    die("Error: Koneksi database gagal: " . $e->getMessage() . "\n");
}

// 3. Hasilkan file backup
try {
    $backupFileName = 'backup-' . DB_NAME . '-' . date('Y-m-d_H-i-s') . '.sql';
    $backupFilePath = $backupDir . '/' . $backupFileName;
    $handle = fopen($backupFilePath, 'w');

    if (!$handle) {
        die("Error: Tidak dapat membuka file untuk ditulis: $backupFilePath\n");
    }

    // Tulis informasi header
    fwrite($handle, "-- Backup Database Bimbel Abdi Negara\n");
    fwrite($handle, "-- Host: " . DB_HOST . "\n");
    fwrite($handle, "-- Database: " . DB_NAME . "\n");
    fwrite($handle, "-- Waktu Pembuatan: " . date('Y-m-d H:i:s') . "\n");
    fwrite($handle, "-- ------------------------------------------------------\n\n");

    fwrite($handle, "SET SQL_MODE = \"NO_AUTO_VALUE_ON_ZERO\";\n");
    fwrite($handle, "SET time_zone = \"+00:00\";\n\n");

    // Ambil semua tabel
    $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    echo "Ditemukan " . count($tables) . " tabel untuk di-backup.\n";

    foreach ($tables as $table) {
        echo "- Mem-backup tabel: `$table`...";

        // Ambil struktur tabel
        $createTableStmt = $pdo->query("SHOW CREATE TABLE `$table`")->fetch(PDO::FETCH_ASSOC);
        fwrite($handle, "\n--\n-- Struktur tabel untuk `$table`\n--\n\n");
        fwrite($handle, $createTableStmt['Create Table'] . ";\n\n");

        // Ambil data tabel
        $dataStmt = $pdo->query("SELECT * FROM `$table`");
        $rowCount = $dataStmt->rowCount();

        if ($rowCount > 0) {
            fwrite($handle, "--\n-- Dumping data untuk tabel `$table`\n--\n\n");

            while ($row = $dataStmt->fetch(PDO::FETCH_ASSOC)) {
                $columns = implode('`, `', array_keys($row));
                $values = [];
                foreach ($row as $value) {
                    $values[] = ($value === null) ? 'NULL' : $pdo->quote($value);
                }
                fwrite($handle, "INSERT INTO `$table` (`$columns`) VALUES (" . implode(', ', $values) . ");\n");
            }
        }
        echo " ($rowCount baris)\n";
    }

    fclose($handle);

    // 4. Kompres file backup
    $gzippedFilePath = $backupFilePath . '.gz';
    $gzHandle = gzopen($gzippedFilePath, 'w9'); // 'w9' untuk kompresi terbaik
    gzwrite($gzHandle, file_get_contents($backupFilePath));
    gzclose($gzHandle);

    // Hapus file SQL asli setelah kompresi
    if (file_exists($gzippedFilePath) && filesize($gzippedFilePath) > 0) {
        unlink($backupFilePath);
        echo "\nBackup berhasil dibuat dan dikompres: " . basename($gzippedFilePath) . "\n";
    } else {
        echo "\nBackup berhasil dibuat (tidak terkompresi): " . basename($backupFilePath) . "\n";
    }

} catch (Exception $e) {
    die("Error selama proses backup: " . $e->getMessage() . "\n");
}

// 5. Bersihkan backup lama
if ($daysToKeep > 0) {
    echo "Membersihkan backup yang lebih lama dari $daysToKeep hari...\n";
    foreach (glob($backupDir . '/*.sql.gz') as $file) {
        if (time() - filemtime($file) >= $daysToKeep * 24 * 60 * 60) {
            unlink($file);
            echo "- Menghapus backup lama: " . basename($file) . "\n";
        }
    }
}

echo "\nProses backup selesai.\n";