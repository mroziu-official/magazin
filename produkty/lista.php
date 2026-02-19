<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
magazyn_require_login();

// Pobierz wszystkie produkty z bazy
try {
    $db = getConnection();
    
    // Prosty SELECT - pobierz wszystko z tabeli produkty
    $sql = "SELECT * FROM produkty ORDER BY nazwa ASC";
    $stmt = $db->query($sql);
    $produkty = $stmt->fetchAll();
    
} catch (PDOException $e) {
    die("Błąd pobierania danych: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lista produktów - Magazyn</title>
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
        <h1>Lista produktów w magazynie</h1>
        
        <a href="dodaj.php" class="btn btn-primary">+ Dodaj nowy produkt</a>
        
        <?php if (empty($produkty)): ?>
            <p>Brak produktów w magazynie. Dodaj pierwszy produkt!</p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>Kod</th>
                        <th>Nazwa</th>
                        <th>Stan aktualny</th>
                        <th>Stan minimalny</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($produkty as $produkt): ?>
                        <tr>
                            <td><?= htmlspecialchars($produkt['kod']) ?></td>
                            <td><?= htmlspecialchars($produkt['nazwa']) ?></td>
                            <td><?= $produkt['stan_aktualny'] ?> szt.</td>
                            <td><?= $produkt['stan_minimalny'] ?> szt.</td>
                            <td>
                                <?php
                                // Logika ostrzeżeń
                                if ($produkt['stan_aktualny'] == 0) {
                                    echo '<span class="danger">⚠️ BRAK W MAGAZYNIE</span>';
                                } elseif ($produkt['stan_aktualny'] <= $produkt['stan_minimalny']) {
                                    echo '<span class="warning">⚠️ Niski stan</span>';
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
