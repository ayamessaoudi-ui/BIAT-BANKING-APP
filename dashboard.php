<?php
include("../config/db.php");
include("../config/cookies.php");

// 🔐 Sécurité : utilisateur connecté ?
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

$id = $_SESSION['user_id'];

// GESTION DES PRÉFÉRENCES DE COOKIES
if (isset($_GET['cookies'])) {
    if ($_GET['cookies'] === 'accept_all') {
        setSecureCookie('cookie_consent', 'all', 365);
        setSecureCookie('analytics_cookies', 'accepted', 365);
        setSecureCookie('preference_cookies', 'accepted', 365);
        header('Location: dashboard.php');
        exit;
    } elseif ($_GET['cookies'] === 'reject') {
        setSecureCookie('cookie_consent', 'rejected', 365);
        setcookie('analytics_cookies', '', time() - 3600, '/');
        setcookie('preference_cookies', '', time() - 3600, '/');
        header('Location: dashboard.php');
        exit;
    }
}

// Initialiser les cookies après authentification
initUserCookies($id);

// Utiliser les cookies pour personnaliser l'expérience
$userTheme = getUserTheme();
$userLanguage = getUserLanguage();

// 🔎 Récupération utilisateur et données de carte
$stmt = $conn->prepare("SELECT nom, prenom, solde, numero_carte, date_expiration, cvv FROM utilisateurs WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

$nom = $user['nom'] ?? '';
$prenom = $user['prenom'] ?? '';
$solde = $user['solde'] ?? 0;

// Données de la carte
$numero_carte = $user['numero_carte'] ?? '4154 9900 2941 7423';
$date_expiration = $user['date_expiration'] ?? '11/28';
$cvv = $user['cvv'] ?? '123';

// Formater le numéro de carte si nécessaire
if (strlen($numero_carte) == 16) {
    $numero_carte = substr($numero_carte, 0, 4) . ' ' . substr($numero_carte, 4, 4) . ' ' . 
                   substr($numero_carte, 8, 4) . ' ' . substr($numero_carte, 12, 4);
}

// Créer une version masquée du numéro de carte (affiche seulement les 4 derniers chiffres)
$masked_card_number = '';
if (!empty($numero_carte)) {
    // Nettoyer le numéro pour enlever les espaces
    $clean_number = str_replace(' ', '', $numero_carte);
    
    if (strlen($clean_number) >= 16) {
        // Prendre les 4 derniers chiffres
        $last_four = substr($clean_number, -4);
        // Créer le masque : 12 étoiles + 4 derniers chiffres
        $masked_card_number = '•••• •••• •••• ' . $last_four;
    } else {
        $masked_card_number = '•••• •••• •••• ••••';
    }
} else {
    $masked_card_number = '•••• •••• •••• ••••';
}

// Récupérer les dernières transactions
$transactions_stmt = $conn->prepare("
    SELECT 
        t.id,
        t.expediteur_id,
        t.beneficiaire_id,
        t.montant,
        t.date_transaction,
        u_exp.prenom AS expediteur_prenom,
        u_exp.nom AS expediteur_nom,
        u_ben.prenom AS beneficiaire_prenom,
        u_ben.nom AS beneficiaire_nom
    FROM transactions t
    LEFT JOIN utilisateurs u_exp ON t.expediteur_id = u_exp.id
    LEFT JOIN utilisateurs u_ben ON t.beneficiaire_id = u_ben.id
    WHERE t.expediteur_id = ? OR t.beneficiaire_id = ?
    ORDER BY t.date_transaction DESC 
    LIMIT 5
");
$transactions_stmt->bind_param("ii", $id, $id);
$transactions_stmt->execute();
$transactions_result = $transactions_stmt->get_result();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tableau de Bord - BIAT Net</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* === VARIABLES BIAT === */
        :root {
            --biat-blue: #003366;
            --biat-light-blue: #0055A4;
            --biat-orange: #FF6600;
            --biat-dark-orange: #CC5200;
            --biat-gray: #F5F7FA;
            --biat-dark-gray: #333333;
            --biat-medium-gray: #666666;
            --biat-green: #28A745;
            --biat-red: #DC3545;
            --border-radius: 6px;
            --box-shadow: 0 3px 10px rgba(0, 51, 102, 0.1);
            --transition: all 0.3s ease;
        }

        /* === RESET & BASE === */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', 'Roboto', Arial, sans-serif;
        }

        body {
            background-color: var(--biat-gray);
            color: var(--biat-dark-gray);
            line-height: 1.6;
            font-size: 16px;
            min-height: 100vh;
        }

        .container {
            width: 90%;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 15px;
        }

        /* === HEADER BIAT === */
        .biat-header {
            background-color: white;
            box-shadow: 0 2px 15px rgba(0, 51, 102, 0.1);
            position: sticky;
            top: 0;
            z-index: 1000;
        }

        .header-top {
            background-color: var(--biat-blue);
            color: white;
            padding: 8px 0;
            font-size: 14px;
        }

        .header-top .container {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .header-top-links a {
            color: white;
            text-decoration: none;
            margin-left: 20px;
            font-weight: 500;
        }

        .header-top-links a:hover {
            color: var(--biat-orange);
        }

        .header-main {
            padding: 15px 0;
        }

        .header-main .container {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .biat-logo {
            display: flex;
            align-items: center;
            gap: 15px;
            text-decoration: none;
            transition: var(--transition);
        }

        .biat-logo:hover {
            opacity: 0.9;
            transform: translateY(-2px);
        }

        .logo-image {
            height: 50px;
            width: auto;
            object-fit: contain;
        }

        .logo-text {
            display: flex;
            flex-direction: column;
        }

        .logo-main {
            font-size: 24px;
            font-weight: 700;
            color: var(--biat-blue);
            line-height: 1;
        }

        .logo-sub {
            font-size: 12px;
            color: var(--biat-medium-gray);
            font-weight: 500;
            letter-spacing: 1px;
        }

        .biat-nav {
            display: flex;
            gap: 30px;
        }

        .biat-nav a {
            text-decoration: none;
            color: var(--biat-blue);
            font-weight: 600;
            font-size: 16px;
            padding: 8px 0;
            position: relative;
            transition: var(--transition);
        }

        .biat-nav a:hover {
            color: var(--biat-orange);
        }

        .biat-nav a.active {
            color: var(--biat-orange);
        }

        .biat-nav a.active::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 100%;
            height: 3px;
            background-color: var(--biat-orange);
        }

        .header-actions {
            display: flex;
            gap: 15px;
            align-items: center;
        }

        /* === SECTION HERO DASHBOARD === */
        .dashboard-hero {
            background: linear-gradient(rgba(0, 51, 102, 0.85), rgba(0, 85, 164, 0.85)), 
                        url('../assets/bank_banner.jpg');
            background-size: cover;
            background-position: center;
            color: white;
            padding: 80px 0;
            margin-bottom: 40px;
            position: relative;
        }

        .hero-content {
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 40px;
        }

        .user-welcome h1 {
            font-size: 36px;
            margin-bottom: 15px;
            line-height: 1.2;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.3);
        }

        .user-welcome p {
            font-size: 18px;
            opacity: 0.9;
            max-width: 600px;
        }

        .balance-display {
            background-color: rgba(255, 255, 255, 0.15);
            padding: 30px;
            border-radius: var(--border-radius);
            border: 2px solid rgba(255, 255, 255, 0.3);
            min-width: 350px;
            backdrop-filter: blur(10px);
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.2);
        }

        .balance-label {
            font-size: 16px;
            opacity: 0.9;
            margin-bottom: 15px;
            display: block;
            font-weight: 500;
        }

        .balance-amount {
            font-size: 42px;
            font-weight: 800;
            margin: 0 0 20px 0;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.3);
        }

        .card-actions {
            display: flex;
            gap: 15px;
            margin-top: 25px;
        }

        /* === MODAL DE CARTE === */
        .card-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.8);
            z-index: 2000;
            justify-content: center;
            align-items: center;
        }

        .card-modal.active {
            display: flex;
        }

        .card-container {
            position: relative;
            width: 420px;
            perspective: 1000px;
        }

        .card {
            width: 100%;
            height: 260px;
            position: relative;
            transform-style: preserve-3d;
            transition: transform 0.8s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            cursor: pointer;
        }

        .card.flipped {
            transform: rotateY(180deg);
        }

        .card-front, .card-back {
            position: absolute;
            width: 100%;
            height: 100%;
            backface-visibility: hidden;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
        }

        .card-front {
            background: linear-gradient(135deg, #1e3c72, #2a5298);
            color: white;
            padding: 25px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .card-back {
            background: linear-gradient(135deg, #1e3c72, #2a5298);
            color: white;
            transform: rotateY(180deg);
            padding: 25px;
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .biat-card-logo {
            border: 2px solid rgba(255, 255, 255, 0.92);
            font-size: 20px;
            font-weight: bold;
            color: #FFD700;
        }

        .card-chip {
            width: 50px;
            height: 40px;
            background: linear-gradient(135deg, #ffd700, #ffed4e);
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #333;
            font-weight: bold;
            font-size: 12px;
        }

        .card-chip span {
            transform: rotate(-45deg);
        }

        .card-number {
            font-family: 'Courier New', monospace;
            font-size: 22px;
            letter-spacing: 3px;
            margin: 20px 0;
            text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.5);
            text-align: center;
            color: white;
        }

        .card-details {
            display: flex;
            justify-content: space-between;
            margin-top: 20px;
        }

        .card-holder, .card-expiry {
            font-size: 14px;
            opacity: 0.9;
        }

        .card-type {
            position: absolute;
            top: 25px;
            right: 25px;
            font-weight: bold;
            font-size: 35px;
            color: #FFD700;
        }

        .card-magnetic-strip {
            width: 100%;
            height: 40px;
            background: linear-gradient(to right, #000, #333);
            margin-top: 30px;
        }

        .card-signature {
            width: 70%;
            height: 40px;
            background: repeating-linear-gradient(45deg, #fff, #fff 5px, #f0f0f0 5px, #f0f0f0 10px);
            margin-top: 20px;
            position: relative;
            padding-left: 15px;
            display: flex;
            align-items: center;
            font-style: italic;
            color: #333;
            font-size: 12px;
        }

        .card-cvv {
            position: absolute;
            right: 25px;
            bottom: 25px;
            background: white;
            color: #333;
            padding: 5px 15px;
            border-radius: 4px;
            font-weight: bold;
            font-size: 14px;
        }

        .card-back-text {
            position: absolute;
            bottom: 25px;
            left: 25px;
            font-size: 12px;
            opacity: 0.8;
            font-style: italic;
        }

        .close-modal {
            position: absolute;
            top: 20px;
            right: 20px;
            background: var(--biat-red);
            color: white;
            border: none;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            font-size: 20px;
            cursor: pointer;
            z-index: 2001;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: var(--transition);
        }

        .close-modal:hover {
            background: #c82333;
            transform: scale(1.1);
        }

        /* === SECTION SERVICES BIAT === */
        .biat-section {
            padding: 60px 0;
        }

        .section-header {
            text-align: center;
            margin-bottom: 50px;
        }

        .section-header h2 {
            font-size: 32px;
            color: var(--biat-blue);
            margin-bottom: 15px;
            position: relative;
            display: inline-block;
        }

        .section-header h2::after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 50%;
            transform: translateX(-50%);
            width: 80px;
            height: 3px;
            background-color: var(--biat-orange);
        }

        .section-header p {
            color: var(--biat-medium-gray);
            max-width: 700px;
            margin: 20px auto 0;
            font-size: 18px;
        }

        /* === SERVICES GRID === */
        .services-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 30px;
            margin-bottom: 50px;
        }

        .service-card {
            background-color: white;
            border-radius: var(--border-radius);
            padding: 30px;
            box-shadow: var(--box-shadow);
            transition: var(--transition);
            border-top: 4px solid var(--biat-blue);
            text-decoration: none;
            color: inherit;
            display: block;
        }

        .service-card:hover {
            transform: translateY(-10px);
            border-top-color: var(--biat-orange);
            box-shadow: 0 10px 25px rgba(0, 51, 102, 0.15);
        }

        .service-icon {
            width: 70px;
            height: 70px;
            background-color: rgba(0, 51, 102, 0.1);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 20px;
        }

        .service-icon i {
            font-size: 30px;
            color: var(--biat-blue);
        }

        .service-card h3 {
            font-size: 22px;
            margin-bottom: 15px;
            color: var(--biat-blue);
        }

        .service-card p {
            color: var(--biat-medium-gray);
            margin-bottom: 20px;
        }

        /* === COMPTES & OPERATIONS === */
        .accounts-overview {
            background-color: var(--biat-gray);
            padding: 60px 0;
            margin-bottom: 60px;
        }

        .account-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 25px;
        }

        .account-card {
            background-color: white;
            border-radius: var(--border-radius);
            padding: 25px;
            box-shadow: var(--box-shadow);
            position: relative;
            overflow: hidden;
        }

        .account-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 5px;
            background-color: var(--biat-blue);
        }

        .account-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .account-type {
            font-size: 18px;
            font-weight: 600;
            color: var(--biat-blue);
        }

        .account-number {
            color: var(--biat-medium-gray);
            font-size: 14px;
            margin-bottom: 10px;
        }

        .account-balance {
            font-size: 28px;
            font-weight: 700;
            color: var(--biat-blue);
            margin-bottom: 25px;
        }

        .account-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        /* === TRANSACTIONS RECENTES === */
        .transactions {
            margin-top: 40px;
        }

        .transaction-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 0;
            border-bottom: 1px solid #eee;
        }

        .transaction-info h4 {
            color: var(--biat-dark-gray);
            margin-bottom: 5px;
        }

        .transaction-date {
            color: var(--biat-medium-gray);
            font-size: 14px;
        }

        .transaction-amount {
            font-weight: 600;
            font-size: 18px;
        }

        .transaction-amount.positive {
            color: var(--biat-green);
        }

        .transaction-amount.negative {
            color: var(--biat-red);
        }

        /* === BOUTONS BIAT === */
        .biat-btn {
            padding: 10px 22px;
            border-radius: var(--border-radius);
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            border: none;
            font-size: 15px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            text-decoration: none;
        }

        .biat-btn-primary {
            background-color: var(--biat-orange);
            color: white;
        }

        .biat-btn-primary:hover {
            background-color: var(--biat-dark-orange);
            transform: translateY(-2px);
            box-shadow: var(--box-shadow);
        }

        .biat-btn-secondary {
            background-color: var(--biat-blue);
            color: white;
        }

        .biat-btn-secondary:hover {
            background-color: var(--biat-light-blue);
            transform: translateY(-2px);
        }

        .biat-btn-outline {
            background-color: transparent;
            color: var(--biat-blue);
            border: 2px solid var(--biat-blue);
        }

        .biat-btn-outline:hover {
            background-color: rgba(0, 51, 102, 0.05);
        }

        .biat-btn-danger {
            background-color: var(--biat-red);
            color: white;
            border: 2px solid var(--biat-red);
        }

        .biat-btn-danger:hover {
            background-color: #c82333;
            transform: translateY(-2px);
        }

        .biat-btn-success {
            background-color: var(--biat-green);
            color: white;
            border: 2px solid var(--biat-green);
        }

        .biat-btn-success:hover {
            background-color: #218838;
            transform: translateY(-2px);
        }

        .biat-btn-warning {
            background-color: #ffc107;
            color: #212529;
            border: 2px solid #ffc107;
        }

        .biat-btn-warning:hover {
            background-color: #e0a800;
            transform: translateY(-2px);
        }

        /* === SECURITE BIAT === */
        .security-section {
            background-color: var(--biat-blue);
            color: white;
            padding: 60px 0;
            margin-bottom: 60px;
        }

        .security-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 30px;
        }

        .security-item {
            text-align: center;
            padding: 30px 20px;
        }

        .security-icon {
            font-size: 40px;
            color: var(--biat-orange);
            margin-bottom: 20px;
        }

        .security-item h3 {
            margin-bottom: 15px;
            font-size: 20px;
        }

        /* === FOOTER BIAT === */
        .biat-footer {
            background-color: var(--biat-dark-gray);
            color: white;
            padding: 60px 0 30px;
        }

        .footer-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 40px;
            margin-bottom: 40px;
        }

        .footer-column h3 {
            font-size: 18px;
            margin-bottom: 20px;
            color: white;
            position: relative;
            padding-bottom: 10px;
        }

        .footer-column h3::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 40px;
            height: 2px;
            background-color: var(--biat-orange);
        }

        .footer-column ul {
            list-style: none;
        }

        .footer-column ul li {
            margin-bottom: 12px;
        }

        .footer-column ul li a {
            color: rgba(255, 255, 255, 0.8);
            text-decoration: none;
            transition: var(--transition);
        }

        .footer-column ul li a:hover {
            color: var(--biat-orange);
            padding-left: 5px;
        }

        .footer-contact {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .contact-item {
            display: flex;
            align-items: center;
            gap: 10px;
            color: rgba(255, 255, 255, 0.8);
        }

        .contact-item i {
            color: var(--biat-orange);
        }

        .footer-bottom {
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            padding-top: 30px;
            text-align: center;
            color: rgba(255, 255, 255, 0.7);
            font-size: 14px;
        }

        /* === OPERATION TYPE === */
        .operation-type {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            margin-bottom: 10px;
        }

        .operation-type.credit {
            background-color: rgba(40, 167, 69, 0.1);
            color: var(--biat-green);
        }

        .operation-type.debit {
            background-color: rgba(220, 53, 69, 0.1);
            color: var(--biat-red);
        }

        /* === BANNER COOKIES === */
        .cookie-banner {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            background-color: var(--biat-blue);
            color: white;
            padding: 20px;
            z-index: 9999;
            display: none;
            box-shadow: 0 -4px 15px rgba(0, 0, 0, 0.1);
        }

        .cookie-banner-content {
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
        }

        .cookie-banner-text {
            flex: 1;
            min-width: 300px;
        }

        .cookie-banner-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        /* === RESPONSIVE === */
        @media (max-width: 992px) {
            .biat-nav {
                gap: 20px;
            }
            
            .user-welcome h1 {
                font-size: 28px;
            }
            
            .account-cards {
                grid-template-columns: 1fr;
            }
            
            .card-container {
                width: 380px;
            }
        }

        @media (max-width: 768px) {
            .header-main .container {
                flex-direction: column;
                gap: 20px;
            }
            
            .biat-nav {
                flex-wrap: wrap;
                justify-content: center;
            }
            
            .hero-content {
                flex-direction: column;
                text-align: center;
            }
            
            .balance-display {
                min-width: 100%;
            }
            
            .card-actions {
                flex-direction: column;
            }
            
            .services-grid {
                grid-template-columns: 1fr;
            }
            
            .security-grid {
                grid-template-columns: 1fr;
            }
            
            .card-container {
                width: 320px;
            }
            
            .card-number {
                font-size: 18px;
                letter-spacing: 2px;
            }
            
            .cookie-banner-content {
                flex-direction: column;
                text-align: center;
            }
            
            .cookie-banner-actions {
                justify-content: center;
            }
        }

        /* === ANIMATIONS === */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .animate-fade {
            animation: fadeInUp 0.6s ease-out forwards;
        }
    </style>
</head>
<body>
    <!-- BANNER COOKIES -->
    <div id="cookieBanner" class="cookie-banner">
        <div class="cookie-banner-content">
            <div class="cookie-banner-text">
                <p><i class="fas fa-cookie-bite"></i> Ce site utilise des cookies pour améliorer votre expérience. 
                En continuant à naviguer, vous acceptez notre utilisation des cookies.</p>
            </div>
            <div class="cookie-banner-actions">
                <a href="cookies_policy.php" class="biat-btn biat-btn-outline" style="color: white; border-color: white;">
                    <i class="fas fa-info-circle"></i> En savoir plus
                </a>
                <a href="dashboard.php?cookies=reject" class="biat-btn biat-btn-warning">
                    <i class="fas fa-times"></i> Refuser
                </a>
                <a href="dashboard.php?cookies=accept_all" class="biat-btn biat-btn-success">
                    <i class="fas fa-check"></i> Accepter
                </a>
            </div>
        </div>
    </div>

    <!-- EN-TETE BIAT -->
    <header class="biat-header">
        <div class="header-top">
            <div class="container">
                <div class="header-top-links">
                    <a href="#"><i class="fas fa-globe"></i> Version Arabe</a>
                </div>
                <div class="header-top-links">
                    <a href="#"><i class="fas fa-phone"></i> 71 100 100</a>
                    <a href="#"><i class="fas fa-map-marker-alt"></i> Agences</a>
                    <a href="#"><i class="fas fa-envelope"></i> Contact</a>
                </div>
            </div>
        </div>
        
        <div class="header-main">
            <div class="container">
                <!-- LOGO BIAT -->
                <a href="dashboard.php" class="biat-logo">
                    <?php if (file_exists('../assets/logobiat.jpg')): ?>
                        <img src="../assets/logobiat.jpg" alt="BIAT Logo" class="logo-image">
                    <?php elseif (file_exists('../assets/logo.png')): ?>
                        <img src="../assets/logo.png" alt="BIAT Logo" class="logo-image">
                    <?php else: ?>
                        <div style="background-color: var(--biat-blue); color: white; width: 50px; height: 50px; display: flex; align-items: center; justify-content: center; font-weight: bold; border-radius: 5px;">
                            BIAT
                        </div>
                    <?php endif; ?>
                    <div class="logo-text">
                        <div class="logo-main">BIAT</div>
                        <div class="logo-sub">BANQUE INTERNATIONALE ARABE DE TUNISIE</div>
                    </div>
                </a>
                
                <nav class="biat-nav">
                    <a href="dashboard.php" class="active"><i class="fas fa-tachometer-alt"></i> Tableau de Bord</a>
                    <a href="virement.php"><i class="fas fa-exchange-alt"></i> Virements</a>
                    <a href="historique.php"><i class="fas fa-history"></i> Historique</a>
                </nav>
                
                <div class="header-actions">
                    <a href="profil.php" class="biat-btn biat-btn-outline">
                        <i class="fas fa-user-circle"></i> <?= htmlspecialchars($prenom) ?>
                    </a>
                    <a href="../auth/logout.php" class="biat-btn biat-btn-danger">
                        <i class="fas fa-sign-out-alt"></i> Déconnexion
                    </a>
                </div>
            </div>
        </div>
    </header>

    <!-- SECTION HERO DASHBOARD -->
    <section class="dashboard-hero">
        <div class="container">
            <div class="hero-content animate-fade">
                <div class="user-welcome">
                    <h1>Bienvenue sur BIAT Net, <?= htmlspecialchars($prenom . ' ' . $nom) ?> !</h1>
                    <p>Gérez vos finances en toute sécurité avec votre espace client BIAT</p>
                </div>
                <div class="balance-display animate-fade">
                    <span class="balance-label">Solde de votre compte courant</span>
                    <h2 class="balance-amount"><?= number_format($solde, 2) ?> DT</h2>
                    
                    <div class="card-actions">
                        <button onclick="showCard()" class="biat-btn biat-btn-secondary">
                            <i class="fas fa-credit-card"></i> Voir ma carte
                        </button>
                        <a href="bloquer_carte.php" class="biat-btn biat-btn-warning">
                            <i class="fas fa-ban"></i> Bloquer la carte
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- MODAL POUR AFFICHER LA CARTE (4 DERNIERS CHIFFRES SEULEMENT) -->
    <div id="cardModal" class="card-modal">
        <button class="close-modal" onclick="hideCard()">
            <i class="fas fa-times"></i>
        </button>
        <div class="card-container">
            <div class="card" onclick="flipCard()">
                <!-- Face avant de la carte avec seulement les 4 derniers chiffres -->
                <div class="card-front">
                    <div class="card-header">
                        <div class="biat-card-logo">
                            <?php if (file_exists('../assets/logobiat.jpg')): ?>
                                <img src="../assets/logobiat.jpg" alt="BIAT Logo" class="logo-image">
                            <?php else: ?>
                                <div style="color: white; font-weight: bold; font-size: 16px;">BIAT</div>
                            <?php endif; ?>
                        </div>
                        <div class="card-type">VISA</div>
                    </div>
                    <div class="card-chip">
                        <span></span>
                    </div>
                    
                    <!-- Numéro de carte avec seulement les 4 derniers chiffres visibles -->
                    <div class="card-number">
                        <?= htmlspecialchars($masked_card_number) ?>
                    </div>
                    
                    <div class="card-details">
                        <div class="card-holder">
                            <div style="font-size: 10px; opacity: 0.7;">TITULAIRE</div>
                            <div style="font-size: 14px; font-weight: bold;"><?= strtoupper(htmlspecialchars($prenom . ' ' . $nom)) ?></div>
                        </div>
                        <div class="card-expiry">
                            <div style="font-size: 10px; opacity: 0.7;">VALIDITÉ</div>
                            <div style="font-size: 14px; font-weight: bold;"><?= htmlspecialchars($date_expiration) ?></div>
                        </div>
                    </div>
                </div>
                
                <!-- Face arrière de la carte -->
                <div class="card-back">
                    <div class="card-magnetic-strip"></div>
                    <div class="card-signature">
                        <div style="font-size: 10px; color: #666; position: absolute; left: 10px; top: 50%; transform: translateY(-50%);">
                            SIGNATURE DU TITULAIRE
                        </div>
                    </div>
                    <div class="card-cvv">
                        <div style="font-size: 10px; opacity: 0.7;">CVV</div>
                        <div style="font-size: 14px; font-weight: bold;">•••</div>
                    </div>
                    <div class="card-back-text">
                        <i>EPARGNE JI</i>
                    </div>
                    <div style="position: absolute; top: 25px; right: 25px; font-weight: bold; color: #FFD700;">
                        BIAT
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- SERVICES BIAT -->
    <section class="biat-section">
        <div class="container">
            <div class="section-header animate-fade">
                <h2>Services BIAT Net</h2>
                <p>Accédez à tous nos services bancaires en ligne</p>
            </div>
            
            <div class="services-grid">
                <a href="virement.php" class="service-card animate-fade">
                    <div class="service-icon">
                        <i class="fas fa-exchange-alt"></i>
                    </div>
                    <h3>Virements instantanés</h3>
                    <p>Effectuez des virements vers d'autres comptes BIAT ou externes en toute sécurité.</p>
                    <button class="biat-btn biat-btn-outline">Accéder</button>
                </a>
                
                <a href="historique.php" class="service-card animate-fade">
                    <div class="service-icon">
                        <i class="fas fa-file-invoice"></i>
                    </div>
                    <h3>Relevés & Historique</h3>
                    <p>Consultez et téléchargez vos relevés de compte et historiques de transactions.</p>
                    <button class="biat-btn biat-btn-outline">Accéder</button>
                </a>
                
                <a href="profil.php" class="service-card animate-fade">
                    <div class="service-icon">
                        <i class="fas fa-user-cog"></i>
                    </div>
                    <h3>Gestion du compte</h3>
                    <p>Modifiez vos informations personnelles et vos préférences de sécurité.</p>
                    <button class="biat-btn biat-btn-outline">Accéder</button>
                </a>
                
                <a href="bloquer_carte.php" class="service-card animate-fade">
                    <div class="service-icon">
                        <i class="fas fa-shield-alt"></i>
                    </div>
                    <h3>Sécurité Carte</h3>
                    <p>Bloquez ou débloquez votre carte en cas de perte ou de vol.</p>
                    <button class="biat-btn biat-btn-outline">Accéder</button>
                </a>
            </div>
        </div>
    </section>

    <!-- COMPTES & OPERATIONS -->
    <section class="accounts-overview">
        <div class="container">
            <div class="section-header animate-fade">
                <h2>Votre Compte Courant</h2>
                <p>Visualisez et gérez votre compte en temps réel</p>
            </div>
            
            <div class="account-cards">
                <div class="account-card animate-fade">
                    <div class="account-header">
                        <div class="account-type">Compte Courant Principal</div>
                        <span class="operation-type <?= $transactions_result->num_rows > 0 ? 'credit' : 'debit' ?>">
                            <?= $transactions_result->num_rows > 0 ? 'Actif' : 'Inactif' ?>
                        </span>
                    </div>
                    <div class="account-number">Client : <?= htmlspecialchars($prenom . ' ' . $nom) ?></div>
                    <div class="account-balance"><?= number_format($solde, 2) ?> DT</div>
                    
                    <div class="account-actions">
                        <a href="virement.php" class="biat-btn biat-btn-outline" style="padding: 8px 15px;">
                            <i class="fas fa-exchange-alt"></i> Virement
                        </a>
                        <a href="historique.php" class="biat-btn biat-btn-outline" style="padding: 8px 15px;">
                            <i class="fas fa-history"></i> Historique
                        </a>
                        <button onclick="showCard()" class="biat-btn biat-btn-outline" style="padding: 8px 15px;">
                            <i class="fas fa-credit-card"></i> Ma carte
                        </button>
                        <a href="bloquer_carte.php" class="biat-btn biat-btn-warning" style="padding: 8px 15px;">
                            <i class="fas fa-ban"></i> Bloquer
                        </a>
                    </div>
                    
                    <div class="transactions">
                        <h4 style="margin-bottom: 20px; color: var(--biat-blue);">Dernières opérations</h4>
                        <?php if ($transactions_result->num_rows > 0): 
                            $transactions_result->data_seek(0); ?>
                            <?php while ($transaction = $transactions_result->fetch_assoc()): 
                                $is_expediteur = ($transaction['expediteur_id'] == $id);
                                $is_beneficiaire = ($transaction['beneficiaire_id'] == $id);
                                
                                if ($is_expediteur) {
                                    $description = 'Virement vers ' . htmlspecialchars($transaction['beneficiaire_prenom']);
                                    $amount_class = 'negative';
                                    $amount_prefix = '-';
                                } else {
                                    $description = 'Virement de ' . htmlspecialchars($transaction['expediteur_prenom']);
                                    $amount_class = 'positive';
                                    $amount_prefix = '+';
                                }
                            ?>
                                <div class="transaction-item">
                                    <div class="transaction-info">
                                        <h4><?= $description ?></h4>
                                        <div class="transaction-date">
                                            <?= date('d/m/Y H:i', strtotime($transaction['date_transaction'])) ?>
                                        </div>
                                    </div>
                                    <div class="transaction-amount <?= $amount_class ?>">
                                        <?= $amount_prefix ?><?= number_format($transaction['montant'], 2) ?> DT
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <div style="text-align: center; padding: 20px; color: var(--biat-medium-gray);">
                                <i class="fas fa-exchange-alt" style="font-size: 24px; margin-bottom: 10px; opacity: 0.3;"></i>
                                <p>Aucune transaction récente</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- SECURITE BIAT -->
    <section class="security-section">
        <div class="container">
            <div class="section-header animate-fade" style="color: white;">
                <h2>Sécurité & Confidentialité</h2>
                <p>Votre sécurité est notre priorité absolue</p>
            </div>
            
            <div class="security-grid">
                <div class="security-item animate-fade">
                    <div class="security-icon">
                        <i class="fas fa-shield-alt"></i>
                    </div>
                    <h3>Cryptage SSL 256-bit</h3>
                    <p>Toutes vos transactions sont protégées par le chiffrement le plus avancé</p>
                </div>
                
                <div class="security-item animate-fade">
                    <div class="security-icon">
                        <i class="fas fa-mobile-alt"></i>
                    </div>
                    <h3>Double Authentification</h3>
                    <p>Validation systématique par code OTP pour chaque opération sensible</p>
                </div>
                
                <div class="security-item animate-fade">
                    <div class="security-icon">
                        <i class="fas fa-bell"></i>
                    </div>
                    <h3>Alertes en Temps Réel</h3>
                    <p>Notifications immédiates pour toute activité sur vos comptes</p>
                </div>
                
                <div class="security-item animate-fade">
                    <div class="security-icon">
                        <i class="fas fa-credit-card"></i>
                    </div>
                    <h3>Protection Carte</h3>
                    <p>Bloquez instantanément votre carte en cas de perte ou de vol</p>
                </div>
            </div>
        </div>
    </section>

    <!-- FOOTER BIAT -->
    <footer class="biat-footer">
        <div class="container">
            <div class="footer-grid">
                <div class="footer-column">
                    <h3>À propos de BIAT</h3>
                    <p style="color: rgba(255,255,255,0.8); margin-bottom: 20px; line-height: 1.7;">
                        La Banque Internationale Arabe de Tunisie, première banque tunisienne, au service de ses clients depuis 1976.
                    </p>
                    <div class="footer-contact">
                        <div class="contact-item">
                            <i class="fas fa-phone"></i>
                            <span>71 100 100</span>
                        </div>
                        <div class="contact-item">
                            <i class="fas fa-envelope"></i>
                            <span>contact@biat.com.tn</span>
                        </div>
                        <div class="contact-item">
                            <i class="fas fa-map-marker-alt"></i>
                            <span>70-72 Avenue Habib Bourguiba, Tunis</span>
                        </div>
                    </div>
                </div>
                
                <div class="footer-column">
                    <h3>Services Clients</h3>
                    <ul>
                        <li><a href="virement.php"><i class="fas fa-chevron-right"></i> Effectuer un virement</a></li>
                        <li><a href="historique.php"><i class="fas fa-chevron-right"></i> Consulter l'historique</a></li>
                        <li><a href="profil.php"><i class="fas fa-chevron-right"></i> Modifier mon profil</a></li>
                        <li><a href="bloquer_carte.php"><i class="fas fa-chevron-right"></i> Gérer ma carte</a></li>
                        <li><a href="../index.php"><i class="fas fa-chevron-right"></i> Retour à l'accueil</a></li>
                        <li><a href="cookies_policy.php"><i class="fas fa-chevron-right"></i> Politique des cookies</a></li>
                    </ul>
                </div>
                
                <div class="footer-column">
                    <h3>Ressources</h3>
                    <ul>
                        <li><a href="#"><i class="fas fa-chevron-right"></i> Centre d'aide BIAT Net</a></li>
                        <li><a href="#"><i class="fas fa-chevron-right"></i> Téléchargements</a></li>
                        <li><a href="#"><i class="fas fa-chevron-right"></i> Tarifs et commissions</a></li>
                        <li><a href="#"><i class="fas fa-chevron-right"></i> FAQ Sécurité Carte</a></li>
                        <li><a href="#"><i class="fas fa-chevron-right"></i> Contact support</a></li>
                    </ul>
                </div>
                
                <div class="footer-column">
                    <h3>Suivez-nous</h3>
                    <ul>
                        <li><a href="#"><i class="fab fa-facebook"></i> Facebook</a></li>
                        <li><a href="#"><i class="fab fa-linkedin"></i> LinkedIn</a></li>
                        <li><a href="#"><i class="fab fa-twitter"></i> Twitter</a></li>
                        <li><a href="#"><i class="fab fa-youtube"></i> YouTube</a></li>
                        <li><a href="#"><i class="fab fa-instagram"></i> Instagram</a></li>
                    </ul>
                </div>
            </div>
            
            <div class="footer-bottom">
                <p>&copy; 2026 BIAT - Banque Internationale Arabe de Tunisie. Tous droits réservés. | 
                <a href="#" style="color: rgba(255,255,255,0.7);">Mentions légales</a> | 
                <a href="#" style="color: rgba(255,255,255,0.7);">Politique de confidentialité</a> | 
                <a href="cookies_policy.php" style="color: rgba(255,255,255,0.7);">Cookies</a></p>
                <p style="margin-top: 10px; font-size: 12px;">Agrément de la Banque Centrale de Tunisie N° XXXXXX</p>
            </div>
        </div>
    </footer>

    <script>
        // Animation au défilement
        document.addEventListener('DOMContentLoaded', function() {
            const animateElements = document.querySelectorAll('.animate-fade');
            
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.style.opacity = 1;
                        entry.target.style.transform = 'translateY(0)';
                    }
                });
            }, {
                threshold: 0.1,
                rootMargin: '0px 0px -50px 0px'
            });
            
            animateElements.forEach(el => {
                el.style.opacity = 0;
                el.style.transform = 'translateY(30px)';
                el.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
                observer.observe(el);
            });
            
            // Confirmation de déconnexion
            const logoutBtn = document.querySelector('.biat-btn-danger');
            if (logoutBtn) {
                logoutBtn.addEventListener('click', function(e) {
                    if (!confirm('Êtes-vous sûr de vouloir vous déconnecter ?')) {
                        e.preventDefault();
                    }
                });
            }
            
            // Animation des cartes de service au survol
            const serviceCards = document.querySelectorAll('.service-card');
            serviceCards.forEach(card => {
                card.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-10px)';
                });
                card.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0)';
                });
            });
            
            // Afficher le banner cookies si l'utilisateur n'a pas encore fait de choix
            <?php if (!isset($_COOKIE['cookie_consent'])): ?>
            setTimeout(function() {
                document.getElementById('cookieBanner').style.display = 'block';
            }, 2000);
            <?php endif; ?>
        });

        // Fonctions pour la carte
        function showCard() {
            const modal = document.getElementById('cardModal');
            modal.classList.add('active');
            document.body.style.overflow = 'hidden';
        }

        function hideCard() {
            const modal = document.getElementById('cardModal');
            modal.classList.remove('active');
            document.body.style.overflow = 'auto';
            
            // Réinitialiser la rotation de la carte
            const card = document.querySelector('.card');
            card.classList.remove('flipped');
        }

        function flipCard() {
            const card = document.querySelector('.card');
            card.classList.toggle('flipped');
        }

        // Fermer la modal avec la touche Échap
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                hideCard();
            }
        });

        // Fermer la modal en cliquant en dehors
        document.getElementById('cardModal').addEventListener('click', function(e) {
            if (e.target === this) {
                hideCard();
            }
        });

        // Fermer le banner cookies
        function closeCookieBanner() {
            document.getElementById('cookieBanner').style.display = 'none';
        }
    </script>
</body>
</html>