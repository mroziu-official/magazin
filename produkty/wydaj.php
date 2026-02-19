<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
magazyn_require_login();
$message = '';
$error = '';
$produkty = [];

// Produkte mit verfügbarem Bestand abrufen
try {
    $db = getConnection();
    // Wir rufen nur Produkte ab, deren Bestand > 0 ist
    $stmt = $db->query("SELECT id, nazwa, kod, stan_aktualny 
                        FROM produkty 
                        WHERE stan_aktualny > 0 
                        ORDER BY nazwa");
    $produkty = $stmt->fetchAll();
} catch (PDOException $e) {
    die("Fehler: " . $e->getMessage());
}

// Formularverarbeitung
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    $produkt_id = (int)($_POST['produkt_id'] ?? 0);
    $ilosc = (int)($_POST['ilosc'] ?? 0);
    $odbiorca = trim($_POST['odbiorca'] ?? '');
    $uwagi = trim($_POST['uwagi'] ?? '');
    
    // Basisvalidierung
    if ($produkt_id <= 0) {
        $error = 'Produkt auswählen';
    } elseif ($ilosc <= 0) {
        $error = 'Menge muss größer als 0 sein';
    } elseif (empty($odbiorca)) {
        $error = 'Empfänger angeben (Vorname und Nachname des Mitarbeiters)';
    } else {
        try {
            $db = getConnection();
            
            // SCHRITT 1: Prüfen, ob genügend Ware vorhanden ist
            $sql = "SELECT stan_aktualny, nazwa, kod FROM produkty WHERE id = :id";
            $stmt = $db->prepare($sql);
            $stmt->execute([':id' => $produkt_id]);
            $produkt = $stmt->fetch();
            
            if (!$produkt) {
                $error = 'Produkt existiert nicht';
            } elseif ($produkt['stan_aktualny'] < $ilosc) {
                // NICHT GENÜGEND MENGE!
                $error = "Unzureichende Menge! Nur {$produkt['stan_aktualny']} Stk. auf Lager. 
                         ({$produkt['kod']} - {$produkt['nazwa']})";
            } else {
                // Genug vorhanden - Ausgabe durchführen
                
                $db->beginTransaction();
                
                // ID des angemeldeten Benutzers abrufen
                $user = magazyn_get_user();

                // SCHRITT 2: Zur Tabelle wydania hinzufügen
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
                
                // SCHRITT 3: Aktuellen Bestand verringern
                $sql = "UPDATE produkty 
                        SET stan_aktualny = stan_aktualny - :ilosc 
                        WHERE id = :produkt_id";
                $stmt = $db->prepare($sql);
                $stmt->execute([
                    ':ilosc' => $ilosc,
                    ':produkt_id' => $produkt_id
                ]);
                
                $db->commit();
                
                $message = "{$ilosc} Stk. ausgegeben an: {$odbiorca}";
                
                // Produktliste aktualisieren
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
            $error = "Fehler beim Warenausgang: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Warenausgang - Lager</title>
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
        <h1>Warenausgang aus dem Lager</h1>
        
        <?php if (empty($produkty)): ?>
            <div class="alert alert-error">
                Keine Produkte zur Ausgabe! Alle Produkte haben einen Bestand von 0.
                <br><a href="przyjmij.php">Ware im Lager aufnehmen</a>
            </div>
        <?php else: ?>
            
            <?php if ($message): ?>
                <div class="alert alert-success"><?= htmlspecialchars($message) ?></div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            
            <div class="info-box">
                ℹ️ Das System prüft vor der Ausgabe automatisch, ob genügend Ware vorhanden ist.
            </div>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label for="produkt_id">Produkt *</label>
                    <select id="produkt_id" name="produkt_id" required>
                        <option value="">-- Produkt auswählen --</option>
                        <?php foreach ($produkty as $p): ?>
                            <option value="<?= $p['id'] ?>">
                                <?= htmlspecialchars($p['kod']) ?> - 
                                <?= htmlspecialchars($p['nazwa']) ?> 
                                (verfügbar: <?= $p['stan_aktualny'] ?> Stk.)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="ilosc">Ausgabemenge *</label>
                    <input 
                        type="number" 
                        id="ilosc" 
                        name="ilosc" 
                        min="1" 
                        required
                        placeholder="z.B. 10"
                    >
                </div>
                
                <div class="form-group">
                    <label for="odbiorca">Empfänger (Vorname und Nachname) *</label>
                    <input 
                        type="text" 
                        id="odbiorca" 
                        name="odbiorca" 
                        required
                        placeholder="z.B. Jan Kowalski"
                    >
                </div>
                
                <div class="form-group">
                    <label for="uwagi">Bemerkungen (optional)</label>
                    <textarea 
                        id="uwagi" 
                        name="uwagi" 
                        rows="3"
                        placeholder="z.B. Ausgabe für Baustelle A"
                    ></textarea>
                </div>
                
                <button type="submit" class="btn btn-primary">Ware ausgeben</button>
                <a href="lista.php" class="btn btn-secondary">Abbrechen</a>
            </form>
        <?php endif; ?>
    </div>
</body>
</html>
