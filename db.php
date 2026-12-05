<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

$conn = new mysqli("localhost", "root", "", "biat");

if ($conn->connect_error) {
    die("Erreur connexion DB : " . $conn->connect_error);
}

session_start();
