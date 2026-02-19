<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
magazyn_require_admin();

$message = '';
$error = '';
$uzytkownik = null;

// Pobierz ID z URL
$id = (int)($_GET['id'] ?? 0);

if ($id <= 0) {
    header('Location: uzytkownicy.php');
    exit;
}

try {
    $db = getConnection();
    
    // Pobierz dane użytkownika
    $sql = "SELECT * FROM uzytkownicy WHERE id = :id";
    $stmt = $db->prepare($sql);
    $stmt->execute([':id' => $id]);
    $uzytkownik = $stmt->fetch();
    
    if (!$uzytkownik) {
        header('Location: uzytkownicy.php?error=Użytkownik nie istnieje');
        exit;
    }
    
} catch (PDOException $e) {
    die("Błąd: " . $e->getMessage());
}

// Obsługa formularza
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $imie = trim($_POST['imie'] ?? '');
    $nazwisko = trim($_POST['nazwisko'] ?? '');
    $rola = $_POST['rola'] ?? 'pracownik';
    $nowe_haslo = trim($_POST['nowe_haslo'] ?? '');
    $nowe_haslo_powtorz = trim($_POST['nowe_haslo_powtorz'] ?? '');
    
    // Walidacja
    if (empty($imie)) {
        $error = 'Imię jest wymagane';
    } elseif (empty($nazwisko)) {
        $error = 'Nazwisko jest wymagane';
    } elseif (!in_array($rola, ['admin', 'pracownik'])) {
        $error = 'Nieprawidłowa rola';
    } elseif (!empty($nowe_haslo) && strlen($nowe_haslo) < 6) {
        $error = 'Nowe hasło musi mieć co najmniej 6 znaków';
    } elseif ($nowe_haslo !== $nowe_haslo_powtorz) {
        $error = 'Nowe hasła nie są identyczne';
    } else {
        try {
            $db = getConnection();
            
            if (!empty($nowe_haslo)) {
                // Zmień hasło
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
                // Bez zmiany hasła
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
            
            header('Location: uzytkownicy.php?success=Dane użytkownika zostały zaktualizowane');
            exit;
            
        } catch (PDOException $e) {
            $error = 'Błąd zapisu: ' . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edytuj użytkownika - Magazyn</title>
    <link rel="stylesheet" href="../style.css">
</head>
<body>
    <?php include '../includes/nav.php'; ?>
    
    <div class="container">
        <h1>✏️ Edytuj użytkownika</h1>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        
        <div class="info-box">
            <strong>Login:</strong> <?= htmlspecialchars($uzytkownik['login']) ?> (nie można zmienić)
        </div>
        
        <form method="POST" action="">
            <div class="form-group">
                <label for="imie">Imię *</label>
                <input 
                    type="text" 
                    id="imie" 
                    name="imie" 
                    required
                    value="<?= htmlspecialchars($_POST['imie'] ?? $uzytkownik['imie']) ?>"
                >
            </div>
            
            <div class="form-group">
                <label for="nazwisko">Nazwisko *</label>
                <input 
                    type="text" 
                    id="nazwisko" 
                    name="nazwisko" 
                    required
                    value="<?= htmlspecialchars($_POST['nazwisko'] ?? $uzytkownik['nazwisko']) ?>"
                >
            </div>
            
            <div class="form-group">
                <label for="rola">Rola *</label>
                <select id="rola" name="rola" required>
                    <option value="pracownik" <?= ($uzytkownik['rola'] === 'pracownik') ? 'selected' : '' ?>>
                        Pracownik
                    </option>
                    <option value="admin" <?= ($uzytkownik['rola'] === 'admin') ? 'selected' : '' ?>>
                        Administrator
                    </option>
                </select>
            </div>
            
            <hr style="margin: 30px 0;">
            
            <h3>Zmiana hasła (opcjonalnie)</h3>
            <p style="color: #666; font-size: 14px;">Pozostaw puste jeśli nie chcesz zmieniać hasła</p>
            
            <div class="form-group">
                <label for="nowe_haslo">Nowe hasło (min. 6 znaków)</label>
                <input 
                    type="password" 
                    id="nowe_haslo" 
                    name="nowe_haslo"
                    minlength="6"
                    placeholder="Zostaw puste aby nie zmieniać"
                >
            </div>
            
            <div class="form-group">
                <label for="nowe_haslo_powtorz">Powtórz nowe hasło</label>
                <input 
                    type="password" 
                    id="nowe_haslo_powtorz" 
                    name="nowe_haslo_powtorz"
                    minlength="6"
                    placeholder="Zostaw puste aby nie zmieniać"
                >
            </div>
            
            <button type="submit" class="btn btn-primary">Zapisz zmiany</button>
            <a href="uzytkownicy.php" class="btn btn-secondary">Anuluj</a>
        </form>
    </div>
</body>
</html>