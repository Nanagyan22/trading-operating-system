<?php

// app/Providers/AppServiceProvider.php

declare(strict_types=1);

namespace App\Providers;

use App\Repositories\TradingAccountRepository;
use App\Services\AuditLogService;
use App\Services\Brokers\BrokerManager;
use App\Services\Strategies\SignalDispatchService;
use App\Services\Strategies\StrategyManager;
use App\Services\TradingAccountService;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Redis\Factory as RedisFactory;
use Illuminate\Http\Request;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use App\Repositories\TelegramRepository;
use App\Services\TelegramAuthService;
use App\Repositories\SignalRepository;
use App\Services\SignalService;
use App\Repositories\TradeRepository;
use App\Services\TradeService;
use App\Repositories\SimulatorRepository;
use App\Services\SimulatorService;

/**
 * AppServiceProvider
 *
 * Central bootstrapping for platform-wide behaviour:
 *
 * register() — IoC container bindings for all platform services:
 *   - TradingAccountRepository
 *   - TradingAccountService
 *   - BrokerManager         (Phase 4)
 *   - StrategyManager       (Phase 5)
 *   - SignalDispatchService  (Phase 5)
 *   - AuditLogService        (Phase 21)
 *
 * boot() — Runtime configuration applied after all providers are registered:
 *   - Password complexity rules
 *   - Rate limiter definitions
 *   - Branded authentication emails
 *   - HTTPS enforcement in production
 *   - Tailwind pagination
 *   - Audit log event listeners (Phase 21)
 */
final class AppServiceProvider extends ServiceProvider
{
    // =========================================================================
    // register() — IoC Container Bindings
    // Called BEFORE boot(). Register services here, never use other services.
    // =========================================================================

    /**
     * Register all application service bindings into the container.
     */
    public function register(): void
    {
        $this->registerRepositories();
        $this->registerServices();
        $this->registerBrokerManager();
        $this->registerStrategyEngine();
        $this->registerAuditLogService();
    }

    /**
     * Register repository bindings.
     *
     * Repositories are bound as singletons — one instance per request lifecycle.
     * The Repository resolves auth()->id() at call time, not at construction time,
     * so singleton scope is safe here.
     */
    private function registerRepositories(): void
    {
        $this->app->singleton(
            TradingAccountRepository::class,
            TradingAccountRepository::class
        );
    }

    /**
     * Register service layer bindings.
     *
     * Services are explicitly constructed here so their dependencies
     * are resolved through the container (full DI support).
     */
    private function registerServices(): void
    {
        $this->app->singleton(
            TradingAccountService::class,
            function ($app): TradingAccountService {
                return new TradingAccountService(
                    repository: $app->make(TradingAccountRepository::class),
                    redis:      $app->make(RedisFactory::class),
                );
            }
        );

        $this->app->singleton(TelegramRepository::class, TelegramRepository::class);

        $this->app->singleton(
            TelegramAuthService::class,
            function ($app): TelegramAuthService {
                return new TelegramAuthService(
                    repository: $app->make(TelegramRepository::class),
                    redis:      $app->make(RedisFactory::class),
                );
            }
        );

        $this->app->singleton(SignalRepository::class, SignalRepository::class);

        $this->app->singleton(
            SignalService::class,
            function ($app): SignalService {
                return new SignalService(
                    repository: $app->make(SignalRepository::class),
                    redis:      $app->make(RedisFactory::class),
                );
            }
        );

        $this->app->singleton(TradeRepository::class, TradeRepository::class);

        $this->app->singleton(
            TradeService::class,
            function ($app): TradeService {
                return new TradeService(
                    tradeRepository:   $app->make(TradeRepository::class),
                    accountRepository: $app->make(TradingAccountRepository::class),
                    redis:             $app->make(RedisFactory::class),
                );
            }
        );

        $this->app->singleton(SimulatorRepository::class, SimulatorRepository::class);

        $this->app->singleton(
            SimulatorService::class,
            function ($app): SimulatorService {
                return new SimulatorService(
                    repository: $app->make(SimulatorRepository::class),
                    redis:      $app->make(RedisFactory::class),
                );
            }
        );
    }

    /**
     * Register the BrokerManager singleton (Phase 4).
     *
     * Reads the broker map from config/brokers.php.
     * Adding a new broker requires only a config entry — zero code changes here.
     */
    private function registerBrokerManager(): void
    {
        $this->app->singleton(
            BrokerManager::class,
            function ($app): BrokerManager {
                return new BrokerManager(
                    container: $app,
                    brokerMap: config('brokers.map', []),
                );
            }
        );
    }

    /**
     * Register the Strategy Engine services (Phase 5).
     *
     * StrategyManager     — factory that resolves strategy implementations.
     * SignalDispatchService — publishes SignalDTOs to Redis 'trading.commands'.
     */
    private function registerStrategyEngine(): void
    {
        $this->app->singleton(
            StrategyManager::class,
            function ($app): StrategyManager {
                return new StrategyManager(
                    container:   $app,
                    strategyMap: config('strategies.map', []),
                );
            }
        );

        $this->app->singleton(
            SignalDispatchService::class,
            function ($app): SignalDispatchService {
                return new SignalDispatchService(
                    redis: $app->make(RedisFactory::class),
                );
            }
        );
    }

