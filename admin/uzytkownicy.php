<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
magazyn_require_admin(); // ← Tylko admin ma dostęp!

$message = $_GET['success'] ?? '';
$error = $_GET['error'] ?? '';

try {
    $db = getConnection();
    
    // Pobierz wszystkich użytkowników
    $sql = "SELECT u.*, 
            COUNT(DISTINCT p.id) as liczba_przyjec,
            COUNT(DISTINCT w.id) as liczba_wydan
            FROM uzytkownicy u
            LEFT JOIN przyjecia p ON u.id = p.uzytkownik_id
            LEFT JOIN wydania w ON u.id = w.uzytkownik_id
            GROUP BY u.id
            ORDER BY u.utworzono DESC";
    
    $uzytkownicy = $db->query($sql)->fetchAll();
    
} catch (PDOException $e) {
    die("Błąd: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Zarządzanie użytkownikami - Magazyn</title>
    <link rel="stylesheet" href="../style.css">
    <style>
        .user-card {
            background: white;
            padding: 20px;
            margin-bottom: 15px;
            border-radius: 8px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .user-info {
            flex: 1;
        }
        
        .user-name {
            font-size: 18px;
            font-weight: bold;
            color: #333;
            margin-bottom: 5px;
        }
        
        .user-details {
            font-size: 14px;
            color: #666;
        }
        
        .user-stats {
            display: flex;
            gap: 20px;
            margin-top: 10px;
        }
        
        .stat {
            font-size: 13px;
            color: #999;
        }
        
        .stat strong {
            color: #4CAF50;
        }
        
        .user-actions {
            display: flex;
            gap: 10px;
        }
        
        .role-badge {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: bold;
            margin-left: 10px;
        }
        
        .role-badge.admin {
            background: #f44336;
            color: white;
        }
        
        .role-badge.pracownik {
            background: #2196F3;
            color: white;
        }
        
        .status-badge {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: bold;
            margin-left: 10px;
        }
        
        .status-badge.aktywny {
            background: #4CAF50;
            color: white;
        }
        
        .status-badge.nieaktywny {
            background: #999;
            color: white;
        }
        
        .btn-small {
            padding: 6px 12px;
            font-size: 13px;
        }
        
        .btn-danger {
            background: #f44336;
            color: white;
        }
        
        .btn-danger:hover {
            background: #d32f2f;
        }
        
        .btn-warning {
            background: #ff9800;
            color: white;
        }
        
        .btn-warning:hover {
            background: #f57c00;
        }
    </style>
</head>
<body>
    <?php include '../includes/nav.php'; ?>
    
    <div class="container" style="max-width: 1000px;">
        <h1>👥 Zarządzanie użytkownikami</h1>
        
        <?php if ($message): ?>
            <div class="alert alert-success"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        
        <div style="margin-bottom: 20px;">
            <a href="dodaj_uzytkownika.php" class="btn btn-primary">➕ Dodaj nowego użytkownika</a>
        </div>
        
        <p><strong>Liczba użytkowników:</strong> <?= count($uzytkownicy) ?></p>
        
        <?php foreach ($uzytkownicy as $u): ?>
            <div class="user-card">
                <div class="user-info">
                    <div class="user-name">
                        <?= htmlspecialchars($u['imie'] . ' ' . $u['nazwisko']) ?>
                        <span class="role-badge <?= $u['rola'] ?>">
                            <?= strtoupper($u['rola']) ?>
                        </span>
                        <span class="status-badge <?= $u['aktywny'] ? 'aktywny' : 'nieaktywny' ?>">
                            <?= $u['aktywny'] ? 'AKTYWNY' : 'ZABLOKOWANY' ?>
                        </span>
                    </div>
                    
                    <div class="user-details">
                        <strong>Login:</strong> <?= htmlspecialchars($u['login']) ?>
                        | <strong>Utworzono:</strong> <?= date('Y-m-d H:i', strtotime($u['utworzono'])) ?>
                    </div>
                    
                    <div class="user-stats">
                        <span class="stat">Przyjęć: <strong><?= $u['liczba_przyjec'] ?></strong></span>
                        <span class="stat">Wydań: <strong><?= $u['liczba_wydan'] ?></strong></span>
                    </div>
                </div>
                
                <div class="user-actions">
                    <a href="edytuj_uzytkownika.php?id=<?= $u['id'] ?>" class="btn btn-secondary btn-small">
                        ✏️ Edytuj
                    </a>
                    
                    <?php if ($u['aktywny']): ?>
                        <a href="zablokuj_uzytkownika.php?id=<?= $u['id'] ?>" 
                           class="btn btn-warning btn-small"
                           onclick="return confirm('Czy na pewno zablokować użytkownika <?= htmlspecialchars($u['login']) ?>?')">
                            🔒 Zablokuj
                        </a>
                    <?php else: ?>
                        <a href="odblokuj_uzytkownika.php?id=<?= $u['id'] ?>" 
                           class="btn btn-primary btn-small">
                            🔓 Odblokuj
                        </a>
                    <?php endif; ?>
                    
                    <?php if ($u['liczba_przyjec'] == 0 && $u['liczba_wydan'] == 0): ?>
                        <a href="usun_uzytkownika.php?id=<?= $u['id'] ?>" 
                           class="btn btn-danger btn-small"
                           onclick="return confirm('Czy na pewno USUNĄĆ użytkownika <?= htmlspecialchars($u['login']) ?>? Tej operacji nie można cofnąć!')">
                            🗑️ Usuń
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
        
        <div style="margin-top: 30px; text-align: center;">
            <a href="../" class="btn btn-secondary">← Powrót do dashboardu</a>
        </div>
    </div>
</body>
</html>