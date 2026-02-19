<?php
// Zawsze na początku - łączenie plików
require_once '../config/database.php';
require_once '../includes/auth.php';
magazyn_require_login();

// Zmienne do komunikatów
$message = '';
$error = '';

// Sprawdzamy czy formularz został wysłany
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // KROK 1: Odbieramy dane z formularza
    $nazwa = trim($_POST['nazwa'] ?? '');  // trim() usuwa spacje z brzegów
    $kod = trim($_POST['kod'] ?? '');
    $stan_minimalny = (int)($_POST['stan_minimalny'] ?? 10);  // Rzutowanie na int
    $stan_aktualny = (int)($_POST['stan_aktualny'] ?? 0);
    
    // KROK 2: Walidacja danych
    if (empty($nazwa)) {
        $error = 'Nazwa produktu jest wymagana';
    } elseif (empty($kod)) {
        $error = 'Kod produktu jest wymagany';
    } elseif ($stan_minimalny < 0) {
        $error = 'Stan minimalny nie może być ujemny';
    } elseif ($stan_aktualny < 0) {
        $error = 'Stan aktualny nie może być ujemny';
    } else {
        // KROK 3: Zapis do bazy
        try {
            $db = getConnection();
            
            // Prepared statement - CHRONIĄ przed SQL Injection!
            $sql = "INSERT INTO produkty (nazwa, kod, stan_minimalny, stan_aktualny) 
                    VALUES (:nazwa, :kod, :stan_minimalny, :stan_aktualny)";
            
            $stmt = $db->prepare($sql);
            
            // Bindowanie parametrów - każdy :parametr dostaje wartość
            $stmt->execute([
                ':nazwa' => $nazwa,
                ':kod' => $kod,
                ':stan_minimalny' => $stan_minimalny,
                ':stan_aktualny' => $stan_aktualny
            ]);
            
            $message = "Produkt '{$nazwa}' został dodany!";
            
            // Czyszczenie formularza po sukcesie
            $nazwa = $kod = '';
            $stan_minimalny = 10;
            $stan_aktualny = 0;
            
        } catch (PDOException $e) {
            // Jeśli kod się powtarza (UNIQUE), PDO rzuci wyjątek
            if ($e->getCode() == 23000) {  // 23000 = naruszenie UNIQUE
                $error = "Produkt o kodzie '{$kod}' już istnieje!";
            } else {
                $error = "Błąd zapisu: " . $e->getMessage();
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dodaj produkt - Magazyn</title>
    <link rel="stylesheet" href="../style.css">
</head>
<body>
    <?php include '../includes/nav.php'; ?>
    
    <div class="container">
        <h1>Dodaj nowy produkt</h1>
        
        <!-- Wyświetlanie komunikatów -->
        <?php if ($message): ?>
            <div class="alert alert-success"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        
        <!-- Formularz -->
        <form method="POST" action="">
            <div class="form-group">
                <label for="nazwa">Nazwa produktu *</label>
                <input 
                    type="text" 
                    id="nazwa" 
                    name="nazwa" 
                    value="<?= htmlspecialchars($nazwa ?? '') ?>"
                    required
                    placeholder="np. Rękawiczki robocze M"
                >
            </div>
            
            <div class="form-group">
                <label for="kod">Kod produktu *</label>
                <input 
                    type="text" 
                    id="kod" 
                    name="kod" 
                    value="<?= htmlspecialchars($kod ?? '') ?>"
                    required
                    placeholder="np. REK-M"
                >
            </div>
            
            <div class="form-group">
                <label for="stan_minimalny">Stan minimalny (próg ostrzeżenia)</label>
                <input 
                    type="number" 
                    id="stan_minimalny" 
                    name="stan_minimalny" 
                    value="<?= $stan_minimalny ?? 10 ?>"
                    min="0"
                >
            </div>
            
            <div class="form-group">
                <label for="stan_aktualny">Stan początkowy</label>
                <input 
                    type="number" 
                    id="stan_aktualny" 
                    name="stan_aktualny" 
                    value="<?= $stan_aktualny ?? 0 ?>"
                    min="0"
                >
            </div>
            
            <button type="submit" class="btn btn-primary">Dodaj produkt</button>
            <a href="lista.php" class="btn btn-secondary">Anuluj</a>
        </form>
    </div>
</body>
</html>