<?php
namespace App\Controllers;

use Core\Controller;

/**
 * Tristara IT Solutions - Google OAuth 2.0 Authentication & Consent Controller
 */
class GoogleAuthController extends Controller {

    private function getConfig(): array {
        $configFile = dirname(__DIR__, 2) . '/config/oauth.php';
        return file_exists($configFile) ? require $configFile : [];
    }

    /**
     * Step 1: Redirect user to Google OAuth 2.0 Consent Screen
     */
    public function redirect(): void {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $returnPage = ($_GET['redirect'] ?? 'contact') === 'home' ? 'home#contact' : 'contact';
        $_SESSION['oauth_return'] = $returnPage;

        $config = $this->getConfig();
        if (empty($config['client_id']) || empty($config['client_secret'])) {
            $_SESSION['oauth_notice'] = 'Google Sign-In is not configured yet. Please add GOOGLE_CLIENT_ID and GOOGLE_CLIENT_SECRET in .env.';
            header('Location: index.php?url=' . $returnPage);
            exit;
        }

        $state = bin2hex(random_bytes(16));
        $_SESSION['oauth_state'] = $state;

        $params = http_build_query([
            'client_id'     => $config['client_id'],
            'redirect_uri'  => $config['redirect_uri'],
            'response_type' => 'code',
            'scope'         => implode(' ', $config['scopes'] ?? ['openid', 'email', 'profile']),
            'state'         => $state,
            'access_type'   => 'online',
            'prompt'        => 'consent',
        ]);

        header('Location: https://accounts.google.com/o/oauth2/v2/auth?' . $params);
        exit;
    }

    /**
     * Step 2: Handle Google OAuth 2.0 Callback
     */
    public function callback(): void {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $returnPage = $_SESSION['oauth_return'] ?? 'contact';

        // Handle user denial or OAuth error
        if (!empty($_GET['error'])) {
            $_SESSION['oauth_notice'] = 'Google Sign-In was cancelled or denied.';
            header('Location: index.php?url=' . $returnPage);
            exit;
        }

        // Verify CSRF state token
        $state = $_GET['state'] ?? '';
        $expectedState = $_SESSION['oauth_state'] ?? '';
        unset($_SESSION['oauth_state']);

        if (empty($state) || empty($expectedState) || !hash_equals($expectedState, $state)) {
            $_SESSION['oauth_notice'] = 'Invalid security state token. Please try signing in again.';
            header('Location: index.php?url=' . $returnPage);
            exit;
        }

        $code = $_GET['code'] ?? '';
        if (empty($code)) {
            $_SESSION['oauth_notice'] = 'Authorization code missing from Google response.';
            header('Location: index.php?url=' . $returnPage);
            exit;
        }

        $config = $this->getConfig();

        // Exchange authorization code for access token
        $tokenPayload = http_build_query([
            'code'          => $code,
            'client_id'     => $config['client_id'],
            'client_secret' => $config['client_secret'],
            'redirect_uri'  => $config['redirect_uri'],
            'grant_type'    => 'authorization_code',
        ]);

        $ch = curl_init('https://oauth2.googleapis.com/token');
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $tokenPayload,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => ['Content-Type: application/x-www-form-urlencoded'],
            CURLOPT_TIMEOUT        => 15,
        ]);
        $tokenRes = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $tokenData = json_decode((string)$tokenRes, true);
        if ($httpCode !== 200 || empty($tokenData['access_token'])) {
            $_SESSION['oauth_notice'] = 'Could not verify Google token. Please check your Client ID, Secret, and Redirect URI.';
            header('Location: index.php?url=' . $returnPage);
            exit;
        }

        // Fetch verified user profile
        $chUser = curl_init('https://openidconnect.googleapis.com/v1/userinfo');
        curl_setopt_array($chUser, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => ['Authorization: Bearer ' . $tokenData['access_token']],
            CURLOPT_TIMEOUT        => 15,
        ]);
        $userRes = curl_exec($chUser);
        $userCode = curl_getinfo($chUser, CURLINFO_HTTP_CODE);
        curl_close($chUser);

        $profile = json_decode((string)$userRes, true);
        if ($userCode !== 200 || empty($profile['email']) || empty($profile['email_verified'])) {
            $_SESSION['oauth_notice'] = 'Unable to retrieve a verified Google email address.';
            header('Location: index.php?url=' . $returnPage);
            exit;
        }

        session_regenerate_id(true);
        $_SESSION['google_user'] = [
            'google_id'   => $profile['sub'] ?? '',
            'name'        => $profile['name'] ?? '',
            'email'       => $profile['email'],
            'picture'     => $profile['picture'] ?? '',
            'verified_at' => date('Y-m-d H:i:s'),
        ];
        unset($_SESSION['oauth_notice']);

        header('Location: index.php?url=' . $returnPage);
        exit;
    }

    /**
     * Disconnect / clear Google session
     */
    public function logout(): void {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        unset($_SESSION['google_user'], $_SESSION['oauth_notice']);
        $returnPage = ($_GET['redirect'] ?? 'contact') === 'home' ? 'home#contact' : 'contact';
        header('Location: index.php?url=' . $returnPage);
        exit;
    }
}
