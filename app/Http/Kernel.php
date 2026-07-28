    protected $middlewareAliases = [
        // ... existing middlewares
        'internal.api' => \App\Http\Middleware\InternalApiAuth::class,
    ];
