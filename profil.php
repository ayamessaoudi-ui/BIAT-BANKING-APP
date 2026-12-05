<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

include("../config/db.php");

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

$id = $_SESSION['user_id'];
$message = "";
$message_type = "";

/* Mise à jour du profil */
if (isset($_POST['update'])) {
    $nom = trim($_POST['nom']);
    $prenom = trim($_POST['prenom']);
    $date_naissance = $_POST['date_naissance'];
    $lieu_naissance = trim($_POST['lieu_naissance']);
    $email = trim($_POST['email']);
    $telephone = trim($_POST['telephone']);

    // Validation de l'email unique (sauf pour l'utilisateur courant)
    $stmt = $conn->prepare("SELECT id FROM utilisateurs WHERE email = ? AND id != ?");
    $stmt->bind_param("si", $email, $id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $message = "Cet email est déjà utilisé par un autre compte.";
        $message_type = "error";
    } else {
        if (!empty($_POST['password'])) {
            $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
            $sql = "UPDATE utilisateurs 
                    SET nom=?, prenom=?, date_naissance=?, lieu_naissance=?, email=?, telephone=?, password=? 
                    WHERE id=?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param(
                "sssssssi",
                $nom,
                $prenom,
                $date_naissance,
                $lieu_naissance,
                $email,
                $telephone,
                $password,
                $id
            );
        } else {
            $sql = "UPDATE utilisateurs 
                    SET nom=?, prenom=?, date_naissance=?, lieu_naissance=?, email=?, telephone=? 
                    WHERE id=?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param(
                "ssssssi",
                $nom,
                $prenom,
                $date_naissance,
                $lieu_naissance,
                $email,
                $telephone,
                $id
            );
        }

        if ($stmt->execute()) {
            // Mettre à jour les informations de session si nécessaire
            $_SESSION['user_name'] = $prenom . ' ' . $nom;
            
            header("Location: profil.php?success=1");
            exit;
        } else {
            $message = "Une erreur est survenue lors de la mise à jour.";
            $message_type = "error";
        }
    }
}

/* Récupération des données */
$user = $conn->query("SELECT * FROM utilisateurs WHERE id = $id")->fetch_assoc();

