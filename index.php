<?php

// QSAMM - Quick staging access and maintenance mode

// ============================================================================
// QSAMM CONFIGURATION - adjust these values to customize this installation.
// Everything below this block is application logic and normally does not
// need to be touched. Runtime data (passwords, page content, colors, ...)
// is configured through the web interface and stored in config.php.
// ============================================================================

// Minimum PHP version required to run QSAMM safely (password_hash(), enum-free
// syntax used below, and removal of deprecated filter functions all assume 8.1+).
const QSAMM_MIN_PHP_VERSION = '8.1.0';

// Minimum length required for the admin password. The user password (shared with
// site visitors to grant access) has no minimum length requirement.
const QSAMM_MIN_ADMIN_PASSWORD_LENGTH = 10;

// Failed login/config-save attempts allowed per IP address before a temporary lockout.
const QSAMM_MAX_ATTEMPTS = 5;

// How long (in seconds) an IP address stays locked out after exceeding QSAMM_MAX_ATTEMPTS.
const QSAMM_LOCKOUT_SECONDS = 900; // 15 minutes

// How long (in seconds) a form's CSRF token stays valid after being issued.
const QSAMM_CSRF_TOKEN_TTL = 1800; // 30 minutes

// Send hardened security response headers (CSP, X-Frame-Options, Referrer-Policy, ...)
// on the pages served directly by this script (login form and admin panel).
const QSAMM_ENABLE_SECURITY_HEADERS = true;

// Send a Strict-Transport-Security header. Only takes effect when the request is
// already HTTPS. Leave disabled unless you are certain this domain is always served
// over HTTPS - enabling HSTS incorrectly can lock visitors out of a plain-HTTP site.
const QSAMM_ENABLE_HSTS = false;
const QSAMM_HSTS_MAX_AGE = 15552000; // 180 days

// Default IP-whitelist timeout suggested on first setup (see README for format).
const QSAMM_DEFAULT_TIMEOUT = '1W';

// Filenames the redirect/info page is never allowed to overwrite, and the login
// username is never allowed to collide with when saved into the .htaccess file.
const QSAMM_PROTECTED_FILENAMES = ['.htaccess', 'config.php', 'index.php', 'debug.log', '.qsamm_secret', '.qsamm_attempts.json'];

// Google Fonts selectable in the admin UI. Add or remove entries as you like.
const QSAMM_GOOGLE_FONTS = [
    'Open Sans', 'Roboto', 'Lato', 'Slabo', 'Oswald',
    'Source Sans Pro', 'Montserrat', 'Raleway', 'PT Sans', 'Roboto Condensed'
];

// Number of debug.log lines shown in the admin panel.
const QSAMM_DEBUG_LOG_LINES = 20;

// ============================================================================
// End of configuration.
// ============================================================================

if (version_compare(PHP_VERSION, QSAMM_MIN_PHP_VERSION, '<')) {
    http_response_code(500);
    die('QSAMM requires PHP ' . QSAMM_MIN_PHP_VERSION . ' or higher. This server is running PHP ' . PHP_VERSION . '.');
}

// Start output buffering
ob_start();

// Define some constants for QSAMM
define('QSAMM', TRUE);
define('VERSION', '2.0');
define('GITHUB', 'https://github.com/tryallthethings/qsamm');

// Absolute path helpers
define('QSAMM_DIR', __DIR__);
define('QSAMM_SITE_ROOT', dirname(__DIR__, 1));
define('QSAMM_SECRET_FILE', QSAMM_DIR . '/.qsamm_secret');
define('QSAMM_ATTEMPTS_FILE', QSAMM_DIR . '/.qsamm_attempts.json');

// Define translations
$translations = [
  'de' => [
      'QSAMM configuration' => 'QSAMM Konfiguration',
      'Admin password' => 'Administrator-Passwort',
      'User password' => 'Benutzer-Passwort',
      'Current admin password' => 'Aktuelles Administrator-Passwort',
      'New admin password' => 'Neues Administrator-Passwort',
      'New user password' => 'Neues Benutzer-Passwort',
      'Leave blank to keep current' => 'Leer lassen, um es beizubehalten',
      'Login timeout' =>  'max. Login-Zeit',
      'e.g.' => 'z.B.',
      'Enable logging' => 'Protokollierung',
      'Redirect page filename' => 'Dateiname für Umleitung',
      'Page title' => 'Seitentitel',
      'Page heading' =>  'Seitenüberschrift',
      'Google font' => 'Google Schriftart',
      'Main color' => 'Hauptfarbe',
      'Background color' => 'Hintergrundfarbe',
      'Logo path' => 'Logo-Pfad',
      'Page content (supports minimal markdown)' => 'Seiteninhalt (unterstützt minimales Markdown)',
      'Save configuration' => 'Konfiguration speichern',
      'Invalid login details' => 'Ungültige Zugangsdaten',
      'Browser default (GDPR safe)' => 'Browser Standardeinstellung (DSGVO sicher)',
      'Login form' => 'Anmeldeformular',
      'Please login' => 'Bitte anmelden',
      'Login' => 'Einloggen',
      'Username' => 'Benutzername',
      'Password' => 'Passwort',
      'Authenticate' => 'Authentifizieren',
      'Authorized access only' => 'Nur autorisierter Zugang',
      'Show' => 'Anzeigen',
      'Staging / Maintenance mode first run configuration' => 'Entwickler / Wartungsseite Erstkonfiguration',
      'Invalid input. Please enter a number followed by MM, W, D, H, M, or S.' => 'Ungültige Eingabe. Bitte eine Nummer gefolgt von MM, W, D, H, M oder S eingeben',
      'Show debug log' => 'Protokoll anzeigen',
      'QSAMM configuration - edit' => 'QSAMM Konfiguration - Bearbeiten',
      'Password too short (minimum %d characters)' => 'Passwort zu kurz (mindestens %d Zeichen)',
      'This field is required' => 'Dieses Feld ist erforderlich',
      'Too many failed attempts. Please try again later.' => 'Zu viele fehlgeschlagene Versuche. Bitte später erneut versuchen.',
      'Invalid or expired request. Please try again.' => 'Ungültige oder abgelaufene Anfrage. Bitte erneut versuchen.',
      'Invalid redirect page filename' => 'Ungültiger Dateiname für die Umleitungsseite',
      'Toggle theme' => 'Design umschalten',
      'Last %d entries in debug.log' => 'Letzte %d Einträge in debug.log',
      'Log file not found.' => 'Protokolldatei nicht gefunden.',
  ],
];

// Detect browser language
$browserLang = substr(htmlspecialchars($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '', ENT_QUOTES, 'UTF-8'), 0, 2);
$currentLang = array_key_exists($browserLang, $translations) ? $browserLang : 'en';

// Custom translation function
function translate($text) {
  global $translations, $currentLang;
  return $translations[$currentLang][$text] ?? $text;
}

// Shorthand translate function
function __($text) {
    return translate($text);
}

// ----------------------------------------------------------------------------
// Security helpers: secrets, CSRF tokens, rate limiting, password verification
// ----------------------------------------------------------------------------

// Lazily create (and return) a per-installation random secret used to sign CSRF tokens.
function qsammSecret() {
    if (!file_exists(QSAMM_SECRET_FILE)) {
        $fp = fopen(QSAMM_SECRET_FILE, 'c');
        if ($fp) {
            flock($fp, LOCK_EX);
            if (filesize(QSAMM_SECRET_FILE) === 0) {
                fwrite($fp, bin2hex(random_bytes(32)));
            }
            flock($fp, LOCK_UN);
            fclose($fp);
            @chmod(QSAMM_SECRET_FILE, 0600);
        }
    }
    return trim((string) file_get_contents(QSAMM_SECRET_FILE));
}

// Issue a stateless (cookie-free) CSRF token for a given form purpose.
function csrfToken($purpose) {
    $secret = qsammSecret();
    $expires = time() + QSAMM_CSRF_TOKEN_TTL;
    $payload = $purpose . '|' . $expires;
    $sig = hash_hmac('sha256', $payload, $secret);
    return base64_encode($payload . '|' . $sig);
}

