<?php
require_once __DIR__ . '/auth.php';
$user = magazyn_get_user();
?>

<style>
    .navbar {
        background-color: #333 !important;
        padding: 15px 0;
        margin: -20px -20px 30px -20px;
    }
    
    .navbar .nav-container {
        max-width: 1200px;
        margin: 0 auto;
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 0 20px;
    }
    
    .navbar a {
        color: #ffffff !important;
        text-decoration: none;
        padding: 10px 15px;
        border-radius: 4px;
        display: inline-block;
        transition: background-color 0.3s ease;
    }
    
    .navbar a:hover {
        background-color: #555 !important;
        color: #ffffff !important;
    }
    
    .navbar .logo {
        font-size: 20px;
        font-weight: bold;
    }
    
    .navbar .nav-links {
        display: flex;
        gap: 10px;
    }
 
    .user-info {
        color: white;
        font-size: 14px;
    }
    
    .user-info strong {
        font-weight: bold;
    }
</style>

<nav class="navbar">
    <div class="nav-container">
        <a href="/" class="logo">🏭 Lager</a>
        <div class="nav-links">
    <a href="/">Dashboard</a>
    <a href="/produkty/lista.php">Produkte</a>
    <a href="/produkty/przyjmij.php">Eingang</a>
    <a href="/produkty/wydaj.php">Ausgang</a>
    <a href="/produkty/zamowienia.php">🤖 KI-Bestellungen</a>
    
    <?php if ($user && $user['rola'] === 'admin'): ?>
        <a href="/admin/uzytkownicy.php">👥 Benutzer</a>
    <?php endif; ?>
    
    <?php if ($user): ?>
        <span class="user-info">
            👤 <strong><?= htmlspecialchars($user['imie'] . ' ' . $user['nazwisko']) ?></strong>
            <?php if ($user['rola'] === 'admin'): ?>
                <span style="background: #f44336; padding: 2px 6px; border-radius: 3px; font-size: 11px;">ADMIN</span>
            <?php endif; ?>
        </span>
        <a href="/logout.php">Abmelden</a>
    <?php endif; ?>
</div>
    </div>
</nav>
