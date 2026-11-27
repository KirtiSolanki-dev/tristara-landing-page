<?php
/**
 * Google OAuth 2.0 Configuration
 * Reads credentials safely from .env in project root
 */

if (!function_exists('tristara_load_env')) {
    function tristara_load_env(string $envPath): array {
        $vars = [];
        if (!file_exists($envPath)) {
            return $vars;
        }
        $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || strpos($line, '#') === 0 || strpos($line, '=') === false) {
                continue;
            }
            [$key, $val] = explode('=', $line, 2);
            $key = trim($key);
            $val = trim($val);
            $val = trim($val, "\"'");
            $vars[$key] = $val;
        }
        return $vars;
    }
}

$envVars = tristara_load_env(dirname(__DIR__) . '/.env');

return [
    'client_id'     => $envVars['GOOGLE_CLIENT_ID'] ?? '',
    'client_secret' => $envVars['GOOGLE_CLIENT_SECRET'] ?? '',
    'redirect_uri'  => $envVars['GOOGLE_REDIRECT_URI'] ?? 'http://localhost:8000/index.php?url=auth/google-callback',
    'scopes'        => ['openid', 'email', 'profile'],
];