// Verify a CSRF token previously issued by csrfToken() for the same purpose.
function csrfVerify($token, $purpose) {
    if (!is_string($token) || $token === '') return false;
    $decoded = base64_decode($token, true);
    if ($decoded === false) return false;
    $parts = explode('|', $decoded);
    if (count($parts) !== 3) return false;
    [$tokenPurpose, $expires, $sig] = $parts;
    $expected = hash_hmac('sha256', $tokenPurpose . '|' . $expires, qsammSecret());
    if (!hash_equals($expected, $sig)) return false;
    if (!hash_equals((string) $purpose, $tokenPurpose)) return false;
    if ((int) $expires < time()) return false;
    return true;
}

// Load the (self-pruning) rate-limit bucket store.
function rateLimitLoad() {
    if (!file_exists(QSAMM_ATTEMPTS_FILE)) return [];
    $raw = file_get_contents(QSAMM_ATTEMPTS_FILE);
    $data = json_decode((string) $raw, true);
    if (!is_array($data)) return [];
    $now = time();
    foreach ($data as $key => $entry) {
        if (!isset($entry['first']) || $now - $entry['first'] > QSAMM_LOCKOUT_SECONDS) {
            unset($data[$key]);
        }
    }
    return $data;
}

// Is the given bucket (e.g. "login:1.2.3.4") currently locked out?
function rateLimitStatus($bucket) {
    $data = rateLimitLoad();
    $entry = $data[$bucket] ?? null;
    if (!$entry) return ['locked' => false];
    $elapsed = time() - $entry['first'];
    if ($entry['count'] >= QSAMM_MAX_ATTEMPTS && $elapsed < QSAMM_LOCKOUT_SECONDS) {
        return ['locked' => true, 'retry_after' => QSAMM_LOCKOUT_SECONDS - $elapsed];
    }
    return ['locked' => false];
}

function rateLimitWrite($bucket, $reset) {
    $fp = fopen(QSAMM_ATTEMPTS_FILE, 'c+');
    if (!$fp) return;
    flock($fp, LOCK_EX);
    $raw = stream_get_contents($fp);
    $data = json_decode((string) $raw, true);
    if (!is_array($data)) $data = [];
    $now = time();
    foreach ($data as $key => $entry) {
        if (!isset($entry['first']) || $now - $entry['first'] > QSAMM_LOCKOUT_SECONDS) {
            unset($data[$key]);
        }
    }
    if ($reset) {
        unset($data[$bucket]);
    } else {
        if (!isset($data[$bucket])) {
            $data[$bucket] = ['count' => 0, 'first' => $now];
        }
        $data[$bucket]['count']++;
    }
    ftruncate($fp, 0);
    rewind($fp);
    fwrite($fp, json_encode($data));
    fflush($fp);
    flock($fp, LOCK_UN);
    fclose($fp);
    @chmod(QSAMM_ATTEMPTS_FILE, 0600);
}

function rateLimitRecordFailure($bucket) {
    rateLimitWrite($bucket, false);
}

function rateLimitReset($bucket) {
    rateLimitWrite($bucket, true);
}

// Does a stored credential look like a password_hash() output already?
function isHashed($value) {
    return is_string($value) && preg_match('/^\$(2y|2a|2b|argon2i|argon2id)\$/', $value) === 1;
}

// Verify a submitted plaintext password against a stored credential, transparently
// supporting the legacy (pre-2.0) plaintext-via-htmlspecialchars() storage format.
function verifyStoredPassword($plain, $stored) {
    if (!is_string($stored) || $stored === '') return false;
    if (isHashed($stored)) {
        return password_verify((string) $plain, $stored);
    }
    // Legacy format: value was passed through htmlspecialchars() before storage.
    return hash_equals($stored, htmlspecialchars((string) $plain, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'));
}

// ----------------------------------------------------------------------------
// Input validation helpers
// ----------------------------------------------------------------------------

function sanitizeUsername($username) {
    $username = preg_replace('/[\x00-\x1F\x7F]/', '', (string) $username); // strip control chars, incl. CR/LF
    return mb_substr(trim((string) $username), 0, 60);
}

function isValidHexColor($color) {
    return is_string($color) && preg_match('/^#[0-9A-Fa-f]{6}$/', $color) === 1;
}

function isValidTimeout($value) {
    return is_string($value) && preg_match('/^[0-9]+(MM|W|D|H|M|S)$/i', $value) === 1;
}

function isValidRedirectPage($value) {
    $base = basename((string) $value);
    if ($base === '') return false;
    if (!preg_match('/^[A-Za-z0-9_-]+\.(html?|php)$/', $base)) return false;
    if (in_array(strtolower($base), array_map('strtolower', QSAMM_PROTECTED_FILENAMES), true)) return false;
    return true;
}

function isValidGoogleFont($value) {
    return $value === '' || in_array($value, QSAMM_GOOGLE_FONTS, true);
}

// ----------------------------------------------------------------------------
// Response headers
// ----------------------------------------------------------------------------

function sendSecurityHeaders($cspNonce) {
    if (!QSAMM_ENABLE_SECURITY_HEADERS || headers_sent()) return;

    $csp = "default-src 'self'; "
         . "style-src 'self' 'nonce-$cspNonce' https://fonts.googleapis.com; "
         . "font-src 'self' https://fonts.gstatic.com; "
         . "img-src 'self' data: https:; "
         . "script-src 'self' 'nonce-$cspNonce'; "
         . "form-action 'self'; "
         . "frame-ancestors 'none'; "
         . "base-uri 'self'; "
         . "object-src 'none'";

    header('Content-Security-Policy: ' . $csp);
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: no-referrer');
    header('Permissions-Policy: geolocation=(), camera=(), microphone=()');

    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['SERVER_PORT'] ?? '') == 443);
    if (QSAMM_ENABLE_HSTS && $isHttps) {
        header('Strict-Transport-Security: max-age=' . QSAMM_HSTS_MAX_AGE . '; includeSubDomains');
    }
}

// ----------------------------------------------------------------------------
// Config lifecycle
// ----------------------------------------------------------------------------

// Persist a fully-built config array to config.php.
function persistConfig($config) {
    $sec = "if (!defined('QSAMM')) {\n    die('Direct access not permitted');\n}";
    $php = "<?php\n" . $sec . "\nreturn " . var_export($config, true) . ";\n";
    file_put_contents(QSAMM_DIR . '/config.php', $php, LOCK_EX);
    @chmod(QSAMM_DIR . '/config.php', 0600);
}

// One-time migration for configs written before schema 2: values used to be stored
// already HTML-escaped; they are now escaped on output instead, so decode them once.
function migrateConfigSchema($config) {
    $schema = $config['schema'] ?? 1;
    if ($schema < 2) {
        foreach (['page_title', 'page_heading', 'page_text', 'logo_path'] as $field) {
            if (isset($config[$field]) && is_string($config[$field])) {
                $config[$field] = htmlspecialchars_decode($config[$field], ENT_QUOTES);
            }
        }
        $config['schema'] = 2;
        persistConfig($config);
    }
    return $config;
}

