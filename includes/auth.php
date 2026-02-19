<?php
// Funkcje do autoryzacji i sesji

// Rozpocznij sesję jeśli nie jest rozpoczęta
function magazyn_start_session() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

// Sprawdź czy użytkownik jest zalogowany
function magazyn_is_logged_in() {
    magazyn_start_session();
    return isset($_SESSION['uzytkownik_id']);
}

// Pobierz dane zalogowanego użytkownika
function magazyn_get_user() {
    magazyn_start_session();
    if (!magazyn_is_logged_in()) {
        return null;
    }
    
    return [
        'id' => $_SESSION['uzytkownik_id'],
        'login' => $_SESSION['uzytkownik_login'],
        'imie' => $_SESSION['uzytkownik_imie'],
        'nazwisko' => $_SESSION['uzytkownik_nazwisko'],
        'rola' => $_SESSION['uzytkownik_rola']
    ];
}

// Wymagaj zalogowania - przekieruj jeśli niezalogowany
function magazyn_require_login() {
    if (!magazyn_is_logged_in()) {
        header('Location: /login.php');
        exit;
    }
}

// Wymagaj roli admina
function magazyn_require_admin() {
    magazyn_require_login();
    if ($_SESSION['uzytkownik_rola'] !== 'admin') {
        die('Brak uprawnień! Tylko administrator może wykonać tę akcję.');
    }
}

// Zaloguj użytkownika
function magazyn_login_user($uzytkownik) {
    magazyn_start_session();
    $_SESSION['uzytkownik_id'] = $uzytkownik['id'];
    $_SESSION['uzytkownik_login'] = $uzytkownik['login'];
    $_SESSION['uzytkownik_imie'] = $uzytkownik['imie'];
    $_SESSION['uzytkownik_nazwisko'] = $uzytkownik['nazwisko'];
    $_SESSION['uzytkownik_rola'] = $uzytkownik['rola'];
}

// Wyloguj użytkownika
function magazyn_logout_user() {
    magazyn_start_session();
    session_destroy();
    header('Location: /login.php');
    exit;
}
?>