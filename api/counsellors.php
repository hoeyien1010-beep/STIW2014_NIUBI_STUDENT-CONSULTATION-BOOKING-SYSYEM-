<?php
// Read-only staff profiles for "Know our counsellors". Put this file in the api/ folder.
header('Content-Type: application/json; charset=utf-8');
try {
    // XAMPP defaults: change these if your other api files use a different login
    $db = new PDO('mysql:host=localhost;dbname=universitydb;charset=utf8mb4', 'root', '',
                  [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    // password_hash is deliberately not selected
    $rows = $db->query("SELECT id, name, role, email, dept, office, phone, subject, bio
                        FROM users WHERE role = 'counselor' ORDER BY name");
    echo json_encode($rows->fetchAll(PDO::FETCH_ASSOC));
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database connection failed']);
}
