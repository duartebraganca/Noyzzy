<?php
    $db = new PDO('sqlite:' . __DIR__ . '/database/database.db');

    $stmt = $db->prepare("SELECT * FROM users");
    $stmt->execute();
    $users = $stmt->fetchAll();

    // If database refreshes dont forget to hash the passwords
    foreach ($users as $user) {
        $hashedPassword = password_hash($user['password_hash'], PASSWORD_DEFAULT);
        $updateStmt = $db->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
        $updateStmt->execute([$hashedPassword, $user['id']]);
    }

    foreach ($users as $user) {
        echo "Nome: " . $user['name'] . "<br>";
    }
?>