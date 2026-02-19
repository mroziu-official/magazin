<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
magazyn_require_admin(); // ← Nur Admin hat Zugriff!

$message = $_GET['success'] ?? '';
$error = $_GET['error'] ?? '';

try {
    $db = getConnection();
    
    // Alle Benutzer abrufen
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
    die("Fehler: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Benutzerverwaltung - Lager</title>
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
        <h1>👥 Benutzerverwaltung</h1>
        
        <?php if ($message): ?>
            <div class="alert alert-success"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        
        <div style="margin-bottom: 20px;">
            <a href="dodaj_uzytkownika.php" class="btn btn-primary">➕ Neuen Benutzer hinzufügen</a>
        </div>
        
        <p><strong>Anzahl der Benutzer:</strong> <?= count($uzytkownicy) ?></p>
        
        <?php foreach ($uzytkownicy as $u): ?>
            <div class="user-card">
                <div class="user-info">
                    <div class="user-name">
                        <?= htmlspecialchars($u['imie'] . ' ' . $u['nazwisko']) ?>
                        <span class="role-badge <?= $u['rola'] ?>">
                            <?= strtoupper($u['rola'] === 'admin' ? 'ADMIN' : 'MITARBEITER') ?>
                        </span>
                        <span class="status-badge <?= $u['aktywny'] ? 'aktywny' : 'nieaktywny' ?>">
                            <?= $u['aktywny'] ? 'AKTIV' : 'GESPERRT' ?>
                        </span>
                    </div>
                    
                    <div class="user-details">
                        <strong>Benutzername:</strong> <?= htmlspecialchars($u['login']) ?>
                        | <strong>Erstellt am:</strong> <?= date('d.m.Y H:i', strtotime($u['utworzono'])) ?>
                    </div>
                    
                    <div class="user-stats">
                        <span class="stat">Eingänge: <strong><?= $u['liczba_przyjec'] ?></strong></span>
                        <span class="stat">Ausgaben: <strong><?= $u['liczba_wydan'] ?></strong></span>
                    </div>
                </div>
                
                <div class="user-actions">
                    <a href="edytuj_uzytkownika.php?id=<?= $u['id'] ?>" class="btn btn-secondary btn-small">
                        ✏️ Bearbeiten
                    </a>
                    
                    <?php if ($u['aktywny']): ?>
                        <a href="zablokuj_uzytkownika.php?id=<?= $u['id'] ?>" 
                           class="btn btn-warning btn-small"
                           onclick="return confirm('Benutzer <?= htmlspecialchars($u['login']) ?> wirklich sperren?')">
                            🔒 Sperren
                        </a>
                    <?php else: ?>
                        <a href="odblokuj_uzytkownika.php?id=<?= $u['id'] ?>" 
                           class="btn btn-primary btn-small">
                            🔓 Entsperren
                        </a>
                    <?php endif; ?>
                    
                    <?php if ($u['liczba_przyjec'] == 0 && $u['liczba_wydan'] == 0): ?>
                        <a href="usun_uzytkownika.php?id=<?= $u['id'] ?>" 
                           class="btn btn-danger btn-small"
                           onclick="return confirm('Benutzer <?= htmlspecialchars($u['login']) ?> wirklich LÖSCHEN? Dieser Vorgang kann nicht rückgängig gemacht werden!')">
                            🗑️ Löschen
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
        
        <div style="margin-top: 30px; text-align: center;">
            <a href="../" class="btn btn-secondary">← Zurück zum Dashboard</a>
        </div>
    </div>
</body>
</html>