    /**
     * Register the AuditLogService singleton (Phase 21).
     *
     * Bound as a singleton so the same instance is reused within a request.
     * The Request object is injected from the container — it is a shared
     * binding in Laravel so it always reflects the current HTTP request.
     */
    private function registerAuditLogService(): void
    {
        $this->app->singleton(
            AuditLogService::class,
            function ($app): AuditLogService {
                return new AuditLogService(
                    request: $app->make(Request::class),
                );
            }
        );
    }

    // =========================================================================
    // boot() — Runtime Configuration
    // Called AFTER all providers are registered. Safe to use other services.
    // =========================================================================

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Notification::extend('txt-connect-sms', function ($app) {
            return new \App\Notifications\Channels\TxtConnectSmsChannel();
        });

        $this->configureHttps();
        $this->configurePasswordRules();
        $this->configureRateLimiters();
        $this->configureAuthNotifications();
        $this->configureAuditLogListeners();
    }

    /**
     * Force HTTPS URL generation when running in production.
     *
     * Without this, Laravel may generate http:// links when sitting
     * behind an Nginx reverse proxy that terminates SSL.
     */
    private function configureHttps(): void
    {
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }
    }

    /**
     * Define the platform-wide password complexity policy.
     *
     * Applied anywhere that uses Password::defaults() in a validation rule set.
     *
     * Policy:
     * - Minimum 8 characters
     * - At least one uppercase and one lowercase letter
     * - At least one number
     * - Must not appear in a known data breach (production only)
     *
     * The uncompromised() check calls the HaveIBeenPwned k-anonymity range API.
     * Disabled in local/testing to avoid network dependency and slow test runs.
     */
    private function configurePasswordRules(): void
    {
        Password::defaults(function (): Password {
            $rule = Password::min(8)
                ->mixedCase()
                ->numbers();

            return $this->app->isProduction()
                ? $rule->uncompromised()
                : $rule;
        });
    }

    /**
     * Define all named rate limiters used across the platform.
     *
     * These are referenced in route middleware: throttle:login, throttle:api, etc.
     * Each limiter is keyed to prevent sharing limits across different users/IPs.
     */
    private function configureRateLimiters(): void
    {
        /*
         * ── Login ─────────────────────────────────────────────────────────────
         * 5 attempts per minute per email+IP combination.
         * Acts as a backstop — LoginRequest also has its own limiter that
         * returns a field-level validation message before this hard-blocks.
         */
        RateLimiter::for('login', function (Request $request): Limit {
            $identifier = mb_strtolower((string) $request->input('email', ''))
                . '|'
                . $request->ip();

            return Limit::perMinute(5)->by($identifier);
        });

        /*
         * ── Registration ──────────────────────────────────────────────────────
         * 3 registrations per minute per IP.
         * Prevents automated account creation floods.
         */
        RateLimiter::for('register', function (Request $request): Limit {
            return Limit::perMinute(3)->by((string) $request->ip());
        });

        /*
         * ── Password Reset ────────────────────────────────────────────────────
         * 3 reset requests per 5-minute window, keyed by email+IP.
         * Prevents inbox flooding of a target email address.
         */
        RateLimiter::for('password-reset', function (Request $request): Limit {
            $identifier = mb_strtolower((string) $request->input('email', ''))
                . '|'
                . $request->ip();

            return Limit::perMinutes(5, 3)->by($identifier);
        });

        /*
         * ── General API ───────────────────────────────────────────────────────
         * 60 requests per minute.
         * Keyed by authenticated user ID when available, otherwise by IP.
         * Authenticated users get individual limits (fair use per account).
         */
        RateLimiter::for('api', function (Request $request): Limit {
            $key = $request->user()?->id !== null
                ? 'user:' . $request->user()->id
                : 'ip:' . $request->ip();

            return Limit::perMinute(60)->by($key);
        });

        /*
         * ── API Token Issuance ────────────────────────────────────────────────
         * 5 token creation requests per minute per IP.
         * Deliberately strict — Sanctum token creation is a sensitive operation.
         */
        RateLimiter::for('api-token', function (Request $request): Limit {
            return Limit::perMinute(5)->by((string) $request->ip());
        });

        /*
         * ── Trading Commands ──────────────────────────────────────────────────
         * 30 trade dispatch requests per minute per authenticated user.
         * Prevents runaway automation from overwhelming the Python service.
         */
        RateLimiter::for('trading', function (Request $request): Limit {
            $key = $request->user()?->id !== null
                ? 'trading:user:' . $request->user()->id
                : 'trading:ip:' . $request->ip();

            return Limit::perMinute(30)->by($key);
        });
    }

    /**
     * Customise the wording and appearance of Laravel's built-in
     * authentication emails to match the platform branding.
     *
     * Both notifications use MailMessage which renders to the standard
     * Laravel mail template — override resources/views/vendor/mail to
     * further customise the HTML wrapper (logo, colours, footer).
     */
    private function configureAuthNotifications(): void
    {
        // ── Email Verification ─────────────────────────────────────────────────
        VerifyEmail::toMailUsing(
            function (object $notifiable, string $url): MailMessage {
                return (new MailMessage())
                    ->subject('Verify Your Email Address — ' . config('app.name'))
                    ->greeting('Welcome to ' . config('app.name') . '!')
                    ->line(
                        'Thank you for creating an account. Before you can access the platform, '
                        . 'please confirm that this email address belongs to you.'
                    )
                    ->action('Verify Email Address', $url)
                    ->line('This verification link will expire in 60 minutes.')
                    ->line(
                        'If you did not create an account, no further action is required '
                        . 'and you can safely ignore this message.'
                    )
                    ->salutation('— The ' . config('app.name') . ' Team');
            }
        );

        // ── Password Reset ─────────────────────────────────────────────────────
        ResetPassword::toMailUsing(
            function (object $notifiable, string $token): MailMessage {
                $url = route('password.reset', [
                    'token' => $token,
                    'email' => $notifiable->getEmailForPasswordReset(),
                ]);

                $expiryMinutes = (int) config('auth.passwords.users.expire', 60);

                return (new MailMessage())
                    ->subject('Reset Your Password — ' . config('app.name'))
                    ->greeting('Password Reset Requested')
                    ->line(
                        'We received a request to reset the password for your '
                        . config('app.name') . ' account.'
                    )
                    ->action('Reset Password', $url)
                    ->line(
                        "This password reset link will expire in {$expiryMinutes} minutes."
                    )
                    ->line(
                        'If you did not request a password reset, no action is required. '
                        . 'Your password will remain unchanged and your account is secure.'
                    )
                    ->salutation('— The ' . config('app.name') . ' Team');
            }
        );
    }

    /**
     * Register all Audit Log event listeners (Phase 21).
     *
     * Hooks into Laravel's native auth event pipeline to automatically
     * record security events without any manual calls in controllers.
     *
     * Listeners are registered here because Laravel 11 has no
     * EventServiceProvider by default — AppServiceProvider is the
     * canonical location for event wiring.
     *
     * Each listener resolves AuditLogService fresh from the container
     * inside the closure so the correct Request binding is used at
     * event-fire time, not at boot() time.
     */
    private function configureAuditLogListeners(): void
    {
        // ── Tailwind Pagination ────────────────────────────────────────────────
        // Registered here alongside the audit listeners as both are UI/UX
        // concerns that require boot()-time setup.
        Paginator::useTailwind();

        // ── Successful Login ───────────────────────────────────────────────────
        // Fires after Laravel's SessionGuard successfully authenticates a user.
        // $event->remember is true when the "remember me" checkbox was ticked.
        Event::listen(
            Login::class,
            function (Login $event): void {
                /** @var AuditLogService $service */
                $service = app(AuditLogService::class);

                $service->logEvent(
                    user: $event->user,
                    action: 'login',
                    payload: [
                        'guard'      => $event->guard,
                        'remember'   => $event->remember,
                        'session_id' => session()->getId(),
                    ]
                );
            }
        );

        // ── Logout ────────────────────────────────────────────────────────────
        // Fires after the session has been invalidated by Laravel's SessionGuard.
        // $event->user can theoretically be null if the session expired before
        // the logout flow completed — guard against this defensively.
        Event::listen(
            Logout::class,
            function (Logout $event): void {
                if ($event->user === null) {
                    return;
                }

                /** @var AuditLogService $service */
                $service = app(AuditLogService::class);

                $service->logEvent(
                    user: $event->user,
                    action: 'logout',
                    payload: [
                        'guard' => $event->guard,
                    ]
                );
            }
        );

        // ── Failed Login Attempt ───────────────────────────────────────────────
        // Fires when credentials are rejected by the SessionGuard.
        // $event->user is only populated when the email EXISTS in the database
        // but the password is wrong. If the email itself is unknown, $event->user
        // is null — we skip logging to avoid orphaned records with no user_id.
        Event::listen(
            Failed::class,
            function (Failed $event): void {
                if ($event->user === null) {
                    return;
                }

                /** @var AuditLogService $service */
                $service = app(AuditLogService::class);

                $service->logEvent(
                    user: $event->user,
                    action: 'failed_login',
                    payload: [
                        'guard'           => $event->guard,
                        'attempted_email' => $event->credentials['email'] ?? null,
                    ]
                );
            }
        );

        // ── Password Reset ────────────────────────────────────────────────────
        // Fires after Laravel's PasswordBroker successfully resets a password.
        // This is the event-driven complement to the manual logEvent() call
        // you can make from SettingsController for in-app password changes.
        Event::listen(
            PasswordReset::class,
            function (PasswordReset $event): void {
                /** @var AuditLogService $service */
                $service = app(AuditLogService::class);

                $service->logEvent(
                    user: $event->user,
                    action: 'password_changed',
                    payload: [
                        'method' => 'password_reset_flow',
                    ]
                );
            }
        );
    }
}
