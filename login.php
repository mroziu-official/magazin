<?php
require_once 'config/database.php';
require_once 'includes/auth.php';

// Jeśli już zalogowany - przekieruj do dashboardu
if (magazyn_is_logged_in()) {
    header('Location: /');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = trim($_POST['login'] ?? '');
    $haslo = trim($_POST['haslo'] ?? '');
    
    if (empty($login) || empty($haslo)) {
        $error = 'Podaj login i hasło';
    } else {
        try {
            $db = getConnection();
            
            // Znajdź użytkownika po loginie
            $sql = "SELECT * FROM uzytkownicy WHERE login = :login AND aktywny = 1";
            $stmt = $db->prepare($sql);
            $stmt->execute([':login' => $login]);
            $uzytkownik = $stmt->fetch();
            
            // Sprawdź czy użytkownik istnieje i hasło się zgadza
            if ($uzytkownik && password_verify($haslo, $uzytkownik['haslo'])) {
                // SUKCES - zaloguj
                magazyn_login_user($uzytkownik);
                header('Location: /');
                exit;
            } else {
                $error = 'Nieprawidłowy login lub hasło';
            }
            
        } catch (PDOException $e) {
            $error = 'Błąd logowania: ' . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Logowanie - System Magazynowy</title>
    <link rel="stylesheet" href="style.css">
    <style>
        body {
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        
        .login-container {
            background: white;
            padding: 40px;
            border-radius: 10px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.2);
            max-width: 400px;
            width: 100%;
        }
        
        .login-header {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .login-header h1 {
            color: #333;
            font-size: 28px;
            margin-bottom: 10px;
        }
        
        .login-header p {
            color: #666;
            font-size: 14px;
        }
        
        .login-form .form-group {
            margin-bottom: 20px;
        }
        
        .login-form input {
            width: 100%;
            padding: 12px;
            font-size: 16px;
        }
        
        .login-form .btn {
            width: 100%;
            padding: 12px;
            font-size: 16px;
            margin: 0;
        }
        
        .login-info {
            margin-top: 30px;
            padding: 15px;
            background: #e3f2fd;
            border-radius: 5px;
            font-size: 13px;
            color: #1976D2;
        }
        
        .login-info strong {
            display: block;
            margin-bottom: 5px;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-header">
            <h1>🏭 System Magazynowy</h1>
            <p>Zaloguj się aby kontynuować</p>
        </div>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        
        <form method="POST" action="" class="login-form">
            <div class="form-group">
                <label for="login">Login</label>
                <input 
                    type="text" 
                    id="login" 
                    name="login" 
                    required 
                    autofocus
                    placeholder="Wpisz swój login"
                >
            </div>
            
            <div class="form-group">
                <label for="haslo">Hasło</label>
                <input 
                    type="password" 
                    id="haslo" 
                    name="haslo" 
                    required
                    placeholder="Wpisz swoje hasło"
                >
            </div>
            
            <button type="submit" class="btn btn-primary">Zaloguj się</button>
        </form>
        
    </div>
</body>
</html>