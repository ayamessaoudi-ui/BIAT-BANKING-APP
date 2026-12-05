<?php
require "../config/db.php";

if (!isset($_SESSION['user_id'], $_SESSION['virement'])) {
    header("Location: dashboard.php");
    exit;
}

// Récupérer les infos du virement pour l'affichage
$benef_email = $_SESSION['virement']['beneficiaire_email'] ?? '';
$benef_nom = $_SESSION['virement']['beneficiaire_nom'] ?? '';
$montant = $_SESSION['virement']['montant'] ?? 0;

// Récupérer les infos de l'utilisateur
$user_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT prenom, nom, email, twofa_expire FROM utilisateurs WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

$prenom = $user['prenom'] ?? '';
$nom = $user['nom'] ?? '';
$email_utilisateur = $user['email'] ?? '';
$twofa_expire = $user['twofa_expire'] ?? '';

// Calculer le temps restant
$time_left = 0;
if ($twofa_expire) {
    $expire_time = strtotime($twofa_expire);
    $current_time = time();
    $time_left = max(0, $expire_time - $current_time);
}

// Initialiser le compteur
if (!isset($_SESSION['twofa_attempts'])) {
    $_SESSION['twofa_attempts'] = 0;
}

$message = "";
$message_type = ""; // 'success', 'error', 'warning'

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code_saisi = trim($_POST['code']);
    
    // Récupérer code + expiration
    $stmt = $conn->prepare(
        "SELECT twofa_code, twofa_expire, solde 
         FROM utilisateurs WHERE id = ?"
    );
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $user_data = $stmt->get_result()->fetch_assoc();

    // ⏰ Vérifier expiration
    if (strtotime($user_data['twofa_expire']) < time()) {
        $message = "Code expiré. Virement annulé.";
        $message_type = "error";
        
        // Nettoyage sécurité
        $stmt = $conn->prepare(
            "UPDATE utilisateurs 
             SET twofa_code = NULL, twofa_expire = NULL 
             WHERE id = ?"
        );
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        
        unset($_SESSION['virement'], $_SESSION['twofa_attempts']);
        
    // ❌ Mauvais code
    } elseif ($code_saisi !== $user_data['twofa_code']) {
        $_SESSION['twofa_attempts']++;

        if ($_SESSION['twofa_attempts'] >= 3) {
            // 🔒 Blocage après 3 essais
            $stmt = $conn->prepare(
                "UPDATE utilisateurs 
                 SET twofa_code = NULL, twofa_expire = NULL 
                 WHERE id = ?"
            );
            $stmt->bind_param("i", $user_id);
            $stmt->execute();

            unset($_SESSION['virement'], $_SESSION['twofa_attempts']);

            $message = "Trop de tentatives. Virement bloqué. Veuillez réessayer depuis le début.";
            $message_type = "error";
        } else {
            $restant = 3 - $_SESSION['twofa_attempts'];
            $message = "Code incorrect. Tentatives restantes : $restant";
            $message_type = "warning";
        }
    // ✅ BON CODE
    } else {
        $benef_id = $_SESSION['virement']['beneficiaire_id'];
        $montant = $_SESSION['virement']['montant'];

        // 🔄 Transaction SQL
        $conn->begin_transaction();

        try {
            // Débit
            $stmt = $conn->prepare(
                "UPDATE utilisateurs SET solde = solde - ? WHERE id = ?"
            );
            $stmt->bind_param("di", $montant, $user_id);
            $stmt->execute();

            // Crédit
            $stmt = $conn->prepare(
                "UPDATE utilisateurs SET solde = solde + ? WHERE id = ?"
            );
            $stmt->bind_param("di", $montant, $benef_id);
            $stmt->execute();

            // Historique
            $stmt = $conn->prepare(
                "INSERT INTO transactions 
                (expediteur_id, beneficiaire_id, montant, date_transaction) 
                VALUES (?, ?, ?, NOW())"
            );
            $stmt->bind_param("iid", $user_id, $benef_id, $montant);
            $stmt->execute();

            // Nettoyage sécurité
            $stmt = $conn->prepare(
                "UPDATE utilisateurs 
                 SET twofa_code = NULL, twofa_expire = NULL 
                 WHERE id = ?"
            );
            $stmt->bind_param("i", $user_id);
            $stmt->execute();

            $conn->commit();

            unset($_SESSION['virement'], $_SESSION['twofa_attempts']);

            header("Location: dashboard.php?success=virement");
            exit;

        } catch (Exception $e) {
            $conn->rollback();
            $message = "Erreur lors de la transaction. Veuillez réessayer.";
            $message_type = "error";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Confirmation 2FA - BIAT Net</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* === VARIABLES BIAT === */
        :root {
            --biat-blue: #003366;         /* Bleu foncé BIAT */
            --biat-light-blue: #0055A4;    /* Bleu clair BIAT */
            --biat-orange: #FF6600;        /* Orange BIAT */
            --biat-dark-orange: #CC5200;   /* Orange foncé */
            --biat-gray: #F5F7FA;          /* Gris clair */
            --biat-dark-gray: #333333;     /* Texte principal */
            --biat-medium-gray: #666666;   /* Texte secondaire */
            --biat-green: #28A745;         /* Vert pour succès */
            --biat-red: #DC3545;           /* Rouge pour alertes */
            --biat-yellow: #FFC107;        /* Jaune pour avertissements */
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

        /* === SECTION HERO 2FA === */
        .confirmation-hero {
            background: linear-gradient(rgba(0, 51, 102, 0.85), rgba(0, 85, 164, 0.85)), 
                        url('../assets/bank_banner.jpg');
            background-size: cover;
            background-position: center;
            color: white;
            padding: 60px 0;
            margin-bottom: 40px;
            position: relative;
        }

        .hero-content {
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            gap: 20px;
        }

        .hero-content h1 {
            font-size: 36px;
            margin-bottom: 10px;
            line-height: 1.2;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.3);
        }

        .hero-content p {
            font-size: 18px;
            opacity: 0.9;
            max-width: 800px;
        }

        /* === MAIN CONTENT === */
        .main-content {
            padding: 40px 0;
        }

        .confirmation-container {
            background-color: white;
            border-radius: var(--border-radius);
            padding: 40px;
            box-shadow: var(--box-shadow);
            margin-bottom: 30px;
        }

        .page-header {
            text-align: center;
            margin-bottom: 40px;
            padding-bottom: 20px;
            border-bottom: 2px solid var(--biat-gray);
        }

        .page-header h2 {
            font-size: 32px;
            color: var(--biat-blue);
            margin-bottom: 15px;
            position: relative;
            display: inline-block;
        }

        .page-header h2::after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 50%;
            transform: translateX(-50%);
            width: 80px;
            height: 3px;
            background-color: var(--biat-orange);
        }

        .page-header p {
            color: var(--biat-medium-gray);
            max-width: 700px;
            margin: 20px auto 0;
            font-size: 18px;
        }

        /* === RECAPITULATIF VIRMENT === */
        .summary-card {
            background: linear-gradient(135deg, #1e3c72, #2a5298);
            color: white;
            border-radius: var(--border-radius);
            padding: 30px;
            margin-bottom: 40px;
            position: relative;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
        }

        .summary-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100" preserveAspectRatio="none"><path d="M0,0 L100,0 L100,100 Z" fill="rgba(255,255,255,0.1)"/></svg>');
            background-size: cover;
        }

        .summary-header {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 20px;
            position: relative;
            z-index: 1;
        }

        .summary-header i {
            font-size: 24px;
            color: #FFD700;
        }

        .summary-header h3 {
            font-size: 22px;
            margin: 0;
        }

        .summary-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            position: relative;
            z-index: 1;
        }

        .summary-item {
            padding: 15px;
            background-color: rgba(255, 255, 255, 0.1);
            border-radius: var(--border-radius);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .summary-label {
            font-size: 14px;
            opacity: 0.8;
            margin-bottom: 5px;
            display: block;
        }

        .summary-value {
            font-size: 18px;
            font-weight: 600;
        }

        .summary-value.amount {
            color: #FFD700;
            font-size: 28px;
            font-weight: 700;
        }

        /* === TIMER === */
        .timer-card {
            background-color: white;
            border-radius: var(--border-radius);
            padding: 25px;
            box-shadow: var(--box-shadow);
            margin-bottom: 30px;
            border-left: 4px solid var(--biat-orange);
            text-align: center;
        }

        .timer-header {
            display: flex;
            align-items: center;
            gap: 10px;
            justify-content: center;
            margin-bottom: 15px;
            color: var(--biat-blue);
            font-size: 18px;
            font-weight: 600;
        }

        .timer-display {
            font-size: 48px;
            font-weight: 800;
            color: var(--biat-blue);
            margin: 20px 0;
            font-family: 'Courier New', monospace;
        }

        .timer-display.expired {
            color: var(--biat-red);
        }

        .timer-message {
            color: var(--biat-medium-gray);
            font-size: 14px;
        }

        /* === SECTION CODE === */
        .code-section {
            background-color: white;
            border-radius: var(--border-radius);
            padding: 30px;
            box-shadow: var(--box-shadow);
            margin-bottom: 30px;
            border-left: 4px solid var(--biat-blue);
        }

        .section-header {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 20px;
        }

        .section-header h3 {
            font-size: 20px;
            color: var(--biat-blue);
            margin: 0;
        }

        /* === CODE INPUT === */
        .code-input-container {
            position: relative;
            margin-bottom: 20px;
        }

        .code-input {
            width: 100%;
            padding: 20px;
            border: 2px solid #ddd;
            border-radius: var(--border-radius);
            font-size: 32px;
            font-weight: bold;
            text-align: center;
            letter-spacing: 15px;
            background-color: white;
            color: var(--biat-dark-gray);
            transition: var(--transition);
            font-family: 'Courier New', monospace;
        }

        .code-input:focus {
            outline: none;
            border-color: var(--biat-blue);
            box-shadow: 0 0 0 3px rgba(0, 51, 102, 0.1);
        }

        .code-hint {
            display: block;
            text-align: center;
            color: var(--biat-medium-gray);
            font-size: 14px;
            margin-top: 10px;
        }

        .code-hint strong {
            color: var(--biat-blue);
        }

        /* === ATTEMPTS COUNTER === */
        .attempts-counter {
            background-color: rgba(255, 193, 7, 0.1);
            border: 2px solid rgba(255, 193, 7, 0.3);
            border-radius: var(--border-radius);
            padding: 15px;
            margin-bottom: 20px;
            text-align: center;
            color: var(--biat-medium-gray);
            font-size: 15px;
            border-left: 4px solid var(--biat-yellow);
        }

        .attempts-badge {
            display: inline-block;
            padding: 4px 12px;
            background-color: var(--biat-yellow);
            color: #212529;
            border-radius: 20px;
            font-weight: 600;
            margin-left: 10px;
        }

        /* === MESSAGES === */
        .message {
            padding: 15px 20px;
            border-radius: var(--border-radius);
            margin-bottom: 30px;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .error-message {
            background-color: rgba(220, 53, 69, 0.1);
            color: var(--biat-red);
            border-left: 4px solid var(--biat-red);
        }

        .success-message {
            background-color: rgba(40, 167, 69, 0.1);
            color: var(--biat-green);
            border-left: 4px solid var(--biat-green);
        }

        .warning-message {
            background-color: rgba(255, 193, 7, 0.1);
            color: var(--biat-yellow);
            border-left: 4px solid var(--biat-yellow);
        }

        /* === BOUTONS BIAT === */
        .biat-btn {
            padding: 12px 24px;
            border-radius: var(--border-radius);
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            border: none;
            font-size: 16px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            text-decoration: none;
            min-width: 200px;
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

        /* === BUTTONS GROUP === */
        .buttons-group {
            display: flex;
            gap: 20px;
            justify-content: center;
            flex-wrap: wrap;
            margin-top: 30px;
        }

        @media (max-width: 768px) {
            .buttons-group {
                flex-direction: column;
                align-items: center;
            }
            
            .biat-btn {
                width: 100%;
                max-width: 300px;
            }
        }

        /* === SECURITY INFO === */
        .security-info {
            background-color: rgba(0, 51, 102, 0.05);
            border-radius: var(--border-radius);
            padding: 25px;
            margin-top: 30px;
            border-left: 4px solid var(--biat-red);
        }

        .security-info h4 {
            color: var(--biat-blue);
            margin-bottom: 15px;
            font-size: 18px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .security-info ul {
            list-style: none;
            padding-left: 20px;
        }

        .security-info li {
            margin-bottom: 10px;
            color: var(--biat-medium-gray);
            display: flex;
            align-items: flex-start;
            gap: 8px;
        }

        .security-info i {
            color: var(--biat-red);
            font-size: 14px;
            margin-top: 3px;
        }

        /* === FOOTER BIAT === */
        .biat-footer {
            background-color: var(--biat-dark-gray);
            color: white;
            padding: 60px 0 30px;
            margin-top: 60px;
        }

        .footer-bottom {
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            padding-top: 30px;
            text-align: center;
            color: rgba(255, 255, 255, 0.7);
            font-size: 14px;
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

        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }

        .pulse {
            animation: pulse 2s infinite;
        }

        /* === RESPONSIVE === */
        @media (max-width: 768px) {
            .header-main .container {
                flex-direction: column;
                gap: 20px;
            }
            
            .biat-nav {
                flex-wrap: wrap;
                justify-content: center;
            }
            
            .hero-content h1 {
                font-size: 28px;
            }
            
            .confirmation-container {
                padding: 25px;
            }
            
            .summary-grid {
                grid-template-columns: 1fr;
            }
            
            .timer-display {
                font-size: 36px;
            }
            
            .code-input {
                font-size: 24px;
                padding: 15px;
                letter-spacing: 10px;
            }
            
            .buttons-group {
                flex-direction: column;
                align-items: center;
            }
        }
    </style>
</head>
<body>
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
                    <a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Tableau de Bord</a>
                    <a href="virement.php"><i class="fas fa-exchange-alt"></i> Virements</a>
                    <a href="historique.php"><i class="fas fa-history"></i> Historique</a>
                    <a href="profil.php"><i class="fas fa-user"></i> Mon Profil</a>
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

    <!-- SECTION HERO 2FA -->
    <section class="confirmation-hero">
        <div class="container">
            <div class="hero-content animate-fade">
                <h1>Confirmation Sécurisée</h1>
                <p>Authentification à deux facteurs pour valider votre virement</p>
            </div>
        </div>
    </section>

    <!-- MAIN CONTENT -->
    <main class="main-content">
        <div class="container">
            <div class="confirmation-container animate-fade">
                <!-- En-tête de la page -->
                <div class="page-header animate-fade">
                    <h2>Vérification du virement</h2>
                    <p>Un code de sécurité a été envoyé à votre adresse email</p>
                </div>

                <!-- Message d'alerte -->
                <?php if ($message): ?>
                    <div class="message <?= $message_type === 'error' ? 'error-message' : ($message_type === 'warning' ? 'warning-message' : 'success-message') ?> animate-fade">
                        <i class="fas fa-<?= 
                            $message_type === 'error' ? 'exclamation-circle' : 
                            ($message_type === 'warning' ? 'exclamation-triangle' : 'check-circle') 
                        ?>"></i>
                        <div><?= htmlspecialchars($message) ?></div>
                    </div>
                <?php endif; ?>

                <!-- Récapitulatif du virement -->
                <div class="summary-card animate-fade">
                    <div class="summary-header">
                        <i class="fas fa-file-invoice"></i>
                        <h3>Récapitulatif du virement</h3>
                    </div>
                    <div class="summary-grid">
                        <div class="summary-item">
                            <span class="summary-label">Expéditeur</span>
                            <span class="summary-value"><?= htmlspecialchars($prenom . ' ' . $nom) ?></span>
                        </div>
                        <div class="summary-item">
                            <span class="summary-label">Bénéficiaire</span>
                            <span class="summary-value"><?= htmlspecialchars($benef_nom) ?></span>
                        </div>
                        <div class="summary-item">
                            <span class="summary-label">Email bénéficiaire</span>
                            <span class="summary-value"><?= htmlspecialchars($benef_email) ?></span>
                        </div>
                        <div class="summary-item">
                            <span class="summary-label">Montant</span>
                            <span class="summary-value amount"><?= number_format($montant, 2) ?> DT</span>
                        </div>
                        <div class="summary-item">
                            <span class="summary-label">Date</span>
                            <span class="summary-value"><?= date('d/m/Y H:i') ?></span>
                        </div>
                    </div>
                </div>

                <!-- Timer -->
                <div class="timer-card animate-fade">
                    <div class="timer-header">
                        <i class="fas fa-clock"></i>
                        <span>Temps restant</span>
                    </div>
                    <div class="timer-display" id="timerDisplay">
                        <?php if ($time_left > 0): ?>
                            <?= floor($time_left / 60) ?>:<?= str_pad($time_left % 60, 2, '0', STR_PAD_LEFT) ?>
                        <?php else: ?>
                            00:00
                        <?php endif; ?>
                    </div>
                    <div class="timer-message" id="timerMessage">
                        <?php if ($time_left > 0): ?>
                            Temps restant pour saisir le code de sécurité
                        <?php else: ?>
                            Code expiré - Le virement a été annulé
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Compteur de tentatives -->
                <?php if (isset($_SESSION['twofa_attempts']) && $_SESSION['twofa_attempts'] > 0): ?>
                    <div class="attempts-counter animate-fade">
                        <i class="fas fa-exclamation-triangle"></i>
                        Tentatives incorrectes : 
                        <span class="attempts-badge"><?= $_SESSION['twofa_attempts'] ?> / 3</span>
                        - Après 3 tentatives, le virement sera bloqué
                    </div>
                <?php endif; ?>

                <!-- Saisie du code -->
                <div class="code-section animate-fade">
                    <div class="section-header">
                        <i class="fas fa-key"></i>
                        <h3>Saisissez le code de sécurité</h3>
                    </div>
                    
                    <form method="POST" novalidate>
                        <div class="code-input-container">
                            <input type="text" 
                                   id="code" 
                                   name="code" 
                                   class="code-input" 
                                   placeholder="123456" 
                                   maxlength="6" 
                                   pattern="\d{6}" 
                                   required
                                   autocomplete="off"
                                   autofocus>
                        </div>
                        <span class="code-hint">
                            Code de sécurité envoyé à : <strong><?= htmlspecialchars($email_utilisateur) ?></strong>
                        </span>

                        <div class="buttons-group">
                            <button type="submit" class="biat-btn biat-btn-success" id="submitBtn">
                                <i class="fas fa-check-circle"></i> Confirmer le virement
                            </button>
                            <a href="dashboard.php" class="biat-btn biat-btn-danger">
                                <i class="fas fa-times-circle"></i> Annuler le virement
                            </a>
                        </div>
                    </form>
                </div>

                <!-- Informations de sécurité -->
                <div class="security-info animate-fade">
                    <h4><i class="fas fa-shield-alt"></i> Informations de sécurité</h4>
                    <ul>
                        <li><i class="fas fa-exclamation-circle"></i> <strong>Ne partagez jamais votre code</strong> avec qui que ce soit</li>
                        <li><i class="fas fa-clock"></i> Le code est valable pendant <strong>5 minutes</strong></li>
                        <li><i class="fas fa-ban"></i> Après <strong>3 tentatives incorrectes</strong>, le virement sera bloqué</li>
                        <li><i class="fas fa-phone"></i> Si vous n'êtes pas à l'origine de cette opération, contactez immédiatement le <strong>71 100 100</strong></li>
                    </ul>
                </div>
            </div>
        </div>
    </main>

    <!-- FOOTER BIAT -->
    <footer class="biat-footer">
        <div class="container">
            <div class="footer-bottom">
                <p>&copy; 2026 BIAT - Banque Internationale Arabe de Tunisie. Tous droits réservés. | 
                <a href="#" style="color: rgba(255,255,255,0.7);">Mentions légales</a> | 
                <a href="#" style="color: rgba(255,255,255,0.7);">Politique de confidentialité</a> | 
                <a href="#" style="color: rgba(255,255,255,0.7);">Cookies</a></p>
                <p style="margin-top: 10px; font-size: 12px;">Agrément de la Banque Centrale de Tunisie N° XXXXXX</p>
            </div>
        </div>
    </footer>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const codeInput = document.getElementById('code');
            const timerDisplay = document.getElementById('timerDisplay');
            const timerMessage = document.getElementById('timerMessage');
            const submitBtn = document.getElementById('submitBtn');
            
            let timeLeft = <?= $time_left ?>;
            let timerActive = timeLeft > 0;

            // Timer function
            function updateTimer() {
                if (!timerActive) return;
                
                timeLeft--;
                
                if (timeLeft <= 0) {
                    timerActive = false;
                    timerDisplay.textContent = '00:00';
                    timerDisplay.classList.add('expired');
                    timerMessage.textContent = 'Code expiré - Le virement a été annulé';
                    codeInput.disabled = true;
                    submitBtn.disabled = true;
                    submitBtn.innerHTML = '<i class="fas fa-ban"></i> Code expiré';
                    return;
                }
                
                const minutes = Math.floor(timeLeft / 60);
                const seconds = timeLeft % 60;
                timerDisplay.textContent = `${minutes}:${seconds.toString().padStart(2, '0')}`;
                
                // Change color when less than 1 minute
                if (timeLeft < 60) {
                    timerDisplay.style.color = 'var(--biat-red)';
                    timerDisplay.classList.add('pulse');
                }
            }

            // Start timer if active
            if (timerActive) {
                updateTimer();
                const timerInterval = setInterval(updateTimer, 1000);
            }

            // Code input validation
            codeInput.addEventListener('input', function () {
                // Remove non-digits
                this.value = this.value.replace(/\D/g, '');
                
                // Limit to 6 digits
                if (this.value.length > 6) {
                    this.value = this.value.slice(0, 6);
                }
                
                // Auto-submit when 6 digits entered
                if (this.value.length === 6) {
                    this.form.submit();
                }
            });

            // Form validation
            const form = document.querySelector('form');
            form.addEventListener('submit', function (e) {
                const codeValue = codeInput.value;
                
                if (!/^\d{6}$/.test(codeValue)) {
                    e.preventDefault();
                    showMessage('Veuillez entrer un code à 6 chiffres valide.', 'error');
                    codeInput.focus();
                    return;
                }
                
                if (!timerActive) {
                    e.preventDefault();
                    showMessage('Le code a expiré. Veuillez annuler et recommencer le virement.', 'error');
                    return;
                }
                
                // Confirmation before submission
                if (!confirm('Confirmez-vous ce virement ? Cette action est irréversible.')) {
                    e.preventDefault();
                }
            });

            // Cancel button confirmation
            const cancelBtn = document.querySelector('.biat-btn-danger');
            if (cancelBtn) {
                cancelBtn.addEventListener('click', function(e) {
                    if (!confirm('Êtes-vous sûr de vouloir annuler ce virement ? Toutes les données seront perdues.')) {
                        e.preventDefault();
                    }
                });
            }

            // Function to show messages
            function showMessage(text, type) {
                // Remove existing messages
                const oldMessage = document.querySelector('.message');
                if (oldMessage) {
                    oldMessage.remove();
                }
                
                // Create new message
                const messageDiv = document.createElement('div');
                messageDiv.className = `message ${type === 'error' ? 'error-message' : (type === 'warning' ? 'warning-message' : 'info-message')} animate-fade`;
                messageDiv.innerHTML = `
                    <i class="fas fa-${type === 'error' ? 'exclamation-circle' : (type === 'warning' ? 'exclamation-triangle' : 'info-circle')}"></i>
                    <div>${text}</div>
                `;
                
                // Insert after the timer card
                const timerCard = document.querySelector('.timer-card');
                timerCard.parentNode.insertBefore(messageDiv, timerCard.nextSibling);
                
                // Auto-remove after 5 seconds
                setTimeout(() => {
                    if (messageDiv.parentNode) {
                        messageDiv.style.opacity = '0';
                        messageDiv.style.transition = 'opacity 0.5s ease';
                        setTimeout(() => {
                            if (messageDiv.parentNode) {
                                messageDiv.parentNode.removeChild(messageDiv);
                            }
                        }, 500);
                    }
                }, 5000);
            }

            // Animation au défilement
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

            // Focus on code input
            codeInput.focus();
            
            // Auto-select all text when focusing
            codeInput.addEventListener('focus', function() {
                this.select();
            });
        });
    </script>
</body>
</html>
<?php
// config/cookies.php

// Fonction pour définir un cookie sécurisé
function setSecureCookie($name, $value, $days = 30) {
    $expires = time() + ($days * 24 * 60 * 60);
    $secure = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on');
    
    setcookie(
        $name,
        $value,
        [
            'expires' => $expires,
            'path' => '/',
            'domain' => $_SERVER['HTTP_HOST'],
            'secure' => $secure,
            'httponly' => true,
            'samesite' => 'Strict'
        ]
    );
}

// Vérifier le consentement pour les cookies analytics
function canUseAnalyticsCookies() {
    $consent = $_COOKIE['cookie_consent'] ?? '';
    return ($consent === 'all');
}

// Vérifier le consentement pour les cookies de préférence
function canUsePreferenceCookies() {
    $consent = $_COOKIE['cookie_consent'] ?? '';
    return ($consent === 'all');
}

// Initialiser les cookies après connexion
function initUserCookies($userId) {
    // Cookie de session sécurisé
    setSecureCookie('user_session_id', session_id(), 0); // Session seulement
    
    // Cookie de préférence si accepté
    if (canUsePreferenceCookies()) {
        setSecureCookie('biat_user_id', $userId, 30);
    }
}
<?php
session_start();
include("../config/db.php");
include("../config/cookies.php"); // Ajouter cette ligne

// ... code existant ...

// Initialiser les cookies après authentification
initUserCookies($id);

// Gérer les préférences de cookies depuis l'URL
if (isset($_GET['cookies'])) {
    if ($_GET['cookies'] === 'accept_all') {
        setSecureCookie('cookie_consent', 'all', 365);
        setSecureCookie('analytics_cookies', 'accepted', 365);
        setSecureCookie('preference_cookies', 'accepted', 365);
        header('Location: dashboard.php');
        exit;
    } elseif ($_GET['cookies'] === 'reject') {
        setSecureCookie('cookie_consent', 'rejected', 365);
        // Supprimer les cookies non essentiels
        setcookie('analytics_cookies', '', time() - 3600, '/');
        setcookie('preference_cookies', '', time() - 3600, '/');
        header('Location: dashboard.php');
        exit;
    }
}

// Utiliser les cookies pour personnaliser l'expérience
$userTheme = 'light';
if (canUsePreferenceCookies() && isset($_COOKIE['biat_theme'])) {
    $userTheme = $_COOKIE['biat_theme'];
}

$userLanguage = 'fr';
if (canUsePreferenceCookies() && isset($_COOKIE['biat_lang'])) {
    $userLanguage = $_COOKIE['biat_lang'];
}
?>