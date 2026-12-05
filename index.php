<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BIAT - Banque Internationale Arabe de Tunisie</title>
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

        /* === HERO SECTION === */
        .biat-hero {
            background: linear-gradient(rgba(0, 51, 102, 0.9), rgba(0, 85, 164, 0.9)), 
                        url('assets/bank_banner.jpg');
            background-size: cover;
            background-position: center;
            color: white;
            padding: 100px 0;
            text-align: center;
        }

        .hero-content {
            max-width: 800px;
            margin: 0 auto;
        }

        .hero-content h1 {
            font-size: 42px;
            margin-bottom: 20px;
            line-height: 1.2;
        }

        .hero-content p {
            font-size: 18px;
            margin-bottom: 30px;
            opacity: 0.9;
            max-width: 700px;
            margin-left: auto;
            margin-right: auto;
        }

        .hero-actions {
            display: flex;
            gap: 15px;
            justify-content: center;
            flex-wrap: wrap;
        }

        /* === SECTION SERVICES BIAT === */
        .biat-section {
            padding: 80px 0;
        }

        .section-header {
            text-align: center;
            margin-bottom: 60px;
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
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 30px;
        }

        .service-card {
            background-color: white;
            border-radius: var(--border-radius);
            padding: 30px;
            box-shadow: var(--box-shadow);
            transition: var(--transition);
            border-top: 4px solid var(--biat-blue);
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

        /* === ESPACE CLIENT (Diagramme de séquence) === */
        .client-space {
            background-color: white;
            padding: 80px 0;
        }

        .client-space-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 40px;
            flex-wrap: wrap;
            gap: 20px;
        }

        .sequence-diagram {
            background-color: var(--biat-gray);
            border-radius: var(--border-radius);
            padding: 30px;
            margin-bottom: 40px;
            border-left: 5px solid var(--biat-orange);
        }

        .sequence-title {
            color: var(--biat-blue);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .sequence-steps {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        .sequence-step {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 12px 15px;
            background-color: white;
            border-radius: var(--border-radius);
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
        }

        .step-number {
            width: 30px;
            height: 30px;
            background-color: var(--biat-orange);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 14px;
        }

        /* === COMPTES & OPERATIONS === */
        .accounts-overview {
            background-color: var(--biat-gray);
            padding: 60px 0;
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

        .account-card.savings::before {
            background-color: var(--biat-green);
        }

        .account-card.business::before {
            background-color: var(--biat-orange);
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

        /* === SECURITE BIAT === */
        .security-section {
            background-color: var(--biat-blue);
            color: white;
            padding: 80px 0;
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
            
            .hero-content h1 {
                font-size: 36px;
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
            
            .biat-hero {
                padding: 70px 0;
            }
            
            .hero-content h1 {
                font-size: 30px;
            }
            
            .hero-actions {
                flex-direction: column;
            }
            
            .biat-btn {
                width: 100%;
            }
            
            .client-space-header {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .account-cards {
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
                <div class="biat-logo">
                    <!-- Logo BIAT -->
                    <?php if (file_exists('assets/logobiat.jpg')): ?>
                        <img src="assets/logobiat.jpg" alt="BIAT Logo" class="logo-img">
                    <?php elseif (file_exists('assets/logobiat.jpg')): ?>
                        <img src="assets/logobiat.jpg" alt="BIAT Logo" class="logo-img">
                    <?php else: ?>
                        <div class="logo-img" style="background-color: var(--biat-blue); color: white; width: 50px; height: 50px; display: flex; align-items: center; justify-content: center; font-weight: bold; border-radius: 5px;">
                            BIAT
                        </div>
                    <?php endif; ?>
                    <div class="logo-text">
                        <div class="logo-main">BIAT</div>
                        <div class="logo-sub">BANQUE INTERNATIONALE ARABE DE TUNISIE</div>
                    </div>
                </div>
                
                <nav class="biat-nav">
                    <a href="index.php" class="active"><i class="fas fa-home"></i> Accueil</a>
                    <a href="#"><i class="fas fa-user"></i> Particuliers</a>
                    <a href="#"><i class="fas fa-briefcase"></i> Professionnels</a>
                    <a href="#"><i class="fas fa-building"></i> Entreprises</a>
                    <a href="#"><i class="fas fa-euro-sign"></i> International</a>
                </nav>
                
                <div class="header-actions">
                    <?php
                    // Vérifier si l'utilisateur est connecté
                    if (isset($_SESSION['user_id'])): ?>
                        <a href="dashboard/dashboard.php" class="biat-btn biat-btn-outline">
                            <i class="fas fa-user-circle"></i> Mon Compte
                        </a>
                        <a href="auth/logout.php" class="biat-btn biat-btn-outline">
                            <i class="fas fa-sign-out-alt"></i> Déconnexion
                        </a>
                    <?php else: ?>
                        <a href="auth/login.php" class="biat-btn biat-btn-outline">
                            <i class="fas fa-sign-in-alt"></i> Espace Client
                        </a>
                        <a href="auth/register.php" class="biat-btn biat-btn-primary">
                            <i class="fas fa-plus-circle"></i> Ouvrir un Compte
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </header>

    <!-- SECTION HERO -->
    <section class="biat-hero animate-fade">
        <div class="container">
            <div class="hero-content">
                <h1>BIAT, Votre partenaire financier de confiance</h1>
                <p>Plus qu'une banque, un partenaire pour vos projets. Découvrez nos solutions bancaires innovantes et nos services sur mesure pour particuliers et professionnels.</p>
                <div class="hero-actions">
                    <a href="dashboard/dashboard.php" class="biat-btn biat-btn-primary">
                        <i class="fas fa-desktop"></i> Découvrir BIAT Net
                    </a>
                    <button class="biat-btn biat-btn-secondary">
                        <i class="fas fa-mobile-alt"></i> Télécharger l'App
                    </button>
                    <button class="biat-btn biat-btn-outline" style="color: white; border-color: white;">
                        <i class="fas fa-handshake"></i> Prendre Rendez-vous
                    </button>
                </div>
            </div>
        </div>
    </section>

    <!-- SERVICES BIAT -->
    <section class="biat-section">
        <div class="container">
            <div class="section-header">
                <h2>Nos Services Bancaires</h2>
                <p>Des solutions adaptées à tous vos besoins financiers, avec l'expertise et la sécurité BIAT</p>
            </div>
            
            <div class="services-grid">
                <div class="service-card animate-fade">
                    <div class="service-icon">
                        <i class="fas fa-university"></i>
                    </div>
                    <h3>Comptes & Cartes</h3>
                    <p>Ouverture de comptes, cartes de crédit et débit, services de paiement sécurisés avec la technologie la plus avancée.</p>
                    <button class="biat-btn biat-btn-outline">Découvrir</button>
                </div>
                
                <div class="service-card animate-fade">
                    <div class="service-icon">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <h3>Épargne & Investissement</h3>
                    <p>Solutions d'épargne, plans d'investissement, gestion de portefeuille et conseils financiers personnalisés.</p>
                    <button class="biat-btn biat-btn-outline">Découvrir</button>
                </div>
                
                <div class="service-card animate-fade">
                    <div class="service-icon">
                        <i class="fas fa-home"></i>
                    </div>
                    <h3>Crédits & Financements</h3>
                    <p>Crédits immobiliers, prêts personnels, financements de projets avec des conditions compétitives et un accompagnement sur mesure.</p>
                    <button class="biat-btn biat-btn-outline">Découvrir</button>
                </div>
            </div>
        </div>
    </section>

    <!-- ESPACE CLIENT - Diagrammes de séquence -->
    <section class="client-space">
        <div class="container">
            <div class="client-space-header">
                <div class="section-header" style="text-align: left; margin-bottom: 0;">
                    <h2>Espace Client BIAT Net</h2>
                    <p>Accédez à vos comptes en toute sécurité</p>
                </div>
                <?php if (isset($_SESSION['user_id'])): ?>
                    <a href="dashboard/dashboard.php" class="biat-btn biat-btn-primary">
                        <i class="fas fa-tachometer-alt"></i> Accéder au Tableau de Bord
                    </a>
                <?php else: ?>
                    <a href="auth/login.php" class="biat-btn biat-btn-primary">
                        <i class="fas fa-sign-in-alt"></i> Accéder à BIAT Net
                    </a>
                <?php endif; ?>
            </div>
            
            <!-- Diagramme de séquence : Connexion -->
            <div class="sequence-diagram animate-fade">
                <h3 class="sequence-title"><i class="fas fa-sign-in-alt"></i> Processus de Connexion Sécurisée</h3>
                <div class="sequence-steps">
                    <div class="sequence-step">
                        <div class="step-number">1</div>
                        <div>
                            <strong>Identification :</strong> Saisie du numéro client et du mot de passe
                        </div>
                    </div>
                    <div class="sequence-step">
                        <div class="step-number">2</div>
                        <div>
                            <strong>Vérification :</strong> Validation des identifiants par le système BIAT
                        </div>
                    </div>
                    <div class="sequence-step">
                        <div class="step-number">3</div>
                        <div>
                            <strong>Authentification forte :</strong> Envoi du code OTP par SMS
                        </div>
                    </div>
                    <div class="sequence-step">
                        <div class="step-number">4</div>
                        <div>
                            <strong>Accès autorisé :</strong> Accès à l'espace client avec session sécurisée
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Diagramme de séquence : Virement -->
            <div class="sequence-diagram animate-fade">
                <h3 class="sequence-title"><i class="fas fa-exchange-alt"></i> Processus de Virement Bancaire</h3>
                <div class="sequence-steps">
                    <div class="sequence-step">
                        <div class="step-number">1</div>
                        <div>
                            <strong>Saisie :</strong> Remplir le formulaire de virement (bénéficiaire, montant)
                        </div>
                    </div>
                    <div class="sequence-step">
                        <div class="step-number">2</div>
                        <div>
                            <strong>Vérification :</strong> Contrôle des soldes et limites
                        </div>
                    </div>
                    <div class="sequence-step">
                        <div class="step-number">3</div>
                        <div>
                            <strong>Validation :</strong> Confirmation par code OTP
                        </div>
                    </div>
                    <div class="sequence-step">
                        <div class="step-number">4</div>
                        <div>
                            <strong>Exécution :</strong> Traitement et enregistrement du virement
                        </div>
                    </div>
                    <div class="sequence-step">
                        <div class="step-number">5</div>
                        <div>
                            <strong>Notification :</strong> Envoi de la confirmation par email/SMS
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- COMPTES & OPERATIONS -->
    <section class="accounts-overview">
        <div class="container">
            <div class="section-header">
                <h2>Vos Comptes & Opérations</h2>
                <p>Visualisez et gérez l'ensemble de vos comptes en temps réel</p>
            </div>
            
            <div class="account-cards">
                <div class="account-card animate-fade">
                    <div class="account-header">
                        <div class="account-type">Compte Courant Principal</div>
                        <span class="operation-type debit">Débit</span>
                    </div>
                    <div class="account-number">TN59 1234 5678 9012 3456 7890</div>
                    <div class="account-balance">8 450,75 TND</div>
                    
                    <div class="account-actions">
                        <a href="dashboard/virement.php" class="biat-btn biat-btn-outline" style="padding: 8px 15px;">
                            <i class="fas fa-exchange-alt"></i> Virement
                        </a>
                        <a href="dashboard/historique.php" class="biat-btn biat-btn-outline" style="padding: 8px 15px;">
                            <i class="fas fa-history"></i> Historique
                        </a>
                        <button class="biat-btn biat-btn-outline" style="padding: 8px 15px;">
                            <i class="fas fa-print"></i> Imprimer
                        </button>
                    </div>
                    
                    <div class="transactions">
                        <h4 style="margin-bottom: 20px; color: var(--biat-blue);">Dernières opérations</h4>
                        <div class="transaction-item">
                            <div class="transaction-info">
                                <h4>Virement reçu - Client</h4>
                                <div class="transaction-date">15 Nov 2026</div>
                            </div>
                            <div class="transaction-amount positive">+1 200,00 TND</div>
                        </div>
                        <div class="transaction-item">
                            <div class="transaction-info">
                                <h4>Paiement carte - SUPERMARCHÉ</h4>
                                <div class="transaction-date">14 Nov 2026</div>
                            </div>
                            <div class="transaction-amount negative">-185,50 TND</div>
                        </div>
                    </div>
                </div>
                
                <div class="account-card savings animate-fade">
                    <div class="account-header">
                        <div class="account-type">Compte Épargne</div>
                        <span class="operation-type credit">Crédit</span>
                    </div>
                    <div class="account-number">TN59 9876 5432 1098 7654 3210</div>
                    <div class="account-balance">23 150,00 TND</div>
                    
                    <div class="account-actions">
                        <button class="biat-btn biat-btn-outline" style="padding: 8px 15px;">
                            <i class="fas fa-piggy-bank"></i> Épargner
                        </button>
                        <button class="biat-btn biat-btn-outline" style="padding: 8px 15px;">
                            <i class="fas fa-chart-line"></i> Performance
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- SECURITE BIAT -->
    <section class="security-section">
        <div class="container">
            <div class="section-header" style="color: white;">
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
                        <i class="fas fa-user-shield"></i>
                    </div>
                    <h3>Protection des Données</h3>
                    <p>Vos données personnelles sont protégées conformément au RGPD</p>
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
                        <li><a href="auth/register.php"><i class="fas fa-chevron-right"></i> Ouvrir un compte</a></li>
                        <li><a href="#"><i class="fas fa-chevron-right"></i> Demander une carte</a></li>
                        <li><a href="#"><i class="fas fa-chevron-right"></i> Souscrire un crédit</a></li>
                        <li><a href="auth/login.php"><i class="fas fa-chevron-right"></i> Services en ligne</a></li>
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
            
            // Messages d'information
            const espaceClientBtn = document.querySelectorAll('.biat-btn-outline, .biat-btn-primary');
            
            espaceClientBtn.forEach(btn => {
                if (btn.textContent.includes('Espace Client') || btn.textContent.includes('BIAT Net')) {
                    btn.addEventListener('click', function(e) {
                        // Si l'utilisateur n'est pas connecté, le lien le redirige déjà vers login.php
                        // On peut ajouter un message supplémentaire si besoin
                        console.log('Accès à l\'espace client BIAT Net');
                    });
                }
            });
        });
    </script>
</body>
</html>