<?php // AJOUTER CETTE LIGNE
include("../config/db.php");

// 🔐 Sécurité : utilisateur connecté ?
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

$id = $_SESSION['user_id'];

// 🔎 Récupération utilisateur
$stmt_user = $conn->prepare("SELECT nom, prenom, solde FROM utilisateurs WHERE id = ?");
$stmt_user->bind_param("i", $id);
$stmt_user->execute();
$result_user = $stmt_user->get_result();
$user = $result_user->fetch_assoc();

$nom = $user['nom'] ?? '';
$prenom = $user['prenom'] ?? '';
$solde = $user['solde'] ?? 0;

// 🔍 Récupérer les paramètres de filtrage
$filter_type = $_GET['filter_type'] ?? 'all'; // all, sent, received
$filter_date = $_GET['filter_date'] ?? ''; // Format: YYYY-MM-DD
$filter_person = $_GET['filter_person'] ?? ''; // ID de la personne

// Construire la requête SQL avec filtres
$sql = "
    SELECT 
        t.montant,
        t.date_transaction,
        u1.nom AS expediteur_nom,
        u1.prenom AS expediteur_prenom,
        u1.email AS expediteur_email,
        u2.nom AS beneficiaire_nom,
        u2.prenom AS beneficiaire_prenom,
        u2.email AS beneficiaire_email,
        t.expediteur_id,
        t.beneficiaire_id,
        u1.id AS expediteur_id_full,
        u2.id AS beneficiaire_id_full
    FROM transactions t
    JOIN utilisateurs u1 ON t.expediteur_id = u1.id
    JOIN utilisateurs u2 ON t.beneficiaire_id = u2.id
    WHERE (t.expediteur_id = ? OR t.beneficiaire_id = ?)
";

// Ajouter les filtres
$params = [$id, $id];
$param_types = "ii";

if ($filter_type === 'sent') {
    $sql .= " AND t.expediteur_id = ?";
    $params[] = $id;
    $param_types .= "i";
} elseif ($filter_type === 'received') {
    $sql .= " AND t.beneficiaire_id = ?";
    $params[] = $id;
    $param_types .= "i";
}

if (!empty($filter_date)) {
    $sql .= " AND DATE(t.date_transaction) = ?";
    $params[] = $filter_date;
    $param_types .= "s";
}

if (!empty($filter_person)) {
    if ($filter_type === 'sent') {
        $sql .= " AND t.beneficiaire_id = ?";
    } elseif ($filter_type === 'received') {
        $sql .= " AND t.expediteur_id = ?";
    } else {
        $sql .= " AND (t.expediteur_id = ? OR t.beneficiaire_id = ?)";
        $params[] = $filter_person;
        $param_types .= "i";
    }
    $params[] = $filter_person;
    $param_types .= "i";
}

$sql .= " ORDER BY t.date_transaction DESC";

