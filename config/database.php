<?php
// App timezone (XAMPP defaults PHP to Europe/Berlin, which skews every timestamp)
const APP_TIMEZONE = 'Asia/Manila';
date_default_timezone_set(APP_TIMEZONE);

class Config {
    private static $instance = null;
    private $dbHost = 'localhost';
    private $dbName = 'db_portfolio_extended';
    private $dbUser = 'root';
    private $dbPass = '';

    private function __construct() {}

    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function getDbConfig() {
        return [
            'host' => $this->dbHost,
            'name' => $this->dbName,
            'user' => $this->dbUser,
            'pass' => $this->dbPass
        ];
    }

    public function getUploadPath() {
        return __DIR__ . '/../uploads/';
    }

    /**
     * URL path of the project root (e.g. "/koda_porfolio", or "" when served from the web root).
     * Derived from the filesystem so the site keeps working if the folder is renamed or deployed elsewhere.
     */
    public function getBasePath() {
        static $basePath = null;
        if ($basePath !== null) return $basePath;

        $projectRoot = str_replace(DIRECTORY_SEPARATOR, '/', realpath(__DIR__ . '/..'));
        $docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? str_replace(DIRECTORY_SEPARATOR, '/', realpath($_SERVER['DOCUMENT_ROOT']) ?: '') : '';

        if ($docRoot !== '' && stripos($projectRoot, $docRoot) === 0) {
            $basePath = substr($projectRoot, strlen($docRoot));
        } else {
            // Fallback: strip known sub-folders from the running script's directory
            $uri = rtrim(str_replace(DIRECTORY_SEPARATOR, '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
            $basePath = preg_replace('#/(dashboard(/pages|/includes)?|api)$#', '', $uri);
        }
        $basePath = '/' . trim($basePath, '/');
        if ($basePath === '/') $basePath = '';
        return $basePath;
    }

    public function getBaseUrl() {
        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        return $protocol . '://' . $host . $this->getBasePath();
    }

    public function getApiUrl() {
        return $this->getBaseUrl() . '/api/';
    }
}

/** Short helper: URL path of the project root. */
function base_path() {
    return Config::getInstance()->getBasePath();
}

/** HTML-escape helper. */
function e($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}
