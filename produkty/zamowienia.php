<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
magazyn_require_login();

$podpowiedzi = [];
$wszystkie_produkty = [];

try {
    $db = getConnection();
    
    // Alle Produkte abrufen
    $stmt = $db->query("SELECT * FROM produkty ORDER BY nazwa");
    $wszystkie_produkty = $stmt->fetchAll();
    
    // Für jedes Produkt die Historie analysieren
    foreach ($wszystkie_produkty as $produkt) {
        $produkt_id = $produkt['id'];
        
        // Ausgaben der letzten 30 Tage zählen
        $sql = "SELECT COUNT(*) as liczba_wydan, 
                       COALESCE(SUM(ilosc), 0) as suma_wydana,
                       COALESCE(AVG(ilosc), 0) as srednia_wydanie
                FROM wydania 
                WHERE produkt_id = :id 
                AND data_wydania >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
        
        $stmt = $db->prepare($sql);
        $stmt->execute([':id' => $produkt_id]);
        $statystyki = $stmt->fetch();
        
        // ENTSCHEIDUNGSLOGIK - muss bestellt werden?
        $stan_aktualny = $produkt['stan_aktualny'];
        $stan_minimalny = $produkt['stan_minimalny'];
        $suma_wydana = $statystyki['suma_wydana'];
        $liczba_wydan = $statystyki['liczba_wydan'];
        
        // Durchschnittlichen täglichen Verbrauch berechnen
        $zuzycie_dzienne = $suma_wydana / 30; // im Durchschnitt wie viel pro Tag
        
        // Berechnen, für wie viele Tage der aktuelle Bestand reicht
        if ($zuzycie_dzienne > 0) {
            $dni_do_wyczerpania = $stan_aktualny / $zuzycie_dzienne;
        } else {
            $dni_do_wyczerpania = 999; // Produkt wird nicht verwendet
        }
        
        // ENTSCHEIDUNG: Bestellung vorschlagen?
        $czy_zamowic = false;
        $priorytet = 0;
        $powod = '';
        $sugerowana_ilosc = 0;
        
        if ($stan_aktualny == 0) {
            // KRITISCH - nicht auf Lager
            $czy_zamowic = true;
            $priorytet = 3; // am höchsten
            $powod = 'NICHT AUF LAGER';
            $sugerowana_ilosc = max($stan_minimalny * 2, $suma_wydana); // 2x Minimum oder Summe des letzten Monats
            
        } elseif ($stan_aktualny <= $stan_minimalny) {
            // WARNUNG - unter Minimum
            $czy_zamowic = true;
            $priorytet = 2;
            $powod = 'Bestand unter Minimum';
            $sugerowana_ilosc = ($stan_minimalny * 2) - $stan_aktualny; // Auf 2x Minimum auffüllen
            
        } elseif ($zuzycie_dzienne > 0 && $dni_do_wyczerpania <= 14) {
            // PROGNOSE - reicht für weniger als 2 Wochen
            $czy_zamowic = true;
            $priorytet = 1;
            $powod = sprintf('Reicht nur für %.0f Tage (bei aktuellem Verbrauch)', $dni_do_wyczerpania);
            $sugerowana_ilosc = ceil($zuzycie_dzienne * 30); // Für einen Monat bestellen
        }
        
        if ($czy_zamowic) {
            $podpowiedzi[] = [
                'produkt' => $produkt,
                'priorytet' => $priorytet,
                'powod' => $powod,
                'sugerowana_ilosc' => (int)$sugerowana_ilosc,
                'statystyki' => $statystyki,
                'zuzycie_dzienne' => $zuzycie_dzienne,
                'dni_do_wyczerpania' => $dni_do_wyczerpania
            ];
        }
    }
    
    // Nach Priorität sortieren (höchste zuerst)
    usort($podpowiedzi, function($a, $b) {
        return $b['priorytet'] - $a['priorytet'];
    });
    
} catch (PDOException $e) {
    die("Fehler: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bestellvorschläge - Lager</title>
    <link rel="stylesheet" href="../style.css">
    <style>
        .suggestion-card {
            background: white;
            padding: 20px;
            margin-bottom: 15px;
            border-radius: 8px;
            border-left: 5px solid #999;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        
        .suggestion-card.priority-3 {
            border-left-color: #f44336;
            background: #ffebee;
        }
        
        .suggestion-card.priority-2 {
            border-left-color: #ff9800;
            background: #fff3e0;
        }
        
        .suggestion-card.priority-1 {
            border-left-color: #2196F3;
            background: #e3f2fd;
        }
        
        .suggestion-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }
        
        .suggestion-title {
            font-size: 18px;
            font-weight: bold;
            color: #333;
        }
        
        .priority-badge {
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
            color: white;
        }
        
        .priority-badge.p3 {
            background: #f44336;
        }
        
        .priority-badge.p2 {
            background: #ff9800;
        }
        
        .priority-badge.p1 {
            background: #2196F3;
        }
        
        .suggestion-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 15px;
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px solid #ddd;
        }
        
        .detail-item {
            display: flex;
            flex-direction: column;
        }
        
        .detail-label {
            font-size: 12px;
            color: #666;
            margin-bottom: 5px;
        }
        
        .detail-value {
            font-size: 16px;
            font-weight: bold;
            color: #333;
        }
        
        .order-suggestion {
            background: #4CAF50;
            color: white;
            padding: 15px;
            border-radius: 4px;
            margin-top: 15px;
            font-size: 16px;
            text-align: center;
        }
        
        .no-suggestions {
            text-align: center;
            padding: 60px 20px;
            color: #999;
        }
        
        .no-suggestions h2 {
            color: #4CAF50;
            margin-bottom: 10px;
        }
        
        .ai-explanation {
            background: #f5f5f5;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 30px;
            border-left: 4px solid #4CAF50;
        }
        
        .ai-explanation h3 {
            color: #4CAF50;
            margin-bottom: 10px;
        }
        
        .ai-explanation ul {
            margin-left: 20px;
            line-height: 1.8;
        }
    </style>
</head>
<body>
    <?php include '../includes/nav.php'; ?>
    
    <div class="container" style="max-width: 1000px;">
        <h1>🤖 Intelligente Bestellvorschläge (KI)</h1>
        
        <div class="ai-explanation">
            <h3>📊 Wie funktioniert das KI-System?</h3>
            <p>Das System analysiert die Ausgabehistorie der <strong>letzten 30 Tage</strong> und prognostiziert den künftigen Bedarf:</p>
            <ul>
                <li><strong>Berechnet den durchschnittlichen täglichen Verbrauch</strong> jedes Produkts</li>
                <li><strong>Prognostiziert, für wie viele Tage es reicht</strong> mit dem aktuellen Lagerbestand</li>
                <li><strong>Erkennt 3 Prioritätsstufen:</strong>
                    <ul>
                        <li>🔴 <strong>KRITISCH</strong> - nicht auf Lager</li>
                        <li>🟠 <strong>WARNUNG</strong> - Bestand unter Minimum</li>
                        <li>🔵 <strong>INFORMATION</strong> - reicht für weniger als 14 Tage</li>
                    </ul>
                </li>
                <li><strong>Schlägt die optimale Bestellmenge vor</strong> basierend auf der Verbrauchsgeschwindigkeit</li>
            </ul>
        </div>
        
        <?php if (empty($podpowiedzi)): ?>
            <div class="no-suggestions">
                <h2>✅ Alles in Ordnung!</h2>
                <p>Alle Produkte haben ausreichende Lagerbestände.</p>
                <p>Momentan besteht kein Bestellbedarf.</p>
                <p style="margin-top: 20px; color: #666;">
                    Das System hat <strong><?= count($wszystkie_produkty) ?></strong> Produkte analysiert.
                </p>
            </div>
        <?php else: ?>
            <p style="background: #fff3cd; padding: 15px; border-radius: 4px; border-left: 4px solid #ff9800;">
                ⚠️ <strong><?= count($podpowiedzi) ?> Produkte gefunden, die Aufmerksamkeit erfordern</strong>
                (von <?= count($wszystkie_produkty) ?> analysierten)
            </p>
            
            <?php foreach ($podpowiedzi as $s): ?>
                <div class="suggestion-card priority-<?= $s['priorytet'] ?>">
                    <div class="suggestion-header">
                        <div class="suggestion-title">
                            <?= htmlspecialchars($s['produkt']['kod']) ?> - 
                            <?= htmlspecialchars($s['produkt']['nazwa']) ?>
                        </div>
                        <span class="priority-badge p<?= $s['priorytet'] ?>">
                            <?php
                            switch($s['priorytet']) {
                                case 3: echo 'KRITISCH'; break;
                                case 2: echo 'WARNUNG'; break;
                                case 1: echo 'INFORMATION'; break;
                            }
                            ?>
                        </span>
                    </div>
                    
                    <div style="font-size: 14px; color: #666; margin-bottom: 10px;">
                        <strong>Grund:</strong> <?= htmlspecialchars($s['powod']) ?>
                    </div>
                    
                    <div class="suggestion-details">
                        <div class="detail-item">
                            <span class="detail-label">Aktueller Bestand</span>
                            <span class="detail-value"><?= $s['produkt']['stan_aktualny'] ?> Stk.</span>
                        </div>
                        
                        <div class="detail-item">
                            <span class="detail-label">Mindestbestand</span>
                            <span class="detail-value"><?= $s['produkt']['stan_minimalny'] ?> Stk.</span>
                        </div>
                        
                        <div class="detail-item">
                            <span class="detail-label">In den letzten 30 Tagen ausgegeben</span>
                            <span class="detail-value"><?= $s['statystyki']['suma_wydana'] ?> Stk.</span>
                        </div>
                        
                        <div class="detail-item">
                            <span class="detail-label">Anzahl der Ausgaben (30 Tage)</span>
                            <span class="detail-value"><?= $s['statystyki']['liczba_wydan'] ?> Vorgänge</span>
                        </div>
                        
                        <div class="detail-item">
                            <span class="detail-label">Durchschnittlicher täglicher Verbrauch</span>
                            <span class="detail-value"><?= number_format($s['zuzycie_dzienne'], 1) ?> Stk./Tag</span>
                        </div>
                        
                        <?php if ($s['zuzycie_dzienne'] > 0 && $s['dni_do_wyczerpania'] < 999): ?>
                        <div class="detail-item">
                            <span class="detail-label">Reicht für</span>
                            <span class="detail-value" style="color: <?= $s['dni_do_wyczerpania'] <= 7 ? '#f44336' : ($s['dni_do_wyczerpania'] <= 14 ? '#ff9800' : '#4CAF50') ?>">
                                <?= number_format($s['dni_do_wyczerpania'], 0) ?> Tage
                            </span>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="order-suggestion">
                        💡 <strong>Vorgeschlagene Bestellmenge: <?= $s['sugerowana_ilosc'] ?> Stk.</strong>
                        <?php if ($s['zuzycie_dzienne'] > 0): ?>
                            <br><small>(Vorrat für ~<?= ceil($s['sugerowana_ilosc'] / $s['zuzycie_dzienne']) ?> Tage bei aktuellem Verbrauch)</small>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
        
        <div style="margin-top: 30px; text-align: center;">
            <a href="../" class="btn btn-secondary">← Zurück zum Dashboard</a>
        </div>
    </div>
</body>
</html>
