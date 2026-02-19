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
    
    // Sprawdź czy użytkownik ma historię operacji
    $sql = "SELECT 
            (SELECT COUNT(*) FROM przyjecia WHERE uzytkownik_id = :id1) +
            (SELECT COUNT(*) FROM wydania WHERE uzytkownik_id = :id2) as liczba_operacji";
    
    $stmt = $db->prepare($sql);
    $stmt->execute([':id1' => $id, ':id2' => $id]);
    $liczba = $stmt->fetchColumn();
    
    if ($liczba > 0) {
        header('Location: uzytkownicy.php?error=Nie można usunąć użytkownika który ma historię operacji');
        exit;
    }
    
    // Usuń użytkownika
    $sql = "DELETE FROM uzytkownicy WHERE id = :id";
    $stmt = $db->prepare($sql);
    $stmt->execute([':id' => $id]);
    
    header('Location: uzytkownicy.php?success=Użytkownik został usunięty');
    exit;
    
} catch (PDOException $e) {
    header('Location: uzytkownicy.php?error=' . urlencode($e->getMessage()));
    exit;
}
?>