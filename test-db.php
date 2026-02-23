<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';

echo "<h1>Database Connection Test (Fixed)</h1>";

try {
    $db = getDB();
    echo "<p style='color:green'>Koneksi Database Berhasil! (PDO Object/Wrapper Ok)</p>";
    
    // Cek tabel registrations dengan style native PDO jika $db adalah PDO,
    // atau gunakan helper dbFetchAll jika tersedia.
    // Berdasarkan db.php yang saya lihat nanti, saya akan sesuaikan.
    // Untuk amannya, saya pakai dbFetchAll dari helper wrapper jika ada.
    
    try {
        // Test Insert pakai helper function dbInsert
        echo "<h2>Test Insert Data...</h2>";
        
        $name = "Test User " . time();
        $email = "test" . time() . "@example.com";
        $phone = "08123456789";
        
        $registrationId = dbInsert('registrations', [
            'name' => $name,
            'email' => $email,
            'phone' => $phone,
            'program' => 'test_program',
            'message' => 'Test message from test-db.php',
            'ip_address' => '127.0.0.1',
            'user_agent' => 'Manual Test Script'
        ]);
        
        if ($registrationId) {
            echo "<p style='color:green'>Insert Berhasil! New ID: " . $registrationId . "</p>";
            
            // Test Read
            echo "<h2>Test Read Data...</h2>";
            $data = dbFetchOne("SELECT * FROM registrations WHERE id = ?", [$registrationId]);
            if ($data) {
                echo "<p style='color:green'>Read Berhasil! Data ditemukan: " . htmlspecialchars($data['name']) . "</p>";
            } else {
                echo "<p style='color:red'>Read Gagal! Data tidak ditemukan.</p>";
            }
            
        } else {
            echo "<p style='color:red'>Insert Gagal (dbInsert return false/null).</p>";
        }
        
    } catch (Exception $e) {
        echo "<p style='color:red'>Error Operations: " . $e->getMessage() . "</p>";
    }

} catch (Exception $e) {
    echo "<p style='color:red'>Koneksi Database Gagal Total: " . $e->getMessage() . "</p>";
}
?>
