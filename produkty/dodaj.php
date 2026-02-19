<?php
// Immer am Anfang - Dateien einbinden
require_once '../config/database.php';
require_once '../includes/auth.php';
magazyn_require_login();

// Variablen für Nachrichten
$message = '';
$error = '';

// Überprüfen, ob das Formular gesendet wurde
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // SCHRITT 1: Daten aus dem Formular empfangen
    $nazwa = trim($_POST['nazwa'] ?? '');  // trim() entfernt Leerzeichen an den Rändern
    $kod = trim($_POST['kod'] ?? '');
    $stan_minimalny = (int)($_POST['stan_minimalny'] ?? 10);  // Umwandlung in int
    $stan_aktualny = (int)($_POST['stan_aktualny'] ?? 0);
    
    // SCHRITT 2: Datenvalidierung
    if (empty($nazwa)) {
        $error = 'Produktname ist erforderlich';
    } elseif (empty($kod)) {
        $error = 'Produktcode ist erforderlich';
    } elseif ($stan_minimalny < 0) {
        $error = 'Mindestbestand darf nicht negativ sein';
    } elseif ($stan_aktualny < 0) {
        $error = 'Aktueller Bestand darf nicht negativ sein';
    } else {
        // SCHRITT 3: In die Datenbank speichern
        try {
            $db = getConnection();
            
            // Prepared statement - SCHÜTZT vor SQL Injection!
            $sql = "INSERT INTO produkty (nazwa, kod, stan_minimalny, stan_aktualny) 
                    VALUES (:nazwa, :kod, :stan_minimalny, :stan_aktualny)";
            
            $stmt = $db->prepare($sql);
            
            // Parameter binden - jeder :parameter erhält einen Wert
            $stmt->execute([
                ':nazwa' => $nazwa,
                ':kod' => $kod,
                ':stan_minimalny' => $stan_minimalny,
                ':stan_aktualny' => $stan_aktualny
            ]);
            
            $message = "Produkt '{$nazwa}' wurde hinzugefügt!";
            
            // Formular nach Erfolg leeren
            $nazwa = $kod = '';
            $stan_minimalny = 10;
            $stan_aktualny = 0;
            
        } catch (PDOException $e) {
            // Wenn der Code doppelt vorhanden ist (UNIQUE), löst PDO eine Ausnahme aus
            if ($e->getCode() == 23000) {  // 23000 = UNIQUE-Verletzung
                $error = "Produkt mit Code '{$kod}' existiert bereits!";
            } else {
                $error = "Fehler beim Speichern: " . $e->getMessage();
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Produkt hinzufügen - Lager</title>
    <link rel="stylesheet" href="../style.css">
</head>
<body>
    <?php include '../includes/nav.php'; ?>
    
    <div class="container">
        <h1>Neues Produkt hinzufügen</h1>
        
        <!-- Anzeige von Nachrichten -->
        <?php if ($message): ?>
            <div class="alert alert-success"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        
        <!-- Formular -->
        <form method="POST" action="">
            <div class="form-group">
                <label for="nazwa">Produktname *</label>
                <input 
                    type="text" 
                    id="nazwa" 
                    name="nazwa" 
                    value="<?= htmlspecialchars($nazwa ?? '') ?>"
                    required
                    placeholder="z.B. Arbeitshandschuhe M"
                >
            </div>
            
            <div class="form-group">
                <label for="kod">Produktcode *</label>
                <input 
                    type="text" 
                    id="kod" 
                    name="kod" 
                    value="<?= htmlspecialchars($kod ?? '') ?>"
                    required
                    placeholder="z.B. HAN-M"
                >
            </div>
            
            <div class="form-group">
                <label for="stan_minimalny">Mindestbestand (Warnschwelle)</label>
                <input 
                    type="number" 
                    id="stan_minimalny" 
                    name="stan_minimalny" 
                    value="<?= $stan_minimalny ?? 10 ?>"
                    min="0"
                >
            </div>
            
            <div class="form-group">
                <label for="stan_aktualny">Anfangsbestand</label>
                <input 
                    type="number" 
                    id="stan_aktualny" 
                    name="stan_aktualny" 
                    value="<?= $stan_aktualny ?? 0 ?>"
                    min="0"
                >
            </div>
            
            <button type="submit" class="btn btn-primary">Produkt hinzufügen</button>
            <a href="lista.php" class="btn btn-secondary">Abbrechen</a>
        </form>
    </div>
</body>
</html>
