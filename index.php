<?php
require_once 'config/database.php';
require_once 'includes/auth.php';
magazyn_require_login();

try {
    $db = getConnection();
    
    // Statistiken
    $stats = [
    'produkty_lacznie' => $db->query("SELECT COUNT(*) FROM produkty")->fetchColumn(),
    'produkty_na_wyczerpaniu' => $db->query("SELECT COUNT(*) FROM produkty WHERE stan_aktualny <= stan_minimalny")->fetchColumn(),
    'produkty_brak' => $db->query("SELECT COUNT(*) FROM produkty WHERE stan_aktualny = 0")->fetchColumn(),
    'liczba_przyjec' => $db->query("SELECT COUNT(*) FROM przyjecia")->fetchColumn(),
    'liczba_wydan' => $db->query("SELECT COUNT(*) FROM wydania")->fetchColumn(),
    ];
    
    // Produkte, die nachgefüllt werden müssen (Bestand <= Minimum)
    $sql = "SELECT id, kod, nazwa, stan_aktualny, stan_minimalny 
            FROM produkty 
            WHERE stan_aktualny <= stan_minimalny 
            ORDER BY stan_aktualny ASC";
    $produkty_alerty = $db->query($sql)->fetchAll();
    
    // Letzte Operationen (5 neueste Eingänge und Ausgänge)
    $sql = "SELECT 'przyjecie' as typ, 
               p.nazwa, 
               pr.ilosc, 
               pr.data_przyjecia as data, 
               pr.uwagi,
               CONCAT(u.imie, ' ', u.nazwisko) as kto
        FROM przyjecia pr
        JOIN produkty p ON pr.produkt_id = p.id
        LEFT JOIN uzytkownicy u ON pr.uzytkownik_id = u.id
        ORDER BY pr.data_przyjecia DESC
        LIMIT 5";
$ostatnie_przyjecia = $db->query($sql)->fetchAll();
    
    $sql = "SELECT 'wydanie' as typ, 
               p.nazwa, 
               w.ilosc, 
               w.odbiorca, 
               w.data_wydania as data, 
               w.uwagi,
               CONCAT(u.imie, ' ', u.nazwisko) as kto
        FROM wydania w
        JOIN produkty p ON w.produkt_id = p.id
        LEFT JOIN uzytkownicy u ON w.uzytkownik_id = u.id
        ORDER BY w.data_wydania DESC
        LIMIT 5";
$ostatnie_wydania = $db->query($sql)->fetchAll();
    
} catch (PDOException $e) {
    die("Fehler: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lagersystem - Dashboard</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .dashboard {
            max-width: 1200px;
            margin: 0 auto;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            text-align: center;
        }
        
        .stat-card h3 {
            margin: 0 0 10px 0;
            color: #666;
            font-size: 14px;
            text-transform: uppercase;
        }
        
        .stat-card .number {
            font-size: 36px;
            font-weight: bold;
            color: #333;
        }
        
        .stat-card.warning .number {
            color: #ff9800;
        }
        
        .stat-card.danger .number {
            color: #f44336;
        }
        
        .stat-card.success .number {
            color: #4CAF50;
        }
        
        .section {
            background: white;
            padding: 25px;
            border-radius: 8px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        
        .section h2 {
            margin: 0 0 20px 0;
            color: #333;
            border-bottom: 2px solid #4CAF50;
            padding-bottom: 10px;
        }
        
        .alert-item {
            padding: 15px;
            margin-bottom: 10px;
            border-left: 4px solid #ff9800;
            background: #fff3cd;
            border-radius: 4px;
        }
        
        .alert-item.critical {
            border-left-color: #f44336;
            background: #ffebee;
        }
        
        .activity-item {
            padding: 12px;
            border-bottom: 1px solid #eee;
        }
        
        .activity-item:last-child {
            border-bottom: none;
        }
        
        .badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 3px;
            font-size: 12px;
            font-weight: bold;
            margin-right: 8px;
        }
        
        .badge-in {
            background: #d4edda;
            color: #155724;
        }
        
        .badge-out {
            background: #f8d7da;
            color: #721c24;
        }
        
        .quick-actions {
            display: flex;
            gap: 10px;
            margin-bottom: 30px;
        }
    </style>
</head>
<body>
    <?php include 'includes/nav.php'; ?>
    <div class="dashboard">
        <h1>🏭 Lagersystem - Dashboard</h1>
        
        <!-- Schnellaktionen -->
        <div class="quick-actions">
            <a href="produkty/lista.php" class="btn btn-primary">📦 Produktliste</a>
            <a href="produkty/dodaj.php" class="btn btn-primary">➕ Produkt hinzufügen</a>
            <a href="produkty/przyjmij.php" class="btn btn-primary">📥 Wareneingang</a>
            <a href="produkty/wydaj.php" class="btn btn-primary">📤 Warenausgang</a>
        </div>
        
        <!-- Statistiken -->
        <div class="stats-grid">
            <div class="stat-card">
                <h3>Produkte im System</h3>
                <div class="number"><?= $stats['produkty_lacznie'] ?></div>
            </div>
            
            <div class="stat-card warning">
                <h3>Wenig Bestand</h3>
                <div class="number"><?= $stats['produkty_na_wyczerpaniu'] ?></div>
            </div>
            
            <div class="stat-card danger">
                <h3>Nicht auf Lager</h3>
                <div class="number"><?= $stats['produkty_brak'] ?></div>
            </div>
            
            <div class="stat-card success">
                <h3>Wareneingänge (Vorgänge)</h3>
                
             <div class="number"><?= $stats['liczba_przyjec'] ?></div>
            </div>

<div class="stat-card">
    <h3>Warenausgänge (Vorgänge)</h3>
    <div class="number"><?= $stats['liczba_wydan'] ?></div>
</div>
        </div>
        
        <!-- Alerts bei niedrigem Lagerbestand -->
        <?php if (!empty($produkty_alerty)): ?>
        <div class="section">
            <h2>⚠️ Produkte, die Aufmerksamkeit erfordern</h2>
            <?php foreach ($produkty_alerty as $p): ?>
                <div class="alert-item <?= $p['stan_aktualny'] == 0 ? 'critical' : '' ?>">
                    <strong><?= htmlspecialchars($p['kod']) ?> - <?= htmlspecialchars($p['nazwa']) ?></strong>
                    <br>
                    Bestand: <strong><?= $p['stan_aktualny'] ?> Stk.</strong> 
                    (Minimum: <?= $p['stan_minimalny'] ?> Stk.)
                    
                    <?php if ($p['stan_aktualny'] == 0): ?>
                        <span style="color: #f44336; font-weight: bold;">- NICHT AUF LAGER!</span>
                    <?php else: ?>
                        <span style="color: #ff9800;">- Niedriger Lagerbestand</span>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
        
        <!-- Letzte Wareneingänge -->
        <div class="section">
            <h2>📥 Letzte Wareneingänge</h2>
            <?php if (empty($ostatnie_przyjecia)): ?>
                <p style="color: #999;">Keine Wareneingänge im System</p>
            <?php else: ?>
                <?php foreach ($ostatnie_przyjecia as $op): ?>
    <div class="activity-item">
        <span class="badge badge-in">EINGANG</span>
        <strong><?= htmlspecialchars($op['nazwa']) ?></strong> 
        - <?= $op['ilosc'] ?> Stk.
        <br>
        <small style="color: #666;">
            <?= date('Y-m-d H:i', strtotime($op['data'])) ?>
            <?php if ($op['kto']): ?>
                | 👤 <?= htmlspecialchars($op['kto']) ?>
            <?php endif; ?>
            <?php if ($op['uwagi']): ?>
                | 📝 <?= htmlspecialchars($op['uwagi']) ?>
            <?php endif; ?>
        </small>
    </div>
<?php endforeach; ?>
            <?php endif; ?>
        </div>
        
        <!-- Letzte Warenausgänge -->
        <div class="section">
            <h2>📤 Letzte Warenausgänge</h2>
            <?php if (empty($ostatnie_wydania)): ?>
                <p style="color: #999;">Keine Warenausgänge im System</p>
            <?php else: ?>
                <?php foreach ($ostatnie_wydania as $ow): ?>
    <div class="activity-item">
        <span class="badge badge-out">AUSGANG</span>
        <strong><?= htmlspecialchars($ow['nazwa']) ?></strong> 
        - <?= $ow['ilosc'] ?> Stk. 
        → <?= htmlspecialchars($ow['odbiorca']) ?>
        <br>
        <small style="color: #666;">
            <?= date('Y-m-d H:i', strtotime($ow['data'])) ?>
            <?php if ($ow['kto']): ?>
                | 👤 <?= htmlspecialchars($ow['kto']) ?>
            <?php endif; ?>
            <?php if ($ow['uwagi']): ?>
                | 📝 <?= htmlspecialchars($ow['uwagi']) ?>
            <?php endif; ?>
        </small>
    </div>
<?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