// Validate submitted config fields and, if valid, persist and return the new config.
// $existingConfig is null on first-run setup.
function writeConfig($existingConfig) {
    $errors = [];
    $isFirstRun = $existingConfig === null;

    $newAdminPassword = (string) ($_POST['new_admin_password'] ?? '');
    $newUserPassword = (string) ($_POST['new_user_password'] ?? '');

    if ($isFirstRun && $newAdminPassword === '') {
        $errors[] = __('Admin password') . ': ' . sprintf(__('Password too short (minimum %d characters)'), QSAMM_MIN_ADMIN_PASSWORD_LENGTH);
    } elseif ($newAdminPassword !== '' && mb_strlen($newAdminPassword) < QSAMM_MIN_ADMIN_PASSWORD_LENGTH) {
        $errors[] = __('Admin password') . ': ' . sprintf(__('Password too short (minimum %d characters)'), QSAMM_MIN_ADMIN_PASSWORD_LENGTH);
    }

    if ($isFirstRun && $newUserPassword === '') {
        $errors[] = __('User password') . ': ' . __('This field is required');
    }

    if ($isFirstRun) {
        $redirectPage = basename((string) ($_POST['redirect_page'] ?? ''));
        if (!isValidRedirectPage($redirectPage)) {
            $errors[] = __('Invalid redirect page filename');
        }
    } else {
        // The redirect page filename cannot be changed after initial setup.
        $redirectPage = $existingConfig['redirect_page'];
    }

    $timeout = (string) ($_POST['timeout'] ?? '');
    if (!isValidTimeout($timeout)) {
        $errors[] = __('Invalid input. Please enter a number followed by MM, W, D, H, M, or S.');
    }

    $mainColor = (string) ($_POST['main_color'] ?? '');
    if (!isValidHexColor($mainColor)) {
        $mainColor = $existingConfig['main_color'] ?? '#007bff';
    }

    $backgroundColor = (string) ($_POST['background_color'] ?? '');
    if (!isValidHexColor($backgroundColor)) {
        $backgroundColor = $existingConfig['background_color'] ?? '#ffffff';
    }

    $googleFont = (string) ($_POST['google_font'] ?? '');
    if (!isValidGoogleFont($googleFont)) {
        $googleFont = '';
    }

    if (!empty($errors)) {
        return ['success' => false, 'errors' => $errors];
    }

    $config = [
        'schema' => 2,
        'admin_password' => $newAdminPassword !== '' ? password_hash($newAdminPassword, PASSWORD_DEFAULT) : $existingConfig['admin_password'],
        'user_password' => $newUserPassword !== '' ? password_hash($newUserPassword, PASSWORD_DEFAULT) : $existingConfig['user_password'],
        'timeout' => $timeout,
        'enable_logging' => isset($_POST['enable_logging']),
        'redirect_page' => $redirectPage,
        'logo_path' => trim((string) ($_POST['logo_path'] ?? '')),
        'page_title' => trim((string) ($_POST['page_title'] ?? '')),
        'page_heading' => trim((string) ($_POST['page_heading'] ?? '')),
        'page_text' => (string) ($_POST['page_text'] ?? ''),
        'google_font' => $googleFont,
        'main_color' => $mainColor,
        'background_color' => $backgroundColor,
    ];

    persistConfig($config);

    // Create backup subfolder (protected against direct access) if it doesn't exist.
    if (!is_dir(QSAMM_DIR . '/backups')) {
        mkdir(QSAMM_DIR . '/backups', 0755, true);
    }
    $backupsHtaccess = QSAMM_DIR . '/backups/.htaccess';
    if (!file_exists($backupsHtaccess)) {
        file_put_contents($backupsHtaccess, apacheDenyAllRules(), LOCK_EX);
    }

    // Create a backup of .htaccess every time the config is changed.
    $rootHtaccess = QSAMM_SITE_ROOT . '/.htaccess';
    if (file_exists($rootHtaccess)) {
        copy($rootHtaccess, QSAMM_DIR . '/backups/.htaccess_' . date('Y-m-d_H-i-s'));
    }

    return ['success' => true, 'config' => $config];
}

// ----------------------------------------------------------------------------
// .htaccess management
// ----------------------------------------------------------------------------

// Apache access-control rules that work on both Apache 2.4+ (mod_authz_core) and
// older Apache 2.2 installs still relying on mod_access_compat.
function apacheDenyAllRules() {
    return implode(PHP_EOL, [
        '<IfModule mod_authz_core.c>',
        '    Require all denied',
        '</IfModule>',
        '<IfModule !mod_authz_core.c>',
        '    Order allow,deny',
        '    Deny from all',
        '</IfModule>',
        'Options -Indexes',
        '',
    ]);
}

// Function to add a new entry to .htaccess
function addNewEntry($htaccess, $config, $currentIp, $username) {
  $newEntry = '###NAME:' . date('Y-m-d H:i:s') . '|' . $username;
  $currentIpCond = 'RewriteCond %{REMOTE_ADDR} !^' . str_replace('.', '\.', $currentIp);
  _log('Adding new entry to .htaccess: ' . $newEntry . ' with IP ' . $currentIp);
  $isAuthBlock = false;
  $updatedHtaccess = [];

  foreach ($htaccess as $line) {
      if (trim($line) == '###AUTHSTART###') $isAuthBlock = true;

      // Insert new entry before AUTHEND
      if ($isAuthBlock && trim($line) == '###AUTHEND###') {
          $updatedHtaccess[] = $newEntry;
          $updatedHtaccess[] = $currentIpCond;
          $isAuthBlock = false;
      }

      $updatedHtaccess[] = $line;
  }

  return $updatedHtaccess;
}

// Ensure QSAMM and AUTH blocks are present in the .htaccess file
function ensureRequiredBlocks($htaccess) {
  $requiredBlocks = [
      '###QSAMMSTART###',
      '###QSAMMEND###',
      '###AUTHSTART###',
      '###AUTHEND###'
  ];

  foreach ($requiredBlocks as $block) {
      if (!in_array($block, $htaccess)) {
          if ($block == '###AUTHSTART###' || $block == '###AUTHEND###') {
              // Insert AUTH block inside QSAMM block
              $qsammEndIndex = array_search('###QSAMMEND###', $htaccess);
              array_splice($htaccess, $qsammEndIndex, 0, $block);
          } else {
              // Add QSAMM block at the end of the file
              $htaccess[] = $block;
          }
      }
  }

  return $htaccess;
}

// Function to cleanup .htaccess file
function cleanupHtaccess($config) {
    $htaccessFile = QSAMM_SITE_ROOT . '/.htaccess';
    if (file_exists($htaccessFile)) {
        $originalHtaccess = file($htaccessFile, FILE_IGNORE_NEW_LINES);
        $htaccess = ensureRequiredBlocks($originalHtaccess);
        $processedHtaccess = processHtaccess($htaccess, $config);

        if ($originalHtaccess !== $processedHtaccess) {
            file_put_contents($htaccessFile, implode(PHP_EOL, $processedHtaccess), LOCK_EX);
        }
    }
}

// Process the .htaccess file for cleanup
function processHtaccess($htaccess, $config) {
  $timeoutSeconds = convertTime($config['timeout']);
  $isAuthBlock = false;
  $isQSAMMBlock = false;
  $skipNextLine = false; // Flag to skip the next line (for RewriteCond)
  $updatedHtaccess = [];

  foreach ($htaccess as $line) {
      if (trim($line) == '###QSAMMSTART###') $isQSAMMBlock = true;
      if (trim($line) == '###QSAMMEND###') $isQSAMMBlock = false;

      if ($isQSAMMBlock) {
          if (trim($line) == '###AUTHSTART###') $isAuthBlock = true;
          if ($isAuthBlock) {
              // Check if the previous line was skipped (expired entry)
              if ($skipNextLine) {
                  $skipNextLine = false; // Reset the flag and skip this line
                  continue;
              }

              // Check if line contains expiration date and if it's expired
              if (preg_match('/###NAME:(\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2})\|/', $line, $matches)) {
                $expirationTime = strtotime($matches[1]);
                if (time() - $expirationTime > $timeoutSeconds) {
                    _log('Removing entry ' . $line);
                    $skipNextLine = true; // Set the flag to skip the next line
                    continue; // Skip the expired entry line
                }
              }
          }
          if (trim($line) == '###AUTHEND###') {
              $isAuthBlock = false;
          }
      }
      $updatedHtaccess[] = $line;
  }

  return $updatedHtaccess;
}

// Function to create a new .htaccess file with default content
function createHtaccess($config) {
    $redirectPage = basename((string) $config['redirect_page']);
    $default_htaccess = [
        '###QSAMMSTART###',
        'RewriteEngine On',
        'RewriteBase /',
        '###AUTHSTART###',
        '###AUTHEND###',
        'RewriteCond %{REQUEST_URI}  !(\.png|\.webp|\.xml|\.svg|\.ico|\.txt)$',
        'RewriteCond %{REQUEST_URI} !^/' . preg_quote($redirectPage, '/') . '$',
        'RewriteCond %{REQUEST_URI} !^/' . preg_quote(basename(QSAMM_DIR), '/') . '/(.*)',
        'RewriteRule ^(.*)$ ' . $redirectPage . ' [R=307,L]',
        '###QSAMMEND###'
    ];
    file_put_contents(QSAMM_SITE_ROOT . '/.htaccess', implode(PHP_EOL, $default_htaccess), LOCK_EX);
}

