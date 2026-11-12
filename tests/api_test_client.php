<?php
declare(strict_types=1);

/** Petit client HTTP de test (cookies, jeton CSRF, connexion) partagé par les scripts de test. */
final class Client
{
    private string $jar;
    public ?string $csrf = null;

    public function __construct(private string $base)
    {
        $this->jar = tempnam(sys_get_temp_dir(), 'jar');
    }

    /** Prépare un handle curl (pour lancer plusieurs requêtes en parallèle avec curl_multi). */
    public function handle(string $method, string $path, mixed $body = null): \CurlHandle
    {
        $ch = curl_init($this->base . $path);
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => $method, CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => ['Accept: application/json', 'Content-Type: application/json', 'X-CSRF-Token: ' . $this->csrf],
            CURLOPT_POSTFIELDS => json_encode($body), CURLOPT_COOKIEFILE => $this->jar,
        ]);
        return $ch;
    }

    /** @return array{status:int, json:mixed, body:string, headers:string} */
    public function req(string $method, string $path, mixed $body = null, bool $multipart = false, bool $csrf = true): array
    {
        $ch = curl_init($this->base . $path);
        $headers = ['Accept: application/json'];
        if ($csrf && $method !== 'GET' && $this->csrf) {
            $headers[] = 'X-CSRF-Token: ' . $this->csrf;
        }
        if ($body !== null) {
            if ($multipart) {
                curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
            } else {
                $headers[] = 'Content-Type: application/json';
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
            }
        }
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER => true,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_COOKIEJAR => $this->jar,
            CURLOPT_COOKIEFILE => $this->jar,
        ]);
        $raw = (string) curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $hsize = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        unset($ch);
        $bodyText = substr($raw, $hsize);
        return ['status' => $status, 'json' => json_decode($bodyText, true), 'body' => $bodyText, 'headers' => substr($raw, 0, $hsize)];
    }

    /** Charge une page HTML pour récupérer le jeton CSRF (balise <meta name="csrf-token">). */
    public function token(string $page = '/'): void
    {
        $r = $this->req('GET', $page);
        preg_match('/name="csrf-token" content="([a-f0-9]{64})"/', $r['body'], $m);
        $this->csrf = $m[1] ?? null;
    }

    /** Envoie un formulaire HTML (POST classique) avec le jeton CSRF ; renvoie les en-têtes de la réponse. */
    public function form(string $path, array $champs): string
    {
        $ch = curl_init($this->base . $path);
        curl_setopt_array($ch, [
            CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_NOBODY => false,
            CURLOPT_POSTFIELDS => http_build_query(['_csrf' => $this->csrf] + $champs),
            CURLOPT_COOKIEJAR => $this->jar, CURLOPT_COOKIEFILE => $this->jar,
        ]);
        $reponse = (string) curl_exec($ch);
        $taille = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        unset($ch);
        return substr($reponse, 0, $taille);
    }

    /** Connexion par le formulaire HTML (client ou admin). */
    public function login(string $page, string $email, string $password): int
    {
        $this->token($page);
        $ch = curl_init($this->base . $page);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query(['_csrf' => $this->csrf, 'email' => $email, 'mot_de_passe' => $password]),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_COOKIEJAR => $this->jar,
            CURLOPT_COOKIEFILE => $this->jar,
        ]);
        curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        unset($ch); // depuis PHP 8, le fichier de cookies n'est écrit qu'à la destruction du handle
        $this->token('/'); // le jeton reste le même, mais on le relit après régénération de session
        return $status;
    }
}