$nom = $user['nom'] ?? '';
$prenom = $user['prenom'] ?? '';
$solde = $user['solde'] ?? 0;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mon Profil - BIAT Net</title>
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

        /* === SECTION HERO PROFIL === */
        .profile-hero {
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

        .profile-container {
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

        /* === USER AVATAR === */
        .user-avatar-section {
            text-align: center;
            margin-bottom: 30px;
        }

        .user-avatar {
            width: 120px;
            height: 120px;
            background: linear-gradient(135deg, #1e3c72, #2a5298);
            border-radius: 50%;
            margin: 0 auto 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 48px;
            font-weight: bold;
            box-shadow: var(--box-shadow);
            border: 4px solid white;
            position: relative;
            z-index: 1;
        }

        .user-name {
            font-size: 24px;
            font-weight: 700;
            color: var(--biat-blue);
            margin-bottom: 5px;
        }

        .user-email {
            color: var(--biat-medium-gray);
            font-size: 16px;
        }

        /* === SOLDE DISPLAY === */
        .solde-display {
            background: linear-gradient(135deg, #1e3c72, #2a5298);
            color: white;
            border-radius: var(--border-radius);
            padding: 30px;
            margin-bottom: 40px;
            position: relative;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            text-align: center;
        }

        .solde-display::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100" preserveAspectRatio="none"><path d="M0,0 L100,0 L100,100 Z" fill="rgba(255,255,255,0.1)"/></svg>');
            background-size: cover;
        }

        .solde-label {
            font-size: 18px;
            opacity: 0.9;
            margin-bottom: 10px;
            display: block;
            position: relative;
            z-index: 1;
        }

        .solde-amount {
            font-size: 48px;
            font-weight: 800;
            margin: 0;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.3);
            position: relative;
            z-index: 1;
        }

        /* === FORMULAIRE PROFIL === */
        .form-container {
            background-color: white;
            border-radius: var(--border-radius);
            padding: 30px;
            box-shadow: var(--box-shadow);
            margin-bottom: 30px;
            border-left: 4px solid var(--biat-blue);
        }

        .form-header {
            margin-bottom: 30px;
            padding-bottom: 15px;
            border-bottom: 2px solid var(--biat-gray);
        }

        .form-header h3 {
            font-size: 24px;
            color: var(--biat-blue);
            margin: 0;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        /* === FORM STYLES === */
        .form-group {
            margin-bottom: 25px;
        }

        .form-label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--biat-blue);
            font-size: 15px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #ddd;
            border-radius: var(--border-radius);
            font-size: 16px;
            transition: var(--transition);
            background-color: white;
            color: var(--biat-dark-gray);
        }

        .form-control:focus {
            outline: none;
            border-color: var(--biat-blue);
            box-shadow: 0 0 0 3px rgba(0, 51, 102, 0.1);
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
            }
        }

        .input-hint {
            display: block;
            margin-top: 5px;
            color: var(--biat-medium-gray);
            font-size: 13px;
        }

        /* === SECTION TITRES === */
        .section-title {
            color: var(--biat-blue);
            font-size: 20px;
            margin: 30px 0 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--biat-gray);
            display: flex;
            align-items: center;
            gap: 10px;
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

        .info-message {
            background-color: rgba(0, 51, 102, 0.1);
            color: var(--biat-blue);
            border-left: 4px solid var(--biat-blue);
        }

        /* === CARTE INFO === */
        .card-info {
            background-color: white;
            border-radius: var(--border-radius);
            padding: 30px;
            box-shadow: var(--box-shadow);
            margin-bottom: 30px;
            border-left: 4px solid var(--biat-orange);
        }

        .card-info h4 {
            color: var(--biat-blue);
            margin-bottom: 20px;
            font-size: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
        }

        .info-item {
            padding: 15px;
            background-color: rgba(0, 51, 102, 0.03);
            border-radius: var(--border-radius);
            border: 1px solid rgba(0, 51, 102, 0.1);
        }

        .info-label {
            color: var(--biat-medium-gray);
            font-weight: 500;
            font-size: 14px;
            margin-bottom: 5px;
            display: block;
        }

        .info-value {
            color: var(--biat-dark-gray);
            font-weight: 600;
            font-size: 16px;
        }

        .info-value.sensitive {
            letter-spacing: 2px;
            color: var(--biat-blue);
            font-family: 'Courier New', monospace;
        }

        /* === SECURITY WARNING === */
        .security-warning {
            background-color: rgba(255, 193, 7, 0.1);
            border: 2px solid rgba(255, 193, 7, 0.3);
            border-radius: var(--border-radius);
            padding: 20px;
            margin-top: 30px;
            text-align: center;
            color: var(--biat-medium-gray);
            font-size: 15px;
            border-left: 4px solid #ffc107;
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
            
            .profile-container {
                padding: 25px;
            }
            
            .solde-amount {
                font-size: 36px;
            }
            
            .form-container {
                padding: 20px;
            }
            
            .user-avatar {
                width: 100px;
                height: 100px;
                font-size: 36px;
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
                    <a href="profil.php" class="active"><i class="fas fa-user"></i> Mon Profil</a>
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

    <!-- SECTION HERO PROFIL -->
    <section class="profile-hero">
        <div class="container">
            <div class="hero-content animate-fade">
                <h1>Mon Profil</h1>
                <p>Gérez vos informations personnelles et vos préférences de sécurité</p>
            </div>
        </div>
    </section>

    <!-- MAIN CONTENT -->
    <main class="main-content">
        <div class="container">
            <div class="profile-container animate-fade">
                <!-- En-tête de la page -->
                

                <!-- Avatar et informations utilisateur -->
                <div class="user-avatar-section animate-fade">
                    <div class="user-avatar">
                        <?= strtoupper(substr($prenom, 0, 1) . substr($nom, 0, 1)) ?>
                    </div>
                    <div class="user-name"><?= htmlspecialchars($prenom . ' ' . $nom) ?></div>
                    <div class="user-email"><?= htmlspecialchars($user['email']) ?></div>
                </div>

                <!-- Message d'alerte -->
                <?php if (isset($_GET['success']) && $_GET['success'] == 1): ?>
                    <div class="message success-message animate-fade">
                        <i class="fas fa-check-circle"></i>
                        <div>Profil mis à jour avec succès</div>
                    </div>
                <?php elseif ($message): ?>
                    <div class="message error-message animate-fade">
                        <i class="fas fa-exclamation-circle"></i>
                        <div><?= htmlspecialchars($message) ?></div>
                    </div>
                <?php endif; ?>

                <!-- Affichage du solde -->
                <div class="solde-display animate-fade">
                    <span class="solde-label">Solde de votre compte</span>
                    <h2 class="solde-amount"><?= number_format($solde, 2) ?> DT</h2>
                </div>

                <!-- Formulaire de modification -->
                <div class="form-container animate-fade">
                    <div class="form-header">
                        <h3><i class="fas fa-user-edit"></i> Modifier mes informations</h3>
                    </div>

                    <form method="POST" novalidate>
                        <h4 class="section-title"><i class="fas fa-id-card"></i> Informations personnelles</h4>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="nom" class="form-label">
                                    <i class="fas fa-user"></i> Nom
                                </label>
                                <input type="text" id="nom" name="nom" class="form-control" 
                                       value="<?= htmlspecialchars($user['nom']) ?>" required 
                                       pattern="^[A-Za-zÀ-ÖØ-öø-ÿ\s\-]+$" 
                                       title="Lettres latines uniquement, sans chiffres ni symboles.">
                                <span class="input-hint">Lettres latines uniquement</span>
                            </div>
                            
                            <div class="form-group">
                                <label for="prenom" class="form-label">
                                    <i class="fas fa-user"></i> Prénom
                                </label>
                                <input type="text" id="prenom" name="prenom" class="form-control" 
                                       value="<?= htmlspecialchars($user['prenom']) ?>" required 
                                       pattern="^[A-Za-zÀ-ÖØ-öø-ÿ\s\-]+$" 
                                       title="Lettres latines uniquement, sans chiffres ni symboles.">
                                <span class="input-hint">Lettres latines uniquement</span>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="date_naissance" class="form-label">
                                    <i class="fas fa-birthday-cake"></i> Date de naissance
                                </label>
                                <input type="date" id="date_naissance" name="date_naissance" 
                                       class="form-control" value="<?= $user['date_naissance'] ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="lieu_naissance" class="form-label">
                                    <i class="fas fa-map-marker-alt"></i> Lieu de naissance
                                </label>
                                <input type="text" id="lieu_naissance" name="lieu_naissance" 
                                       class="form-control" value="<?= htmlspecialchars($user['lieu_naissance']) ?>" required>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="email" class="form-label">
                                    <i class="fas fa-envelope"></i> Email
                                </label>
                                <input type="email" id="email" name="email" class="form-control" 
                                       value="<?= htmlspecialchars($user['email']) ?>" required>
                                <span class="input-hint">Adresse email valide</span>
                            </div>
                            
                            <div class="form-group">
                                <label for="telephone" class="form-label">
                                    <i class="fas fa-phone"></i> Téléphone
                                </label>
                                <input type="text" id="telephone" name="telephone" class="form-control" 
                                       value="<?= htmlspecialchars($user['telephone']) ?>" required 
                                       pattern="^[0-9]{8,15}$" 
                                       title="Chiffres uniquement (8 à 15 chiffres).">
                                <span class="input-hint">8 à 15 chiffres</span>
                            </div>
                        </div>

                        <h4 class="section-title"><i class="fas fa-lock"></i> Sécurité du compte</h4>
                        
                        <div class="form-group">
                            <label for="password" class="form-label">
                                <i class="fas fa-key"></i> Nouveau mot de passe
                            </label>
                            <input type="password" id="password" name="password" 
                                   class="form-control" placeholder="Laissez vide pour ne pas changer"
                                   minlength="6">
                            <span class="input-hint">Minimum 6 caractères</span>
                        </div>

                        <button type="submit" name="update" class="biat-btn biat-btn-primary" style="width: 100%; padding: 15px; font-size: 16px; margin-top: 20px;">
                            <i class="fas fa-save"></i> Enregistrer les modifications
                        </button>
                    </form>
                </div>

                <!-- Informations de carte bancaire -->
                <div class="card-info animate-fade">
                    <h4><i class="fas fa-credit-card"></i> Informations de carte bancaire</h4>
                    <div class="info-grid">
                        <div class="info-item">
                            <span class="info-label">Numéro de carte</span>
                            <span class="info-value sensitive">**** **** **** <?= substr($user['numero_carte'], -4) ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">CVV</span>
                            <span class="info-value sensitive">***</span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Code PIN</span>
                            <span class="info-value sensitive">****</span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Date d'expiration</span>
                            <span class="info-value"><?= $user['date_expiration'] ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Type d'identité</span>
                            <span class="info-value"><?= htmlspecialchars($user['identite']) ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Statut de la carte</span>
                            <span class="info-value">
                                <?= $user['carte_active'] ? 
                                    '<span style="color: var(--biat-green);"><i class="fas fa-check-circle"></i> Active</span>' : 
                                    '<span style="color: var(--biat-red);"><i class="fas fa-ban"></i> Bloquée</span>' ?>
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Informations de compte -->
                <div class="card-info animate-fade">
                    <h4><i class="fas fa-info-circle"></i> Détails du compte</h4>
                    <div class="info-grid">
                        <div class="info-item">
                            <span class="info-label">Numéro de client</span>
                            <span class="info-value"><?= str_pad($id, 8, '0', STR_PAD_LEFT) ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Date de création</span>
                            <span class="info-value"><?= date('d/m/Y', strtotime($user['created_at'])) ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Email vérifié</span>
                            <span class="info-value">
                                <?= $user['email_verified'] ? 
                                    '<span style="color: var(--biat-green);"><i class="fas fa-check-circle"></i> Oui</span>' : 
                                    '<span style="color: var(--biat-red);"><i class="fas fa-times-circle"></i> Non</span>' ?>
                            </span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Dernière connexion</span>
                            <span class="info-value">Aujourd'hui</span>
                        </div>
                    </div>
                </div>

                <!-- Avertissement de sécurité -->
                <div class="security-warning animate-fade">
                    <i class="fas fa-exclamation-triangle"></i>
                    Pour des raisons de sécurité, les informations de carte ne peuvent pas être modifiées en ligne.
                    Contactez le service client au 71 100 100 pour toute assistance.
                </div>
            </div>
        </div>
    </main>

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
        document.addEventListener('DOMContentLoaded', function() {
            // Empêche la saisie de caractères non autorisés dans le nom et prénom
            document.getElementById('nom').addEventListener('input', function () {
                this.value = this.value.replace(/[^A-Za-zÀ-ÖØ-öø-ÿ\s\-]/g, '');
            });

            document.getElementById('prenom').addEventListener('input', function () {
                this.value = this.value.replace(/[^A-Za-zÀ-ÖØ-öø-ÿ\s\-]/g, '');
            });

            // N'autorise que les chiffres pour le téléphone
            document.getElementById('telephone').addEventListener('input', function () {
                this.value = this.value.replace(/\D/g, '');
            });

            // Validation de la date de naissance (doit être dans le passé)
            document.getElementById('date_naissance').addEventListener('change', function () {
                const selectedDate = new Date(this.value);
                const today = new Date();
                
                if (selectedDate >= today) {
                    showMessage('La date de naissance doit être dans le passé.', 'error');
                    this.value = '';
                }
            });

            // Validation du formulaire avant soumission
            const form = document.querySelector('form');
            form.addEventListener('submit', function (e) {
                const telephone = document.getElementById('telephone');
                const telephonePattern = /^[0-9]{8,15}$/;
                const password = document.getElementById('password');
                
                if (!telephonePattern.test(telephone.value)) {
                    showMessage('Le numéro de téléphone doit contenir entre 8 et 15 chiffres.', 'error');
                    e.preventDefault();
                    return;
                }
                
                if (password.value && password.value.length < 6) {
                    showMessage('Le mot de passe doit contenir au moins 6 caractères.', 'error');
                    e.preventDefault();
                    return;
                }
                
                // Confirmation avant sauvegarde
                if (!confirm('Êtes-vous sûr de vouloir mettre à jour votre profil ?')) {
                    e.preventDefault();
                }
            });

            // Function to show messages
            function showMessage(text, type) {
                // Remove existing messages
                const oldMessage = document.querySelector('.message');
                if (oldMessage) {
                    oldMessage.remove();
                }
                
                // Create new message
                const messageDiv = document.createElement('div');
                messageDiv.className = `message ${type === 'error' ? 'error-message' : 'info-message'} animate-fade`;
                messageDiv.innerHTML = `
                    <i class="fas fa-${type === 'error' ? 'exclamation-circle' : 'info-circle'}"></i>
                    <div>${text}</div>
                `;
                
                // Insert after the avatar section
                const avatarSection = document.querySelector('.user-avatar-section');
                avatarSection.parentNode.insertBefore(messageDiv, avatarSection.nextSibling);
                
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
        });
    </script>
</body>
</html>