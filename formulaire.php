<?php
// Importe les classes PHPMailer dans l'espace de noms global
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\SMTP;

// --- Configuration ---
$destinataire = "alain@as2tel.fr";
$sujet_email = "Nouvelle demande - Offre Black Friday As2tel";

// --- Redirection ---
$page_succes = "succes.html";
$page_erreur = "erreur.html";

// --- Chargement de PHPMailer ---

// Si vous utilisez Composer
require 'vendor/autoload.php';

/* // Si vous avez téléchargé manuellement (adaptez le chemin)
require 'PHPMailer/src/Exception.php';
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';
*/

// 1. Vérifier que la méthode est POST
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // 2. Récupérer et nettoyer les données
    $nom = htmlspecialchars(trim($_POST['nom']));
    $cabinet = htmlspecialchars(trim($_POST['cabinet']));
    $email = filter_var(trim($_POST['email']), FILTER_SANITIZE_EMAIL);
    $telephone = htmlspecialchars(trim($_POST['telephone']));
    $message_utilisateur = htmlspecialchars(trim($_POST['message']));

    // 3. Validation basique
    if (empty($nom) || empty($telephone) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        header("Location: $page_erreur");
        exit;
    }

    // 4. Construire le corps de l'e-mail
    $corps_email = "Vous avez reçu une nouvelle demande de contact :\n\n";
    $corps_email .= "Nom: $nom\n";
    $corps_email .= "Email: $email\n";
    $corps_email .= "Téléphone: $telephone\n\n";
    
    if (!empty($cabinet)) {
        $corps_email .= "Cabinet: $cabinet\n";
    }
    if (!empty($message_utilisateur)) {
        $corps_email .= "Message:\n$message_utilisateur\n";
    }

    // 5. Envoyer l'e-mail avec PHPMailer
    $mail = new PHPMailer(true); // Activer les exceptions

    try {
        // --- Configuration du serveur SMTP ---
        // $mail->SMTPDebug = SMTP::DEBUG_SERVER; // Décommentez pour le débogage
        $mail->isSMTP();
        $mail->Host       = 'mail.privateemail.com'; // Votre serveur SMTP
        $mail->SMTPAuth   = true;
        $mail->Username   = 'info@as2tel.fr'; // Votre email
        $mail->Password   = 'VOTRE_MOT_DE_PASSE_CHANGÉ'; // VOTRE NOUVEAU MOT DE PASSE
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS; // Utiliser SSL
        $mail->Port       = 465; // Port SSL pour mail.privateemail.com
        $mail->CharSet    = 'UTF-8';

        // --- Expéditeur et Destinataire ---
        
        // L'e-mail est envoyé PAR "info@as2tel.fr"
        // Le nom de l'expéditeur est celui de la personne qui remplit le formulaire
        $mail->setFrom('info@as2tel.fr', $nom); 
        
        // L'e-mail est envoyé À "alain@as2tel.fr"
        $mail->addAddress($destinataire);
        
        // Si vous cliquez sur "Répondre", cela répondra à l'utilisateur
        $mail->addReplyTo($email, $nom); 

        // --- Contenu de l'e-mail ---
        $mail->isHTML(false); // E-mail en texte brut
        $mail->Subject = $sujet_email;
        $mail->Body    = $corps_email;

        // 6. Envoyer
        $mail->send();
        header("Location: $page_succes");

    } catch (Exception $e) {
        // En cas d'échec, rediriger vers la page d'erreur
        // Pour déboguer, vous pouvez afficher l'erreur : echo "Message non envoyé. Erreur: {$mail->ErrorInfo}";
        header("Location: $page_erreur");
    }

} else {
    // Accès non autorisé
    echo "Accès non autorisé.";
    exit;
}
?>