// Restrict direct access to sensitive files inside the QSAMM folder itself.
function createPHPHtaccess() {
    $rules = [
        '<IfModule mod_authz_core.c>',
        '    <FilesMatch "^(debug\.log|config\.php|\.qsamm_secret|\.qsamm_attempts\.json)$">',
        '        Require all denied',
        '    </FilesMatch>',
        '</IfModule>',
        '<IfModule !mod_authz_core.c>',
        '    <FilesMatch "^(debug\.log|config\.php|\.qsamm_secret|\.qsamm_attempts\.json)$">',
        '        Order allow,deny',
        '        Deny from all',
        '    </FilesMatch>',
        '</IfModule>',
        'Options -Indexes',
        '',
    ];
    file_put_contents(QSAMM_DIR . '/.htaccess', implode(PHP_EOL, $rules), LOCK_EX);
}

// ----------------------------------------------------------------------------
// Markdown, time helpers, logging
// ----------------------------------------------------------------------------

// Simple Markdown to HTML conversion. The input is HTML-escaped first, so only
// the whitelisted tags produced below ever reach the page.
function convertMarkdownToHtml($markdown) {
    $markdown = htmlspecialchars((string) $markdown, ENT_QUOTES, 'UTF-8');

    // Headers
    for ($i = 6; $i >= 1; $i--) {
        $markdown = preg_replace('/^#{' . $i . '}\s*(.*)$/m', '<h' . $i . '>$1</h' . $i . '>', $markdown);
    }

    // Bold
    $markdown = preg_replace('/\*\*(.*?)\*\*/', '<strong>$1</strong>', $markdown);

    // Italic
    $markdown = preg_replace('/\*(.*?)\*/', '<em>$1</em>', $markdown);

    // Blockquotes
    $markdown = preg_replace('/^&gt;\s*(.*)$/m', '<blockquote>$1</blockquote>', $markdown);

    // Ordered List
    $markdown = preg_replace('/^\d\.\s*(.*)$/m', '<ol><li>$1</li></ol>', $markdown);
    $markdown = preg_replace('/(<\/ol>\s*<ol>)+/', '', $markdown);

    // Unordered List
    $markdown = preg_replace('/^\-\s*(.*)$/m', '<ul><li>$1</li></ul>', $markdown);
    $markdown = preg_replace('/(<\/ul>\s*<ul>)+/', '', $markdown);

    // Links
    $markdown = preg_replace('/\[(.*?)\]\((.*?)\)/', '<a href="$2">$1</a>', $markdown);

    // Images
    $markdown = preg_replace('/\!\[(.*?)\]\((.*?)\)/', '<img src="$2" alt="$1" loading="lazy">', $markdown);

    // Inline Code
    $markdown = preg_replace('/\`(.*?)\`/', '<code>$1</code>', $markdown);

    // Newlines to <br>
    $markdown = preg_replace('/\n/', '<br>', $markdown);

    return $markdown;
}

// Convert time shortcodes to seconds for calculations and vice versa
function convertTime($input) {
  $units = [
      'MM' => 2592000, // Months (30 days)
      'W' => 604800,   // Weeks
      'D' => 86400,    // Days
      'H' => 3600,     // Hours
      'M' => 60,       // Minutes
      'S' => 1         // Seconds
  ];

  if (preg_match('/^(\d+)(MM|W|D|H|M|S)$/i', (string) $input, $matches)) {
      $value = $matches[1];
      $unit = strtoupper($matches[2]);
      return $value * $units[$unit];
  }

  if (is_numeric($input)) {
      $seconds = (int) $input;
      foreach ($units as $unit => $sec) {
          if ($seconds % $sec == 0) {
              return ($seconds / $sec) . $unit;
          }
      }
      foreach ($units as $unit => $sec) {
          if ($seconds >= $sec) {
              return floor($seconds / $sec) . $unit;
          }
      }
      return $seconds . 's';
  }

  return false;
}

// Write to debug log
function _log($message, $log_override = false) {
    static $loggingEnabled = null;

    if ($loggingEnabled === null) {
        global $config;
        $loggingEnabled = $config['enable_logging'] ?? false;
    }

    if ($loggingEnabled || $log_override) {
        $logFile = QSAMM_DIR . '/debug.log';
        $sanitizedMessage = preg_replace('/[\x00-\x1F\x7F]/', '', (string) $message);
        $currentDateTime = date('Y-m-d H:i:s');
        $remoteAddr = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $logEntry = $currentDateTime . ' - ' . $remoteAddr . ' - ' . $sanitizedMessage . PHP_EOL;
        file_put_contents($logFile, $logEntry, FILE_APPEND | LOCK_EX);
    }
}

// Read debug log
function getDebuglog($count = 1) {
    $logFile = QSAMM_DIR . '/debug.log';

    if (!file_exists($logFile)) {
        return '<p>' . __('Log file not found.') . '</p></div>';
    }

    $lines = file($logFile);
    $lastlines = array_slice($lines, -$count);

    $return = '<h2>' . sprintf(__('Last %d entries in debug.log'), $count) . '</h2></div><div class="form-row"><code>';
    foreach ($lastlines as $line) {
        $return .= htmlspecialchars($line, ENT_QUOTES, 'UTF-8') . '<br>';
    }
    $return .= '</code></div>';

    return $return;
}

// ----------------------------------------------------------------------------
// Presentation: shared HTML head, CSS, theme toggle
// ----------------------------------------------------------------------------

// Define HTML header for all pages
function getHTML($browserLang) {
    return '
    <!DOCTYPE html>
    <html lang="' . htmlspecialchars($browserLang, ENT_QUOTES, 'UTF-8') . '">
      <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
    ';
}

// A small inline script (kept in <head>, run synchronously) that restores the
// visitor's chosen theme from localStorage before first paint, to avoid a flash.
function earlyThemeScript($cspNonce) {
    return '<script nonce="' . $cspNonce . '">
    (function(){try{var t=localStorage.getItem("qsamm-theme");if(t==="dark"||t==="light"){document.documentElement.setAttribute("data-theme",t);}}catch(e){}})();
    </script>';
}

// A small floating button that lets visitors override prefers-color-scheme,
// storing the choice in localStorage (no cookies are used, per QSAMM's privacy design).
function themeToggleMarkup($cspNonce) {
    $label = htmlspecialchars(__('Toggle theme'), ENT_QUOTES, 'UTF-8');
    return '<button type="button" id="qsamm-theme-toggle" class="theme-toggle" aria-label="' . $label . '" title="' . $label . '">&#9788;</button>
    <script nonce="' . $cspNonce . '">
    (function(){
      var root = document.documentElement;
      var btn = document.getElementById("qsamm-theme-toggle");
      if (!btn) return;
      btn.addEventListener("click", function(){
        var current = root.getAttribute("data-theme");
        var prefersDark = window.matchMedia("(prefers-color-scheme: dark)").matches;
        var isDark = current ? current === "dark" : prefersDark;
        var next = isDark ? "light" : "dark";
        root.setAttribute("data-theme", next);
        try { localStorage.setItem("qsamm-theme", next); } catch (e) {}
      });
    })();
    </script>';
}

