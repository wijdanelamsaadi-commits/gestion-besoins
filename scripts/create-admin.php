<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit(1);
}

$email = $argv[1] ?? '';
$firstName = trim($argv[2] ?? '');
$lastName = trim($argv[3] ?? '');
$password = getenv('GESTION_BESOINS_ADMIN_PASSWORD');

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150
    || $firstName === '' || $lastName === '' || strlen($firstName) > 100 || strlen($lastName) > 100
    || $password === false || strlen($password) < 12 || strlen($password) > 72
    || str_contains($password, "\0")) {
    fwrite(STDERR, "Usage: php scripts/create-admin.php EMAIL PRENOM NOM\n");
    fwrite(STDERR, "Définissez GESTION_BESOINS_ADMIN_PASSWORD avec un mot de passe unique de 12 à 72 octets.\n");
    exit(1);
}

require __DIR__ . '/../includes/config.php';

try {
    $statement = $pdo->prepare(
        "INSERT INTO users (nom, prenom, email, mot_de_passe, role) VALUES (?, ?, ?, ?, 'admin')"
    );
    $statement->execute([$lastName, $firstName, $email, password_hash($password, PASSWORD_DEFAULT)]);
} catch (PDOException $error) {
    if ($error->getCode() === '23000') {
        fwrite(STDERR, "L'adresse est déjà utilisée ou le compte ne respecte pas une contrainte.\n");
    } else {
        error_log("gestion-besoins administrator creation failed (PDO code: " . $error->getCode() . ").");
        fwrite(STDERR, "Impossible de créer le compte administrateur.\n");
    }
    exit(1);
}

fwrite(STDOUT, "Administrateur créé.\n");

