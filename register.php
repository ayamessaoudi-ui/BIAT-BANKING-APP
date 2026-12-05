<?php
require_once '../PHPMailer/src/Exception.php';
require_once '../PHPMailer/src/PHPMailer.php';
require_once '../PHPMailer/src/SMTP.php';
require_once "../config/db.php";

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Si l'utilisateur est déjà connecté, rediriger vers le dashboard
if (isset($_SESSION['user_id'])) {
    header("Location: ../dashboard/dashboard.php");
    exit;
}

$message = "";
$message_type = ""; // 'success' ou 'error'
$erreurs = [];

// Initialisation des variables
$nom = $prenom = $email = $telephone = $date_naissance = $lieu_naissance = "";
$numero_carte = $cvv = $pin_code = $date_expiration = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = trim($_POST['nom']);
    $prenom = trim($_POST['prenom']);
    $email = trim($_POST['email']);
    $telephone = trim($_POST['telephone']);
    $date_naissance = trim($_POST['date_naissance']);
    $lieu_naissance = trim($_POST['lieu_naissance']);
    $numero_carte = str_replace(' ', '', trim($_POST['numero_carte'])); // Retirer les espaces
    $cvv = trim($_POST['cvv']);
    $pin_code = trim($_POST['pin_code']);
    $date_expiration = trim($_POST['date_expiration']);
    $mot_de_passe_brut = $_POST['mot_de_passe'];
    $mot_de_passe_confirm = $_POST['mot_de_passe_confirm'];

    // Vérifications champs vides
    if (
        empty($nom) || empty($prenom) || empty($email) || empty($telephone) ||
        empty($date_naissance) || empty($lieu_naissance) || empty($numero_carte) ||
        empty($cvv) || empty($pin_code) || empty($date_expiration) ||
        empty($mot_de_passe_brut) || empty($mot_de_passe_confirm)
    ) {
        $erreurs[] = "Veuillez remplir tous les champs.";
    }

    // Nom & prénom : lettres latines uniquement
    if (!preg_match('/^[a-zA-ZÀ-ÖØ-öø-ÿ\s\-]+$/u', $nom)) {
        $erreurs[] = "Le nom ne doit contenir que des lettres latines (sans chiffres ou symboles).";
    }
    if (!preg_match('/^[a-zA-ZÀ-ÖØ-öø-ÿ\s\-]+$/u', $prenom)) {
        $erreurs[] = "Le prénom ne doit contenir que des lettres latines (sans chiffres ou symboles).";
    }

    // Lieu de naissance : pas de lettres arabes
    if (preg_match('/[\x{0600}-\x{06FF}]/u', $lieu_naissance)) {
        $erreurs[] = "Le lieu de naissance ne doit pas contenir de lettres arabes.";
    }

    // Email valide + pas de lettres arabes
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erreurs[] = "L'adresse email n'est pas valide.";
    } elseif (preg_match('/[\x{0600}-\x{06FF}]/u', $email)) {
        $erreurs[] = "L'email ne doit pas contenir de lettres arabes.";
    }

    // Téléphone : chiffres uniquement (8 à 15 chiffres)
    if (!preg_match('/^\d{8,15}$/', $telephone)) {
        $erreurs[] = "Le téléphone ne doit contenir que des chiffres (8 à 15 chiffres).";
    }

    // Date de naissance : doit être dans le passé
    $date_naissance_obj = DateTime::createFromFormat('Y-m-d', $date_naissance);
    $today = new DateTime();
    if (!$date_naissance_obj) {
        $erreurs[] = "Date de naissance invalide.";
    } elseif ($date_naissance_obj >= $today) {
        $erreurs[] = "La date de naissance doit être dans le passé.";
    }

    // Calcul de l'âge (minimum 18 ans)
    $age = $date_naissance_obj->diff($today)->y;
    if ($age < 18) {
        $erreurs[] = "Vous devez avoir au moins 18 ans pour vous inscrire.";
    }

    // Validation numéro de carte (16 chiffres)
    if (!preg_match('/^\d{16}$/', $numero_carte)) {
        $erreurs[] = "Le numéro de carte doit contenir exactement 16 chiffres.";
    }
    
    // Validation CVV (3 chiffres)
    if (!preg_match('/^\d{3}$/', $cvv)) {
        $erreurs[] = "Le CVV doit contenir exactement 3 chiffres.";
    }
    
    // Validation PIN (4 chiffres)
    if (!preg_match('/^\d{4}$/', $pin_code)) {
        $erreurs[] = "Le code PIN doit contenir exactement 4 chiffres.";
    }
    
    // Validation date d'expiration (doit être dans le futur)
    $expiration_obj = DateTime::createFromFormat('Y-m-d', $date_expiration);
    if (!$expiration_obj) {
        $erreurs[] = "Date d'expiration invalide.";
    } elseif ($expiration_obj <= $today) {
        $erreurs[] = "La carte doit être valide (date d'expiration dans le futur).";
    }

    // Pas de lettres arabes dans le mot de passe
    if (preg_match('/[\x{0600}-\x{06FF}]/u', $mot_de_passe_brut)) {
        $erreurs[] = "Le mot de passe ne doit pas contenir de lettres arabes.";
    }

    // Mots de passe identiques
    if ($mot_de_passe_brut !== $mot_de_passe_confirm) {
        $erreurs[] = "Les mots de passe ne correspondent pas.";
    }

    // Force du mot de passe
    if (strlen($mot_de_passe_brut) < 8) {
        $erreurs[] = "Le mot de passe doit contenir au moins 8 caractères.";
    }
    if (!preg_match('/[A-Z]/', $mot_de_passe_brut)) {
        $erreurs[] = "Le mot de passe doit contenir au moins une majuscule.";
    }
    if (!preg_match('/[a-z]/', $mot_de_passe_brut)) {
        $erreurs[] = "Le mot de passe doit contenir au moins une minuscule.";
    }
    if (!preg_match('/[0-9]/', $mot_de_passe_brut)) {
        $erreurs[] = "Le mot de passe doit contenir au moins un chiffre.";
    }
    if (!preg_match('/[\W_]/', $mot_de_passe_brut)) {
        $erreurs[] = "Le mot de passe doit contenir au moins un caractère spécial.";
    }

    // Email unique
    $stmt = $conn->prepare("SELECT id FROM utilisateurs WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->store_result();
    if ($stmt->num_rows > 0) {
        $erreurs[] = "Cette adresse email est déjà utilisée.";
    }

    // Téléphone unique
    $stmt = $conn->prepare("SELECT id FROM utilisateurs WHERE telephone = ?");
    $stmt->bind_param("s", $telephone);
    $stmt->execute();
    $stmt->store_result();
    if ($stmt->num_rows > 0) {
        $erreurs[] = "Ce numéro de téléphone est déjà utilisé.";
    }

    // Numéro de carte unique
    $stmt = $conn->prepare("SELECT id FROM utilisateurs WHERE numero_carte = ?");
    $stmt->bind_param("s", $numero_carte);
    $stmt->execute();
    $stmt->store_result();
    if ($stmt->num_rows > 0) {
        $erreurs[] = "Ce numéro de carte est déjà utilisé.";
    }

    if (count($erreurs) === 0) {
        // Formater le numéro de carte avec espaces
        $numero_carte_formatted = chunk_split($numero_carte, 4, ' ');
        $numero_carte_formatted = trim($numero_carte_formatted);
        
        // Hash du mot de passe et du PIN
        $mot_de_passe_hash = password_hash($mot_de_passe_brut, PASSWORD_DEFAULT);
        $pin_hash = password_hash($pin_code, PASSWORD_DEFAULT);
        
        // Solde initial
        $solde_initial = 1000.00; // Solde de bienvenue

        // Génération du token pour vérification email
        $token_email = bin2hex(random_bytes(32));

        $stmt = $conn->prepare("INSERT INTO utilisateurs (nom, prenom, email, telephone, date_naissance, lieu_naissance, password, numero_carte, cvv, pin_code, date_expiration, solde, email_token) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        
        if ($stmt) {
            $stmt->bind_param("sssssssssssds", $nom, $prenom, $email, $telephone, $date_naissance, $lieu_naissance, $mot_de_passe_hash, $numero_carte, $cvv, $pin_hash, $date_expiration, $solde_initial, $token_email);
            
            if ($stmt->execute()) {
                // Envoi email avec PHPMailer
                $mail = new PHPMailer(true);
                $mail->CharSet = 'UTF-8';
                $mail->Encoding = 'base64';

                try {
                    $mail->isSMTP();
                    $mail->Host = 'smtp.gmail.com';
                    $mail->SMTPAuth = true;
                    $mail->Username = 'amenoueslati7@gmail.com';
                    $mail->Password = 'mrconlyivctlmhzo';
                    $mail->SMTPSecure = 'tls';
                    $mail->Port = 587;

                    $mail->setFrom('amenoueslati7@gmail.com', 'BIAT Net');
                    $mail->addAddress($email, "$prenom $nom");

                    $mail->isHTML(true);
                    $mail->Subject = 'Bienvenue chez BIAT - Vérification de votre compte';
                    
                    $verification_link = "http://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']) . "/verify_email.php?token=$token_email";
                    
                    $mail->Body = "
                        <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px;'>
                            <div style='background-color: #003366; color: white; padding: 20px; border-radius: 8px 8px 0 0; text-align: center;'>
                                <h2 style='margin: 0;'>BIAT Net</h2>
                                <p style='margin: 5px 0 0 0; opacity: 0.9;'>Banque Internationale Arabe de Tunisie</p>
                            </div>
                            
                            <div style='background-color: #f8f9fa; padding: 30px; border-radius: 0 0 8px 8px; border: 1px solid #ddd;'>
                                <h3 style='color: #003366; margin-top: 0;'>Bonjour $prenom,</h3>
                                
                                <p>Nous sommes ravis de vous accueillir chez <strong>BIAT Net</strong>, votre nouvelle plateforme bancaire en ligne.</p>
                                
                                <div style='background-color: white; padding: 20px; border-radius: 8px; margin: 20px 0; border-left: 4px solid #FF6600;'>
                                    <h4 style='color: #003366; margin-top: 0;'>Votre compte a été créé avec succès</h4>
                                    
                                    <div style='display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin: 15px 0;'>
                                        <div>
                                            <strong>Nom complet :</strong><br>
                                            $prenom $nom
                                        </div>
                                        <div>
                                            <strong>Email :</strong><br>
                                            $email
                                        </div>
                                        <div>
                                            <strong>Numéro de carte :</strong><br>
                                            $numero_carte_formatted
                                        </div>
                                        <div>
                                            <strong>Solde initial :</strong><br>
                                            " . number_format($solde_initial, 2) . " DT
                                        </div>
                                    </div>
                                </div>
                                
                                <div style='text-align: center; margin: 30px 0; padding: 20px; background-color: #e7f5ff; border-radius: 8px;'>
                                    <h4 style='color: #003366; margin-top: 0;'>Activez votre compte</h4>
                                    <p>Pour finaliser votre inscription et accéder à votre espace client, veuillez cliquer sur le bouton ci-dessous :</p>
                                    
                                    <a href='$verification_link' style='display: inline-block; background-color: #FF6600; color: white; padding: 15px 30px; text-decoration: none; border-radius: 6px; font-weight: bold; font-size: 16px; margin: 15px 0;'>
                                        Activer mon compte BIAT Net
                                    </a>
                                    
                                    <p style='color: #666; font-size: 14px; margin-top: 15px;'>
                                        Ce lien expirera dans 24 heures.
                                    </p>
                                </div>
                                
                                <div style='color: #666; font-size: 14px; border-top: 1px solid #eee; padding-top: 20px; margin-top: 20px;'>
                                    <p><strong>Important :</strong></p>
                                    <ul style='padding-left: 20px;'>
                                        <li>Conservez vos identifiants de connexion en lieu sûr</li>
                                        <li>Ne partagez jamais votre code PIN avec qui que ce soit</li>
                                        <li>Pour toute assistance, contactez-nous au 71 100 100</li>
                                    </ul>
                                </div>
                            </div>
                            
                            <div style='text-align: center; color: #666; font-size: 12px; margin-top: 20px;'>
                                <p>Ceci est un message automatique, merci de ne pas y répondre.<br>
                                ©  BIAT - Banque Internationale Arabe de Tunisie. Tous droits réservés.</p>
                            </div>
                        </div>
                    ";

                    if ($mail->send()) {
                        $message = "Inscription réussie ! Un email de vérification a été envoyé à $email.";
                        $message_type = "success";
                        
                        // Réinitialiser les champs
                        $nom = $prenom = $email = $telephone = $date_naissance = $lieu_naissance = "";
                        $numero_carte = $cvv = $pin_code = $date_expiration = "";
                    } else {
                        $erreurs[] = "Erreur lors de l'envoi de l'email de confirmation.";
                        $message_type = "error";
                    }
                    
                } catch (Exception $e) {
                    $erreurs[] = "Erreur lors de l'envoi de l'email : " . $mail->ErrorInfo;
                    $message_type = "error";
                    
                    // Supprimer l'utilisateur si l'email échoue
                    $stmt = $conn->prepare("DELETE FROM utilisateurs WHERE email = ?");
                    $stmt->bind_param("s", $email);
                    $stmt->execute();
                }
            } else {
                $erreurs[] = "Erreur lors de l'inscription : " . $stmt->error;
                $message_type = "error";
            }
        } else {
            $erreurs[] = "Erreur de préparation de la requête : " . $conn->error;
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
    <title>Ouvrir un Compte - BIAT Net</title>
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
        }

        .logo-img {
            height: 50px;
            width: auto;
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

        /* === REGISTER CONTAINER === */
        .auth-container {
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: calc(100vh - 160px);
            padding: 40px 15px;
        }

        .register-card {
            background-color: white;
            border-radius: var(--border-radius);
            padding: 40px;
            box-shadow: var(--box-shadow);
            width: 100%;
            max-width: 900px;
            border-top: 4px solid var(--biat-blue);
        }

        .register-header {
            text-align: center;
            margin-bottom: 30px;
        }

        .register-header h2 {
            font-size: 32px;
            color: var(--biat-blue);
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .register-header p {
            color: var(--biat-medium-gray);
            font-size: 16px;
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

        /* === SECTION TITLES === */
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
        .message-alert {
            padding: 15px 20px;
            border-radius: var(--border-radius);
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 12px;
            animation: fadeIn 0.5s ease;
        }

        .message-alert.success {
            background-color: rgba(40, 167, 69, 0.1);
            border: 1px solid rgba(40, 167, 69, 0.2);
            color: var(--biat-green);
        }

        .message-alert.error {
            background-color: rgba(220, 53, 69, 0.1);
            border: 1px solid rgba(220, 53, 69, 0.2);
            color: var(--biat-red);
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* === CARD INFO === */
        .card-info {
            background-color: rgba(0, 51, 102, 0.05);
            border-radius: var(--border-radius);
            padding: 20px;
            margin-bottom: 25px;
            border-left: 4px solid var(--biat-orange);
        }

        .card-info h4 {
            color: var(--biat-blue);
            margin-bottom: 10px;
            font-size: 16px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .info-list {
            list-style: none;
            padding-left: 0;
        }

        .info-list li {
            margin-bottom: 8px;
            color: var(--biat-medium-gray);
            font-size: 14px;
            display: flex;
            align-items: flex-start;
            gap: 8px;
        }

        .info-list li:before {
            content: "•";
            color: var(--biat-orange);
            font-weight: bold;
            flex-shrink: 0;
        }

        /* === PASSWORD REQUIREMENTS === */
        .requirements-box {
            background-color: rgba(0, 51, 102, 0.05);
            border-radius: var(--border-radius);
            padding: 20px;
            margin-bottom: 25px;
        }

        .requirements-box h4 {
            color: var(--biat-blue);
            margin-bottom: 15px;
            font-size: 16px;
        }

        .requirements-list {
            list-style: none;
            padding-left: 0;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
        }

        @media (max-width: 768px) {
            .requirements-list {
                grid-template-columns: 1fr;
            }
        }

        .requirement-item {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 8px;
            font-size: 14px;
        }

        .requirement-item i {
            width: 16px;
            text-align: center;
        }

        .requirement-item.valid {
            color: var(--biat-green);
        }

        .requirement-item.invalid {
            color: var(--biat-medium-gray);
        }

        /* === PASSWORD STRENGTH === */
        .password-strength {
            margin-top: 10px;
        }

        .strength-bar {
            height: 5px;
            background-color: #eee;
            border-radius: 3px;
            overflow: hidden;
            margin-bottom: 5px;
        }

        .strength-fill {
            height: 100%;
            width: 0%;
            transition: width 0.3s ease;
            border-radius: 3px;
        }

        .strength-text {
            font-size: 12px;
            color: var(--biat-medium-gray);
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
            
            .register-header h2 {
                font-size: 28px;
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
            
            .register-card {
                padding: 25px;
            }
            
            .register-header h2 {
                font-size: 24px;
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
                <!-- LOGO BIAT CLIQUABLE -->
                <a href="../index.php" class="biat-logo">
                    <?php if (file_exists('../assets/logobiat.jpg')): ?>
                        <img src="../assets/logobiat.jpg" alt="BIAT Logo" class="logo-img">
                    <?php elseif (file_exists('../assets/logobiat.jpg')): ?>
                        <img src="../assets/logobiat.jpg" alt="BIAT Logo" class="logo-img">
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
                    <a href="../index.php"><i class="fas fa-home"></i> Accueil</a>
                    <a href="#"><i class="fas fa-user"></i> Particuliers</a>
                    <a href="#"><i class="fas fa-briefcase"></i> Professionnels</a>
                    <a href="#"><i class="fas fa-building"></i> Entreprises</a>
                    <a href="#"><i class="fas fa-euro-sign"></i> International</a>
                </nav>
                
                <div class="header-actions">
                    <a href="login.php" class="biat-btn biat-btn-outline">
                        <i class="fas fa-sign-in-alt"></i> Espace Client
                    </a>
                    
                </div>
            </div>
        </div>
    </header>

    <!-- MAIN CONTENT -->
    <div class="auth-container">
        <div class="register-card animate-fade">
            <div class="register-header">
                <h2><i class="fas fa-user-plus"></i> Ouvrir votre compte BIAT</h2>
                <p>Rejoignez BIAT Net et bénéficiez de nos services bancaires en ligne sécurisés</p>
            </div>

            <?php if ($message && $message_type === 'success'): ?>
                <div class="message-alert success animate-fade">
                    <i class="fas fa-check-circle"></i>
                    <div><?= htmlspecialchars($message) ?></div>
                </div>
            <?php elseif (!empty($erreurs)): ?>
                <div class="message-alert error animate-fade">
                    <i class="fas fa-exclamation-circle"></i>
                    <div>
                        <strong>Des erreurs sont survenues :</strong>
                        <ul style="margin: 10px 0 0 20px; padding: 0;">
                            <?php foreach ($erreurs as $err): ?>
                                <li><?= htmlspecialchars($err) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            <?php endif; ?>

            <form method="POST" novalidate>
                <h3 class="section-title"><i class="fas fa-id-card"></i> Informations personnelles</h3>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="nom" class="form-label">
                            <i class="fas fa-user"></i> Nom
                        </label>
                        <input type="text" id="nom" name="nom" class="form-control" 
                               value="<?= htmlspecialchars($nom) ?>" required 
                               pattern="^[A-Za-zÀ-ÖØ-öø-ÿ\s\-]+$" 
                               title="Lettres latines uniquement, sans chiffres ni symboles."
                               onkeypress="return blockArabic(event)">
                        <span class="input-hint">Lettres latines uniquement</span>
                    </div>
                    
                    <div class="form-group">
                        <label for="prenom" class="form-label">
                            <i class="fas fa-user"></i> Prénom
                        </label>
                        <input type="text" id="prenom" name="prenom" class="form-control" 
                               value="<?= htmlspecialchars($prenom) ?>" required 
                               pattern="^[A-Za-zÀ-ÖØ-öø-ÿ\s\-]+$" 
                               title="Lettres latines uniquement, sans chiffres ni symboles."
                               onkeypress="return blockArabic(event)">
                        <span class="input-hint">Lettres latines uniquement</span>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="date_naissance" class="form-label">
                            <i class="fas fa-birthday-cake"></i> Date de naissance
                        </label>
                        <input type="date" id="date_naissance" name="date_naissance" 
                               class="form-control" value="<?= htmlspecialchars($date_naissance) ?>" required
                               max="<?= date('Y-m-d', strtotime('-18 years')) ?>">
                        <span class="input-hint">Minimum 18 ans requis</span>
                    </div>
                    
                    <div class="form-group">
                        <label for="lieu_naissance" class="form-label">
                            <i class="fas fa-map-marker-alt"></i> Lieu de naissance
                        </label>
                        <input type="text" id="lieu_naissance" name="lieu_naissance" 
                               class="form-control" value="<?= htmlspecialchars($lieu_naissance) ?>" required
                               onkeypress="return blockArabic(event)">
                        <span class="input-hint">Pas de lettres arabes</span>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="email" class="form-label">
                            <i class="fas fa-envelope"></i> Email
                        </label>
                        <input type="email" id="email" name="email" class="form-control" 
                               value="<?= htmlspecialchars($email) ?>" required
                               onkeypress="return blockArabic(event)">
                        <span class="input-hint">Adresse email valide</span>
                    </div>
                    
                    <div class="form-group">
                        <label for="telephone" class="form-label">
                            <i class="fas fa-phone"></i> Téléphone
                        </label>
                        <input type="text" id="telephone" name="telephone" class="form-control" 
                               value="<?= htmlspecialchars($telephone) ?>" required 
                               pattern="^[0-9]{8,15}$" 
                               title="Chiffres uniquement (8 à 15 chiffres)."
                               onkeypress="return blockNumbersOnly(event)">
                        <span class="input-hint">8 à 15 chiffres</span>
                    </div>
                </div>

                <h3 class="section-title"><i class="fas fa-credit-card"></i> Informations bancaires</h3>
                
                <div class="card-info">
                    <h4><i class="fas fa-info-circle"></i> Format des informations</h4>
                    <ul class="info-list">
                        <li><strong>Numéro de carte :</strong> 16 chiffres (ex: 4532 1488 0342 8567)</li>
                        <li><strong>CVV :</strong> 3 chiffres au dos de la carte (ex: 123)</li>
                        <li><strong>Code PIN :</strong> 4 chiffres pour les retraits (ex: 2587)</li>
                        <li><strong>Date d'expiration :</strong> Date future (ex: 2027-12-31)</li>
                    </ul>
                </div>
                
                <div class="form-group">
                    <label for="numero_carte" class="form-label">
                        <i class="fas fa-credit-card"></i> Numéro de carte
                    </label>
                    <input type="text" id="numero_carte" name="numero_carte" class="form-control" 
                           value="<?= htmlspecialchars(chunk_split($numero_carte, 4, ' ')) ?>" required 
                           placeholder="XXXX XXXX XXXX XXXX"
                           maxlength="19"
                           oninput="formatCardNumber(this)">
                    <span class="input-hint">16 chiffres (format: XXXX XXXX XXXX XXXX)</span>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="cvv" class="form-label">
                            <i class="fas fa-shield-alt"></i> CVV
                        </label>
                        <input type="text" id="cvv" name="cvv" class="form-control" 
                               value="<?= htmlspecialchars($cvv) ?>" required 
                               placeholder="123"
                               maxlength="3"
                               onkeypress="return blockNumbersOnly(event)">
                        <span class="input-hint">3 chiffres</span>
                    </div>
                    
                    <div class="form-group">
                        <label for="pin_code" class="form-label">
                            <i class="fas fa-key"></i> Code PIN
                        </label>
                        <input type="text" id="pin_code" name="pin_code" class="form-control" 
                               value="<?= htmlspecialchars($pin_code) ?>" required 
                               placeholder="2587"
                               maxlength="4"
                               onkeypress="return blockNumbersOnly(event)">
                        <span class="input-hint">4 chiffres</span>
                    </div>
                    
                    <div class="form-group">
                        <label for="date_expiration" class="form-label">
                            <i class="fas fa-calendar-alt"></i> Date d'expiration
                        </label>
                        <input type="date" id="date_expiration" name="date_expiration" class="form-control" 
                               value="<?= htmlspecialchars($date_expiration) ?>" required
                               min="<?= date('Y-m-d', strtotime('+1 month')) ?>">
                        <span class="input-hint">Date future</span>
                    </div>
                </div>

                <h3 class="section-title"><i class="fas fa-lock"></i> Sécurité du compte</h3>
                
                <div class="requirements-box">
                    <h4>Exigences du mot de passe</h4>
                    <ul class="requirements-list" id="requirementsList">
                        <li class="requirement-item invalid" id="req-length">
                            <i class="fas fa-circle" style="font-size: 8px;"></i>
                            <span>Au moins 8 caractères</span>
                        </li>
                        <li class="requirement-item invalid" id="req-uppercase">
                            <i class="fas fa-circle" style="font-size: 8px;"></i>
                            <span>Au moins une majuscule</span>
                        </li>
                        <li class="requirement-item invalid" id="req-lowercase">
                            <i class="fas fa-circle" style="font-size: 8px;"></i>
                            <span>Au moins une minuscule</span>
                        </li>
                        <li class="requirement-item invalid" id="req-number">
                            <i class="fas fa-circle" style="font-size: 8px;"></i>
                            <span>Au moins un chiffre</span>
                        </li>
                        <li class="requirement-item invalid" id="req-special">
                            <i class="fas fa-circle" style="font-size: 8px;"></i>
                            <span>Au moins un caractère spécial</span>
                        </li>
                        <li class="requirement-item valid" id="req-arabic">
                            <i class="fas fa-circle" style="font-size: 8px;"></i>
                            <span>Pas de lettres arabes</span>
                        </li>
                    </ul>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="mot_de_passe" class="form-label">
                            <i class="fas fa-key"></i> Mot de passe
                        </label>
                        <input type="password" id="mot_de_passe" name="mot_de_passe" class="form-control" required
                               onkeyup="validatePassword()"
                               onkeypress="return blockArabic(event)">
                        <div class="password-strength">
                            <div class="strength-bar">
                                <div id="password-strength" class="strength-fill"></div>
                            </div>
                            <div class="strength-text" id="strength-text">Force du mot de passe</div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="mot_de_passe_confirm" class="form-label">
                            <i class="fas fa-key"></i> Confirmer le mot de passe
                        </label>
                        <input type="password" id="mot_de_passe_confirm" name="mot_de_passe_confirm" class="form-control" required
                               onkeyup="checkPasswordMatch()"
                               onkeypress="return blockArabic(event)">
                        <div id="password-match" class="input-hint"></div>
                    </div>
                </div>

                <button type="submit" class="biat-btn biat-btn-primary" style="width: 100%; padding: 14px;">
                    <i class="fas fa-user-plus"></i> Créer mon compte BIAT
                </button>
                
                <div style="text-align: center; margin-top: 30px; padding-top: 20px; border-top: 1px solid var(--biat-gray); color: var(--biat-medium-gray);">
                    <p>Déjà un compte ? <a href="login.php" style="color: var(--biat-blue); text-decoration: none; font-weight: 600;">Connectez-vous ici</a></p>
                </div>
            </form>
        </div>
    </div>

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
                        <li><a href="register.php"><i class="fas fa-chevron-right"></i> Ouvrir un compte</a></li>
                        <li><a href="#"><i class="fas fa-chevron-right"></i> Demander une carte</a></li>
                        <li><a href="#"><i class="fas fa-chevron-right"></i> Souscrire un crédit</a></li>
                        <li><a href="login.php"><i class="fas fa-chevron-right"></i> Services en ligne</a></li>
                        <li><a href="#"><i class="fas fa-chevron-right"></i> Tarifs et commissions</a></li>
                    </ul>
                </div>
                
                <div class="footer-column">
                    <h3>Ressources</h3>
                    <ul>
                        <li><a href="#"><i class="fas fa-chevron-right"></i> Centre d'aide</a></li>
                        <li><a href="#"><i class="fas fa-chevron-right"></i> Téléchargements</a></li>
                        <li><a href="#"><i class="fas fa-chevron-right"></i> Actualités</a></li>
                        <li><a href="#"><i class="fas fa-chevron-right"></i> Publications financières</a></li>
                        <li><a href="#"><i class="fas fa-chevron-right"></i> Recrutement</a></li>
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
        // Bloquer les caractères arabes
        function blockArabic(event) {
            const charCode = event.keyCode || event.which;
            const charStr = String.fromCharCode(charCode);
            const arabicRegex = /[\u0600-\u06FF\u0750-\u077F\u08A0-\u08FF]/;
            
            if (arabicRegex.test(charStr)) {
                event.preventDefault();
                return false;
            }
            return true;
        }

        // N'autoriser que les chiffres
        function blockNumbersOnly(event) {
            const charCode = event.keyCode || event.which;
            const charStr = String.fromCharCode(charCode);
            
            if (!/^\d$/.test(charStr) && charCode !== 8 && charCode !== 9 && charCode !== 46) {
                event.preventDefault();
                return false;
            }
            return true;
        }

        // Formater le numéro de carte avec des espaces
        function formatCardNumber(input) {
            // Retirer tous les caractères non numériques
            let value = input.value.replace(/\D/g, '');
            
            // Ajouter un espace tous les 4 chiffres
            value = value.replace(/(\d{4})(?=\d)/g, '$1 ');
            
            // Limiter à 19 caractères (16 chiffres + 3 espaces)
            if (value.length > 19) {
                value = value.substring(0, 19);
            }
            
            input.value = value;
        }

        // Validation du mot de passe en temps réel
        function validatePassword() {
            const password = document.getElementById('mot_de_passe').value;
            const strengthFill = document.getElementById('password-strength');
            const strengthText = document.getElementById('strength-text');
            
            // Réinitialiser les indicateurs
            const requirements = ['length', 'uppercase', 'lowercase', 'number', 'special'];
            requirements.forEach(req => {
                document.getElementById(`req-${req}`).className = 'requirement-item invalid';
            });
            
            let strength = 0;
            let validCount = 0;
            
            // Longueur
            if (password.length >= 8) {
                document.getElementById('req-length').className = 'requirement-item valid';
                strength += 20;
                validCount++;
            }
            
            // Majuscule
            if (/[A-Z]/.test(password)) {
                document.getElementById('req-uppercase').className = 'requirement-item valid';
                strength += 20;
                validCount++;
            }
            
            // Minuscule
            if (/[a-z]/.test(password)) {
                document.getElementById('req-lowercase').className = 'requirement-item valid';
                strength += 20;
                validCount++;
            }
            
            // Chiffre
            if (/[0-9]/.test(password)) {
                document.getElementById('req-number').className = 'requirement-item valid';
                strength += 20;
                validCount++;
            }
            
            // Caractère spécial
            if (/[\W_]/.test(password)) {
                document.getElementById('req-special').className = 'requirement-item valid';
                strength += 20;
                validCount++;
            }
            
            // Vérifier les lettres arabes
            if (/[\u0600-\u06FF\u0750-\u077F\u08A0-\u08FF]/.test(password)) {
                document.getElementById('req-arabic').className = 'requirement-item invalid';
                strength = 0;
            } else {
                document.getElementById('req-arabic').className = 'requirement-item valid';
            }
            
            // Mettre à jour la barre de progression
            strengthFill.style.width = strength + '%';
            
            // Changer la couleur et le texte
            if (strength < 40) {
                strengthFill.style.backgroundColor = '#dc3545';
                strengthText.textContent = 'Faible';
                strengthText.style.color = '#dc3545';
            } else if (strength < 80) {
                strengthFill.style.backgroundColor = '#ffc107';
                strengthText.textContent = 'Moyen';
                strengthText.style.color = '#ffc107';
            } else {
                strengthFill.style.backgroundColor = '#28a745';
                strengthText.textContent = 'Fort';
                strengthText.style.color = '#28a745';
            }
            
            // Vérifier la correspondance des mots de passe
            checkPasswordMatch();
        }

        // Vérifier si les mots de passe correspondent
        function checkPasswordMatch() {
            const password = document.getElementById('mot_de_passe').value;
            const confirmPassword = document.getElementById('mot_de_passe_confirm').value;
            const matchDiv = document.getElementById('password-match');
            
            if (confirmPassword === '') {
                matchDiv.innerHTML = '';
                return;
            }
            
            if (password === confirmPassword) {
                matchDiv.innerHTML = '<span style="color: #28a745;">✓ Les mots de passe correspondent</span>';
            } else {
                matchDiv.innerHTML = '<span style="color: #dc3545;">✗ Les mots de passe ne correspondent pas</span>';
            }
        }

        // Validation de la date de naissance
        document.getElementById('date_naissance').addEventListener('change', function() {
            const selectedDate = new Date(this.value);
            const today = new Date();
            const minDate = new Date();
            minDate.setFullYear(today.getFullYear() - 18);
            
            if (selectedDate >= today) {
                alert('La date de naissance doit être dans le passé.');
                this.value = '';
            } else if (selectedDate > minDate) {
                alert('Vous devez avoir au moins 18 ans pour vous inscrire.');
                this.value = '';
            }
        });

        // Validation de la date d'expiration
        document.getElementById('date_expiration').addEventListener('change', function() {
            const selectedDate = new Date(this.value);
            const today = new Date();
            
            if (selectedDate <= today) {
                alert('La date d\'expiration doit être dans le futur.');
                this.value = '';
            }
        });

        // Empêcher le copier-coller de caractères arabes
        document.querySelectorAll('input').forEach(input => {
            input.addEventListener('paste', function(e) {
                const pastedText = (e.clipboardData || window.clipboardData).getData('text');
                const arabicRegex = /[\u0600-\u06FF\u0750-\u077F\u08A0-\u08FF]/;
                
                if (arabicRegex.test(pastedText)) {
                    e.preventDefault();
                    alert('Le collage de caractères arabes n\'est pas autorisé.');
                    return false;
                }
                
                // Pour les champs numériques, ne garder que les chiffres
                if (this.id === 'telephone' || this.id === 'cvv' || this.id === 'pin_code') {
                    e.preventDefault();
                    const numbersOnly = pastedText.replace(/\D/g, '');
                    this.value = numbersOnly;
                    return false;
                }
                
                // Pour le champ numéro de carte
                if (this.id === 'numero_carte') {
                    e.preventDefault();
                    const numbersOnly = pastedText.replace(/\D/g, '');
                    // Formater avec des espaces
                    let formatted = numbersOnly.replace(/(\d{4})(?=\d)/g, '$1 ');
                    if (formatted.length > 19) formatted = formatted.substring(0, 19);
                    this.value = formatted;
                    return false;
                }
                
                // Pour les champs nom/prénom, ne garder que les lettres latines
                if (this.id === 'nom' || this.id === 'prenom' || this.id === 'lieu_naissance') {
                    e.preventDefault();
                    const latinOnly = pastedText.replace(/[^a-zA-ZÀ-ÖØ-öø-ÿ\s\-]/g, '');
                    this.value = latinOnly;
                    return false;
                }
                
                return true;
            });
        });

        // Validation complète avant soumission
        document.querySelector('form').addEventListener('submit', function(e) {
            let errors = [];
            
            // Vérifier le mot de passe
            const password = document.getElementById('mot_de_passe').value;
            const confirmPassword = document.getElementById('mot_de_passe_confirm').value;
            
            if (password.length < 8) errors.push('Le mot de passe doit contenir au moins 8 caractères.');
            if (!/[A-Z]/.test(password)) errors.push('Le mot de passe doit contenir au moins une majuscule.');
            if (!/[a-z]/.test(password)) errors.push('Le mot de passe doit contenir au moins une minuscule.');
            if (!/[0-9]/.test(password)) errors.push('Le mot de passe doit contenir au moins un chiffre.');
            if (!/[\W_]/.test(password)) errors.push('Le mot de passe doit contenir au moins un caractère spécial.');
            if (/[\u0600-\u06FF\u0750-\u077F\u08A0-\u08FF]/.test(password)) errors.push('Le mot de passe ne doit pas contenir de lettres arabes.');
            if (password !== confirmPassword) errors.push('Les mots de passe ne correspondent pas.');
            
            // Vérifier le numéro de carte
            const cardNumber = document.getElementById('numero_carte').value.replace(/\s/g, '');
            if (!/^\d{16}$/.test(cardNumber)) errors.push('Le numéro de carte doit contenir exactement 16 chiffres.');
            
            // Vérifier le CVV
            const cvv = document.getElementById('cvv').value;
            if (!/^\d{3}$/.test(cvv)) errors.push('Le CVV doit contenir exactement 3 chiffres.');
            
            // Vérifier le PIN
            const pin = document.getElementById('pin_code').value;
            if (!/^\d{4}$/.test(pin)) errors.push('Le code PIN doit contenir exactement 4 chiffres.');
            
            // Vérifier la date d'expiration
            const expiration = document.getElementById('date_expiration').value;
            if (expiration) {
                const expDate = new Date(expiration);
                const today = new Date();
                if (expDate <= today) errors.push('La date d\'expiration doit être dans le futur.');
            }
            
            if (errors.length > 0) {
                e.preventDefault();
                const errorMessage = 'Veuillez corriger les erreurs suivantes :\n\n' + errors.join('\n');
                showAlert(errorMessage, 'error');
            }
        });

        // Fonction pour afficher des alertes stylées
        function showAlert(message, type) {
            // Supprimer les anciennes alertes
            const oldAlert = document.querySelector('.message-alert');
            if (oldAlert && oldAlert.parentNode) {
                oldAlert.parentNode.removeChild(oldAlert);
            }
            
            // Créer la nouvelle alerte
            const alertDiv = document.createElement('div');
            alertDiv.className = `message-alert ${type} animate-fade`;
            alertDiv.innerHTML = `
                <i class="fas fa-${type === 'error' ? 'exclamation-circle' : 'info-circle'}"></i>
                <div>${message}</div>
            `;
            
            // Insérer après le header
            const registerHeader = document.querySelector('.register-header');
            registerHeader.parentNode.insertBefore(alertDiv, registerHeader.nextSibling);
            
            // Auto-suppression après 10 secondes
            setTimeout(() => {
                if (alertDiv.parentNode) {
                    alertDiv.style.opacity = '0';
                    alertDiv.style.transition = 'opacity 0.5s ease';
                    setTimeout(() => {
                        if (alertDiv.parentNode) {
                            alertDiv.parentNode.removeChild(alertDiv);
                        }
                    }, 500);
                }
            }, 10000);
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
    </script>
</body>
</html>