// Define CSS for all pages
function getCSS($mainColor = '#007bff', $backgroundColor = '#ffffff') {
    return '
    :root {
        --qsamm-main: ' . $mainColor . ';
        --qsamm-bg: ' . $backgroundColor . ';
        --qsamm-surface: #ffffff;
        --qsamm-input-bg: #f5f6f8;
        --qsamm-text: #1a1a1a;
        --qsamm-muted: #6b7280;
        --qsamm-border: #e2e5ea;
        --qsamm-radius: 14px;
        --qsamm-shadow: 0 20px 45px rgba(15, 23, 42, 0.12);
        --qsamm-font: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
    }

    @media (prefers-color-scheme: dark) {
        :root {
            --qsamm-surface: #1c212b;
            --qsamm-input-bg: #262c38;
            --qsamm-text: #f1f5f9;
            --qsamm-muted: #9aa4b2;
            --qsamm-border: #333a47;
            --qsamm-shadow: 0 20px 45px rgba(0, 0, 0, 0.55);
        }
    }
    :root[data-theme="dark"] {
        --qsamm-surface: #1c212b;
        --qsamm-input-bg: #262c38;
        --qsamm-text: #f1f5f9;
        --qsamm-muted: #9aa4b2;
        --qsamm-border: #333a47;
        --qsamm-shadow: 0 20px 45px rgba(0, 0, 0, 0.55);
    }
    :root[data-theme="light"] {
        --qsamm-surface: #ffffff;
        --qsamm-input-bg: #f5f6f8;
        --qsamm-text: #1a1a1a;
        --qsamm-muted: #6b7280;
        --qsamm-border: #e2e5ea;
        --qsamm-shadow: 0 20px 45px rgba(15, 23, 42, 0.12);
    }

    * { box-sizing: border-box; }

    html, body {
        height: 100%;
        margin: 0;
        padding: 0;
        background-color: var(--qsamm-bg);
        color: var(--qsamm-text);
        font-family: var(--qsamm-font);
    }

    a { color: var(--qsamm-main); }

    *:focus-visible {
        outline: 3px solid var(--qsamm-main);
        outline-offset: 2px;
    }

    .theme-toggle {
        position: fixed;
        top: 14px;
        right: 14px;
        z-index: 100;
        width: 40px;
        height: 40px;
        border-radius: 50%;
        border: 1px solid var(--qsamm-border);
        background: var(--qsamm-surface);
        color: var(--qsamm-text);
        font-size: 18px;
        cursor: pointer;
        box-shadow: var(--qsamm-shadow);
    }

    /* Login page */

    .login-wrapper {
        display: flex;
        align-items: center;
        justify-content: center;
        min-height: 100%;
        padding: 24px 16px;
    }

    #login-content {
        background: var(--qsamm-surface);
        padding: 32px 28px;
        border-radius: var(--qsamm-radius);
        box-shadow: var(--qsamm-shadow);
        text-align: center;
        max-width: 420px;
        width: 100%;
    }

    .container {
        max-width: 340px;
        width: 100%;
        margin: auto;
    }

    .input-box {
        position: relative;
        margin-bottom: 20px;
    }

    .input-box input {
        width: 100%;
        padding: 14px 15px;
        border: 2px solid var(--qsamm-border);
        border-radius: 8px;
        font-size: 16px;
        background-color: transparent;
        color: var(--qsamm-text);
        transition: border-color 0.2s;
    }

    .input-box input:focus,
    .input-box input:valid {
        border-color: var(--qsamm-main);
    }

    .input-box label {
        position: absolute;
        left: 15px;
        top: 50%;
        transform: translateY(-50%);
        color: var(--qsamm-muted);
        font-size: 16px;
        pointer-events: none;
        transition: all 0.2s ease;
        background-color: var(--qsamm-surface);
        padding: 0 4px;
    }

    .input-box input:focus ~ label,
    .input-box input:valid ~ label {
        top: 0;
        left: 10px;
        color: var(--qsamm-main);
        font-size: 12px;
    }

    input[type=submit], button.primary {
        background-color: var(--qsamm-main);
        color: #fff;
        padding: 14px 32px;
        border: none;
        border-radius: 8px;
        font-size: 14px;
        font-weight: 600;
        letter-spacing: 0.02em;
        text-transform: uppercase;
        cursor: pointer;
        transition: filter 0.2s;
        width: 100%;
    }

    input[type=submit]:hover, button.primary:hover {
        filter: brightness(0.92);
    }

    .login-spacer { margin-bottom: 24px; }

    #login-footer {
        border-top: 1px solid var(--qsamm-border);
        padding-top: 18px;
        margin-top: 18px;
        text-align: center;
    }

    #login-footer a {
        color: var(--qsamm-muted);
        text-decoration: none;
        font-size: 13px;
    }
    #login-footer a:hover { color: var(--qsamm-text); }

    .login-fadein { animation: login-fadein 0.4s ease; }
    @keyframes login-fadein {
        from { opacity: 0; transform: translate3d(0, -12px, 0); }
        to { opacity: 1; transform: none; }
    }

    h2.login-h2 {
        color: var(--qsamm-text);
        text-align: center;
        font-size: 15px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        margin: 8px 0 20px 0;
    }

    .form-error {
        color: #ef4444;
        font-size: 14px;
        margin: 4px 0 16px 0;
    }

    .form-errors {
        text-align: left;
        color: #ef4444;
        font-size: 14px;
        background: rgba(239, 68, 68, 0.08);
        border: 1px solid rgba(239, 68, 68, 0.3);
        border-radius: 8px;
        padding: 12px 16px;
        margin-bottom: 16px;
    }
    .form-errors ul { margin: 0; padding-left: 18px; }

    /* Config / admin form */

    .config-form {
        max-width: 900px;
        width: 92%;
        margin: 32px auto;
        padding: 28px;
        border: 1px solid var(--qsamm-border);
        border-radius: var(--qsamm-radius);
        background-color: var(--qsamm-surface);
        box-shadow: var(--qsamm-shadow);
    }

    .config-form h1 { margin-top: 0; }

    .config-form .form-row {
        display: flex;
        flex-wrap: wrap;
        gap: 16px;
        margin-bottom: 18px;
    }

    .config-form .form-row > div { flex: 1 1 260px; }

    .config-form label {
        display: block;
        margin-bottom: 6px;
        font-size: 14px;
        font-weight: 600;
    }

    .config-form .field-hint {
        display: block;
        font-weight: 400;
        color: var(--qsamm-muted);
        font-size: 12px;
        margin-top: 4px;
    }

    .config-form input[type="text"],
    .config-form input[type="password"],
    .config-form input[type="color"],
    .config-form select,
    .config-form textarea {
        width: 100%;
        padding: 10px 12px;
        border: 1px solid var(--qsamm-border);
        border-radius: 8px;
        background-color: var(--qsamm-input-bg);
        color: var(--qsamm-text);
        font-size: 15px;
    }

    .config-form select option {
        background-color: var(--qsamm-input-bg);
        color: var(--qsamm-text);
    }

    .config-form input[type="color"] {
        padding: 4px;
        height: 42px;
    }

    .config-form .password-container {
        position: relative;
        display: flex;
        align-items: center;
    }

    .config-form .toggle-password {
        position: absolute;
        right: 10px;
        cursor: pointer;
        user-select: none;
        color: var(--qsamm-muted);
        font-size: 13px;
        background: none;
        border: none;
        padding: 6px;
    }

    .config-form input[type="submit"] {
        width: auto;
        padding: 12px 28px;
        float: right;
    }

    .config-readonly-input {
        opacity: 0.65;
    }

    .info-content {
        max-width: 1100px;
        width: 92%;
        margin: 32px auto;
        padding: 32px;
        border: 1px solid var(--qsamm-border);
        border-radius: var(--qsamm-radius);
        background-color: var(--qsamm-surface);
        box-shadow: var(--qsamm-shadow);
        color: var(--qsamm-text);
        font-size: 17px;
    }

    .info-content .content-row {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 16px;
        margin-bottom: 15px;
    }

    .info-content .logo {
        display: block;
        max-width: 200px;
        width: 50%;
        margin: 0 auto 15px;
    }

    .info-content #content { text-align: left; line-height: 1.6; }

    .info-content .button {
        background-color: var(--qsamm-main);
        border: none;
        color: #fff;
        padding: 14px 28px;
        text-align: center;
        text-decoration: none;
        display: inline-block;
        border-radius: 8px;
        font-size: 15px;
        font-weight: 600;
        margin-top: 12px;
    }
    .info-content .button:hover { filter: brightness(0.92); }

    details summary { cursor: pointer; font-size: 14px; color: var(--qsamm-muted); }

    code {
        background-color: rgba(127, 127, 127, 0.12);
        padding: 10px;
        border: 1px solid var(--qsamm-border);
        font-family: ui-monospace, SFMono-Regular, Consolas, monospace;
        display: block;
        overflow-x: auto;
        font-size: 13px;
    }

    h1, h2, h3, h4, h5, h6 { margin-bottom: 8px; }

    blockquote {
        margin: 20px 0;
        padding: 10px 20px;
        border-left: 5px solid var(--qsamm-border);
        background-color: rgba(127, 127, 127, 0.08);
        font-style: italic;
    }

    @media (max-width: 640px) {
        .config-form, .info-content { width: 100%; margin: 0; border-radius: 0; border-left: none; border-right: none; }
        .config-form .form-row { flex-direction: column; gap: 12px; }
        .config-form .form-row > div { flex-basis: 100%; }
        .config-form input[type="submit"] { width: 100%; float: none; }
        .info-content .page-heading { font-size: 32px !important; }
        #login-content { padding: 24px 20px; }
    }
    ';
}

