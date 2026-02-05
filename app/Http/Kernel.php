protected $middlewareAliases = [
    'cors' => \App\Http\Middleware\CorsMiddleware::class,
    'auth.jwt' => \App\Http\Middleware\AuthenticateJwt::class,
];