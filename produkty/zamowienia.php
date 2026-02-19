<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
magazyn_require_login();

$podpowiedzi = [];
$wszystkie_produkty = [];

try {
    $db = getConnection();
    
    // Pobierz wszystkie produkty
    $stmt = $db->query("SELECT * FROM produkty ORDER BY nazwa");
    $wszystkie_produkty = $stmt->fetchAll();
    
    // Dla każdego produktu analizuj historię
    foreach ($wszystkie_produkty as $produkt) {
        $produkt_id = $produkt['id'];
        
        // Policz wydania z ostatnich 30 dni
        $sql = "SELECT COUNT(*) as liczba_wydan, 
                       COALESCE(SUM(ilosc), 0) as suma_wydana,
                       COALESCE(AVG(ilosc), 0) as srednia_wydanie
                FROM wydania 
                WHERE produkt_id = :id 
                AND data_wydania >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
        
        $stmt = $db->prepare($sql);
        $stmt->execute([':id' => $produkt_id]);
        $statystyki = $stmt->fetch();
        
        // LOGIKA DECYZYJNA - czy trzeba zamówić?
        $stan_aktualny = $produkt['stan_aktualny'];
        $stan_minimalny = $produkt['stan_minimalny'];
        $suma_wydana = $statystyki['suma_wydana'];
        $liczba_wydan = $statystyki['liczba_wydan'];
        
        // Oblicz średnie dzienne zużycie
        $zuzycie_dzienne = $suma_wydana / 30; // średnio ile dziennie
        
        // Oblicz na ile dni starczy obecny stan
        if ($zuzycie_dzienne > 0) {
            $dni_do_wyczerpania = $stan_aktualny / $zuzycie_dzienne;
        } else {
            $dni_do_wyczerpania = 999; // Produkt nie jest używany
        }
        
        // DECYZJA: Czy podpowiedzieć zamówienie?
        $czy_zamowic = false;
        $priorytet = 0;
        $powod = '';
        $sugerowana_ilosc = 0;
        
        if ($stan_aktualny == 0) {
            // KRYTYCZNE - brak w magazynie
            $czy_zamowic = true;
            $priorytet = 3; // najwyższy
            $powod = 'BRAK W MAGAZYNIE';
            $sugerowana_ilosc = max($stan_minimalny * 2, $suma_wydana); // 2x minimum lub suma z ostatniego miesiąca
            
        } elseif ($stan_aktualny <= $stan_minimalny) {
            // OSTRZEŻENIE - poniżej minimum
            $czy_zamowic = true;
            $priorytet = 2;
            $powod = 'Stan poniżej minimum';
            $sugerowana_ilosc = ($stan_minimalny * 2) - $stan_aktualny; // Uzupełnij do 2x minimum
            
        } elseif ($zuzycie_dzienne > 0 && $dni_do_wyczerpania <= 14) {
            // PROGNOZA - starczy na mniej niż 2 tygodnie
            $czy_zamowic = true;
            $priorytet = 1;
            $powod = sprintf('Starczy tylko na %.0f dni (przy obecnym zużyciu)', $dni_do_wyczerpania);
            $sugerowana_ilosc = ceil($zuzycie_dzienne * 30); // Zamów na miesiąc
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
    
    // Sortuj po priorytecie (najwyższy najpierw)
    usort($podpowiedzi, function($a, $b) {
        return $b['priorytet'] - $a['priorytet'];
    });
    
} catch (PDOException $e) {
    die("Błąd: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sugestie zamówień - Magazyn</title>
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
        <h1>🤖 Inteligentne sugestie zamówień (AI)</h1>
        
        <div class="ai-explanation">
            <h3>📊 Jak działa system AI?</h3>
            <p>System analizuje historię wydań z <strong>ostatnich 30 dni</strong> i przewiduje przyszłe zapotrzebowanie:</p>
            <ul>
                <li><strong>Oblicza średnie dzienne zużycie</strong> każdego produktu</li>
                <li><strong>Prognozuje na ile dni starczy</strong> obecny stan magazynowy</li>
                <li><strong>Wykrywa 3 poziomy priorytetu:</strong>
                    <ul>
                        <li>🔴 <strong>KRYTYCZNE</strong> - brak towaru w magazynie</li>
                        <li>🟠 <strong>OSTRZEŻENIE</strong> - stan poniżej minimum</li>
                        <li>🔵 <strong>INFORMACJA</strong> - starczy na mniej niż 14 dni</li>
                    </ul>
                </li>
                <li><strong>Sugeruje optymalną ilość zamówienia</strong> na podstawie tempa zużycia</li>
            </ul>
        </div>
        
        <?php if (empty($podpowiedzi)): ?>
            <div class="no-suggestions">
                <h2>✅ Wszystko w porządku!</h2>
                <p>Wszystkie produkty mają wystarczające stany magazynowe.</p>
                <p>Nie ma potrzeby zamawiania w tym momencie.</p>
                <p style="margin-top: 20px; color: #666;">
                    System przeanalizował <strong><?= count($wszystkie_produkty) ?></strong> 
                    <?= count($wszystkie_produkty) == 1 ? 'produkt' : 'produkty' ?>
                </p>
            </div>
        <?php else: ?>
            <p style="background: #fff3cd; padding: 15px; border-radius: 4px; border-left: 4px solid #ff9800;">
                ⚠️ <strong>Znaleziono <?= count($podpowiedzi) ?> produktów wymagających uwagi</strong>
                (z <?= count($wszystkie_produkty) ?> przeanalizowanych)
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
                                case 3: echo 'KRYTYCZNE'; break;
                                case 2: echo 'OSTRZEŻENIE'; break;
                                case 1: echo 'INFORMACJA'; break;
                            }
                            ?>
                        </span>
                    </div>
                    
                    <div style="font-size: 14px; color: #666; margin-bottom: 10px;">
                        <strong>Powód:</strong> <?= htmlspecialchars($s['powod']) ?>
                    </div>
                    
                    <div class="suggestion-details">
                        <div class="detail-item">
                            <span class="detail-label">Stan aktualny</span>
                            <span class="detail-value"><?= $s['produkt']['stan_aktualny'] ?> szt.</span>
                        </div>
                        
                        <div class="detail-item">
                            <span class="detail-label">Stan minimalny</span>
                            <span class="detail-value"><?= $s['produkt']['stan_minimalny'] ?> szt.</span>
                        </div>
                        
                        <div class="detail-item">
                            <span class="detail-label">Wydano w ciągu 30 dni</span>
                            <span class="detail-value"><?= $s['statystyki']['suma_wydana'] ?> szt.</span>
                        </div>
                        
                        <div class="detail-item">
                            <span class="detail-label">Liczba wydań (30 dni)</span>
                            <span class="detail-value"><?= $s['statystyki']['liczba_wydan'] ?> operacji</span>
                        </div>
                        
                        <div class="detail-item">
                            <span class="detail-label">Średnie dzienne zużycie</span>
                            <span class="detail-value"><?= number_format($s['zuzycie_dzienne'], 1) ?> szt./dzień</span>
                        </div>
                        
                        <?php if ($s['zuzycie_dzienne'] > 0 && $s['dni_do_wyczerpania'] < 999): ?>
                        <div class="detail-item">
                            <span class="detail-label">Starczy na</span>
                            <span class="detail-value" style="color: <?= $s['dni_do_wyczerpania'] <= 7 ? '#f44336' : ($s['dni_do_wyczerpania'] <= 14 ? '#ff9800' : '#4CAF50') ?>">
                                <?= number_format($s['dni_do_wyczerpania'], 0) ?> dni
                            </span>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="order-suggestion">
                        💡 <strong>Sugerowana ilość do zamówienia: <?= $s['sugerowana_ilosc'] ?> szt.</strong>
                        <?php if ($s['zuzycie_dzienne'] > 0): ?>
                            <br><small>(zapas na ~<?= ceil($s['sugerowana_ilosc'] / $s['zuzycie_dzienne']) ?> dni przy obecnym tempie zużycia)</small>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
        
        <div style="margin-top: 30px; text-align: center;">
            <a href="../" class="btn btn-secondary">← Powrót do dashboardu</a>
        </div>
    </div>
</body>
</html>