<?php

class Email
{
    public static function sendVerificationEmail(
        string $email,
        string $firstname,
        string $token
    ): bool {
        $verificationUrl =
            $_ENV['FRONTEND_URL']
            . '/verification-email/'
            . $token;

        $safeFirstname = htmlspecialchars($firstname);
        $safeVerificationUrl = htmlspecialchars($verificationUrl);

        $data = [
            'sender' => [
                'email' => $_ENV['MAIL_SENDER_EMAIL'],
                'name' => $_ENV['MAIL_SENDER_NAME']
            ],

            'to' => [[
                'email' => $email,
                'name' => $firstname
            ]],

            'subject' => 'Bienvenue sur Runes et Destin - Vérifiez votre email',

            'htmlContent' => '
                <div style="font-family: Arial, sans-serif; background-color: #070F24; padding: 30px;">
                    <div style="max-width: 600px; margin: auto; background-color: #050B18; border: 1px solid #EFBB6F; border-radius: 16px; padding: 30px;">
                        
                        <h1 style="color: #EFBB6F; text-align: center; margin-bottom: 30px;">
                            Bienvenue sur Runes et Destin
                        </h1>

                        <p style="color: #ffffff; font-size: 16px;">
                            Bonjour ' . $safeFirstname . ',
                        </p>

                        <p style="color: #ffffff; font-size: 16px; line-height: 1.6;">
                            Merci de vous être inscrit(e) sur <strong>Runes et Destin</strong>.
                        </p>

                        <p style="color: #ffffff; font-size: 16px; line-height: 1.6;">
                            Pour activer votre compte et accéder aux tirages runiques,
                            veuillez confirmer votre adresse email en cliquant sur le bouton ci-dessous.
                        </p>

                        <div style="text-align: center; margin: 35px 0;">
                            <a href="' . $safeVerificationUrl . '"
                               style="
                                   display: inline-block;
                                   padding: 14px 28px;
                                   background: linear-gradient(to right, #FBCC8D, #D2A167);
                                   color: #070F24;
                                   text-decoration: none;
                                   border-radius: 15px;
                                   font-weight: bold;
                               ">
                                Vérifier mon email
                            </a>
                        </div>

                        <p style="color: #ffffff; font-size: 14px; line-height: 1.6;">
                            Ce lien est valable pendant <strong>7 jours</strong>.
                            Passé ce délai, votre compte non vérifié pourra être supprimé automatiquement.
                        </p>

                        <p style="color: #ffffff; font-size: 14px; line-height: 1.6;">
                            Si vous n’êtes pas à l’origine de cette inscription,
                            vous pouvez simplement ignorer cet email.
                        </p>

                        <p style="color: #EFBB6F; font-size: 15px; line-height: 1.6; margin-top: 30px;">
                            Que les runes vous guident,<br>
                            <strong>L’équipe d’Esothéos</strong>
                        </p>
                    </div>
                </div>
            '
        ];

        $curl = curl_init();

        curl_setopt_array($curl, [
            CURLOPT_URL => 'https://api.brevo.com/v3/smtp/email',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,

            CURLOPT_HTTPHEADER => [
                'accept: application/json',
                'api-key: ' . $_ENV['BREVO_API_KEY'],
                'content-type: application/json',
            ],

            CURLOPT_POSTFIELDS => json_encode($data),
        ]);

     $response = curl_exec($curl);
$error = curl_error($curl);

$httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);

curl_close($curl);

if ($httpCode < 200 || $httpCode >= 300) {
    error_log('BREVO HTTP CODE: ' . $httpCode);
    error_log('BREVO RESPONSE: ' . $response);
    error_log('BREVO CURL ERROR: ' . $error);
}

return $httpCode >= 200 && $httpCode < 300;
    }
}