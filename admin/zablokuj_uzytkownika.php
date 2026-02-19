<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
magazyn_require_admin();

$id = (int)($_GET['id'] ?? 0);

if ($id <= 0) {
    header('Location: uzytkownicy.php');
    exit;
}

try {
    $db = getConnection();
    
    $sql = "UPDATE uzytkownicy SET aktywny = 0 WHERE id = :id";
    $stmt = $db->prepare($sql);
    $stmt->execute([':id' => $id]);
    
    header('Location: uzytkownicy.php?success=Użytkownik został zablokowany');
    exit;
    
} catch (PDOException $e) {
    header('Location: uzytkownicy.php?error=' . urlencode($e->getMessage()));
    exit;
}
?>