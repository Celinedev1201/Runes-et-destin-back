<?php

require_once __DIR__ . '/../models/UserModel.php';
require_once __DIR__ . '/../models/PasswordResetModel.php';
require_once __DIR__ . '/../models/AccountDeletionModel.php';
require_once __DIR__ . '/../models/MemberResultModel.php';

require_once __DIR__ . '/../config/jwt.php';

require_once __DIR__ . '/../libraries/Email.php';
require_once __DIR__ . '/../libraries/PasswordResetEmail.php';
require_once __DIR__ . '/../libraries/AccountDeletionEmail.php';
require_once __DIR__ . '/../libraries/RateLimiter.php';

use Firebase\JWT\JWT;

class AuthController
{
    private const MAX_ATTEMPTS_PER_MINUTE = 5;

    private const PASSWORD_MIN_LENGTH = 12;
    private const PASSWORD_MAX_LENGTH = 100;

    /**
     * Retourne la première erreur rencontrée ou null si le mot de passe est valide.
     */
    private static function getPasswordValidationError(string $password): ?string
    {
        $passwordLength = mb_strlen($password);

        if ($passwordLength < self::PASSWORD_MIN_LENGTH) {
            return 'Le mot de passe doit contenir au moins '
                . self::PASSWORD_MIN_LENGTH
                . ' caractères.';
        }

        if ($passwordLength > self::PASSWORD_MAX_LENGTH) {
            return 'Le mot de passe est trop long.';
        }

        if (!preg_match('/\d/', $password)) {
            return 'Le mot de passe doit contenir au moins un chiffre.';
        }

        if (!preg_match('/[^\p{L}\p{N}\s]/u', $password)) {
            return 'Le mot de passe doit contenir au moins un caractère spécial.';
        }

        return null;
    }

    public static function register()
    {
        if (!RateLimiter::guard('register', self::MAX_ATTEMPTS_PER_MINUTE)) {
            return;
        }

        UserModel::deleteExpiredUnverifiedUsers();

        $data = Flight::request()->data;

        $firstname = trim($data->firstname ?? '');
        $email = trim($data->email ?? '');
        $password = $data->password ?? '';

        if ($firstname === '' || $email === '' || $password === '') {
            Flight::json([
                'success' => false,
                'message' => 'Tous les champs sont obligatoires.'
            ], 400);
            return;
        }

        if (strlen($firstname) < 2) {
            Flight::json([
                'success' => false,
                'message' => 'Le prénom doit contenir au moins 2 caractères.'
            ], 400);
            return;
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Flight::json([
                'success' => false,
                'message' => 'Email invalide.'
            ], 400);
            return;
        }

        $passwordError = self::getPasswordValidationError($password);

        if ($passwordError !== null) {
            Flight::json([
                'success' => false,
                'message' => $passwordError
            ], 400);
            return;
        }

        if (UserModel::findByEmail($email)) {
            Flight::json([
                'success' => false,
                'message' => 'Cet email est déjà utilisé.'
            ], 409);
            return;
        }

        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        $verificationToken = bin2hex(random_bytes(32));
        $verificationExpiresAt = date(
            'Y-m-d H:i:s',
            strtotime('+7 days')
        );

        $created = UserModel::create(
            $firstname,
            $email,
            $hashedPassword,
            $verificationToken,
            $verificationExpiresAt
        );

        if (!$created) {
            Flight::json([
                'success' => false,
                'message' => 'Erreur lors de la création du compte.'
            ], 500);
            return;
        }

        $emailSent = Email::sendVerificationEmail(
            $email,
            $firstname,
            $verificationToken
        );

        if (!$emailSent) {
            Flight::json([
                'success' => false,
                'message' => 'Compte créé, mais erreur lors de l’envoi de l’email de vérification.'
            ], 500);
            return;
        }

        Flight::json([
            'success' => true,
            'message' => 'Votre compte a été créé. Vérifiez votre email pour l’activer.'
        ]);
    }

    public static function verifyEmail($token)
    {
        $user = UserModel::findByVerificationToken($token);

        if (!$user) {
            Flight::json([
                'success' => false,
                'message' => 'Lien de vérification invalide.'
            ], 404);
            return;
        }

        if (
            $user['email_verification_expires_at'] !== null
            && strtotime($user['email_verification_expires_at']) < time()
        ) {
            UserModel::deleteById((int) $user['id']);

            Flight::json([
                'success' => false,
                'message' => 'Lien expiré. Le compte a été supprimé.'
            ], 410);
            return;
        }

        UserModel::verifyEmail((int) $user['id']);

        Flight::json([
            'success' => true,
            'message' => 'Email vérifié avec succès. Vous pouvez maintenant vous connecter.'
        ]);
    }

