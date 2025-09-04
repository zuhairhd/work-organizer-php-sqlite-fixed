<?php
namespace App;

class GoogleCtx {
    public ?\Google_Client $client = null;
    public ?\Google_Service_Calendar $cal = null;
    public ?\Google_Service_PeopleService $people = null;
    public bool $ready = false;

    public function __construct() {
        $cred = __DIR__ . '/../google_credentials.json';
        $autoload = __DIR__ . '/../vendor/autoload.php';
        if (!file_exists($cred) || !file_exists($autoload)) return;

        require_once $autoload;

        $client = new \Google_Client();
        $client->setApplicationName('Work Organizer 12 Lists');
        $client->setAuthConfig($cred);
        $client->setAccessType('offline');
        $client->setPrompt('consent');
        $client->setScopes([
            \Google_Service_Calendar::CALENDAR,
            \Google_Service_PeopleService::CONTACTS
        ]);

        if (session_status() === PHP_SESSION_NONE) session_start();

        $tokenFile = __DIR__ . '/../data/google_token.json';
        if (file_exists($tokenFile)) {
            $client->setAccessToken(json_decode(file_get_contents($tokenFile), true));
        } elseif (!empty($_SESSION['google_access'])) {
            $client->setAccessToken($_SESSION['google_access']);
        }

        if ($client->isAccessTokenExpired()) {
            if ($client->getRefreshToken()) {
                $client->fetchAccessTokenWithRefreshToken($client->getRefreshToken());
                $_SESSION['google_access'] = $client->getAccessToken();
                if (!is_dir(dirname($tokenFile))) mkdir(dirname($tokenFile), 0775, true);
                file_put_contents($tokenFile, json_encode($_SESSION['google_access']));
            }
        }

        if ($client->getAccessToken()) {
            $this->cal = new \Google_Service_Calendar($client);
            $this->people = new \Google_Service_PeopleService($client);
            $this->ready = true;
        }
        $this->client = $client;
    }

    public function authUrl(): ?string {
        if (!$this->client) return null;
        $appUrl = DB::env('APP_URL', 'http://localhost:8000');
        $this->client->setRedirectUri(rtrim($appUrl, '/') . '/google_oauth_callback.php');
        return $this->client->createAuthUrl();
    }
}