// ----------------------------------------------------------------------------
// Admin form
// ----------------------------------------------------------------------------

function showAdminForm($browserLang, $config, $errors, $cspNonce) {
  $isFirstRun = $config === null;

  $form = getHTML($browserLang) . earlyThemeScript($cspNonce) . '
      <style nonce="' . $cspNonce . '">
      ' . getCSS($config['main_color'] ?? '#007bff', $config['background_color'] ?? '#ffffff') . '
      </style>
      <script nonce="' . $cspNonce . '">
      function toggleVisibility(fieldId, shouldShow) {
          var passwordField = document.getElementById(fieldId);
          passwordField.type = shouldShow ? \'text\' : \'password\';
      }

      function validateTimeout() {
        var timeoutInput = document.getElementsByName(\'timeout\')[0];
        var pattern = /^[0-9]+(MM|W|D|H|M|S)$/i;
        if (!pattern.test(timeoutInput.value)) {
            timeoutInput.setCustomValidity("' . addslashes(__('Invalid input. Please enter a number followed by MM, W, D, H, M, or S.')) . '");
        } else {
            timeoutInput.setCustomValidity(\'\');
        }
      }
      </script>
      <title>' . htmlspecialchars($isFirstRun ? __('Staging / Maintenance mode first run configuration') : __('QSAMM configuration - edit'), ENT_QUOTES, 'UTF-8') . '</title>
  </head>
  <body>
  ' . themeToggleMarkup($cspNonce) . '
  <form class="config-form" method="post" autocomplete="off">
  <input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrfToken('config'), ENT_QUOTES, 'UTF-8') . '">
  <h1>' . htmlspecialchars(__('QSAMM configuration'), ENT_QUOTES, 'UTF-8') . '</h1>';

  if (!empty($errors)) {
      $form .= '<div class="form-errors"><ul>';
      foreach ($errors as $error) {
          $form .= '<li>' . htmlspecialchars($error, ENT_QUOTES, 'UTF-8') . '</li>';
      }
      $form .= '</ul></div>';
  }

  if (!$isFirstRun) {
      $form .= '
      <div class="form-row">
        <div>
            <label>' . htmlspecialchars(__('Current admin password'), ENT_QUOTES, 'UTF-8') . '</label>
            <div class="password-container">
                <input type="password" name="current_admin_password" id="current_admin_password" required autocomplete="current-password">
                <button type="button" class="toggle-password" onmousedown="toggleVisibility(\'current_admin_password\', true)" onmouseup="toggleVisibility(\'current_admin_password\', false)" onmouseout="toggleVisibility(\'current_admin_password\', false)" ontouchstart="toggleVisibility(\'current_admin_password\', true)" ontouchend="toggleVisibility(\'current_admin_password\', false)">' . htmlspecialchars(__('Show'), ENT_QUOTES, 'UTF-8') . '</button>
            </div>
        </div>
      </div>';
  }

  $form .= '
  <div class="form-row">
  <div>
      <label>' . htmlspecialchars($isFirstRun ? __('Admin password') : __('New admin password'), ENT_QUOTES, 'UTF-8') . '
        <span class="field-hint">' . ($isFirstRun ? '' : htmlspecialchars(__('Leave blank to keep current'), ENT_QUOTES, 'UTF-8')) . '</span>
      </label>
      <div class="password-container">
          <input type="password" name="new_admin_password" id="new_admin_password" class="password-field" autocomplete="new-password" minlength="' . QSAMM_MIN_ADMIN_PASSWORD_LENGTH . '"' . ($isFirstRun ? ' required' : '') . '>
          <button type="button" class="toggle-password" onmousedown="toggleVisibility(\'new_admin_password\', true)" onmouseup="toggleVisibility(\'new_admin_password\', false)" onmouseout="toggleVisibility(\'new_admin_password\', false)" ontouchstart="toggleVisibility(\'new_admin_password\', true)" ontouchend="toggleVisibility(\'new_admin_password\', false)">' . htmlspecialchars(__('Show'), ENT_QUOTES, 'UTF-8') . '</button>
      </div>
  </div>
  <div>
      <label>' . htmlspecialchars($isFirstRun ? __('User password') : __('New user password'), ENT_QUOTES, 'UTF-8') . '
        <span class="field-hint">' . ($isFirstRun ? '' : htmlspecialchars(__('Leave blank to keep current'), ENT_QUOTES, 'UTF-8')) . '</span>
      </label>
      <div class="password-container">
          <input type="password" name="new_user_password" id="new_user_password" class="password-field" autocomplete="new-password"' . ($isFirstRun ? ' required' : '') . '>
          <button type="button" class="toggle-password" onmousedown="toggleVisibility(\'new_user_password\', true)" onmouseup="toggleVisibility(\'new_user_password\', false)" onmouseout="toggleVisibility(\'new_user_password\', false)" ontouchstart="toggleVisibility(\'new_user_password\', true)" ontouchend="toggleVisibility(\'new_user_password\', false)">' . htmlspecialchars(__('Show'), ENT_QUOTES, 'UTF-8') . '</button>
      </div>
  </div>
</div>

<div class="form-row">
  <div>
      <label>' . htmlspecialchars(__('Login timeout'), ENT_QUOTES, 'UTF-8') . ' (' . htmlspecialchars(__('e.g.'), ENT_QUOTES, 'UTF-8') . ': 180S, 60M, 7D, 2W, 1MM)</label>
      <input type="text" name="timeout" value="' . htmlspecialchars($config['timeout'] ?? QSAMM_DEFAULT_TIMEOUT, ENT_QUOTES, 'UTF-8') . '" oninput="validateTimeout()" onblur="validateTimeout()" placeholder="' . htmlspecialchars(QSAMM_DEFAULT_TIMEOUT, ENT_QUOTES, 'UTF-8') . '" required>
  </div>
  <div>
      <label>' . htmlspecialchars(__('Enable logging'), ENT_QUOTES, 'UTF-8') . '</label>
      <input type="checkbox" name="enable_logging" ' . (!empty($config['enable_logging']) ? 'checked' : '') . '>
  </div>
</div>

<div class="form-row">
  <div>
      <label>' . htmlspecialchars(__('Redirect page filename'), ENT_QUOTES, 'UTF-8') . '</label>
      <input type="text" name="redirect_page" value="' . htmlspecialchars($config['redirect_page'] ?? '', ENT_QUOTES, 'UTF-8') . '" placeholder="info.html" ' . (!$isFirstRun ? 'readonly class="config-readonly-input"' : 'required pattern="[A-Za-z0-9_-]+\.(html?|php)"') . '>
  </div>
  <div>
      <label>' . htmlspecialchars(__('Logo path'), ENT_QUOTES, 'UTF-8') . '</label>
      <input type="text" name="logo_path" value="' . htmlspecialchars($config['logo_path'] ?? '', ENT_QUOTES, 'UTF-8') . '" placeholder="https://placehold.co/200x200">
  </div>
</div>

<div class="form-row">
  <div>
      <label>' . htmlspecialchars(__('Page title'), ENT_QUOTES, 'UTF-8') . '</label>
      <input type="text" name="page_title" value="' . htmlspecialchars($config['page_title'] ?? '', ENT_QUOTES, 'UTF-8') . '" placeholder="Site maintenance">
  </div>
  <div>
      <label>' . htmlspecialchars(__('Page heading'), ENT_QUOTES, 'UTF-8') . '</label>
      <input type="text" name="page_heading" value="' . htmlspecialchars($config['page_heading'] ?? '', ENT_QUOTES, 'UTF-8') . '" placeholder="Currently down for maintenance">
  </div>
</div>

<div class="form-row">
  <div>
      <label>' . htmlspecialchars(__('Google font'), ENT_QUOTES, 'UTF-8') . '</label>
      <select name="google_font">
          <option value="">' . htmlspecialchars(__('Browser default (GDPR safe)'), ENT_QUOTES, 'UTF-8') . '</option>';

  foreach (QSAMM_GOOGLE_FONTS as $font) {
      $selected = (($config['google_font'] ?? '') === $font) ? ' selected' : '';
      $form .= '<option value="' . htmlspecialchars($font, ENT_QUOTES, 'UTF-8') . '"' . $selected . '>' . htmlspecialchars($font, ENT_QUOTES, 'UTF-8') . '</option>';
  }

  $form .= '</select>
  </div>
  <div>
      <label>' . htmlspecialchars(__('Main color'), ENT_QUOTES, 'UTF-8') . '</label>
      <input type="color" name="main_color" value="' . htmlspecialchars($config['main_color'] ?? '#007bff', ENT_QUOTES, 'UTF-8') . '">
  </div>
</div>
<div class="form-row">
  <div>
      <label>' . htmlspecialchars(__('Background color'), ENT_QUOTES, 'UTF-8') . '</label>
      <input type="color" name="background_color" value="' . htmlspecialchars($config['background_color'] ?? '#ffffff', ENT_QUOTES, 'UTF-8') . '">
  </div>
</div>

<div class="form-row">
  <div style="flex-basis: 100%;">
      <label for="page_text">' . htmlspecialchars(__('Page content (supports minimal markdown)'), ENT_QUOTES, 'UTF-8') . '</label>
      <textarea rows="16" name="page_text" id="page_text">' . htmlspecialchars($config['page_text'] ?? '', ENT_QUOTES, 'UTF-8') . '</textarea>
  </div>
</div>

<div class="form-row">
<div>
    <a href="' . htmlspecialchars(GITHUB, ENT_QUOTES, 'UTF-8') . '"><h5>QSAMM v' . htmlspecialchars(VERSION, ENT_QUOTES, 'UTF-8') . '</h5></a>
</div>
  <div style="text-align: right; width: 100%;">
      <input type="submit" name="submit_config" value="' . htmlspecialchars(__('Save configuration'), ENT_QUOTES, 'UTF-8') . '">
  </div>
</div>';

  if (!$isFirstRun) {
      $form .= '<details>
<summary>' . htmlspecialchars(__('Show debug log'), ENT_QUOTES, 'UTF-8') . '</summary>
<div class="form-row debuglog">
' . getDebuglog(QSAMM_DEBUG_LOG_LINES) . '
</div>
</details>';
  }

  $form .= '
  </form>
  </body>
  </html>';
  return $form;
}

// ----------------------------------------------------------------------------
// Public info / maintenance page (written to a static file)
// ----------------------------------------------------------------------------

function createInfoPage($config, $browserLang) {
    $filename = basename((string) $config['redirect_page']);
    if (!isValidRedirectPage($filename)) {
        _log('Refused to write info page: unsafe redirect_page value "' . $filename . '"', true);
        return;
    }

    $mainColor = $config['main_color'];
    $backgroundColor = $config['background_color'];

    $googleFontExtra = '';
    if ($config['google_font'] !== '') {
        $fontParam = rawurlencode($config['google_font']);
        $fontNameEscaped = htmlspecialchars($config['google_font'], ENT_QUOTES, 'UTF-8');
        $googleFontExtra = '@import url("https://fonts.googleapis.com/css2?family=' . $fontParam . '&display=swap");
        :root { --qsamm-font: "' . $fontNameEscaped . '", sans-serif; }';
    }

    $pageTitle = htmlspecialchars($config['page_title'], ENT_QUOTES, 'UTF-8');
    $pageHeading = htmlspecialchars($config['page_heading'], ENT_QUOTES, 'UTF-8');
    $logoPath = htmlspecialchars($config['logo_path'], ENT_QUOTES, 'UTF-8');
    $mainColorEscaped = htmlspecialchars($mainColor, ENT_QUOTES, 'UTF-8');
    $loginPath = htmlspecialchars(basename(QSAMM_DIR), ENT_QUOTES, 'UTF-8');

    $page = getHTML($browserLang) . '
        <title>' . $pageTitle . '</title>
        <link rel="apple-touch-icon" sizes="180x180" href="apple-touch-icon.png">
        <link rel="icon" type="image/png" sizes="32x32" href="favicon-32x32.png">
        <link rel="icon" type="image/png" sizes="16x16" href="favicon-16x16.png">
        <link rel="manifest" href="site.webmanifest">
        <link rel="mask-icon" href="safari-pinned-tab.svg" color="' . $mainColorEscaped . '">
        <meta name="msapplication-TileColor" content="' . $mainColorEscaped . '">
        <meta name="theme-color" content="' . $mainColorEscaped . '">
        <style>
        ' . getCSS($mainColor, $backgroundColor) . $googleFontExtra . '
        .page-heading { font-size: 44px; font-weight: 700; color: var(--qsamm-main); }
        </style>
        </head>
        <body>
            <div class="info-content">
                <div class="content-row">
                    <div id="logo"><img src="' . $logoPath . '" alt="Logo" class="logo" loading="lazy"></div>
                    <div class="page-heading">' . $pageHeading . '</div>
                </div>
                <div id="content">' . convertMarkdownToHtml($config['page_text']) . '</div>
                <a href="' . $loginPath . '/" class="button">' . htmlspecialchars(__('Login'), ENT_QUOTES, 'UTF-8') . '</a>
            </div>
        </body>
        </html>';

    file_put_contents(QSAMM_SITE_ROOT . '/' . $filename, $page, LOCK_EX);
}

// ----------------------------------------------------------------------------
// Login page
// ----------------------------------------------------------------------------

function renderLoginPage($browserLang, $config, $msg, $cspNonce) {
    $mainColor = htmlspecialchars($config['main_color'], ENT_QUOTES, 'UTF-8');
    $backgroundColor = htmlspecialchars($config['background_color'], ENT_QUOTES, 'UTF-8');

    $html = getHTML($browserLang) . earlyThemeScript($cspNonce) . '
    <title>' . htmlspecialchars(__('Login form'), ENT_QUOTES, 'UTF-8') . '</title>
    <style nonce="' . $cspNonce . '">
        ' . getCSS($mainColor, $backgroundColor) . '
    </style>
  </head>
  <body>
  ' . themeToggleMarkup($cspNonce) . '
    <div class="login-wrapper login-fadein">
      <div id="login-content">
        <h2 class="login-h2">' . htmlspecialchars(__('Please login'), ENT_QUOTES, 'UTF-8') . '</h2>

        <div class="fadeIn first">
          <svg width="50" height="50" viewBox="-42 0 512 512" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="m333.671875 123.308594c0 33.886718-12.152344 63.21875-36.125 87.195312-23.972656 23.972656-53.308594 36.125-87.195313
              36.125h-.058593c-33.84375-.011718-63.160157-12.164062-87.132813-36.125-23.976562-23.976562-36.125-53.308594-36.125-87.195312 0-33.875 12.148438-63.210938 36.125-87.183594 23.960938-23.964844 53.277344-36.1132812
              87.132813-36.125h.058593c33.875 0 63.210938 12.152344 87.195313 36.125 23.972656 23.972656 36.125 53.308594 36.125 87.183594zm0 0" fill="#ffbb85"/><path d="m427.167969 423.945312c0 26.734376-8.503907 48.378907-25.253907
              64.320313-16.554687 15.753906-38.449218 23.734375-65.070312 23.734375h-246.53125c-26.621094 0-48.515625-7.980469-65.058594-23.734375-16.761718-15.953125-25.253906-37.59375-25.253906-64.320313 0-10.28125.339844-20.453124
              1.019531-30.234374.691407-10 2.089844-20.882813 4.152344-32.363282 2.078125-11.574218 4.75-22.515625 7.949219-32.515625 3.320312-10.351562 7.8125-20.5625 13.371094-30.34375 5.773437-10.152343 12.554687-18.996093 20.15625-26.277343
              7.96875-7.621094 17.710937-13.742188 28.972656-18.203126 11.222656-4.4375 23.664062-6.6875 36.976562-6.6875 5.222656 0 10.28125 2.136719 20.03125 8.488282 6.101563 3.980468 13.132813 8.511718 20.894532 13.472656 6.703124 4.273438
              15.78125 8.28125 27.003906 11.902344 9.863281 3.191406 19.875 4.972656 29.765625 5.28125 1.089843.039062 2.179687.058594 3.269531.058594 10.984375 0 22.09375-1.800782 33.046875-5.339844 11.222656-3.621094 20.3125-7.628906
              27.011719-11.902344 7.84375-5.011719 14.875-9.539062 20.886718-13.460938 9.757813-6.363281 14.808594-8.5 20.042969-8.5 13.300781 0 25.742188 2.25 36.972657 6.6875 11.261718 4.460938 21.003906 10.59375 28.964843 18.203126
              7.613281 7.28125 14.394531 16.125 20.164063 26.277343 5.5625 9.789063 10.0625 19.992188 13.371094 30.332031 3.203124 10.011719 5.882812 20.953126 7.960937 32.535157 2.050781 11.492187 3.453125 22.375 4.140625 32.347656.691406
              9.75 1.03125 19.921875 1.042969 30.242187zm0 0" fill="#6aa9ff"/><path d="m210.351562 246.628906h-.058593v-246.628906h.058593c33.875 0 63.210938 12.152344 87.195313 36.125 23.972656 23.972656 36.125 53.308594 36.125
              87.183594 0 33.886718-12.152344 63.21875-36.125 87.195312-23.972656 23.972656-53.308594 36.125-87.195313 36.125zm0 0" fill="#f5a86c"/><path d="m427.167969 423.945312c0 26.734376-8.503907 48.378907-25.253907 64.320313-16.554687 15.753906-38.449218
              23.734375-65.070312 23.734375h-126.550781v-225.535156c1.089843.039062 2.179687.058594 3.269531.058594 10.984375 0 22.09375-1.800782 33.046875-5.339844 11.222656-3.621094 20.3125-7.628906 27.011719-11.902344 7.84375-5.011719 14.875-9.539062
              20.886718-13.460938 9.757813-6.363281 14.808594-8.5 20.042969-8.5 13.300781 0 25.742188 2.25 36.972657 6.6875 11.261718 4.460938 21.003906 10.59375 28.964843 18.203126 7.613281 7.28125 14.394531 16.125 20.164063 26.277343 5.5625 9.789063
              10.0625 19.992188 13.371094 30.332031 3.203124 10.011719 5.882812 20.953126 7.960937 32.535157 2.050781 11.492187 3.453125 22.375 4.140625 32.347656.691406 9.75 1.03125 19.921875 1.042969 30.242187zm0 0" fill="#2682ff"/></svg>
        </div>

        <form action="" method="post">
          <input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrfToken('login'), ENT_QUOTES, 'UTF-8') . '">
          <div class="container">
            <div class="input-box">
                <input type="text" id="login" class="fadeIn second" name="username" placeholder=" " required autofocus autocomplete="username">
                <label for="login">' . htmlspecialchars(__('Username'), ENT_QUOTES, 'UTF-8') . '</label>
            </div>
            <div class="input-box">
                <input type="password" id="password" class="fadeIn third" name="password" placeholder=" " spellcheck="false" required autocomplete="current-password">
                <label for="password">' . htmlspecialchars(__('Password'), ENT_QUOTES, 'UTF-8') . '</label>
            </div>
          </div>
          <div>' . ($msg !== null ? '<span class="form-error">' . htmlspecialchars($msg, ENT_QUOTES, 'UTF-8') . '</span>' : '') . '</div>
          <input name="submit" type="submit" class="fadeIn fourth" value="' . htmlspecialchars(__('Authenticate'), ENT_QUOTES, 'UTF-8') . '">
          <div class="login-spacer"></div>
        </form>

        <div id="login-footer">
          <a href="' . htmlspecialchars(GITHUB, ENT_QUOTES, 'UTF-8') . '">' . htmlspecialchars(__('Authorized access only'), ENT_QUOTES, 'UTF-8') . '</a>
        </div>
      </div>
    </div>
  </body>
</html>';

    return $html;
}

