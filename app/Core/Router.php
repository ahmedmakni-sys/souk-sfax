<?php
declare(strict_types=1);

namespace App\Core;

use Throwable;

/**
 * Routeur : associe (méthode HTTP + chemin) à une action de contrôleur.
 *
 *   $router->get('/produits/{id}', [CatalogueController::class, 'show']);
 *
 * "{id}" est un paramètre : "/produits/12" appelle show('12').
 */
final class Router
{
    /** @var array<int, array{method: string, pattern: string, regex: string, handler: array}> */
    private array $routes = [];

    public function get(string $pattern, array $handler): void    { $this->add('GET', $pattern, $handler); }
    public function post(string $pattern, array $handler): void   { $this->add('POST', $pattern, $handler); }
    public function put(string $pattern, array $handler): void    { $this->add('PUT', $pattern, $handler); }
    public function patch(string $pattern, array $handler): void  { $this->add('PATCH', $pattern, $handler); }
    public function delete(string $pattern, array $handler): void { $this->add('DELETE', $pattern, $handler); }

    private function add(string $method, string $pattern, array $handler): void
    {
        // "/produits/{id}"      → "#^/produits/(?P<id>[^/]+)$#"
        // "/produits/{id:\d+}" → "#^/produits/(?P<id>\d+)$#"   (uniquement des chiffres)
        $regex = preg_replace_callback(
            '#\{(\w+)(?::([^}]+))?\}#',
            fn (array $m): string => '(?P<' . $m[1] . '>' . (($m[2] ?? '') !== '' ? $m[2] : '[^/]+') . ')',
            $pattern
        );
        $this->routes[] = [
            'method'  => $method,
            'pattern' => $pattern,
            'regex'   => '#^' . $regex . '$#',
            'handler' => $handler,
        ];
    }

    /**
     * Cherche la route correspondante.
     * @return array{0: array, 1: array<string,string>} [handler, paramètres]
     * @throws HttpException 404 si aucun chemin ne correspond, 405 si le chemin existe avec une autre méthode
     */
    public function match(string $method, string $path): array
    {
        $method = $method === 'HEAD' ? 'GET' : $method;
        $allowed = [];

        foreach ($this->routes as $route) {
            if (!preg_match($route['regex'], $path, $matches)) {
                continue;
            }
            if ($route['method'] !== $method) {
                $allowed[] = $route['method'];
                continue;
            }
            $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
            return [$route['handler'], $params];
        }

        if ($allowed !== []) {
            sort($allowed);
            throw new HttpException(405, '', ['allowed' => array_values(array_unique($allowed))]);
        }
        throw new HttpException(404);
    }

    /**
     * Point central de traitement d'une requête :
     *  1. vérifie le jeton CSRF pour toute requête qui modifie des données ;
     *  2. trouve la route et appelle l'action du contrôleur ;
     *  3. transforme les HttpException en page d'erreur ou en JSON.
     */
    public function dispatch(Request $request): void
    {
        // Le HTML produit par l'action est mis en tampon : en cas d'erreur
        // on peut l'effacer et renvoyer une réponse d'erreur propre.
        $level = ob_get_level();
        ob_start();
        try {
            [$handler, $params] = $this->match($request->method(), $request->path());

            if (!in_array($request->method(), ['GET', 'HEAD'], true)) {
                $token = $request->header('X-CSRF-Token') ?: $request->input('_csrf');
                if (!Csrf::verify(is_string($token) ? $token : null)) {
                    // 403 et non 419 : Apache transforme les codes non standard en erreur 500
                    throw new HttpException(403, 'Votre session a expiré, veuillez réessayer.', ['csrf' => true]);
                }
            }

            [$class, $action] = $handler;
            $controller = new $class($request);
            $controller->$action(...array_values($params));
            ob_end_flush();
        } catch (HttpException $e) {
            $this->discardOutput($level);
            $this->renderError($request, $e);
        } catch (Throwable $e) {
            // Erreur inattendue (SQL, bug…) : détails dans le journal, jamais au visiteur
            error_log((string) $e);
            $this->discardOutput($level);
            $details = Config::get('app.debug') && !$request->isApi() ? ['debug' => (string) $e] : [];
            $this->renderError($request, new HttpException(500, 'Une erreur interne est survenue.', $details));
        }
    }

    private function discardOutput(int $level): void
    {
        while (ob_get_level() > $level) {
            ob_end_clean();
        }
    }

    private function renderError(Request $request, HttpException $e): void
    {
        if ($e->getStatus() === 405 && isset($e->getDetails()['allowed'])) {
            header('Allow: ' . implode(', ', $e->getDetails()['allowed']));
        }

        if ($request->isApi()) {
            $body = ['error' => $e->getMessage()];
            if ($e->getDetails() !== []) {
                $body['details'] = $e->getDetails();
            }
            Response::json($body, $e->getStatus());
            return;
        }

        http_response_code($e->getStatus());
        try {
            echo View::render('errors/error', [
                'status'  => $e->getStatus(),
                'message' => $e->getMessage(),
                'debug'   => $e->getDetails()['debug'] ?? null,
            ]);
        } catch (Throwable) {
            echo e($e->getMessage());
        }
    }
}
