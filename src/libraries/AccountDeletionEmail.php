<?php

class AccountDeletionEmail
{
    public static function send(
        string $email,
        string $firstname,
        string $token
    ): bool {
        $deleteUrl =
            $_ENV['FRONTEND_URL']
            . '/confirmation-suppression-compte/'
            . $token;

        $safeFirstname = htmlspecialchars($firstname);
        $safeDeleteUrl = htmlspecialchars($deleteUrl);

        $data = [
            'sender' => [
                'email' => $_ENV['MAIL_SENDER_EMAIL'],
                'name' => $_ENV['MAIL_SENDER_NAME']
            ],
            'to' => [[
                'email' => $email,
                'name' => $firstname
            ]],
            'subject' => 'Confirmation de suppression de votre compte - Runes et Destin',
            'htmlContent' => '
                <div style="font-family: Arial, sans-serif; background-color: #070F24; padding: 30px;">
                    <div style="max-width: 600px; margin: auto; background-color: #050B18; border: 1px solid #EFBB6F; border-radius: 16px; padding: 30px;">
                        <h1 style="color: #EFBB6F; text-align: center;">
                            Suppression de votre compte
                        </h1>

                        <p style="color: #ffffff;">Bonjour ' . $safeFirstname . ',</p>

                        <p style="color: #ffffff; line-height: 1.6;">
                            Une demande de suppression définitive a été effectuée pour votre compte
                            <strong>Runes et Destin</strong>.
                        </p>

                        <p style="color: #ffffff; line-height: 1.6;">
                            Si vous confirmez cette demande, votre compte ainsi que vos tirages enregistrés
                            seront supprimés définitivement.
                        </p>

                        <div style="text-align: center; margin: 35px 0;">
                            <a href="' . $safeDeleteUrl . '"
                               style="display: inline-block; padding: 14px 28px; background: linear-gradient(to right, #FBCC8D, #D2A167); color: #070F24; text-decoration: none; border-radius: 15px; font-weight: bold;">
                                Confirmer la suppression
                            </a>
                        </div>

                        <p style="color: #ffffff; font-size: 14px;">
                            Ce lien est valable pendant <strong>24 heures</strong>.
                        </p>

                        <p style="color: #ffffff; font-size: 14px;">
                            Si vous n’êtes pas à l’origine de cette demande, ignorez simplement cet email.
                            Aucune suppression ne sera effectuée sans confirmation.
                        </p>

                        <p style="color: #EFBB6F; margin-top: 30px;">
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