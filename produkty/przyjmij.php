<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
magazyn_require_login();

$message = '';
$error = '';
$produkty = [];

// Liste der auszuwählenden Produkte abrufen
try {
    $db = getConnection();
    $stmt = $db->query("SELECT id, nazwa, kod, stan_aktualny FROM produkty ORDER BY nazwa");
    $produkty = $stmt->fetchAll();
} catch (PDOException $e) {
    die("Fehler: " . $e->getMessage());
}

// Formularverarbeitung
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    $produkt_id = (int)($_POST['produkt_id'] ?? 0);
    $ilosc = (int)($_POST['ilosc'] ?? 0);
    $uwagi = trim($_POST['uwagi'] ?? '');
    
    // Validierung
    if ($produkt_id <= 0) {
        $error = 'Produkt auswählen';
    } elseif ($ilosc <= 0) {
        $error = 'Menge muss größer als 0 sein';
    } else {
        try {
            $db = getConnection();
            
            // WICHTIG: Transaktion starten
            // Transaktion = Entweder alles wird ausgeführt oder nichts
            $db->beginTransaction();
            
            // ID des angemeldeten Benutzers abrufen
            $user = magazyn_get_user();

            // SCHRITT 1: Datensatz zur Tabelle przyjecia hinzufügen
            $sql = "INSERT INTO przyjecia (produkt_id, uzytkownik_id, ilosc, uwagi) 
                    VALUES (:produkt_id, :uzytkownik_id, :ilosc, :uwagi)";
            $stmt = $db->prepare($sql);
            $stmt->execute([
                ':produkt_id' => $produkt_id,
                ':uzytkownik_id' => $user['id'],
                ':ilosc' => $ilosc,
                ':uwagi' => $uwagi
            ]);
            
            // SCHRITT 2: Aktuellen Bestand des Produkts aktualisieren
            $sql = "UPDATE produkty 
                    SET stan_aktualny = stan_aktualny + :ilosc 
                    WHERE id = :produkt_id";
            $stmt = $db->prepare($sql);
            $stmt->execute([
                ':ilosc' => $ilosc,
                ':produkt_id' => $produkt_id
            ]);
            
            // Transaktion bestätigen
            $db->commit();
            
            $message = "{$ilosc} Stk. wurden im Lager aufgenommen!";
            
            // Produktliste aktualisieren (umbestand neu anzuzeigen)
            $stmt = $db->query("SELECT id, nazwa, kod, stan_aktualny FROM produkty ORDER BY nazwa");
            $produkty = $stmt->fetchAll();
            
        } catch (PDOException $e) {
            // Transaktion zurückrollen, falls etwas schiefgelaufen ist
            $db->rollBack();
            $error = "Fehler beim Wareneingang: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Wareneingang - Lager</title>
    <link rel="stylesheet" href="../style.css">
</head>
<body>
    <?php include '../includes/nav.php'; ?>
    <div class="container">
        <h1>Wareneingang im Lager</h1>
        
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
                    <option value="">-- Produkt auswählen --</option>
                    <?php foreach ($produkty as $p): ?>
                        <option value="<?= $p['id'] ?>">
                            <?= htmlspecialchars($p['kod']) ?> - 
                            <?= htmlspecialchars($p['nazwa']) ?> 
                            (aktuell: <?= $p['stan_aktualny'] ?> Stk.)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label for="ilosc">Menge der eingehenden Waren *</label>
                <input 
                    type="number" 
                    id="ilosc" 
                    name="ilosc" 
                    min="1" 
                    required
                    placeholder="z.B. 50"
                >
            </div>
            
            <div class="form-group">
                <label for="uwagi">Bemerkungen (optional)</label>
                <textarea 
                    id="uwagi" 
                    name="uwagi" 
                    rows="3"
                    placeholder="z.B. Lieferung von Kowalski"
                ></textarea>
            </div>
            
            <button type="submit" class="btn btn-primary">Ware aufnehmen</button>
            <a href="lista.php" class="btn btn-secondary">Abbrechen</a>
        </form>
    </div>
</body>
</html>