    public static function login()
    {
        if (!RateLimiter::guard('login', self::MAX_ATTEMPTS_PER_MINUTE)) {
            return;
        }

        $data = Flight::request()->data;

        $email = trim($data->email ?? '');
        $password = $data->password ?? '';

        if ($email === '' || $password === '') {
            Flight::json([
                'success' => false,
                'message' => 'Email et mot de passe obligatoires.'
            ], 400);
            return;
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Flight::json([
                'success' => false,
                'message' => 'Email invalide.'
            ], 400);
            return;
        }

        $user = UserModel::findByEmail($email);

        if (!$user || !password_verify($password, $user['password'])) {
            Flight::json([
                'success' => false,
                'message' => 'Identifiants incorrects.'
            ], 401);
            return;
        }

        if ($user['email_verified_at'] === null) {
            Flight::json([
                'success' => false,
                'message' => 'Veuillez vérifier votre adresse email avant de vous connecter.'
            ], 403);
            return;
        }

        $payload = [
            'id' => $user['id'],
            'email' => $user['email'],
            'role' => $user['role'],
            'iat' => time(),
            'exp' => time() + 3600
        ];

        $token = JWT::encode(
            $payload,
            getJwtSecret(),
            'HS256'
        );

        unset($user['password']);

        Flight::json([
            'success' => true,
            'message' => 'Connexion réussie.',
            'user' => $user,
            'token' => $token
        ]);
    }

    public static function forgotPassword()
    {
        if (!RateLimiter::guard('forgot-password', self::MAX_ATTEMPTS_PER_MINUTE)) {
            return;
        }

        $data = Flight::request()->data;

        $email = trim($data->email ?? '');

        if ($email === '') {
            Flight::json([
                'success' => false,
                'message' => 'Adresse email obligatoire.'
            ], 400);
            return;
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Flight::json([
                'success' => false,
                'message' => 'Email invalide.'
            ], 400);
            return;
        }

        $user = UserModel::findByEmail($email);

        if ($user) {
            $token = bin2hex(random_bytes(32));

            PasswordResetModel::create(
                (int) $user['id'],
                password_hash($token, PASSWORD_DEFAULT)
            );

            PasswordResetEmail::send(
                $user['email'],
                $user['firstname'],
                $token
            );
        }

        Flight::json([
            'success' => true,
            'message' => 'Si un compte existe avec cette adresse email, un lien de réinitialisation a été envoyé.'
        ]);
    }

    public static function resetPassword()
    {
        if (!RateLimiter::guard('reset-password', self::MAX_ATTEMPTS_PER_MINUTE)) {
            return;
        }

        $data = Flight::request()->data;

        $token = trim($data->token ?? '');
        $password = $data->password ?? '';
        $passwordConfirmation = $data->password_confirmation ?? '';

        if ($token === '' || $password === '' || $passwordConfirmation === '') {
            Flight::json([
                'success' => false,
                'message' => 'Tous les champs sont obligatoires.'
            ], 400);
            return;
        }

        $passwordError = self::getPasswordValidationError($password);

        if ($passwordError !== null) {
            Flight::json([
                'success' => false,
                'message' => $passwordError
            ], 400);
            return;
        }

        if ($password !== $passwordConfirmation) {
            Flight::json([
                'success' => false,
                'message' => 'Les mots de passe ne correspondent pas.'
            ], 400);
            return;
        }

        $passwordResets = PasswordResetModel::findValidTokens();

        foreach ($passwordResets as $passwordReset) {
            if (password_verify($token, $passwordReset['token'])) {

                $dbUser = UserModel::findById((int) $passwordReset['user_id']);

                if (!$dbUser) {
                    Flight::json([
                        'success' => false,
                        'message' => 'Utilisateur introuvable.'
                    ], 404);
                    return;
                }

                if (password_verify($password, $dbUser['password'])) {
                    Flight::json([
                        'success' => false,
                        'message' => 'Le nouveau mot de passe doit être différent du mot de passe actuel.'
                    ], 400);
                    return;
                }
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

                UserModel::updatePassword(
                    (int) $passwordReset['user_id'],
                    $hashedPassword
                );

                PasswordResetModel::deleteById(
                    (int) $passwordReset['id']
                );

                Flight::json([
                    'success' => true,
                    'message' => 'Mot de passe modifié avec succès.'
                ]);

                return;
            }
        }

        Flight::json([
            'success' => false,
            'message' => 'Lien de réinitialisation invalide ou expiré.'
        ], 400);
    }

