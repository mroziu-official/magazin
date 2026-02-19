<?php
require_once 'config/database.php';
require_once 'includes/auth.php';

// Wenn bereits eingeloggt - zum Dashboard weiterleiten
if (magazyn_is_logged_in()) {
    header('Location: /');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = trim($_POST['login'] ?? '');
    $haslo = trim($_POST['haslo'] ?? '');
    
    if (empty($login) || empty($haslo)) {
        $error = 'Benutzername und Passwort eingeben';
    } else {
        try {
            $db = getConnection();
            
            // Benutzer nach Benutzernamen suchen
            $sql = "SELECT * FROM uzytkownicy WHERE login = :login AND aktywny = 1";
            $stmt = $db->prepare($sql);
            $stmt->execute([':login' => $login]);
            $uzytkownik = $stmt->fetch();
            
            // Überprüfen, ob Benutzer existiert und Passwort korrekt ist
            if ($uzytkownik && password_verify($haslo, $uzytkownik['haslo'])) {
                // ERFOLG - einloggen
                magazyn_login_user($uzytkownik);
                header('Location: /');
                exit;
            } else {
                $error = 'Ungültiger Benutzername oder Passwort';
            }
            
        } catch (PDOException $e) {
            $error = 'Anmeldefeler: ' . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Anmeldung - Lagersystem</title>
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
            <h1>🏭 Lagersystem</h1>
            <p>Bitte melden Sie sich an</p>
        </div>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        
        <form method="POST" action="" class="login-form">
            <div class="form-group">
                <label for="login">Benutzername</label>
                <input 
                    type="text" 
                    id="login" 
                    name="login" 
                    required 
                    autofocus
                    placeholder="Benutzernamen eingeben"
                >
            </div>
            
            <div class="form-group">
                <label for="haslo">Passwort</label>
                <input 
                    type="password" 
                    id="haslo" 
                    name="haslo" 
                    required
                    placeholder="Passwort eingeben"
                >
            </div>
            
            <button type="submit" class="btn btn-primary">Anmelden</button>
        </form>
        
    </div>
</body>
</html>