// ============================================================================
// Main request flow
// ============================================================================

$cspNonce = base64_encode(random_bytes(16));
sendSecurityHeaders($cspNonce);

$configExists = file_exists(QSAMM_DIR . '/config.php');
$config = null;
if ($configExists) {
    $config = require QSAMM_DIR . '/config.php';
    $config = migrateConfigSchema($config);
}

$adminErrors = null;
$updateConfig = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_config'])) {
    $bucket = 'config:' . $_SERVER['REMOTE_ADDR'];
    $status = rateLimitStatus($bucket);

    if ($status['locked']) {
        $adminErrors = [__('Too many failed attempts. Please try again later.')];
        _log('Config save blocked by rate limiting', true);
    } elseif (!csrfVerify($_POST['csrf_token'] ?? '', 'config')) {
        $adminErrors = [__('Invalid or expired request. Please try again.')];
    } elseif ($configExists && !verifyStoredPassword($_POST['current_admin_password'] ?? '', $config['admin_password'])) {
        rateLimitRecordFailure($bucket);
        _log('Invalid current admin password provided while saving configuration');
        $adminErrors = [__('Invalid login details')];
    } else {
        rateLimitReset($bucket);
        if ($configExists && !isHashed($config['admin_password'])) {
            // The submitted current password matched the legacy plaintext value; upgrade it now.
            $config['admin_password'] = password_hash((string) $_POST['current_admin_password'], PASSWORD_DEFAULT);
        }
        $result = writeConfig($config);
        if ($result['success']) {
            $config = $result['config'];
            $configExists = true;
            $updateConfig = true;
            _log('Configuration updated', true);
        } else {
            $adminErrors = $result['errors'];
        }
    }
}

