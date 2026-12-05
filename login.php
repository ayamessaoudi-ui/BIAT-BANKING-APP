<?php 
error_reporting(E_ALL);
ini_set('display_errors', 1);

include("../config/db.php");

$message = "";
$email = "";

if (isset($_POST['login'])) {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    // Validation de l'email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Format d'email invalide.";
    } else {
        $sql = "SELECT * FROM utilisateurs WHERE email = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $email);
        $stmt->execute();

        $result = $stmt->get_result();
        $user = $result->fetch_assoc();

        if ($user && password_verify($password, $user['password'])) {
            if ($user['email_verified'] == 0) {
                $message = "Veuillez vérifier votre adresse email avant de vous connecter.";
            } else {
                // Connexion réussie
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_nom'] = $user['nom'];
                $_SESSION['user_prenom'] = $user['prenom'];

                session_regenerate_id(true);
                header("Location: ../dashboard/dashboard.php");
                exit;
            }
        } else {
            $message = "Email ou mot de passe incorrect.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion - BIAT Net</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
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

        /* === PAGE DE CONNEXION BIAT === */
        .login-section {
            padding: 80px 0;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: calc(100vh - 150px);
        }

        .login-container {
            display: flex;
            max-width: 1000px;
            width: 100%;
            background-color: white;
            border-radius: var(--border-radius);
            overflow: hidden;
            box-shadow: var(--box-shadow);
            min-height: 500px;
        }

        .login-info {
            flex: 1;
            background: linear-gradient(135deg, var(--biat-blue), var(--biat-light-blue));
            color: white;
            padding: 50px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .login-form {
            flex: 1;
            padding: 50px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .login-info h2 {
            font-size: 28px;
            margin-bottom: 20px;
            font-weight: 700;
        }

        .login-info p {
            margin-bottom: 30px;
            opacity: 0.9;
        }

        .features-list {
            list-style: none;
            margin-bottom: 30px;
        }

        .features-list li {
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .features-list i {
            color: var(--biat-orange);
            font-size: 18px;
        }

        .login-logo {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 30px;
        }

        .login-logo .logo-main {
            font-size: 32px;
            color: var(--biat-blue);
        }

        .login-logo .logo-sub {
            font-size: 11px;
            color: var(--biat-medium-gray);
        }

        .login-form h3 {
            font-size: 24px;
            color: var(--biat-blue);
            margin-bottom: 30px;
            font-weight: 600;
        }

        .form-group {
            margin-bottom: 25px;
        }

        .form-label {
            font-weight: 600;
            color: var(--biat-blue);
            margin-bottom: 8px;
            display: block;
        }

        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #ddd;
            border-radius: var(--border-radius);
            font-size: 16px;
            transition: var(--transition);
            background-color: white;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--biat-orange);
            box-shadow: 0 0 0 3px rgba(255, 102, 0, 0.1);
        }

        .password-toggle {
            position: relative;
        }

        .password-toggle .form-control {
            padding-right: 45px;
        }

        .toggle-password {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: var(--biat-medium-gray);
            cursor: pointer;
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

        .btn-block {
            width: 100%;
        }

        /* === MESSAGES D'ERREUR/SUCCÈS === */
        .message {
            padding: 15px;
            border-radius: var(--border-radius);
            margin-bottom: 25px;
            font-weight: 500;
            text-align: center;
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

        /* === LIENS === */
        .form-links {
            display: flex;
            justify-content: space-between;
            margin-top: 20px;
            font-size: 14px;
        }

        .form-links a {
            color: var(--biat-blue);
            text-decoration: none;
            transition: var(--transition);
        }

        .form-links a:hover {
            color: var(--biat-orange);
            text-decoration: underline;
        }

        .register-link {
            text-align: center;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #eee;
        }

        .register-link a {
            color: var(--biat-orange);
            font-weight: 600;
            text-decoration: none;
        }

        .register-link a:hover {
            text-decoration: underline;
        }

        /* === SECURITÉ BIAT === */
        .security-info {
            background-color: rgba(0, 51, 102, 0.05);
            border-radius: var(--border-radius);
            padding: 15px;
            margin-top: 30px;
            font-size: 13px;
            color: var(--biat-medium-gray);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .security-info i {
            color: var(--biat-orange);
            font-size: 16px;
        }

        /* === FOOTER BIAT === */
        .biat-footer {
            background-color: var(--biat-dark-gray);
            color: white;
            padding: 40px 0 20px;
            margin-top: auto;
        }

        .footer-bottom {
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            padding-top: 20px;
            text-align: center;
            color: rgba(255, 255, 255, 0.7);
            font-size: 14px;
        }

        /* === RESPONSIVE === */
        @media (max-width: 768px) {
            .login-container {
                flex-direction: column;
                max-width: 500px;
            }
            
            .login-info, .login-form {
                padding: 30px;
            }
            
            .header-main .container {
                flex-direction: column;
                gap: 20px;
            }
            
            .biat-nav {
                flex-wrap: wrap;
                justify-content: center;
            }
            
            .biat-logo .logo-text {
                display: none;
            }
        }

        @media (max-width: 576px) {
            .login-info, .login-form {
                padding: 20px;
            }
            
            .form-links {
                flex-direction: column;
                gap: 10px;
                align-items: center;
            }
            
            .header-top .container {
                flex-direction: column;
                gap: 10px;
                text-align: center;
            }
            
            .header-top-links a {
                margin: 0 10px;
            }
            
            .biat-logo .logo-image {
                height: 40px;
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
                <a href="../index.php" class="biat-logo">
                    <!-- Image du logo BIAT locale -->
                    <?php if (file_exists('../assets/logobiat.jpg')): ?>
                        <img src="../assets/logobiat.jpg" 
                             alt="BIAT Logo" 
                             class="logo-image">
                    <?php elseif (file_exists('../assets/logo.png')): ?>
                        <img src="../assets/logo.png" 
                             alt="BIAT Logo" 
                             class="logo-image">
                    <?php else: ?>
                        <!-- Fallback si aucune image n'est trouvée -->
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
                    <a href="../index.php#services"><i class="fas fa-university"></i> Services</a>
                </nav>
                
                <div class="header-actions">
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <a href="../dashboard/dashboard.php" class="biat-btn biat-btn-outline">
                            <i class="fas fa-user-circle"></i> Mon Compte
                        </a>
                        <a href="logout.php" class="biat-btn biat-btn-outline">
                            <i class="fas fa-sign-out-alt"></i> Déconnexion
                        </a>
                    <?php else: ?>
                         <a href="register.php" class="biat-btn biat-btn-primary">
                            <i class="fas fa-plus-circle"></i> Ouvrir un Compte
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </header>

    <!-- SECTION DE CONNEXION -->
    <section class="login-section">
        <div class="container">
            <div class="login-container animate-fade">
                <!-- Informations sur la connexion -->
                <div class="login-info">
                    <h2>BIAT Net - Espace Client</h2>
                    <p>Accédez à vos comptes en toute sécurité et gérez vos finances en ligne 24h/24 et 7j/7.</p>
                    
                    <ul class="features-list">
                        <li><i class="fas fa-shield-alt"></i> Connexion sécurisée SSL 256-bit</li>
                        <li><i class="fas fa-exchange-alt"></i> Virements instantanés</li>
                        <li><i class="fas fa-chart-line"></i> Consultation des soldes en temps réel</li>
                        <li><i class="fas fa-file-invoice"></i> Téléchargement des relevés</li>
                        <li><i class="fas fa-bell"></i> Alertes et notifications personnalisées</li>
                    </ul>
                    
                    <div class="security-info">
                        <i class="fas fa-lock"></i>
                        <span>Vos informations sont protégées par notre système de sécurité avancé</span>
                    </div>
                </div>
                
                <!-- Formulaire de connexion -->
                <div class="login-form">
                    <!-- Logo dans le formulaire de connexion -->
                    <div class="login-logo">
                        <?php if (file_exists('../assets/logobiat.jpg')): ?>
                            <img src="../assets/logobiat.jpg" 
                                 alt="BIAT Net Logo" 
                                 style="height: 40px; width: auto;">
                        <?php elseif (file_exists('../assets/logo.png')): ?>
                            <img src="../assets/logo.png" 
                                 alt="BIAT Net Logo" 
                                 style="height: 40px; width: auto;">
                        <?php else: ?>
                            <div style="background-color: var(--biat-blue); color: white; width: 40px; height: 40px; display: flex; align-items: center; justify-content: center; font-weight: bold; border-radius: 5px;">
                                BIAT
                            </div>
                        <?php endif; ?>
                        <div>
                            <div class="logo-main">BIAT Net</div>
                            <div class="logo-sub">ESPACE CLIENT SÉCURISÉ</div>
                        </div>
                    </div>
                    
                    <h3>Connexion à votre espace</h3>
                    
                    <?php if (!empty($message)): ?>
                        <div class="message error-message">
                            <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($message) ?>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST" novalidate>
                        <div class="form-group">
                            <label for="email" class="form-label">Adresse email :</label>
                            <input type="email" id="email" name="email" class="form-control" 
                                   placeholder="votre@email.com" 
                                   value="<?= htmlspecialchars($email) ?>"
                                   required autofocus>
                        </div>
                        
                        <div class="form-group">
                            <label for="password" class="form-label">Mot de passe :</label>
                            <div class="password-toggle">
                                <input type="password" id="password" name="password" 
                                       class="form-control" 
                                       placeholder="Votre mot de passe" 
                                       required>
                                <button type="button" class="toggle-password" id="togglePassword">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                        </div>
                        
                        <div class="form-links">
                            <a href="forgot-password.php"><i class="fas fa-key"></i> Mot de passe oublié ?</a>
                            <a href="#"><i class="fas fa-question-circle"></i> Aide à la connexion</a>
                        </div>
                        
                        <button type="submit" name="login" class="biat-btn biat-btn-primary btn-block mt-3">
                            <i class="fas fa-sign-in-alt"></i> Se connecter
                        </button>
                    </form>
                    
                    <div class="register-link">
                        <p>Vous n'avez pas de compte BIAT ? <a href="register.php">Ouvrir un compte en ligne</a></p>
                    </div>
                    
                    <div class="security-info">
                        <i class="fas fa-info-circle"></i>
                        <span>Pour votre sécurité, déconnectez-vous après chaque utilisation</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- FOOTER BIAT -->
    <footer class="biat-footer">
        <div class="container">
            <div class="footer-bottom">
                <p>&copy; 2026 BIAT - Banque Internationale Arabe de Tunisie. Tous droits réservés.</p>
                <p style="margin-top: 10px; font-size: 12px;">Agrément de la Banque Centrale de Tunisie N° XXXXXX</p>
            </div>
        </div>
    </footer>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Focus sur le champ email
            document.getElementById('email').focus();
            
            // Toggle password visibility
            const togglePassword = document.getElementById('togglePassword');
            const passwordInput = document.getElementById('password');
            
            togglePassword.addEventListener('click', function() {
                const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
                passwordInput.setAttribute('type', type);
                this.innerHTML = type === 'password' ? '<i class="fas fa-eye"></i>' : '<i class="fas fa-eye-slash"></i>';
            });
            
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
            
            // Message de sécurité
            console.log('BIAT Net - Connexion sécurisée activée');
        });
    </script>
</body>
</html>
