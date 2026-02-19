<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
magazyn_require_login();
$message = '';
$error = '';
$produkty = [];

// Pobierz produkty z dostępnym stanem
try {
    $db = getConnection();
    // Pobieramy tylko produkty które mają stan > 0
    $stmt = $db->query("SELECT id, nazwa, kod, stan_aktualny 
                        FROM produkty 
                        WHERE stan_aktualny > 0 
                        ORDER BY nazwa");
    $produkty = $stmt->fetchAll();
} catch (PDOException $e) {
    die("Błąd: " . $e->getMessage());
}

// Obsługa formularza
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    $produkt_id = (int)($_POST['produkt_id'] ?? 0);
    $ilosc = (int)($_POST['ilosc'] ?? 0);
    $odbiorca = trim($_POST['odbiorca'] ?? '');
    $uwagi = trim($_POST['uwagi'] ?? '');
    
    // Walidacja podstawowa
    if ($produkt_id <= 0) {
        $error = 'Wybierz produkt';
    } elseif ($ilosc <= 0) {
        $error = 'Ilość musi być większa od 0';
    } elseif (empty($odbiorca)) {
        $error = 'Podaj odbiorcę (imię i nazwisko pracownika)';
    } else {
        try {
            $db = getConnection();
            
            // KROK 1: Sprawdź czy jest wystarczająco towaru
            $sql = "SELECT stan_aktualny, nazwa, kod FROM produkty WHERE id = :id";
            $stmt = $db->prepare($sql);
            $stmt->execute([':id' => $produkt_id]);
            $produkt = $stmt->fetch();
            
            if (!$produkt) {
                $error = 'Produkt nie istnieje';
            } elseif ($produkt['stan_aktualny'] < $ilosc) {
                // BRAK WYSTARCZAJĄCEJ ILOŚCI!
                $error = "Niewystarczająca ilość! W magazynie jest tylko {$produkt['stan_aktualny']} szt. 
                         ({$produkt['kod']} - {$produkt['nazwa']})";
            } else {
                // Jest wystarczająco - wykonaj wydanie
                
                $db->beginTransaction();
                
                // Pobierz ID zalogowanego użytkownika
$user = magazyn_get_user();

// KROK 2: Dodaj do tabeli wydania
$sql = "INSERT INTO wydania (produkt_id, uzytkownik_id, ilosc, odbiorca, uwagi) 
        VALUES (:produkt_id, :uzytkownik_id, :ilosc, :odbiorca, :uwagi)";
$stmt = $db->prepare($sql);
$stmt->execute([
    ':produkt_id' => $produkt_id,
    ':uzytkownik_id' => $user['id'],
    ':ilosc' => $ilosc,
    ':odbiorca' => $odbiorca,
    ':uwagi' => $uwagi
]);
                
                // KROK 3: Zmniejsz stan_aktualny
                $sql = "UPDATE produkty 
                        SET stan_aktualny = stan_aktualny - :ilosc 
                        WHERE id = :produkt_id";
                $stmt = $db->prepare($sql);
                $stmt->execute([
                    ':ilosc' => $ilosc,
                    ':produkt_id' => $produkt_id
                ]);
                
                $db->commit();
                
                $message = "Wydano {$ilosc} szt. dla: {$odbiorca}";
                
                // Odśwież listę produktów
                $stmt = $db->query("SELECT id, nazwa, kod, stan_aktualny 
                                   FROM produkty 
                                   WHERE stan_aktualny > 0 
                                   ORDER BY nazwa");
                $produkty = $stmt->fetchAll();
            }
            
        } catch (PDOException $e) {
            if (isset($db) && $db->inTransaction()) {
                $db->rollBack();
            }
            $error = "Błąd wydania: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Wydaj towar - Magazyn</title>
    <link rel="stylesheet" href="../style.css">
    <style>
        .info-box {
            background: #e3f2fd;
            border-left: 4px solid #2196F3;
            padding: 15px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <?php include '../includes/nav.php'; ?>
    <div class="container">
        <h1>Wydanie towaru z magazynu</h1>
        
        <?php if (empty($produkty)): ?>
            <div class="alert alert-error">
                Brak produktów do wydania! Wszystkie produkty mają stan 0.
                <br><a href="przyjmij.php">Przyjmij towar do magazynu</a>
            </div>
        <?php else: ?>
            
            <?php if ($message): ?>
                <div class="alert alert-success"><?= htmlspecialchars($message) ?></div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            
            <div class="info-box">
                ℹ️ System automatycznie sprawdzi czy jest wystarczająco towaru przed wydaniem.
            </div>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label for="produkt_id">Produkt *</label>
                    <select id="produkt_id" name="produkt_id" required>
                        <option value="">-- Wybierz produkt --</option>
                        <?php foreach ($produkty as $p): ?>
                            <option value="<?= $p['id'] ?>">
                                <?= htmlspecialchars($p['kod']) ?> - 
                                <?= htmlspecialchars($p['nazwa']) ?> 
                                (dostępne: <?= $p['stan_aktualny'] ?> szt.)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="ilosc">Ilość do wydania *</label>
                    <input 
                        type="number" 
                        id="ilosc" 
                        name="ilosc" 
                        min="1" 
                        required
                        placeholder="np. 10"
                    >
                </div>
                
                <div class="form-group">
                    <label for="odbiorca">Odbiorca (imię i nazwisko) *</label>
                    <input 
                        type="text" 
                        id="odbiorca" 
                        name="odbiorca" 
                        required
                        placeholder="np. Jan Kowalski"
                    >
                </div>
                
                <div class="form-group">
                    <label for="uwagi">Uwagi (opcjonalnie)</label>
                    <textarea 
                        id="uwagi" 
                        name="uwagi" 
                        rows="3"
                        placeholder="np. Wydanie na budowę A"
                    ></textarea>
                </div>
                
                <button type="submit" class="btn btn-primary">Wydaj towar</button>
                <a href="lista.php" class="btn btn-secondary">Anuluj</a>
            </form>
        <?php endif; ?>
    </div>
</body>
</html>
