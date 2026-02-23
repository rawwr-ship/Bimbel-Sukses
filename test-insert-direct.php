<?php
// BYPASS ALL SECURITY - FOR TESTING ONLY
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';

echo "<!DOCTYPE html><html><head><title>Test Result</title></head><body>";
echo "<h1>Test Insert Direct (No Security)</h1>";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    echo "<h2>Received POST Data:</h2>";
    echo "<pre>" . print_r($_POST, true) . "</pre>";
    
    try {
        $name = $_POST['name'] ?? 'Test';
        $email = $_POST['email'] ?? 'test@example.com';
        $phone = $_POST['phone'] ?? '08123456789';
        $program = $_POST['program'] ?? 'test';
        
        echo "<h2>Attempting Database Insert...</h2>";
        
        $id = dbInsert('registrations', [
            'name' => $name,
            'email' => $email,
            'phone' => $phone,
            'program' => $program,
            'message' => 'Test insert via test-insert-direct.php',
            'ip_address' => $_SERVER['REMOTE_ADDR'],
            'user_agent' => $_SERVER['HTTP_USER_AGENT']
        ]);
        
        if ($id) {
            echo "<p style='color:green; font-weight:bold; font-size:20px;'>SUCCESS! Data inserted with ID: $id</p>";
            echo "<p><a href='admin/'>Go to Admin Panel to verify</a></p>";
        } else {
            echo "<p style='color:red;'>FAILED: dbInsert returned false/null</p>";
        }
        
    } catch (Exception $e) {
        echo "<p style='color:red;'>ERROR: " . $e->getMessage() . "</p>";
        echo "<pre>" . $e->getTraceAsString() . "</pre>";
    }
} else {
    echo "<p>No POST data received. Use the form to submit.</p>";
}

echo "<hr><p><a href='test-form-simple.html'>Back to Test Form</a></p>";
echo "</body></html>";
?>
