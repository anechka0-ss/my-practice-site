<?php
try {
    $pdo = new PDO("mysql:host=localhost;port=3306", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "✅ MySQL работает!<br>";
    
    $stmt = $pdo->query("SHOW DATABASES LIKE 'beauty_salon'");
    if($stmt->rowCount() > 0) {
        echo "✅ База данных beauty_salon существует!";
    } else {
        echo "❌ База данных beauty_salon НЕ существует. Создайте её в phpMyAdmin.";
    }
} catch(PDOException $e) {
    die("❌ MySQL не работает: " . $e->getMessage());
}
?>