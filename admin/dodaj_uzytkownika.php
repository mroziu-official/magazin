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
    
    // Walidacja
    if (empty($login)) {
        $error = 'Login jest wymagany';
    } elseif (strlen($login) < 3) {
        $error = 'Login musi mieć co najmniej 3 znaki';
    } elseif (empty($haslo)) {
        $error = 'Hasło jest wymagane';
    } elseif (strlen($haslo) < 6) {
        $error = 'Hasło musi mieć co najmniej 6 znaków';
    } elseif ($haslo !== $haslo_powtorz) {
        $error = 'Hasła nie są identyczne';
    } elseif (empty($imie)) {
        $error = 'Imię jest wymagane';
    } elseif (empty($nazwisko)) {
        $error = 'Nazwisko jest wymagane';
    } elseif (!in_array($rola, ['admin', 'pracownik'])) {
        $error = 'Nieprawidłowa rola';
    } else {
        try {
            $db = getConnection();
            
            // Sprawdź czy login już istnieje
            $sql = "SELECT COUNT(*) FROM uzytkownicy WHERE login = :login";
            $stmt = $db->prepare($sql);
            $stmt->execute([':login' => $login]);
            
            if ($stmt->fetchColumn() > 0) {
                $error = "Login '$login' jest już zajęty";
            } else {
                // Zahashuj hasło
                $haslo_hash = password_hash($haslo, PASSWORD_DEFAULT);
                
                // Dodaj użytkownika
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
                
                header('Location: uzytkownicy.php?success=Użytkownik został dodany');
                exit;
            }
            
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
    <title>Dodaj użytkownika - Magazyn</title>
    <link rel="stylesheet" href="../style.css">
</head>
<body>
    <?php include '../includes/nav.php'; ?>
    
    <div class="container">
        <h1>➕ Dodaj nowego użytkownika</h1>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        
        <form method="POST" action="">
            <div class="form-group">
                <label for="login">Login * (min. 3 znaki)</label>
                <input 
                    type="text" 
                    id="login" 
                    name="login" 
                    required
                    minlength="3"
                    value="<?= htmlspecialchars($_POST['login'] ?? '') ?>"
                    placeholder="np. jkowalski"
                >
            </div>
            
            <div class="form-group">
                <label for="haslo">Hasło * (min. 6 znaków)</label>
                <input 
                    type="password" 
                    id="haslo" 
                    name="haslo" 
                    required
                    minlength="6"
                    placeholder="Wpisz hasło"
                >
            </div>
            
            <div class="form-group">
                <label for="haslo_powtorz">Powtórz hasło *</label>
                <input 
                    type="password" 
                    id="haslo_powtorz" 
                    name="haslo_powtorz" 
                    required
                    minlength="6"
                    placeholder="Wpisz hasło ponownie"
                >
            </div>
            
            <div class="form-group">
                <label for="imie">Imię *</label>
                <input 
                    type="text" 
                    id="imie" 
                    name="imie" 
                    required
                    value="<?= htmlspecialchars($_POST['imie'] ?? '') ?>"
                    placeholder="np. Jan"
                >
            </div>
            
            <div class="form-group">
                <label for="nazwisko">Nazwisko *</label>
                <input 
                    type="text" 
                    id="nazwisko" 
                    name="nazwisko" 
                    required
                    value="<?= htmlspecialchars($_POST['nazwisko'] ?? '') ?>"
                    placeholder="np. Kowalski"
                >
            </div>
            
            <div class="form-group">
                <label for="rola">Rola *</label>
                <select id="rola" name="rola" required>
                    <option value="pracownik" <?= ($_POST['rola'] ?? '') === 'pracownik' ? 'selected' : '' ?>>
                        Pracownik (standardowy dostęp)
                    </option>
                    <option value="admin" <?= ($_POST['rola'] ?? '') === 'admin' ? 'selected' : '' ?>>
                        Administrator (pełny dostęp)
                    </option>
                </select>
            </div>
            
            <div class="info-box">
                ℹ️ <strong>Różnice między rolami:</strong><br>
                • <strong>Pracownik</strong> - może dodawać produkty, przyjmować i wydawać towar<br>
                • <strong>Administrator</strong> - może wszystko + zarządzanie użytkownikami
            </div>
            
            <button type="submit" class="btn btn-primary">Dodaj użytkownika</button>
            <a href="uzytkownicy.php" class="btn btn-secondary">Anuluj</a>
        </form>
    </div>
</body>
</html>