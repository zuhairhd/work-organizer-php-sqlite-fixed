<?php
namespace App;

class GoogleCtx {
    public \Google_Client $client;
    public ?\Google_Service_Calendar $cal = null;
    public ?\Google_Service_PeopleService $people = null;
    public bool $ready = false;

    public function __construct() {
        $cred = __DIR__ . '/../google_credentials.json';
        $autoload = __DIR__ . '/../vendor/autoload.php';
        if (!file_exists($cred) || !file_exists($autoload)) return;

        require_once $autoload;

        $this->client = new \Google_Client();
        $this->client->setApplicationName('Work Organizer 12 Lists');
        $this->client->setAuthConfig($cred);
        $this->client->setAccessType('offline');
        $this->client->setPrompt('consent');
        $this->client->setScopes([
            \Google_Service_Calendar::CALENDAR,
            \Google_Service_PeopleService::CONTACTS
        ]);

        if (session_status() === PHP_SESSION_NONE) session_start();
        $tokenFile = __DIR__ . '/../data/google_token.json';
        if (isset($_GET['disconnect_google'])) {
            @unlink($tokenFile);
            unset($_SESSION['google_access']);
            header('Location: index.php');
            exit;
        }
        if (isset($_SESSION['google_access'])) {
            $this->client->setAccessToken($_SESSION['google_access']);
        } elseif (file_exists($tokenFile)) {
            $this->client->setAccessToken(json_decode(file_get_contents($tokenFile), true));
        }
        if ($this->client->isAccessTokenExpired()) {
            if ($this->client->getRefreshToken()) {
                $this->client->fetchAccessTokenWithRefreshToken($this->client->getRefreshToken());
                $_SESSION['google_access'] = $this->client->getAccessToken();
                if (!is_dir(dirname($tokenFile))) mkdir(dirname($tokenFile), 0775, true);
                file_put_contents($tokenFile, json_encode($_SESSION['google_access']));
            }
        }
        if ($this->client->getAccessToken()) {
            $this->cal = new \Google_Service_Calendar($this->client);
            $this->people = new \Google_Service_PeopleService($this->client);
            $this->ready = true;
        }
    }

    public function authUrl(): ?string {
        $appUrl = DB::env('APP_URL', 'http://localhost:8000');
        $this->client->setRedirectUri(rtrim($appUrl, '/') . '/google_oauth_callback.php');
        return $this->client->createAuthUrl();
    }
}
