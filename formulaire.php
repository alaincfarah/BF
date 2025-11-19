<?php
use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;

// --- Destinataire de l'offre ---
$destinataire = 'alain@as2tel.fr';
$sujet_email = 'Nouvelle demande - Offre Black Friday As2tel';

// --- Pages de redirection ---
$page_succes = 'succes.html';
$page_erreur = 'erreur.html';

// --- Chargement de PHPMailer ---
$autoloadPath = __DIR__ . '/vendor/autoload.php';
if (file_exists($autoloadPath)) {
    require $autoloadPath;
} else {
    require __DIR__ . '/PHPMailer/src/Exception.php';
    require __DIR__ . '/PHPMailer/src/PHPMailer.php';
    require __DIR__ . '/PHPMailer/src/SMTP.php';
}

// --- Configuration SMTP ---
$configSMTP = [
    'host'      => 'mail.privateemail.com',
    'username'  => 'info@as2tel.fr',
    'password'  => getenv('PRIVATEEMAIL_PASSWORD') ?: 'A_REMPLACER',
    'port'      => 465,
    'encryption'=> PHPMailer::ENCRYPTION_SMTPS,
    'from_email'=> 'info@as2tel.fr',
    'from_name' => 'As2tel - Formulaire Black Friday',
];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo 'Accès non autorisé.';
    exit;
}

$clean = static function (?string $value): string {
    return htmlspecialchars(trim((string) $value), ENT_QUOTES, 'UTF-8');
};

$nom                = $clean($_POST['nom'] ?? '');
$cabinet            = $clean($_POST['cabinet'] ?? '');
$email              = filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL);
$telephone          = $clean($_POST['telephone'] ?? '');
$message_utilisateur= $clean($_POST['message'] ?? '');

if (empty($nom) || empty($telephone) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    header("Location: {$page_erreur}");
    exit;
}

$corps_texte = "Vous avez reçu une nouvelle demande de contact :\n\n";
$corps_texte .= "Nom : {$nom}\n";
$corps_texte .= "Email : {$email}\n";
$corps_texte .= "Téléphone : {$telephone}\n";

if ($cabinet !== '') {
    $corps_texte .= "Cabinet : {$cabinet}\n";
}
if ($message_utilisateur !== '') {
    $corps_texte .= "\nMessage :\n{$message_utilisateur}\n";
}

$corps_html = '<h2>Nouvelle demande via le formulaire As2tel</h2>';
$corps_html .= '<ul style="font-family:Arial,sans-serif;font-size:14px;line-height:1.5;">';
$corps_html .= '<li><strong>Nom :</strong> ' . nl2br($nom) . '</li>';
$corps_html .= '<li><strong>Email :</strong> ' . $email . '</li>';
$corps_html .= '<li><strong>Téléphone :</strong> ' . nl2br($telephone) . '</li>';
if ($cabinet !== '') {
    $corps_html .= '<li><strong>Cabinet :</strong> ' . nl2br($cabinet) . '</li>';
}
$corps_html .= '</ul>';
if ($message_utilisateur !== '') {
    $corps_html .= '<p><strong>Message :</strong><br>' . nl2br($message_utilisateur) . '</p>';
}

$mail = new PHPMailer(true);

try {
    if (empty($configSMTP['password']) || $configSMTP['password'] === 'A_REMPLACER') {
        throw new Exception('Le mot de passe SMTP est manquant. Définissez la variable PRIVATEEMAIL_PASSWORD.');
    }

    $mail->isSMTP();
    $mail->Host       = $configSMTP['host'];
    $mail->SMTPAuth   = true;
    $mail->Username   = $configSMTP['username'];
    $mail->Password   = $configSMTP['password'];
    $mail->SMTPSecure = $configSMTP['encryption'];
    $mail->Port       = $configSMTP['port'];
    $mail->CharSet    = 'UTF-8';

    $mail->setFrom($configSMTP['from_email'], $configSMTP['from_name'] . " ({$nom})");
    $mail->addAddress($destinataire, 'Alain - As2tel');
    $mail->addReplyTo($email, $nom);

    $mail->Subject = $sujet_email;
    $mail->isHTML(true);
    $mail->Body    = $corps_html;
    $mail->AltBody = strip_tags($corps_texte);

    $mail->send();
    header("Location: {$page_succes}");
    exit;
} catch (Exception $e) {
    error_log('Erreur PHPMailer : ' . $e->getMessage());
    header("Location: {$page_erreur}");
    exit;
}
