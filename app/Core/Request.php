<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Représente la requête HTTP reçue.
 * Au lieu de lire $_GET, $_POST, $_SERVER partout dans le code,
 * les contrôleurs passent par cet objet (plus clair et testable).
 */
final class Request
{
    private string $method;
    private string $path;
    private array $headers = [];
    private ?array $json = null;

    public function __construct(
        string $method,
        string $uri,
        private array $query,
        private array $post,
        private array $files,
        array $headers,
        private string $body,
        string $baseUrl
    ) {
        $this->method = strtoupper($method);
        foreach ($headers as $name => $value) {
            $this->headers[strtolower($name)] = $value;
        }
        $this->path = self::normalizePath($uri, $baseUrl);
    }

    /** Construit la requête à partir des variables globales de PHP. */
    public static function fromGlobals(string $baseUrl): self
    {
        $headers = function_exists('getallheaders') ? (getallheaders() ?: []) : [];
        if ($headers === []) {
            foreach ($_SERVER as $key => $value) {
                if (str_starts_with($key, 'HTTP_')) {
                    $headers[str_replace('_', '-', substr($key, 5))] = $value;
                }
            }
            if (isset($_SERVER['CONTENT_TYPE'])) {
                $headers['Content-Type'] = $_SERVER['CONTENT_TYPE'];
            }
        }

        return new self(
            $_SERVER['REQUEST_METHOD'] ?? 'GET',
            $_SERVER['REQUEST_URI'] ?? '/',
            $_GET,
            $_POST,
            $_FILES,
            $headers,
            (string) file_get_contents('php://input'),
            $baseUrl
        );
    }

    /**
     * "/souk-sfax/connexion/?x=1" avec base "/souk-sfax" → "/connexion".
     */
    private static function normalizePath(string $uri, string $baseUrl): string
    {
        // on coupe la query string à la main : parse_url() échoue sur "//connexion"
        $path = rawurldecode((string) strtok($uri, '?#'));
        $path = '/' . trim((string) preg_replace('#/+#', '/', $path), '/'); // "//a///b/" → "/a/b"
        $baseUrl = rtrim($baseUrl, '/');
        if ($baseUrl !== '' && ($path === $baseUrl || str_starts_with($path, $baseUrl . '/'))) {
            $path = '/' . trim(substr($path, strlen($baseUrl)), '/');
        }
        return $path;
    }

    public function method(): string
    {
        return $this->method;
    }

    public function path(): string
    {
        return $this->path;
    }

    public function query(string $key, mixed $default = null): mixed
    {
        return $this->query[$key] ?? $default;
    }

    public function allQuery(): array
    {
        return $this->query;
    }

    /** Valeur envoyée par un formulaire OU dans un corps JSON (fetch). */
    public function input(string $key, mixed $default = null): mixed
    {
        if (array_key_exists($key, $this->post)) {
            return $this->post[$key];
        }
        return $this->json()[$key] ?? $default;
    }

    /** Comme input(), mais garantit une chaîne ('' si absent ou si c'est un tableau). */
    public function string(string $key): string
    {
        $value = $this->input($key);
        return is_string($value) ? $value : (is_int($value) || is_float($value) ? (string) $value : '');
    }

    /** Paramètre d'URL garanti en chaîne. */
    public function queryString(string $key): string
    {
        $value = $this->query[$key] ?? '';
        return is_string($value) ? $value : '';
    }

    /** Toutes les données envoyées (formulaire + JSON). */
    public function all(): array
    {
        return array_merge($this->json(), $this->post);
    }

    /** Corps de la requête décodé depuis JSON (tableau vide si ce n'est pas du JSON). */
    public function json(): array
    {
        if ($this->json === null) {
            $decoded = json_decode($this->body, true);
            $this->json = is_array($decoded) ? $decoded : [];
        }
        return $this->json;
    }

    public function file(string $key): ?array
    {
        $file = $this->files[$key] ?? null;
        return is_array($file) && ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE ? $file : null;
    }

    public function header(string $name): ?string
    {
        return $this->headers[strtolower($name)] ?? null;
    }

    /** Vrai pour toutes les routes de l'API REST (/api, /api/...). */
    public function isApi(): bool
    {
        return $this->path === '/api' || str_starts_with($this->path, '/api/');
    }
}
