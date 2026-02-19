<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
magazyn_require_login();

$message = '';
$error = '';
$produkty = [];

// Pobierz listę produktów do wyboru
try {
    $db = getConnection();
    $stmt = $db->query("SELECT id, nazwa, kod, stan_aktualny FROM produkty ORDER BY nazwa");
    $produkty = $stmt->fetchAll();
} catch (PDOException $e) {
    die("Błąd: " . $e->getMessage());
}

// Obsługa formularza
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    $produkt_id = (int)($_POST['produkt_id'] ?? 0);
    $ilosc = (int)($_POST['ilosc'] ?? 0);
    $uwagi = trim($_POST['uwagi'] ?? '');
    
    // Walidacja
    if ($produkt_id <= 0) {
        $error = 'Wybierz produkt';
    } elseif ($ilosc <= 0) {
        $error = 'Ilość musi być większa od 0';
    } else {
        try {
            $db = getConnection();
            
            // WAŻNE: Rozpocznij transakcję
            // Transakcja = albo wszystko się wykona, albo nic
            $db->beginTransaction();
            
            // Pobierz ID zalogowanego użytkownika
$user = magazyn_get_user();

// KROK 1: Dodaj rekord do tabeli przyjecia
$sql = "INSERT INTO przyjecia (produkt_id, uzytkownik_id, ilosc, uwagi) 
        VALUES (:produkt_id, :uzytkownik_id, :ilosc, :uwagi)";
$stmt = $db->prepare($sql);
$stmt->execute([
    ':produkt_id' => $produkt_id,
    ':uzytkownik_id' => $user['id'],
    ':ilosc' => $ilosc,
    ':uwagi' => $uwagi
]);
            
            // KROK 2: Zaktualizuj stan_aktualny produktu
            // UPDATE produkty SET stan_aktualny = stan_aktualny + 50 WHERE id = 1
            $sql = "UPDATE produkty 
                    SET stan_aktualny = stan_aktualny + :ilosc 
                    WHERE id = :produkt_id";
            $stmt = $db->prepare($sql);
            $stmt->execute([
                ':ilosc' => $ilosc,
                ':produkt_id' => $produkt_id
            ]);
            
            // Zatwierdź transakcję
            $db->commit();
            
            $message = "Przyjęto {$ilosc} szt. do magazynu!";
            
            // Odśwież listę produktów (żeby pokazać nowy stan)
            $stmt = $db->query("SELECT id, nazwa, kod, stan_aktualny FROM produkty ORDER BY nazwa");
            $produkty = $stmt->fetchAll();
            
        } catch (PDOException $e) {
            // Cofnij transakcję jeśli coś poszło nie tak
            $db->rollBack();
            $error = "Błąd przyjęcia: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Przyjmij towar - Magazyn</title>
    <link rel="stylesheet" href="../style.css">
</head>
<body>
    <?php include '../includes/nav.php'; ?>
    <div class="container">
        <h1>Przyjęcie towaru do magazynu</h1>
        
        <?php if ($message): ?>
            <div class="alert alert-success"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        
        <form method="POST" action="">
            <div class="form-group">
                <label for="produkt_id">Produkt *</label>
                <select id="produkt_id" name="produkt_id" required>
                    <option value="">-- Wybierz produkt --</option>
                    <?php foreach ($produkty as $p): ?>
                        <option value="<?= $p['id'] ?>">
                            <?= htmlspecialchars($p['kod']) ?> - 
                            <?= htmlspecialchars($p['nazwa']) ?> 
                            (aktualnie: <?= $p['stan_aktualny'] ?> szt.)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label for="ilosc">Ilość przyjmowanego towaru *</label>
                <input 
                    type="number" 
                    id="ilosc" 
                    name="ilosc" 
                    min="1" 
                    required
                    placeholder="np. 50"
                >
            </div>
            
            <div class="form-group">
                <label for="uwagi">Uwagi (opcjonalnie)</label>
                <textarea 
                    id="uwagi" 
                    name="uwagi" 
                    rows="3"
                    placeholder="np. Dostawa od Kowalskiego"
                ></textarea>
            </div>
            
            <button type="submit" class="btn btn-primary">Przyjmij towar</button>
            <a href="lista.php" class="btn btn-secondary">Anuluj</a>
        </form>
    </div>
</body>
</html>