<?php
include("../config/db.php");

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

$id = $_SESSION['user_id'];
$message = '';

// Ajouter la colonne carte_active si elle n'existe pas
$check_column = $conn->query("SHOW COLUMNS FROM utilisateurs LIKE 'carte_active'");
if ($check_column->num_rows == 0) {
    $conn->query("ALTER TABLE utilisateurs ADD COLUMN carte_active TINYINT DEFAULT 1");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['bloquer'])) {
        $stmt = $conn->prepare("UPDATE utilisateurs SET carte_active = 0 WHERE id = ?");
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            $message = "<div class='message success-message animate-fade'><i class='fas fa-check-circle'></i> Votre carte a été bloquée avec succès.</div>";
        } else {
            $message = "<div class='message error-message animate-fade'><i class='fas fa-exclamation-circle'></i> Une erreur est survenue. Veuillez réessayer.</div>";
        }
    } elseif (isset($_POST['debloquer'])) {
        $stmt = $conn->prepare("UPDATE utilisateurs SET carte_active = 1 WHERE id = ?");
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            $message = "<div class='message success-message animate-fade'><i class='fas fa-check-circle'></i> Votre carte a été débloquée avec succès.</div>";
        } else {
            $message = "<div class='message error-message animate-fade'><i class='fas fa-exclamation-circle'></i> Une erreur est survenue. Veuillez réessayer.</div>";
        }
    }
}

