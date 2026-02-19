<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
magazyn_require_login();

// Alle Produkte aus der Datenbank abrufen
try {
    $db = getConnection();
    
    // Einfaches SELECT - alles aus der Tabelle produkty abrufen
    $sql = "SELECT * FROM produkty ORDER BY nazwa ASC";
    $stmt = $db->query($sql);
    $produkty = $stmt->fetchAll();
    
} catch (PDOException $e) {
    die("Fehler beim Abrufen der Daten: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Produktliste - Lager</title>
    <link rel="stylesheet" href="../style.css">
    <style>
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        th {
            background-color: #4CAF50;
            color: white;
        }
        tr:hover {
            background-color: #f5f5f5;
        }
        .warning {
            color: #ff9800;
            font-weight: bold;
        }
        .danger {
            color: #f44336;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <?php include '../includes/nav.php'; ?>
    
    <div class="container" style="max-width: 1000px;">
        <h1>Produktliste im Lager</h1>
        
        <a href="dodaj.php" class="btn btn-primary">+ Neues Produkt hinzufügen</a>
        
        <?php if (empty($produkty)): ?>
            <p>Keine Produkte im Lager. Fügen Sie Ihr erstes Produkt hinzu!</p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Name</th>
                        <th>Aktueller Bestand</th>
                        <th>Mindestbestand</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($produkty as $produkt): ?>
                        <tr>
                            <td><?= htmlspecialchars($produkt['kod']) ?></td>
                            <td><?= htmlspecialchars($produkt['nazwa']) ?></td>
                            <td><?= $produkt['stan_aktualny'] ?> Stk.</td>
                            <td><?= $produkt['stan_minimalny'] ?> Stk.</td>
                            <td>
                                <?php
                                // Warnlogik
                                if ($produkt['stan_aktualny'] == 0) {
                                    echo '<span class="danger">⚠️ NICHT AUF LAGER</span>';
                                } elseif ($produkt['stan_aktualny'] <= $produkt['stan_minimalny']) {
                                    echo '<span class="warning">⚠️ Niedriger Lagerbestand</span>';
                                } else {
                                    echo '<span style="color: green;">✓ OK</span>';
                                }
                                ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</body>
</html>
