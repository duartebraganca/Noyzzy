<?php
    $db = new PDO('sqlite:' . __DIR__ . '/database/database.db');
    $stmt = $db->prepare("SELECT * FROM users");
    $stmt->execute();
    $users = $stmt->fetchAll();

    foreach($users as $user) {
        echo "Nome: " . $user['name'] . "<br>";
    }

?>