if (!$configExists) {
    echo showAdminForm($browserLang, null, $adminErrors, $cspNonce);
    exit();
}

// From this point on, $config is always available.

if (!file_exists(QSAMM_SITE_ROOT . '/.htaccess')) {
    _log('.htaccess does not exist - creating it');
    createHtaccess($config);
}

if (!file_exists(QSAMM_DIR . '/.htaccess')) {
    _log('.htaccess for PHP script does not exist - creating it');
    createPHPHtaccess();
}

if (!file_exists(QSAMM_SITE_ROOT . '/' . basename($config['redirect_page'])) || $updateConfig) {
    _log('Info page does not exist or config was updated. (Re)creating it.', true);
    createInfoPage($config, $browserLang);
}

cleanupHtaccess($config);

if ($adminErrors !== null) {
    // The config save attempt failed validation or authentication - show the form again with the error.
    echo showAdminForm($browserLang, $config, $adminErrors, $cspNonce);
    exit();
}

$loginMsg = null;

if (isset($_POST['submit'])) {
    $bucket = 'login:' . $_SERVER['REMOTE_ADDR'];
    $status = rateLimitStatus($bucket);

    if ($status['locked']) {
        $loginMsg = __('Too many failed attempts. Please try again later.');
    } elseif (!csrfVerify($_POST['csrf_token'] ?? '', 'login')) {
        $loginMsg = __('Invalid or expired request. Please try again.');
    } else {
        $password = (string) ($_POST['password'] ?? '');
        $username = sanitizeUsername($_POST['username'] ?? '');

        if (verifyStoredPassword($password, $config['user_password'])) {
            rateLimitReset($bucket);
            if (!isHashed($config['user_password'])) {
                $config['user_password'] = password_hash($password, PASSWORD_DEFAULT);
                persistConfig($config);
            }

            $htaccessFile = QSAMM_SITE_ROOT . '/.htaccess';
            $htaccess = file_exists($htaccessFile) ? file($htaccessFile, FILE_IGNORE_NEW_LINES) : [];
            $htaccess = ensureRequiredBlocks($htaccess);
            $htaccess = addNewEntry($htaccess, $config, $_SERVER['REMOTE_ADDR'], $username);

            file_put_contents($htaccessFile, implode(PHP_EOL, $htaccess), LOCK_EX);
            header('Refresh: 2; URL=../');
            exit();
        } elseif (verifyStoredPassword($password, $config['admin_password'])) {
            rateLimitReset($bucket);
            if (!isHashed($config['admin_password'])) {
                $config['admin_password'] = password_hash($password, PASSWORD_DEFAULT);
                persistConfig($config);
            }
            _log('Correct admin password entered - going into configuration');
            echo showAdminForm($browserLang, $config, null, $cspNonce);
            exit();
        } else {
            rateLimitRecordFailure($bucket);
            $loginMsg = __('Invalid login details');
            _log('Invalid login details provided');
        }
    }
}

echo renderLoginPage($browserLang, $config, $loginMsg, $cspNonce);
