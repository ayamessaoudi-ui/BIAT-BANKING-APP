<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require '../PHPMailer/src/Exception.php';
require '../PHPMailer/src/PHPMailer.php';
require '../PHPMailer/src/SMTP.php';
require "../config/db.php";

// 🔐 Sécurité : utilisateur connecté ?
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

$id = $_SESSION['user_id'];
$message = '';
$message_type = ''; // 'success' ou 'error'

// 🔎 Récupération utilisateur
$stmt = $conn->prepare("SELECT email, prenom, nom, solde FROM utilisateurs WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

$email_utilisateur = $user['email'] ?? '';
$prenom = $user['prenom'] ?? '';
$nom = $user['nom'] ?? '';
$solde = $user['solde'] ?? 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $montant = floatval($_POST['montant']);
    $pin = $_POST['pin'];

    if ($montant <= 0) {
        $message = "Montant invalide. Veuillez entrer un montant positif.";
        $message_type = "error";
    } else {
        // 🔹 Utilisateur connecté
        $stmt = $conn->prepare(
            "SELECT solde, pin_code, email FROM utilisateurs WHERE id = ?"
        );
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();

        // 🔹 Bénéficiaire
        $stmt = $conn->prepare(
            "SELECT id, prenom, nom FROM utilisateurs WHERE email = ?"
        );
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $benef = $stmt->get_result()->fetch_assoc();

        if (!$benef) {
            $message = "Bénéficiaire introuvable";
            $message_type = "error";
        } elseif ($user['email'] === $email) {
            $message = "Virement vers votre propre compte interdit";
            $message_type = "error";
        } elseif (!password_verify($pin, $user['pin_code'])) {
            $message = "PIN incorrect";
            $message_type = "error";
        } elseif ($user['solde'] < $montant) {
            $message = "Solde insuffisant";
            $message_type = "error";
        } else {
            // 🔐 Génération code 2FA
            $code = rand(100000, 999999);
            $expire = date("Y-m-d H:i:s", strtotime("+5 minutes"));

            $stmt = $conn->prepare(
                "UPDATE utilisateurs 
                 SET twofa_code = ?, twofa_expire = ? 
                 WHERE id = ?"
            );
            $stmt->bind_param("ssi", $code, $expire, $id);
            $stmt->execute();

            // 🔹 Stockage temporaire
            $_SESSION['virement'] = [
                'beneficiaire_id' => $benef['id'],
                'beneficiaire_email' => $email,
                'beneficiaire_nom' => $benef['prenom'] . ' ' . $benef['nom'],
                'montant' => $montant
            ];

            // 📧 ENVOI EMAIL 2FA (PHPMailer)
            $mail = new PHPMailer(true);

            try {
                $mail->isSMTP();
                $mail->Host = 'smtp.gmail.com';
                $mail->SMTPAuth = true;
                $mail->Username = 'amenoueslati7@gmail.com';
                $mail->Password = 'mrconlyivctlmhzo';
                $mail->SMTPSecure = 'tls';
                $mail->Port = 587;

                $mail->setFrom('amenoueslati7@gmail.com', 'BIAT Web');
                $mail->addAddress($user['email']);

                $mail->isHTML(true);
                $mail->Subject = 'Code de confirmation BIAT';
                $mail->Body = "
                    <h3 style='color: #003366;'>🔐 Sécurité BIAT</h3>
                    <p>Cher(e) " . htmlspecialchars($prenom) . ",</p>
                    <p>Un virement de <strong style='color: #28A745;'>" . number_format($montant, 2) . " DT</strong> vers <strong>" . htmlspecialchars($email) . "</strong> a été initié.</p>
                    <p>Votre code de confirmation est :</p>
                    <div style='text-align: center; margin: 20px 0; padding: 15px; background: #f8f9fa; border-radius: 8px; border: 2px dashed #003366;'>
                        <h2 style='color: #003366; font-size: 32px; letter-spacing: 5px; margin: 0;'>$code</h2>
                    </div>
                    <p>Ce code est valable 5 minutes.</p>
                    <p style='color: #666; font-size: 14px; border-top: 1px solid #eee; padding-top: 15px;'>
                        <em>Si vous n'êtes pas à l'origine de cette opération, veuillez contacter immédiatement notre service client au 71 100 100.</em>
                    </p>
                ";

                $mail->send();

                header("Location: confirm_2fa.php");
                exit;

            } catch (Exception $e) {
                $message = "Erreur lors de l'envoi du code 2FA. Veuillez réessayer.";
                $message_type = "error";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Virement Bancaire - BIAT Net</title>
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

        /* === SECTION HERO VIRMENT === */
        .virement-hero {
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

        .virement-container {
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

        /* === FORMULAIRE VIRMENT === */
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

        .form-control.input-with-icon {
            padding-left: 45px;
        }

        .input-icon {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--biat-medium-gray);
        }

        .input-wrapper {
            position: relative;
        }

        .input-hint {
            display: block;
            margin-top: 5px;
            color: var(--biat-medium-gray);
            font-size: 13px;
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

        .security-steps {
            display: flex;
            flex-direction: column;
            gap: 12px;
            margin-bottom: 20px;
        }

        .security-step {
            display: flex;
            align-items: flex-start;
            gap: 12px;
        }

        .step-number {
            width: 24px;
            height: 24px;
            background-color: var(--biat-orange);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 12px;
            flex-shrink: 0;
        }

        .step-text {
            color: var(--biat-medium-gray);
            font-size: 14px;
            line-height: 1.5;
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
            
            .virement-container {
                padding: 25px;
            }
            
            .solde-amount {
                font-size: 36px;
            }
            
            .form-container {
                padding: 20px;
            }
            
            .biat-btn {
                width: 100%;
                max-width: 300px;
            }
        }

        @media (min-width: 992px) {
            .virement-layout {
                display: grid;
                grid-template-columns: 2fr 1fr;
                gap: 30px;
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
                    <a href="virement.php" class="active"><i class="fas fa-exchange-alt"></i> Virements</a>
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

    <!-- SECTION HERO VIRMENT -->
    <section class="virement-hero">
        <div class="container">
            <div class="hero-content animate-fade">
                <h1>Virement Bancaire</h1>
                <p>Transférez de l'argent en toute sécurité vers un autre compte BIAT</p>
            </div>
        </div>
    </section>

    <!-- MAIN CONTENT -->
    <main class="main-content">
        <div class="container">
            <div class="virement-container animate-fade">
                <!-- En-tête de la page -->
                <div class="page-header animate-fade">
                    <h2>Nouveau Virement</h2>
                    <p>Remplissez les informations ci-dessous pour effectuer un transfert sécurisé</p>
                </div>

                <!-- Message d'alerte -->
                <?php if ($message): ?>
                    <div class="message <?= $message_type === 'error' ? 'error-message' : ($message_type === 'success' ? 'success-message' : 'info-message') ?> animate-fade">
                        <i class="fas fa-exclamation-circle"></i>
                        <div><?= htmlspecialchars($message) ?></div>
                    </div>
                <?php endif; ?>

                <!-- Affichage du solde -->
                <div class="solde-display animate-fade">
                    <span class="solde-label">Solde disponible</span>
                    <h2 class="solde-amount"><?= number_format($solde, 2) ?> DT</h2>
                </div>

                <div class="virement-layout">
                    <!-- Formulaire -->
                    <div class="form-container animate-fade">
                        <div class="form-header">
                            <h3><i class="fas fa-exchange-alt"></i> Informations du virement</h3>
                        </div>

                        <form method="POST" novalidate>
                            <div class="form-group">
                                <label for="email" class="form-label">
                                    <i class="fas fa-envelope"></i> Email du bénéficiaire
                                </label>
                                <div class="input-wrapper">
                                    <i class="fas fa-at input-icon"></i>
                                    <input type="email" id="email" name="email" class="form-control input-with-icon" 
                                           placeholder="exemple@domaine.com" required>
                                </div>
                                <span class="input-hint">L'adresse email doit correspondre à un compte BIAT actif</span>
                            </div>

                            <div class="form-group">
                                <label for="montant" class="form-label">
                                    <i class="fas fa-money-bill-wave"></i> Montant du virement (DT)
                                </label>
                                <div class="input-wrapper">
                                    <i class="fas fa-dinar-sign input-icon"></i>
                                    <input type="number" id="montant" name="montant" class="form-control input-with-icon" 
                                           step="0.01" min="0.01" placeholder="0.00" required 
                                           value="<?= isset($_POST['montant']) ? htmlspecialchars($_POST['montant']) : '' ?>">
                                </div>
                                <span class="input-hint">Montant minimum : 0.01 DT</span>
                            </div>

                            <div class="form-group">
                                <label for="pin" class="form-label">
                                    <i class="fas fa-key"></i> Code PIN
                                </label>
                                <div class="input-wrapper">
                                    <i class="fas fa-lock input-icon"></i>
                                    <input type="password" id="pin" name="pin" class="form-control input-with-icon" 
                                           placeholder="●●●●" maxlength="4" pattern="\d{4}" required>
                                </div>
                                <span class="input-hint">Votre code PIN à 4 chiffres</span>
                            </div>

                            <div class="form-group">
                                <button type="submit" class="biat-btn biat-btn-primary" style="width: 100%; padding: 15px; font-size: 16px;">
                                    <i class="fas fa-shield-alt"></i> Valider et Confirmer
                                </button>
                            </div>
                        </form>

                        <div class="security-info animate-fade">
                            <h4><i class="fas fa-shield-alt"></i> Processus de sécurité</h4>
                            <div class="security-steps">
                                <div class="security-step">
                                    <div class="step-number">1</div>
                                    <div class="step-text">Saisissez les informations du virement</div>
                                </div>
                                <div class="security-step">
                                    <div class="step-number">2</div>
                                    <div class="step-text">Un code de confirmation sera envoyé à <strong><?= htmlspecialchars($email_utilisateur) ?></strong></div>
                                </div>
                                <div class="security-step">
                                    <div class="step-number">3</div>
                                    <div class="step-text">Validez le virement avec le code reçu par email</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Informations importantes -->
                    <div class="security-info animate-fade" style="height: fit-content;">
                        <h4><i class="fas fa-info-circle"></i> Informations importantes</h4>
                        <div class="step-text">
                            <ul style="color: var(--biat-medium-gray); font-size: 14px; padding-left: 20px;">
                                <li><i class="fas fa-check-circle" style="color: var(--biat-green);"></i> Vérifiez l'email du bénéficiaire</li>
                                <li><i class="fas fa-bolt" style="color: var(--biat-orange);"></i> Les virements sont instantanés</li>
                                <li><i class="fas fa-hand-holding-usd" style="color: var(--biat-blue);"></i> Frais de virement : 0 DT</li>
                                <li><i class="fas fa-phone" style="color: var(--biat-blue);"></i> Assistance : 71 100 100</li>
                                <li><i class="fas fa-history" style="color: var(--biat-blue);"></i> Historique disponible</li>
                                <li><i class="fas fa-shield-alt" style="color: var(--biat-green);"></i> Double authentification</li>
                            </ul>
                        </div>
                    </div>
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
            // Validation du montant
            const montantInput = document.getElementById('montant');
            montantInput.addEventListener('input', function () {
                if (parseFloat(this.value) <= 0) {
                    this.setCustomValidity('Le montant doit être supérieur à 0');
                } else {
                    this.setCustomValidity('');
                }
            });

            // Validation du PIN (4 chiffres uniquement)
            const pinInput = document.getElementById('pin');
            pinInput.addEventListener('input', function () {
                this.value = this.value.replace(/\D/g, '');
                if (this.value.length > 4) {
                    this.value = this.value.slice(0, 4);
                }
            });

            // Validation de l'email (pas d'arabe)
            const emailInput = document.getElementById('email');
            emailInput.addEventListener('input', function () {
                const arabicRegex = /[\u0600-\u06FF\u0750-\u077F\u08A0-\u08FF]/;
                if (arabicRegex.test(this.value)) {
                    showMessage('Les caractères arabes ne sont pas autorisés dans l\'email.', 'error');
                    this.value = this.value.replace(arabicRegex, '');
                }
            });

            // Empêche la soumission si le montant est invalide
            const form = document.querySelector('form');
            form.addEventListener('submit', function (e) {
                const montant = parseFloat(montantInput.value);
                const pin = pinInput.value;
                
                if (montant <= 0) {
                    showMessage('Veuillez entrer un montant valide (supérieur à 0).', 'error');
                    e.preventDefault();
                    return;
                }
                
                if (!/^\d{4}$/.test(pin)) {
                    showMessage('Le PIN doit contenir exactement 4 chiffres.', 'error');
                    e.preventDefault();
                    return;
                }
                
                // Vérification du solde
                const solde = <?= $solde ?>;
                if (montant > solde) {
                    showMessage('Solde insuffisant. Votre solde actuel est de ' + solde.toFixed(2) + ' DT.', 'error');
                    e.preventDefault();
                    return;
                }
                
                // Confirmation avant envoi
                if (!confirm('Êtes-vous sûr de vouloir effectuer ce virement ? Un code de confirmation sera envoyé à votre email.')) {
                    e.preventDefault();
                }
            });

            // Fonction pour afficher des messages
            function showMessage(text, type) {
                // Supprimer les anciens messages
                const oldMessage = document.querySelector('.message');
                if (oldMessage) {
                    oldMessage.remove();
                }
                
                // Créer le nouveau message
                const messageDiv = document.createElement('div');
                messageDiv.className = `message ${type === 'error' ? 'error-message' : 'info-message'} animate-fade`;
                messageDiv.innerHTML = `
                    <i class="fas fa-${type === 'error' ? 'exclamation-circle' : 'info-circle'}"></i>
                    <div>${text}</div>
                `;
                
                // Insérer après l'en-tête du formulaire
                const formHeader = document.querySelector('.solde-display');
                formHeader.parentNode.insertBefore(messageDiv, formHeader.nextSibling);
                
                // Auto-suppression après 5 secondes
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