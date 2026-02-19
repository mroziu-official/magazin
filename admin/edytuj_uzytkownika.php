<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
magazyn_require_admin();

$message = '';
$error = '';
$uzytkownik = null;

// ID aus der URL abrufen
$id = (int)($_GET['id'] ?? 0);

if ($id <= 0) {
    header('Location: uzytkownicy.php');
    exit;
}

try {
    $db = getConnection();
    
    // Benutzerdaten abrufen
    $sql = "SELECT * FROM uzytkownicy WHERE id = :id";
    $stmt = $db->prepare($sql);
    $stmt->execute([':id' => $id]);
    $uzytkownik = $stmt->fetch();
    
    if (!$uzytkownik) {
        header('Location: uzytkownicy.php?error=Benutzer existiert nicht');
        exit;
    }
    
} catch (PDOException $e) {
    die("Fehler: " . $e->getMessage());
}

// Formularverarbeitung
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $imie = trim($_POST['imie'] ?? '');
    $nazwisko = trim($_POST['nazwisko'] ?? '');
    $rola = $_POST['rola'] ?? 'pracownik';
    $nowe_haslo = trim($_POST['nowe_haslo'] ?? '');
    $nowe_haslo_powtorz = trim($_POST['nowe_haslo_powtorz'] ?? '');
    
    // Validierung
    if (empty($imie)) {
        $error = 'Vorname ist erforderlich';
    } elseif (empty($nazwisko)) {
        $error = 'Nachname ist erforderlich';
    } elseif (!in_array($rola, ['admin', 'pracownik'])) {
        $error = 'Ungültige Rolle';
    } elseif (!empty($nowe_haslo) && strlen($nowe_haslo) < 6) {
        $error = 'Neues Passwort muss mindestens 6 Zeichen lang sein';
    } elseif ($nowe_haslo !== $nowe_haslo_powtorz) {
        $error = 'Neue Passwörter sind nicht identisch';
    } else {
        try {
            $db = getConnection();
            
            if (!empty($nowe_haslo)) {
                // Passwort ändern
                $haslo_hash = password_hash($nowe_haslo, PASSWORD_DEFAULT);
                
                $sql = "UPDATE uzytkownicy 
                        SET imie = :imie, nazwisko = :nazwisko, rola = :rola, haslo = :haslo
                        WHERE id = :id";
                
                $stmt = $db->prepare($sql);
                $stmt->execute([
                    ':imie' => $imie,
                    ':nazwisko' => $nazwisko,
                    ':rola' => $rola,
                    ':haslo' => $haslo_hash,
                    ':id' => $id
                ]);
            } else {
                // Ohne Passwortänderung
                $sql = "UPDATE uzytkownicy 
                        SET imie = :imie, nazwisko = :nazwisko, rola = :rola
                        WHERE id = :id";
                
                $stmt = $db->prepare($sql);
                $stmt->execute([
                    ':imie' => $imie,
                    ':nazwisko' => $nazwisko,
                    ':rola' => $rola,
                    ':id' => $id
                ]);
            }
            
            header('Location: uzytkownicy.php?success=Benutzerdaten wurden aktualisiert');
            exit;
            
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
    <title>Benutzer bearbeiten - Lager</title>
    <link rel="stylesheet" href="../style.css">
</head>
<body>
    <?php include '../includes/nav.php'; ?>
    
    <div class="container">
        <h1>✏️ Benutzer bearbeiten</h1>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        
        <div class="info-box">
            <strong>Benutzername:</strong> <?= htmlspecialchars($uzytkownik['login']) ?> (kann nicht geändert werden)
        </div>
        
        <form method="POST" action="">
            <div class="form-group">
                <label for="imie">Vorname *</label>
                <input 
                    type="text" 
                    id="imie" 
                    name="imie" 
                    required
                    value="<?= htmlspecialchars($_POST['imie'] ?? $uzytkownik['imie']) ?>"
                >
            </div>
            
            <div class="form-group">
                <label for="nazwisko">Nachname *</label>
                <input 
                    type="text" 
                    id="nazwisko" 
                    name="nazwisko" 
                    required
                    value="<?= htmlspecialchars($_POST['nazwisko'] ?? $uzytkownik['nazwisko']) ?>"
                >
            </div>
            
            <div class="form-group">
                <label for="rola">Rolle *</label>
                <select id="rola" name="rola" required>
                    <option value="pracownik" <?= ($uzytkownik['rola'] === 'pracownik') ? 'selected' : '' ?>>
                        Mitarbeiter
                    </option>
                    <option value="admin" <?= ($uzytkownik['rola'] === 'admin') ? 'selected' : '' ?>>
                        Administrator
                    </option>
                </select>
            </div>
            
            <hr style="margin: 30px 0;">
            
            <h3>Passwort ändern (optional)</h3>
            <p style="color: #666; font-size: 14px;">Leer lassen, wenn Sie das Passwort nicht ändern möchten</p>
            
            <div class="form-group">
                <label for="nowe_haslo">Neues Passwort (min. 6 Zeichen)</label>
                <input 
                    type="password" 
                    id="nowe_haslo" 
                    name="nowe_haslo"
                    minlength="6"
                    placeholder="Leer lassen, um nicht zu ändern"
                >
            </div>
            
            <div class="form-group">
                <label for="nowe_haslo_powtorz">Neues Passwort wiederholen</label>
                <input 
                    type="password" 
                    id="nowe_haslo_powtorz" 
                    name="nowe_haslo_powtorz"
                    minlength="6"
                    placeholder="Leer lassen, um nicht zu ändern"
                >
            </div>
            
            <button type="submit" class="btn btn-primary">Änderungen speichern</button>
            <a href="uzytkownicy.php" class="btn btn-secondary">Abbrechen</a>
        </form>
    </div>
</body>
</html>