    public static function changePassword($user)
    {
        $data = Flight::request()->data;

        $currentPassword = $data->currentPassword ?? '';
        $newPassword = $data->newPassword ?? '';
        $confirmPassword = $data->confirmPassword ?? '';

        if ($currentPassword === '' || $newPassword === '' || $confirmPassword === '') {
            Flight::json([
                'success' => false,
                'message' => 'Tous les champs sont obligatoires.'
            ], 400);
            return;
        }

        $passwordError = self::getPasswordValidationError($newPassword);

        if ($passwordError !== null) {
            Flight::json([
                'success' => false,
                'message' => $passwordError
            ], 400);
            return;
        }

        if ($newPassword !== $confirmPassword) {
            Flight::json([
                'success' => false,
                'message' => 'Les mots de passe ne correspondent pas.'
            ], 400);
            return;
        }

        $userId = is_array($user) ? $user['id'] : $user->id;

        $dbUser = UserModel::findById((int) $userId);

        if (!$dbUser) {
            Flight::json([
                'success' => false,
                'message' => 'Utilisateur introuvable.'
            ], 404);
            return;
        }
        if (!password_verify($currentPassword, $dbUser['password'])) {
            Flight::json([
                'success' => false,
                'message' => 'Mot de passe actuel incorrect.'
            ], 400);
            return;
        }


        if (password_verify($newPassword, $dbUser['password'])) {
            Flight::json([
                'success' => false,
                'message' => 'Le nouveau mot de passe doit être différent du mot de passe actuel.'
            ], 400);
            return;
        }



        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);

        $updated = UserModel::updatePassword(
            (int) $userId,
            $hashedPassword
        );

        if (!$updated) {
            Flight::json([
                'success' => false,
                'message' => 'Erreur lors de la modification du mot de passe.'
            ], 500);
            return;
        }

        Flight::json([
            'success' => true,
            'message' => 'Votre mot de passe a été modifié avec succès.'
        ]);
    }

    public static function requestAccountDeletion($user)
    {
        $userId = is_array($user) ? $user['id'] : $user->id;

        $dbUser = UserModel::findById((int) $userId);

        if (!$dbUser) {
            Flight::json([
                'success' => false,
                'message' => 'Utilisateur introuvable.'
            ], 404);
            return;
        }

        $token = bin2hex(random_bytes(32));

        $created = AccountDeletionModel::create(
            (int) $dbUser['id'],
            password_hash($token, PASSWORD_DEFAULT)
        );

        if (!$created) {
            Flight::json([
                'success' => false,
                'message' => 'Erreur lors de la création de la demande de suppression.'
            ], 500);
            return;
        }

        $emailSent = AccountDeletionEmail::send(
            $dbUser['email'],
            $dbUser['firstname'],
            $token
        );

        if (!$emailSent) {
            Flight::json([
                'success' => false,
                'message' => 'Demande créée, mais erreur lors de l’envoi de l’email de confirmation.'
            ], 500);
            return;
        }

        Flight::json([
            'success' => true,
            'message' => 'Un email de confirmation de suppression vous a été envoyé.'
        ]);
    }

    public static function confirmAccountDeletion($token)
    {
        $token = trim($token ?? '');

        if ($token === '') {
            Flight::json([
                'success' => false,
                'message' => 'Lien de suppression invalide.'
            ], 400);
            return;
        }

        $accountDeletions = AccountDeletionModel::findValidTokens();

        foreach ($accountDeletions as $accountDeletion) {
            if (password_verify($token, $accountDeletion['token'])) {
                $userId = (int) $accountDeletion['user_id'];

                $dbUser = UserModel::findById($userId);

                if (!$dbUser) {
                    AccountDeletionModel::deleteById(
                        (int) $accountDeletion['id']
                    );

                    Flight::json([
                        'success' => false,
                        'message' => 'Compte introuvable.'
                    ], 404);
                    return;
                }

                MemberResultModel::deleteByUserId($userId);

                AccountDeletionModel::deleteByUserId($userId);

                UserModel::deleteById($userId);

                Flight::json([
                    'success' => true,
                    'message' => 'Votre compte et vos tirages ont été supprimés avec succès.'
                ]);

                return;
            }
        }

        Flight::json([
            'success' => false,
            'message' => 'Lien de suppression invalide ou expiré.'
        ], 400);
    }
}