$stmt = $conn->prepare("SELECT nom, prenom, carte_active, numero_carte, date_expiration FROM utilisateurs WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

$nom = $user['nom'] ?? '';
$prenom = $user['prenom'] ?? '';
$carte_active = $user['carte_active'] ?? 1;
$numero_carte = $user['numero_carte'] ?? '';
$date_expiration = $user['date_expiration'] ?? '11/28';

if (strlen($numero_carte) == 16) {
    $numero_carte = substr($numero_carte, 0, 4) . ' ' . substr($numero_carte, 4, 4) . ' ' . 
                   substr($numero_carte, 8, 4) . ' ' . substr($numero_carte, 12, 4);
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion de la Carte - BIAT Net</title>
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

        /* === SECTION HERO === */
        .dashboard-hero {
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

        .card-management-container {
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

        /* === CARD PREVIEW === */
        .card-preview {
            background: linear-gradient(135deg, #1e3c72, #2a5298);
            color: white;
            border-radius: var(--border-radius);
            padding: 40px;
            margin-bottom: 40px;
            position: relative;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
        }

        .card-preview::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100" preserveAspectRatio="none"><path d="M0,0 L100,0 L100,100 Z" fill="rgba(255,255,255,0.1)"/></svg>');
            background-size: cover;
        }

        .card-header-preview {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            position: relative;
            z-index: 1;
        }

        .biat-card-logo-preview {
            font-size: 24px;
            font-weight: bold;
            color: #FFD700;
        }

        .card-type-preview {
            font-weight: bold;
            font-size: 20px;
            color: #FFD700;
        }

        .card-number-preview {
            font-family: 'Courier New', monospace;
            font-size: 28px;
            letter-spacing: 3px;
            margin: 30px 0;
            text-align: center;
            position: relative;
            z-index: 1;
            text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.5);
        }

        .card-details-preview {
            display: flex;
            justify-content: space-between;
            margin-top: 20px;
            position: relative;
            z-index: 1;
        }

        .card-holder-preview, .card-expiry-preview {
            font-size: 16px;
            opacity: 0.9;
        }

        /* === STATUS CARD === */
        .status-card {
            background-color: white;
            border-radius: var(--border-radius);
            padding: 30px;
            box-shadow: var(--box-shadow);
            margin-bottom: 30px;
            border-left: 4px solid;
            transition: var(--transition);
        }

        .status-card.active {
            border-left-color: var(--biat-green);
        }

        .status-card.blocked {
            border-left-color: var(--biat-red);
        }

        .status-header {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 20px;
        }

        .status-icon {
            font-size: 32px;
        }

        .status-card.active .status-icon {
            color: var(--biat-green);
        }

        .status-card.blocked .status-icon {
            color: var(--biat-red);
        }

        .status-header h3 {
            font-size: 24px;
            color: var(--biat-blue);
            margin: 0;
        }

        .status-message {
            color: var(--biat-medium-gray);
            font-size: 16px;
            line-height: 1.6;
        }

        /* === ACTIONS === */
        .actions-container {
            background-color: white;
            border-radius: var(--border-radius);
            padding: 30px;
            box-shadow: var(--box-shadow);
            margin-bottom: 30px;
        }

        .actions-title {
            font-size: 24px;
            color: var(--biat-blue);
            margin-bottom: 25px;
            text-align: center;
        }

        .actions-grid {
            display: flex;
            gap: 20px;
            justify-content: center;
            flex-wrap: wrap;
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

        .biat-btn-warning {
            background-color: #ffc107;
            color: #212529;
            border: 2px solid #ffc107;
        }

        .biat-btn-warning:hover {
            background-color: #e0a800;
            transform: translateY(-2px);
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
            justify-content: center;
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

        /* === SECURITY INFO === */
        .security-info {
            background-color: rgba(0, 51, 102, 0.05);
            border-radius: var(--border-radius);
            padding: 25px;
            margin-top: 30px;
            border-left: 4px solid var(--biat-orange);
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
            align-items: center;
            gap: 8px;
        }

        .security-info i {
            color: var(--biat-orange);
            font-size: 14px;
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
            
            .card-preview {
                padding: 25px;
            }
            
            .card-number-preview {
                font-size: 20px;
                letter-spacing: 2px;
            }
            
            .actions-grid {
                flex-direction: column;
                align-items: center;
            }
            
            .biat-btn {
                width: 100%;
                max-width: 300px;
            }
        }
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

        /* === HEADER BIAT (Comme dans le dashboard) === */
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

        /* === SECTION HERO HISTORIQUE === */
        .history-hero {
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
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 40px;
        }

        .page-title h1 {
            font-size: 36px;
            margin-bottom: 15px;
            line-height: 1.2;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.3);
        }

        .page-title p {
            font-size: 18px;
            opacity: 0.9;
            max-width: 600px;
        }

        .balance-display {
            background-color: rgba(255, 255, 255, 0.15);
            padding: 25px;
            border-radius: var(--border-radius);
            border: 2px solid rgba(255, 255, 255, 0.3);
            min-width: 300px;
            backdrop-filter: blur(10px);
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.2);
        }

        .balance-label {
            font-size: 16px;
            opacity: 0.9;
            margin-bottom: 10px;
            display: block;
            font-weight: 500;
        }

        .balance-amount {
            font-size: 42px;
            font-weight: 800;
            margin: 0;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.3);
        }

        /* === STATISTIQUES === */
        .stats-section {
            padding: 40px 0;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }

        .stat-card {
            background-color: white;
            border-radius: var(--border-radius);
            padding: 25px;
            box-shadow: var(--box-shadow);
            text-align: center;
            border-top: 4px solid var(--biat-blue);
            transition: var(--transition);
        }

        .stat-card:hover {
            transform: translateY(-5px);
            border-top-color: var(--biat-orange);
            box-shadow: 0 10px 25px rgba(0, 51, 102, 0.15);
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            background-color: rgba(0, 51, 102, 0.1);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 15px;
        }

        .stat-icon i {
            font-size: 24px;
            color: var(--biat-blue);
        }

        .stat-label {
            font-size: 14px;
            color: var(--biat-medium-gray);
            margin-bottom: 5px;
        }

        .stat-value {
            font-size: 28px;
            font-weight: 700;
            color: var(--biat-dark-gray);
        }

        .stat-value.sent {
            color: var(--biat-red);
        }

        .stat-value.received {
            color: var(--biat-green);
        }

        /* === FILTRES === */
        .filters-section {
            background-color: white;
            border-radius: var(--border-radius);
            padding: 25px;
            box-shadow: var(--box-shadow);
            margin-bottom: 30px;
        }

        .filters-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .filters-header h3 {
            font-size: 20px;
            color: var(--biat-blue);
            margin: 0;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .filters-buttons {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .filter-btn {
            padding: 8px 16px;
            border-radius: 20px;
            background-color: transparent;
            border: 2px solid var(--biat-gray);
            color: var(--biat-medium-gray);
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
        }

        .filter-btn:hover {
            border-color: var(--biat-blue);
            color: var(--biat-blue);
        }

        .filter-btn.active {
            background-color: var(--biat-blue);
            border-color: var(--biat-blue);
            color: white;
        }

        /* === TABLEAU DES TRANSACTIONS === */
        .transactions-section {
            background-color: white;
            border-radius: var(--border-radius);
            padding: 0;
            box-shadow: var(--box-shadow);
            overflow: hidden;
            margin-bottom: 40px;
        }

        .section-header {
            padding: 25px;
            border-bottom: 2px solid var(--biat-gray);
        }

        .section-header h3 {
            font-size: 20px;
            color: var(--biat-blue);
            margin: 0;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .transactions-table {
            width: 100%;
            border-collapse: collapse;
        }

        .transactions-table thead {
            background-color: var(--biat-gray);
        }

        .transactions-table th {
            padding: 15px 20px;
            text-align: left;
            color: var(--biat-blue);
            font-weight: 600;
            border-bottom: 2px solid #ddd;
            cursor: pointer;
            user-select: none;
        }

        .transactions-table th:hover {
            background-color: rgba(0, 51, 102, 0.05);
        }

        .transactions-table th i {
            margin-left: 5px;
            opacity: 0.5;
        }

        .transactions-table tbody tr {
            border-bottom: 1px solid #eee;
            transition: var(--transition);
        }

        .transactions-table tbody tr:hover {
            background-color: rgba(0, 51, 102, 0.02);
        }

        .transactions-table td {
            padding: 15px 20px;
            vertical-align: middle;
        }

        /* === BADGES TYPE TRANSACTION === */
        .transaction-type {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 600;
        }

        .transaction-type.sent {
            background-color: rgba(220, 53, 69, 0.1);
            color: var(--biat-red);
        }

        .transaction-type.received {
            background-color: rgba(40, 167, 69, 0.1);
            color: var(--biat-green);
        }

        /* === DETAILS TRANSACTION === */
        .transaction-details {
            display: flex;
            flex-direction: column;
        }

        .transaction-amount {
            font-weight: 700;
            font-size: 18px;
        }

        .transaction-amount.sent {
            color: var(--biat-red);
        }

        .transaction-amount.received {
            color: var(--biat-green);
        }

        .transaction-date {
            color: var(--biat-medium-gray);
            font-size: 14px;
        }

        .transaction-person {
            font-weight: 600;
            color: var(--biat-dark-gray);
        }

        .transaction-email {
            color: var(--biat-medium-gray);
            font-size: 13px;
        }

        /* === ETAT VIDE === */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: var(--biat-medium-gray);
        }

        .empty-icon {
            font-size: 64px;
            color: #ddd;
            margin-bottom: 20px;
            opacity: 0.5;
        }

        .empty-state h4 {
            color: var(--biat-blue);
            margin-bottom: 10px;
            font-size: 20px;
        }

        .empty-state p {
            margin-bottom: 25px;
            max-width: 500px;
            margin-left: auto;
            margin-right: auto;
        }

        /* === SECTION EXPORT === */
        .export-section {
            background-color: white;
            border-radius: var(--border-radius);
            padding: 25px;
            box-shadow: var(--box-shadow);
            margin-top: 30px;
            border-left: 4px solid var(--biat-orange);
            margin-bottom: 60px;
        }

        .export-header {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 15px;
            color: var(--biat-blue);
            font-size: 18px;
            font-weight: 600;
        }

        .export-options {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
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

        /* === RESPONSIVE === */
        @media (max-width: 992px) {
            .biat-nav {
                gap: 20px;
            }
            
            .page-title h1 {
                font-size: 28px;
            }
            
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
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
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .filters-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }
            
            .transactions-table {
                display: block;
                overflow-x: auto;
            }
            
            .transactions-table th,
            .transactions-table td {
                padding: 12px 15px;
                font-size: 14px;
            }
            
            .security-grid {
                grid-template-columns: 1fr;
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
                <!-- LOGO BIAT CLIQUABLE AVEC IMAGE LOCALE -->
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
                    <a href="bloquer_carte.php" class="active"><i class="fas fa-credit-card"></i> Gestion Carte</a>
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

    <!-- SECTION HERO -->
    <section class="dashboard-hero">
        <div class="container">
            <div class="hero-content animate-fade">
                <h1>Gestion de votre carte BIAT</h1>
                <p>Bloquez ou débloquez votre carte bancaire en cas de perte ou de vol</p>
            </div>
        </div>
    </section>

    <!-- MAIN CONTENT -->
    <main class="main-content">
        <div class="container">
            <div class="card-management-container animate-fade">
                <!-- Message de confirmation -->
                <?php echo $message; ?>

                <!-- En-tête de la page -->
                <div class="page-header animate-fade">
                    <h2>Votre carte BIAT</h2>
                    <p>Visualisez le statut de votre carte et gérez sa sécurité</p>
                </div>

                <!-- Prévisualisation de la carte -->
                <div class="card-preview animate-fade">
                    <div class="card-header-preview">
                        <div class="biat-card-logo-preview">BIAT</div>
                        <div class="card-type-preview">VISA</div>
                    </div>
                    <div class="card-number-preview"><?= htmlspecialchars($numero_carte) ?></div>
                    <div class="card-details-preview">
                        <div class="card-holder-preview">
                            <div style="font-size: 12px; opacity: 0.7;">TITULAIRE</div>
                            <div style="font-size: 16px; font-weight: bold;"><?= strtoupper(htmlspecialchars($prenom . ' ' . $nom)) ?></div>
                        </div>
                        <div class="card-expiry-preview">
                            <div style="font-size: 12px; opacity: 0.7;">VALIDITÉ</div>
                            <div style="font-size: 16px; font-weight: bold;"><?= htmlspecialchars($date_expiration) ?></div>
                        </div>
                    </div>
                </div>

                <!-- Statut de la carte -->
                <div class="status-card <?= $carte_active ? 'active' : 'blocked' ?> animate-fade">
                    <div class="status-header">
                        <i class="fas <?= $carte_active ? 'fa-check-circle' : 'fa-ban' ?> status-icon"></i>
                        <h3>Statut : <?= $carte_active ? 'ACTIVE' : 'BLOQUÉE' ?></h3>
                    </div>
                    <div class="status-message">
                        <?php if ($carte_active): ?>
                            Votre carte BIAT est actuellement <strong>active</strong> et peut être utilisée pour tous vos paiements et retraits. 
                            Elle est liée à votre compte principal et fonctionne normalement.
                        <?php else: ?>
                            Votre carte BIAT est actuellement <strong>bloquée</strong>. Aucune transaction ne peut être effectuée avec cette carte. 
                            Les paiements en ligne et les retraits aux distributeurs sont temporairement désactivés.
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Actions -->
                <div class="actions-container animate-fade">
                    <h3 class="actions-title">Actions disponibles</h3>
                    <div class="actions-grid">
                        <?php if ($carte_active): ?>
                            <form method="POST" style="margin: 0;">
                                <button type="submit" name="bloquer" class="biat-btn biat-btn-danger">
                                    <i class="fas fa-ban"></i> Bloquer la carte
                                </button>
                            </form>
                        <?php else: ?>
                            <form method="POST" style="margin: 0;">
                                <button type="submit" name="debloquer" class="biat-btn biat-btn-success">
                                    <i class="fas fa-unlock"></i> Débloquer la carte
                                </button>
                            </form>
                        <?php endif; ?>
                        
                        <a href="dashboard.php" class="biat-btn biat-btn-secondary">
                            <i class="fas fa-arrow-left"></i> Retour au tableau de bord
                        </a>
                    </div>
                </div>

                <!-- Informations de sécurité -->
                <div class="security-info animate-fade">
                    <h4><i class="fas fa-shield-alt"></i> Informations importantes</h4>
                    <ul>
                        <li><i class="fas fa-exclamation-triangle"></i> <strong>Bloquez immédiatement votre carte</strong> en cas de perte ou de vol</li>
                        <li><i class="fas fa-clock"></i> Le blocage prend effet instantanément et empêche toute nouvelle transaction</li>
                        <li><i class="fas fa-credit-card"></i> Les transactions effectuées avant le blocage restent sous votre responsabilité</li>
                        <li><i class="fas fa-phone"></i> Contactez le service client au 71 100 100 pour toute assistance supplémentaire</li>
                        <li><i class="fas fa-file-alt"></i> Une nouvelle carte vous sera envoyée sous 5 à 7 jours ouvrés si nécessaire</li>
                    </ul>
                </div>
            </div>
        </div>
    </main>

    <!-- FOOTER BIAT -->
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
                <a href="#" style="color: rgba(255,255,255,0.7);">Cookies</a></p>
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

            // Confirmation pour le blocage de carte
            const blocageForm = document.querySelector('form[action*="bloquer_carte"]');
            if (blocageForm) {
                blocageForm.addEventListener('submit', function(e) {
                    if (this.querySelector('button[name="bloquer"]')) {
                        if (!confirm('Êtes-vous sûr de vouloir bloquer votre carte ? Cette action est immédiate.')) {
                            e.preventDefault();
                        }
                    }
                });
            }
        });
    </script>
</body>
</html>