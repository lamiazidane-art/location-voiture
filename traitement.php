<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'vendor/autoload.php'; // si composer

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $name = htmlspecialchars($_POST['name']);
    $email = htmlspecialchars($_POST['email']);
    $message = htmlspecialchars($_POST['message']);

    $mail = new PHPMailer(true);

    try {

        // configuration SMTP
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'lamiazidane213@gmail.com';
        $mail->Password = 'cgen lnmz yqiu gnqa'; 
        $mail->SMTPSecure = 'tls';
        $mail->Port = 587;

        // expéditeur
        $mail->setFrom('lamiazidane213@gmail.com', 'Site Location');

        // destinataire
        $mail->addAddress('lamiazidane213@gmail.com');

        // contenu
        $mail->isHTML(true);
        $mail->Subject = 'Nouveau message du site';
        $mail->Body = "
        <h3>Nouveau message</h3>
        <b>Nom :</b> $name <br>
        <b>Email :</b> $email <br>
        <b>Message :</b><br> $message
        ";

        $mail->send();

        echo "Message envoyé avec succès";

    } catch (Exception $e) {
        echo "Erreur lors de l'envoi : {$mail->ErrorInfo}";
    }
}
?>