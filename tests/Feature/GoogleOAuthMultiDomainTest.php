<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory as HttpClientFactory;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GoogleOAuthMultiDomainTest extends TestCase
{
    use RefreshDatabase;

    private const string DEFAULT_REDIRECT = 'https://default.example/auth/google/callback';

    private const string MAIN_HOST = 'utama.example';

    private const string V2_HOST = 'v2.himatifunej.my.id';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.google.client_id' => 'test-client-id',
            'services.google.client_secret' => 'test-client-secret',
            'services.google.redirect' => self::DEFAULT_REDIRECT,
            'services.google.allowed_hosts' => [self::MAIN_HOST, self::V2_HOST],
        ]);
    }

    private function extractRedirectUriFromLocation(string $location): string
    {
        $query = parse_url($location, PHP_URL_QUERY);
        parse_str((string) $query, $params);

        return (string) ($params['redirect_uri'] ?? '');
    }

    private function makeActivePengurus(string $nim): User
    {
        return User::query()->create([
            'role' => UserRole::Pengurus,
            'name' => 'Pengurus Uji',
            'nim' => $nim,
            'email' => "{$nim}@mail.unej.ac.id",
            'password' => 'Password123',
            'is_active' => true,
            'must_change_password' => false,
            'password_set_at' => now(),
            'onboarded_at' => now(),
            'year_entry' => (int) now()->year,
        ]);
    }

    private function fakeGoogleOAuth(string $email): void
    {
        Http::swap(new HttpClientFactory);
        Http::fake([
            'oauth2.googleapis.com/*' => Http::response(['access_token' => 'fake-access-token'], 200),
            'www.googleapis.com/*' => Http::response(['email' => $email, 'email_verified' => true], 200),
        ]);
    }

    public function test_allowed_main_and_v2_hosts_use_exact_matching_redirect_uri_for_redirect_and_callback(): void
    {
        $user = $this->makeActivePengurus('990300000001');
        $origEnv = $this->app['env'];
        $this->app['env'] = 'production';

        try {
            foreach ([self::MAIN_HOST, self::V2_HOST] as $host) {
                $expected = "https://{$host}/auth/google/callback";

                $redirectResponse = $this->get("https://{$host}/auth/google/redirect");
                $redirectResponse->assertRedirect();
                $actualRedirectUri = $this->extractRedirectUriFromLocation((string) $redirectResponse->headers->get('Location'));
                $this->assertSame($expected, $actualRedirectUri);

                $state = (string) session('google_oauth_state');
                $storedRedirectUri = (string) session('google_oauth_redirect_uri');
                $this->assertSame($expected, $storedRedirectUri);

                $this->fakeGoogleOAuth($user->email);
                $this->withSession([
                    'google_oauth_state' => $state,
                    'google_oauth_redirect_uri' => $storedRedirectUri,
                ])
                    ->get("https://{$host}/auth/google/callback?state={$state}&code=code-123")
                    ->assertRedirect(route('dashboard.pengurus.index'));

                Http::assertSent(function (HttpClientRequest $req) use ($expected): bool {
                    return str_contains($req->url(), 'oauth2.googleapis.com/token')
                        && ($req['redirect_uri'] ?? null) === $expected;
                });

                $this->assertAuthenticatedAs($user);
                auth()->logout();
                $this->flushSession();
            }
        } finally {
            $this->app['env'] = $origEnv;
        }
    }

    public function test_foreign_and_partial_match_hosts_fall_back_to_default_redirect_uri(): void
    {
        $user = $this->makeActivePengurus('990300000002');
        $origEnv = $this->app['env'];
        $this->app['env'] = 'production';

        try {
            foreach ([
                'evil.example',
                'v2.himatifunej.my.id.evil.example',
                'sub.v2.himatifunej.my.id',
                'evil-'.self::MAIN_HOST,
            ] as $foreignHost) {
                $redirectResponse = $this->get("https://{$foreignHost}/auth/google/redirect");
                $redirectResponse->assertRedirect();
                $actualRedirectUri = $this->extractRedirectUriFromLocation((string) $redirectResponse->headers->get('Location'));
                $this->assertSame(self::DEFAULT_REDIRECT, $actualRedirectUri);

                $state = (string) session('google_oauth_state');
                $this->fakeGoogleOAuth($user->email);
                $this->withSession(['google_oauth_state' => $state])
                    ->get("https://{$foreignHost}/auth/google/callback?state={$state}&code=code-foreign")
                    ->assertRedirect(route('dashboard.pengurus.index'));

                Http::assertSent(function (HttpClientRequest $req): bool {
                    return str_contains($req->url(), 'oauth2.googleapis.com/token')
                        && ($req['redirect_uri'] ?? null) === self::DEFAULT_REDIRECT;
                });

                auth()->logout();
                $this->flushSession();
            }
        } finally {
            $this->app['env'] = $origEnv;
        }
    }

    public function test_empty_allowed_hosts_list_falls_back_to_default_redirect_uri(): void
    {
        config(['services.google.allowed_hosts' => []]);
        $user = $this->makeActivePengurus('990300000003');
        $origEnv = $this->app['env'];
        $this->app['env'] = 'production';

        try {
            $redirectResponse = $this->get('https://'.self::V2_HOST.'/auth/google/redirect');
            $redirectResponse->assertRedirect();
            $this->assertSame(
                self::DEFAULT_REDIRECT,
                $this->extractRedirectUriFromLocation((string) $redirectResponse->headers->get('Location'))
            );

            $state = (string) session('google_oauth_state');
            $this->fakeGoogleOAuth($user->email);
            $this->withSession(['google_oauth_state' => $state])
                ->get('https://'.self::V2_HOST."/auth/google/callback?state={$state}&code=code-empty")
                ->assertRedirect(route('dashboard.pengurus.index'));

            Http::assertSent(function (HttpClientRequest $req): bool {
                return str_contains($req->url(), 'oauth2.googleapis.com/token')
                    && ($req['redirect_uri'] ?? null) === self::DEFAULT_REDIRECT;
            });
        } finally {
            $this->app['env'] = $origEnv;
        }
    }

    public function test_password_reset_remains_locked_to_app_url_even_on_allowed_secondary_host(): void
    {
        $user = $this->makeActivePengurus('990300000004');
        config(['app.url' => 'https://'.self::MAIN_HOST]);

        $this->post('https://'.self::V2_HOST.'/forgot-password', ['identifier' => $user->nim])
            ->assertSessionHas('status');

        $messages = app('mail.manager')->mailer('array')->getSymfonyTransport()->messages()->all();
        $this->assertNotEmpty($messages);
        $html = (string) end($messages)->getOriginalMessage()->getHtmlBody();
        $this->assertStringContainsString('https://'.self::MAIN_HOST.'/reset-password/', $html);
        $this->assertStringNotContainsString(self::V2_HOST, $html);
    }
}