// Préparer et exécuter la requête
$stmt = $conn->prepare($sql);
if ($stmt) {
    $stmt->bind_param($param_types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    die("Erreur dans la préparation de la requête : " . $conn->error);
}

// 📊 Calculer les statistiques
$total_envoyes = 0;
$total_recus = 0;
$nombre_transactions = $result->num_rows;

// Récupérer toutes les transactions pour les stats (sans filtres)
$sql_stats = "
    SELECT 
        t.montant,
        t.expediteur_id,
        t.beneficiaire_id
    FROM transactions t
    WHERE t.expediteur_id = ? OR t.beneficiaire_id = ?
";
$stmt_stats = $conn->prepare($sql_stats);
$stmt_stats->bind_param("ii", $id, $id);
$stmt_stats->execute();
$result_stats = $stmt_stats->get_result();

while ($row_stats = $result_stats->fetch_assoc()) {
    if ($row_stats['expediteur_id'] == $id) {
        $total_envoyes += $row_stats['montant'];
    } else {
        $total_recus += $row_stats['montant'];
    }
}

// 👥 Récupérer la liste des personnes pour le filtre
$sql_persons = "
    SELECT DISTINCT 
        u.id,
        u.nom,
        u.prenom,
        u.email
    FROM transactions t
    JOIN utilisateurs u ON (
        (t.expediteur_id = ? AND t.beneficiaire_id = u.id) OR
        (t.beneficiaire_id = ? AND t.expediteur_id = u.id)
    )
    WHERE u.id != ?
    ORDER BY u.nom, u.prenom
";
$stmt_persons = $conn->prepare($sql_persons);
$stmt_persons->bind_param("iii", $id, $id, $id);
$stmt_persons->execute();
$result_persons = $stmt_persons->get_result();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Historique des Transactions - BIAT Net</title>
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

        /* === FILTRES AVANCES === */
        .advanced-filters {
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
            flex-wrap: wrap;
            gap: 15px;
        }

        .filters-header h3 {
            font-size: 20px;
            color: var(--biat-blue);
            margin: 0;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .clear-filters-btn {
            padding: 8px 16px;
            background-color: transparent;
            border: 2px solid var(--biat-gray);
            color: var(--biat-medium-gray);
            border-radius: var(--border-radius);
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .clear-filters-btn:hover {
            border-color: var(--biat-red);
            color: var(--biat-red);
        }

        .filters-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }

        .filter-group {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .filter-label {
            font-weight: 600;
            color: var(--biat-blue);
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .filter-select, .filter-input {
            padding: 10px 15px;
            border: 2px solid var(--biat-gray);
            border-radius: var(--border-radius);
            font-size: 15px;
            transition: var(--transition);
            background-color: white;
        }

        .filter-select:focus, .filter-input:focus {
            outline: none;
            border-color: var(--biat-blue);
            box-shadow: 0 0 0 3px rgba(0, 51, 102, 0.1);
        }

        .filter-select {
            cursor: pointer;
        }

        .filter-input[type="date"] {
            font-family: inherit;
        }

        .filter-options {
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
            white-space: nowrap;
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

        .apply-filters-btn {
            padding: 10px 25px;
            background-color: var(--biat-orange);
            color: white;
            border: none;
            border-radius: var(--border-radius);
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            gap: 8px;
            margin-top: 10px;
        }

        .apply-filters-btn:hover {
            background-color: var(--biat-dark-orange);
            transform: translateY(-2px);
        }

        /* === INDICATEURS FILTRES ACTIFS === */
        .active-filters {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid var(--biat-gray);
        }

        .active-filter-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 6px 12px;
            background-color: rgba(0, 51, 102, 0.1);
            border-radius: 20px;
            font-size: 13px;
            font-weight: 600;
            color: var(--biat-blue);
        }

        .remove-filter-btn {
            background: none;
            border: none;
            color: var(--biat-red);
            cursor: pointer;
            font-size: 16px;
            padding: 0;
            width: 18px;
            height: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            transition: var(--transition);
        }

        .remove-filter-btn:hover {
            background-color: var(--biat-red);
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
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }

        .section-header h3 {
            font-size: 20px;
            color: var(--biat-blue);
            margin: 0;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .transaction-count {
            color: var(--biat-medium-gray);
            font-size: 14px;
            font-weight: 500;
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
            
            .filters-grid {
                grid-template-columns: 1fr;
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
            
            .section-header {
                flex-direction: column;
                align-items: flex-start;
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
                    <a href="historique.php" class="active"><i class="fas fa-history"></i> Historique</a>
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

    <!-- SECTION HERO HISTORIQUE -->
    <section class="history-hero">
        <div class="container">
            <div class="hero-content animate-fade">
                <div class="page-title">
                    <h1>Historique des Transactions</h1>
                    <p>Consultez l'historique complet de vos virements et opérations</p>
                </div>
                <div class="balance-display animate-fade">
                    <span class="balance-label">Solde actuel de votre compte</span>
                    <h2 class="balance-amount"><?= number_format($solde, 2) ?> DT</h2>
                </div>
            </div>
        </div>
    </section>

    <!-- SECTION STATISTIQUES -->
    <section class="stats-section">
        <div class="container">
            <div class="stats-grid">
                <div class="stat-card animate-fade">
                    <div class="stat-icon">
                        <i class="fas fa-exchange-alt"></i>
                    </div>
                    <div class="stat-label">Total transactions</div>
                    <div class="stat-value"><?= $nombre_transactions ?></div>
                </div>
                
                <div class="stat-card animate-fade">
                    <div class="stat-icon">
                        <i class="fas fa-paper-plane"></i>
                    </div>
                    <div class="stat-label">Total envoyés</div>
                    <div class="stat-value sent">- <?= number_format($total_envoyes, 2) ?> DT</div>
                </div>
                
                <div class="stat-card animate-fade">
                    <div class="stat-icon">
                        <i class="fas fa-download"></i>
                    </div>
                    <div class="stat-label">Total reçus</div>
                    <div class="stat-value received">+ <?= number_format($total_recus, 2) ?> DT</div>
                </div>
            </div>

            <!-- FILTRES AVANCES -->
            <div class="advanced-filters animate-fade">
                <div class="filters-header">
                    <h3><i class="fas fa-filter"></i> Filtres avancés</h3>
                    <?php if ($filter_type !== 'all' || !empty($filter_date) || !empty($filter_person)): ?>
                        <button class="clear-filters-btn" onclick="clearAllFilters()">
                            <i class="fas fa-times"></i> Effacer tous les filtres
                        </button>
                    <?php endif; ?>
                </div>

                <form method="GET" action="historique.php" id="filterForm">
                    <div class="filters-grid">
                        <!-- Filtre par type -->
                        <div class="filter-group">
                            <label class="filter-label">
                                <i class="fas fa-exchange-alt"></i> Type de transaction
                            </label>
                            <div class="filter-options">
                                <button type="button" class="filter-btn <?= $filter_type === 'all' ? 'active' : '' ?>" 
                                        onclick="setFilterType('all')">
                                    <i class="fas fa-list"></i> Toutes
                                </button>
                                <button type="button" class="filter-btn <?= $filter_type === 'sent' ? 'active' : '' ?>" 
                                        onclick="setFilterType('sent')">
                                    <i class="fas fa-paper-plane"></i> Envoyées
                                </button>
                                <button type="button" class="filter-btn <?= $filter_type === 'received' ? 'active' : '' ?>" 
                                        onclick="setFilterType('received')">
                                    <i class="fas fa-download"></i> Reçues
                                </button>
                            </div>
                            <input type="hidden" name="filter_type" id="filter_type" value="<?= htmlspecialchars($filter_type) ?>">
                        </div>

                        <!-- Filtre par date -->
                        <div class="filter-group">
                            <label class="filter-label" for="filter_date">
                                <i class="fas fa-calendar"></i> Date spécifique
                            </label>
                            <input type="date" 
                                   id="filter_date" 
                                   name="filter_date" 
                                   class="filter-input" 
                                   value="<?= htmlspecialchars($filter_date) ?>"
                                   max="<?= date('Y-m-d') ?>">
                        </div>

                        <!-- Filtre par personne -->
                        <div class="filter-group">
                            <label class="filter-label" for="filter_person">
                                <i class="fas fa-user"></i> Personne
                            </label>
                            <select id="filter_person" name="filter_person" class="filter-select">
                                <option value="">Toutes les personnes</option>
                                <?php while ($person = $result_persons->fetch_assoc()): 
                                    $person_id = $person['id'];
                                    $person_name = htmlspecialchars($person['prenom'] . ' ' . $person['nom']);
                                    $selected = ($filter_person == $person_id) ? 'selected' : '';
                                ?>
                                    <option value="<?= $person_id ?>" <?= $selected ?>>
                                        <?= $person_name ?> (<?= htmlspecialchars($person['email']) ?>)
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                    </div>

                    <!-- Bouton appliquer -->
                    <button type="submit" class="apply-filters-btn">
                        <i class="fas fa-check"></i> Appliquer les filtres
                    </button>
                </form>

                <!-- Indicateurs filtres actifs -->
                <?php if ($filter_type !== 'all' || !empty($filter_date) || !empty($filter_person)): ?>
                    <div class="active-filters">
                        <strong style="color: var(--biat-blue);">Filtres actifs :</strong>
                        
                        <?php if ($filter_type !== 'all'): ?>
                            <div class="active-filter-badge">
                                <?php 
                                $type_label = '';
                                $type_icon = '';
                                if ($filter_type === 'sent') {
                                    $type_label = 'Envoyées';
                                    $type_icon = 'fa-paper-plane';
                                } elseif ($filter_type === 'received') {
                                    $type_label = 'Reçues';
                                    $type_icon = 'fa-download';
                                }
                                ?>
                                <i class="fas <?= $type_icon ?>"></i>
                                <?= $type_label ?>
                                <button class="remove-filter-btn" onclick="removeFilter('type')">
                                    <i class="fas fa-times"></i>
                                </button>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($filter_date)): ?>
                            <div class="active-filter-badge">
                                <i class="fas fa-calendar"></i>
                                <?= date('d/m/Y', strtotime($filter_date)) ?>
                                <button class="remove-filter-btn" onclick="removeFilter('date')">
                                    <i class="fas fa-times"></i>
                                </button>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($filter_person) && $result_persons->num_rows > 0): 
                            $result_persons->data_seek(0);
                            $person_name = '';
                            while ($person = $result_persons->fetch_assoc()) {
                                if ($person['id'] == $filter_person) {
                                    $person_name = htmlspecialchars($person['prenom'] . ' ' . $person['nom']);
                                    break;
                                }
                            }
                        ?>
                            <div class="active-filter-badge">
                                <i class="fas fa-user"></i>
                                <?= $person_name ?>
                                <button class="remove-filter-btn" onclick="removeFilter('person')">
                                    <i class="fas fa-times"></i>
                                </button>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- TABLEAU DES TRANSACTIONS -->
            <div class="transactions-section animate-fade">
                <div class="section-header">
                    <h3><i class="fas fa-history"></i> Liste des transactions</h3>
                    <div class="transaction-count">
                        <?php if ($nombre_transactions > 0): ?>
                            <?= $nombre_transactions ?> transaction<?= $nombre_transactions > 1 ? 's' : '' ?> trouvée<?= $nombre_transactions > 1 ? 's' : '' ?>
                        <?php else: ?>
                            Aucune transaction
                        <?php endif; ?>
                    </div>
                </div>

                <?php if ($nombre_transactions === 0): ?>
                    <div class="empty-state">
                        <div class="empty-icon">
                            <i class="fas fa-exchange-alt"></i>
                        </div>
                        <h4>Aucune transaction trouvée</h4>
                        <p>
                            <?php if ($filter_type !== 'all' || !empty($filter_date) || !empty($filter_person)): ?>
                                Aucune transaction ne correspond à vos critères de filtrage.
                                <a href="javascript:void(0)" onclick="clearAllFilters()" style="color: var(--biat-blue); font-weight: 600;">
                                    Essayer sans filtres
                                </a>
                            <?php else: ?>
                                Vous n'avez effectué ou reçu aucun virement pour le moment.
                            <?php endif; ?>
                        </p>
                        <a href="virement.php" class="biat-btn biat-btn-primary">
                            <i class="fas fa-exchange-alt"></i> Effectuer un virement
                        </a>
                    </div>
                <?php else: ?>
                    <div style="overflow-x: auto;">
                        <table class="transactions-table">
                            <thead>
                                <tr>
                                    <th onclick="sortTable(0)">
                                        Date & Heure <i class="fas fa-sort"></i>
                                    </th>
                                    <th onclick="sortTable(1)">
                                        Type <i class="fas fa-sort"></i>
                                    </th>
                                    <th onclick="sortTable(2)">
                                        Détails <i class="fas fa-sort"></i>
                                    </th>
                                    <th onclick="sortTable(3)">
                                        Montant <i class="fas fa-sort"></i>
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($row = $result->fetch_assoc()): ?>
                                    <?php
                                    $is_expediteur = ($row['expediteur_id'] == $id);
                                    
                                    if ($is_expediteur) {
                                        $type = "sent";
                                        $type_label = "Envoyé";
                                        $icon = "fa-paper-plane";
                                        $details_name = $row['beneficiaire_prenom'] . ' ' . $row['beneficiaire_nom'];
                                        $details_email = $row['beneficiaire_email'];
                                        $montant = "- " . number_format($row['montant'], 2);
                                        $montant_class = "sent";
                                    } else {
                                        $type = "received";
                                        $type_label = "Reçu";
                                        $icon = "fa-download";
                                        $details_name = $row['expediteur_prenom'] . ' ' . $row['expediteur_nom'];
                                        $details_email = $row['expediteur_email'];
                                        $montant = "+ " . number_format($row['montant'], 2);
                                        $montant_class = "received";
                                    }
                                    
                                    $date_formatted = date('d/m/Y', strtotime($row['date_transaction']));
                                    $time_formatted = date('H:i', strtotime($row['date_transaction']));
                                    ?>
                                    
                                    <tr class="transaction-row transaction-<?= $type ?>" data-type="<?= $type ?>">
                                        <td>
                                            <div class="transaction-details">
                                                <span class="transaction-date"><?= $date_formatted ?></span>
                                                <span class="transaction-time"><?= $time_formatted ?></span>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="transaction-type <?= $type ?>">
                                                <i class="fas <?= $icon ?>"></i>
                                                <?= $type_label ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="transaction-details">
                                                <span class="transaction-person"><?= htmlspecialchars($details_name) ?></span>
                                                <span class="transaction-email"><?= htmlspecialchars($details_email) ?></span>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="transaction-amount <?= $montant_class ?>">
                                                <?= $montant ?> DT
                                            </div>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

            <!-- SECTION EXPORT -->
            <?php if ($nombre_transactions > 0): ?>
                <div class="export-section animate-fade">
                    <div class="export-header">
                        <i class="fas fa-file-export"></i>
                        <span>Exporter l'historique</span>
                    </div>
                    <div class="export-options">
                        <button onclick="exportToPDF()" class="biat-btn biat-btn-outline">
                            <i class="fas fa-file-pdf"></i> PDF
                        </button>
                        <button onclick="exportToCSV()" class="biat-btn biat-btn-outline">
                            <i class="fas fa-file-csv"></i> CSV
                        </button>
                        <button onclick="window.print()" class="biat-btn biat-btn-outline">
                            <i class="fas fa-print"></i> Imprimer
                        </button>
                    </div>
                </div>
            <?php endif; ?>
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

            // Mettre à jour la date maximale pour le filtre de date
            const dateInput = document.getElementById('filter_date');
            if (dateInput) {
                const today = new Date().toISOString().split('T')[0];
                dateInput.max = today;
            }
        });

        // Fonctions pour les filtres
        function setFilterType(type) {
            document.getElementById('filter_type').value = type;
            
            // Mettre à jour l'apparence des boutons
            document.querySelectorAll('.filter-options .filter-btn').forEach(btn => {
                btn.classList.remove('active');
            });
            event.target.classList.add('active');
        }

        function clearAllFilters() {
            window.location.href = 'historique.php';
        }

        function removeFilter(filterType) {
            const urlParams = new URLSearchParams(window.location.search);
            
            switch(filterType) {
                case 'type':
                    urlParams.delete('filter_type');
                    break;
                case 'date':
                    urlParams.delete('filter_date');
                    break;
                case 'person':
                    urlParams.delete('filter_person');
                    break;
            }
            
            window.location.href = 'historique.php?' + urlParams.toString();
        }

        // Fonction de tri du tableau
        let sortDirection = {};

        function sortTable(columnIndex) {
            const table = document.querySelector('.transactions-table');
            const tbody = table.querySelector('tbody');
            const rows = Array.from(tbody.querySelectorAll('tr'));
            
            // Initialiser la direction de tri pour cette colonne si nécessaire
            if (sortDirection[columnIndex] === undefined) {
                sortDirection[columnIndex] = 'asc';
            } else {
                sortDirection[columnIndex] = sortDirection[columnIndex] === 'asc' ? 'desc' : 'asc';
            }
            
            // Réinitialiser les icônes de tri
            table.querySelectorAll('th i').forEach(icon => {
                icon.className = 'fas fa-sort';
            });
            
            // Mettre à jour l'icône de la colonne active
            const activeIcon = table.querySelectorAll('th')[columnIndex].querySelector('i');
            activeIcon.className = sortDirection[columnIndex] === 'asc' 
                ? 'fas fa-sort-up' 
                : 'fas fa-sort-down';
            
            rows.sort((a, b) => {
                let aValue = a.cells[columnIndex].textContent.trim();
                let bValue = b.cells[columnIndex].textContent.trim();
                
                // Gestion spéciale pour les montants
                if (columnIndex === 3) {
                    aValue = parseFloat(aValue.replace(/[^0-9.-]/g, ''));
                    bValue = parseFloat(bValue.replace(/[^0-9.-]/g, ''));
                }
                
                // Gestion spéciale pour les dates
                if (columnIndex === 0) {
                    const [dateA, timeA] = aValue.split('\n');
                    const [dayA, monthA, yearA] = dateA.split('/');
                    const dateObjA = new Date(yearA, monthA - 1, dayA);
                    
                    const [dateB, timeB] = bValue.split('\n');
                    const [dayB, monthB, yearB] = dateB.split('/');
                    const dateObjB = new Date(yearB, monthB - 1, dayB);
                    
                    aValue = dateObjA.getTime();
                    bValue = dateObjB.getTime();
                }
                
                if (sortDirection[columnIndex] === 'asc') {
                    return aValue > bValue ? 1 : -1;
                } else {
                    return aValue < bValue ? 1 : -1;
                }
            });
            
            // Réorganiser les lignes
            rows.forEach(row => tbody.appendChild(row));
        }

        // Fonctions d'export
        function exportToPDF() {
            alert('Export PDF - Cette fonctionnalité sera implémentée prochainement');
        }

        function exportToCSV() {
            // Simuler l'export CSV
            const rows = document.querySelectorAll('.transaction-row');
            let csv = 'Date,Heure,Type,Détails,Email,Montant\n';
            
            rows.forEach(row => {
                if (row.style.display !== 'none') {
                    const cells = row.cells;
                    const dateTime = cells[0].textContent.split('\n');
                    const date = dateTime[0].trim();
                    const time = dateTime[1].trim();
                    const type = cells[1].textContent.trim();
                    const details = cells[2].textContent.split('\n');
                    const name = details[0].trim();
                    const email = details[1].trim();
                    const montant = cells[3].textContent.trim();
                    
                    csv += `"${date}","${time}","${type}","${name}","${email}","${montant}"\n`;
                }
            });
            
            // Créer et télécharger le fichier CSV
            const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
            const link = document.createElement('a');
            const url = URL.createObjectURL(blob);
            
            link.setAttribute('href', url);
            link.setAttribute('download', 'historique_transactions_biat.csv');
            link.style.visibility = 'hidden';
            
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
            
            alert('Export CSV terminé ! Le fichier a été téléchargé.');
        }
    </script>
</body>
</html>