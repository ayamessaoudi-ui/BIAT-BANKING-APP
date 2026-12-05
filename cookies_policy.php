<?php
// config/cookies.php

// Fonction pour définir un cookie sécurisé
function setSecureCookie($name, $value, $days = 30) {
    $expiry = time() + (86400 * $days);
    $path = '/';
    $domain = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $secure = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on';
    $httponly = true;
    $samesite = 'Lax';
    
    // Pour PHP 7.3+
    setcookie($name, $value, [
        'expires' => $expiry,
        'path' => $path,
        'domain' => $domain,
        'secure' => $secure,
        'httponly' => $httponly,
        'samesite' => $samesite
    ]);
    
    // Stocker aussi dans $_COOKIE pour accès immédiat
    $_COOKIE[$name] = $value;
}

// Vérifier si l'utilisateur a accepté les cookies de préférence
function canUsePreferenceCookies() {
    return isset($_COOKIE['cookie_consent']) && ($_COOKIE['cookie_consent'] === 'all' || $_COOKIE['cookie_consent'] === 'preference');
}

// Vérifier si l'utilisateur a accepté les cookies analytiques
function canUseAnalyticsCookies() {
    return isset($_COOKIE['cookie_consent']) && ($_COOKIE['cookie_consent'] === 'all' || $_COOKIE['cookie_consent'] === 'analytics');
}

// Initialiser les cookies utilisateur après connexion
function initUserCookies($userId) {
    // Si c'est la première connexion ou pas de préférences, définir les valeurs par défaut
    if (!isset($_COOKIE['biat_lang'])) {
        setSecureCookie('biat_lang', 'fr', 30);
    }
    if (!isset($_COOKIE['biat_theme'])) {
        setSecureCookie('biat_theme', 'light', 30);
    }
    
    // Cookie pour mémoriser la dernière connexion
    setSecureCookie('last_login', date('Y-m-d H:i:s'), 365);
}

// Fonction pour obtenir le thème actuel
function getUserTheme() {
    return isset($_COOKIE['biat_theme']) ? $_COOKIE['biat_theme'] : 'light';
}

// Fonction pour obtenir la langue
function getUserLanguage() {
    return isset($_COOKIE['biat_lang']) ? $_COOKIE['biat_lang'] : 'fr';
}
?>