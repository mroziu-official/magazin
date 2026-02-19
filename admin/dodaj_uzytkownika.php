<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
magazyn_require_admin();

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = trim($_POST['login'] ?? '');
    $haslo = trim($_POST['haslo'] ?? '');
    $haslo_powtorz = trim($_POST['haslo_powtorz'] ?? '');
    $imie = trim($_POST['imie'] ?? '');
    $nazwisko = trim($_POST['nazwisko'] ?? '');
    $rola = $_POST['rola'] ?? 'pracownik';
    
    // Validierung
    if (empty($login)) {
        $error = 'Benutzername ist erforderlich';
    } elseif (strlen($login) < 3) {
        $error = 'Benutzername muss mindestens 3 Zeichen lang sein';
    } elseif (empty($haslo)) {
        $error = 'Passwort ist erforderlich';
    } elseif (strlen($haslo) < 6) {
        $error = 'Passwort muss mindestens 6 Zeichen lang sein';
    } elseif ($haslo !== $haslo_powtorz) {
        $error = 'Passwörter sind nicht identisch';
    } elseif (empty($imie)) {
        $error = 'Vorname ist erforderlich';
    } elseif (empty($nazwisko)) {
        $error = 'Nachname ist erforderlich';
    } elseif (!in_array($rola, ['admin', 'pracownik'])) {
        $error = 'Ungültige Rolle';
    } else {
        try {
            $db = getConnection();
            
            // Prüfen, ob Benutzername bereits existiert
            $sql = "SELECT COUNT(*) FROM uzytkownicy WHERE login = :login";
            $stmt = $db->prepare($sql);
            $stmt->execute([':login' => $login]);
            
            if ($stmt->fetchColumn() > 0) {
                $error = "Benutzername '$login' ist bereits vergeben";
            } else {
                // Passwort hashen
                $haslo_hash = password_hash($haslo, PASSWORD_DEFAULT);
                
                // Benutzer hinzufügen
                $sql = "INSERT INTO uzytkownicy (login, haslo, imie, nazwisko, rola) 
                        VALUES (:login, :haslo, :imie, :nazwisko, :rola)";
                
                $stmt = $db->prepare($sql);
                $stmt->execute([
                    ':login' => $login,
                    ':haslo' => $haslo_hash,
                    ':imie' => $imie,
                    ':nazwisko' => $nazwisko,
                    ':rola' => $rola
                ]);
                
                header('Location: uzytkownicy.php?success=Benutzer wurde hinzugefügt');
                exit;
            }
            
        } catch (PDOException $e) {
            $error = 'Fehler beim Speichern: ' . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Benutzer hinzufügen - Lager</title>
    <link rel="stylesheet" href="../style.css">
</head>
<body>
    <?php include '../includes/nav.php'; ?>
    
    <div class="container">
        <h1>➕ Neuen Benutzer hinzufügen</h1>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        
        <form method="POST" action="">
            <div class="form-group">
                <label for="login">Benutzername * (min. 3 Zeichen)</label>
                <input 
                    type="text" 
                    id="login" 
                    name="login" 
                    required
                    minlength="3"
                    value="<?= htmlspecialchars($_POST['login'] ?? '') ?>"
                    placeholder="z.B. jschmidt"
                >
            </div>
            
            <div class="form-group">
                <label for="haslo">Passwort * (min. 6 Zeichen)</label>
                <input 
                    type="password" 
                    id="haslo" 
                    name="haslo" 
                    required
                    minlength="6"
                    placeholder="Passwort eingeben"
                >
            </div>
            
            <div class="form-group">
                <label for="haslo_powtorz">Passwort wiederholen *</label>
                <input 
                    type="password" 
                    id="haslo_powtorz" 
                    name="haslo_powtorz" 
                    required
                    minlength="6"
                    placeholder="Passwort erneut eingeben"
                >
            </div>
            
            <div class="form-group">
                <label for="imie">Vorname *</label>
                <input 
                    type="text" 
                    id="imie" 
                    name="imie" 
                    required
                    value="<?= htmlspecialchars($_POST['imie'] ?? '') ?>"
                    placeholder="z.B. Hans"
                >
            </div>
            
            <div class="form-group">
                <label for="nazwisko">Nachname *</label>
                <input 
                    type="text" 
                    id="nazwisko" 
                    name="nazwisko" 
                    required
                    value="<?= htmlspecialchars($_POST['nazwisko'] ?? '') ?>"
                    placeholder="z.B. Schmidt"
                >
            </div>
            
            <div class="form-group">
                <label for="rola">Rolle *</label>
                <select id="rola" name="rola" required>
                    <option value="pracownik" <?= ($_POST['rola'] ?? '') === 'pracownik' ? 'selected' : '' ?>>
                        Mitarbeiter (Standardzugriff)
                    </option>
                    <option value="admin" <?= ($_POST['rola'] ?? '') === 'admin' ? 'selected' : '' ?>>
                        Administrator (Vollzugriff)
                    </option>
                </select>
            </div>
            
            <div class="info-box">
                ℹ️ <strong>Unterschiede zwischen den Rollen:</strong><br>
                • <strong>Mitarbeiter</strong> - kann Produkte hinzufügen, Waren aufnehmen und ausgeben<br>
                • <strong>Administrator</strong> - kann alles + Benutzerverwaltung
            </div>
            
            <button type="submit" class="btn btn-primary">Benutzer hinzufügen</button>
            <a href="uzytkownicy.php" class="btn btn-secondary">Abbrechen</a>
        </form>
    </div>
</body>
</html>
