<?php

namespace App\Services;

use App\Models\PushSubscription;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

/**
 * Pure-PHP Web Push sender implementing:
 * - RFC 8292 (Voluntary Application Server Identification / VAPID ES256 JWT)
 * - RFC 8291 (Message Encryption for Web Push / aes128gcm)
 *
 * Uses only ext-openssl + hash_hkdf so it requires no extra Composer packages
 * and works cleanly on shared cPanel PHP 8.3 environments.
 */
class WebPushService
{
    public const string SETTING_KEY = 'webpush_vapid_keys';

    /**
     * Allowlisted browser Web Push service hosts (exact match or leading-dot suffix).
     *
     * @var array<int, string>
     */
    private const ALLOWED_ENDPOINT_HOSTS = [
        'fcm.googleapis.com',
        'android.googleapis.com',
        'updates.push.services.mozilla.com',
        '.push.services.mozilla.com',
        '.push.apple.com',
        '.notify.windows.com',
        '.push.samsungosp.com',
    ];

    /**
     * Validate that a Web Push subscription endpoint is strictly HTTPS, uses standard port 443,
     * belongs to a recognized browser Push Service, and does not resolve to private/reserved IPs.
     */
    public static function isAllowedPushEndpoint(string $endpoint): bool
    {
        $parts = parse_url(trim($endpoint));
        if (! is_array($parts)) {
            return false;
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower(rtrim((string) ($parts['host'] ?? ''), '.'));
        $port = $parts['port'] ?? null;

        if ($scheme !== 'https' || $host === '' || isset($parts['user']) || isset($parts['pass'])) {
            return false;
        }

        if ($port !== null && (int) $port !== 443) {
            return false;
        }

        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            return false;
        }

        $hostAllowed = false;
        foreach (self::ALLOWED_ENDPOINT_HOSTS as $allowed) {
            if (str_starts_with($allowed, '.')) {
                if (str_ends_with($host, $allowed) && strlen($host) > strlen($allowed)) {
                    $hostAllowed = true;
                    break;
                }
            } elseif ($host === $allowed) {
                $hostAllowed = true;
                break;
            }
        }

        if (! $hostAllowed) {
            return false;
        }

        $resolvedIps = @gethostbynamel($host);
        if (is_array($resolvedIps)) {
            foreach ($resolvedIps as $ip) {
                if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
                    return false;
                }
            }
        }

        return true;
    }

    /**
     * @return array{public_key: string, private_key: string, subject: string}
     */
    public function getVapidKeys(): array
    {
        $envPub = trim((string) env('VAPID_PUBLIC_KEY', ''));
        $envPriv = trim((string) env('VAPID_PRIVATE_KEY', ''));
        $subject = trim((string) env('VAPID_SUBJECT', ''));

        if ($subject === '') {
            $appUrl = (string) config('app.url', 'https://himatifunej.my.id');
            $subject = str_starts_with($appUrl, 'https://') ? $appUrl : 'mailto:himatif@himatifunej.my.id';
        }

        if ($envPub !== '' && $envPriv !== '') {
            return [
                'public_key' => $envPub,
                'private_key' => $envPriv,
                'subject' => $subject,
            ];
        }

        $setting = SiteSetting::query()->where('key', self::SETTING_KEY)->first();
        $data = is_array($setting?->data) ? $setting->data : [];

        if (! empty($data['public_key']) && ! empty($data['private_key_encrypted'])) {
            try {
                return [
                    'public_key' => (string) $data['public_key'],
                    'private_key' => Crypt::decryptString((string) $data['private_key_encrypted']),
                    'subject' => (string) ($data['subject'] ?? $subject),
                ];
            } catch (Throwable) {
                // Regenerate below if APP_KEY rotated or value corrupted
            }
        }

        $pair = $this->generateVapidKeyPair();

        SiteSetting::query()->updateOrCreate(
            ['key' => self::SETTING_KEY],
            [
                'group' => 'system',
                'label' => 'VAPID Keys PWA Web Push',
                'data' => [
                    'public_key' => $pair['public_key'],
                    'private_key_encrypted' => Crypt::encryptString($pair['private_key']),
                    'subject' => $subject,
                ],
            ]
        );

        return [
            'public_key' => $pair['public_key'],
            'private_key' => $pair['private_key'],
            'subject' => $subject,
        ];
    }

    public function getPublicKey(): string
    {
        return $this->getVapidKeys()['public_key'];
    }

    /**
     * @return array{public_key: string, private_key: string}
     */
    public function generateVapidKeyPair(): array
    {
        $key = openssl_pkey_new([
            'curve_name' => 'prime256v1',
            'private_key_type' => OPENSSL_KEYTYPE_EC,
        ]);

        if (! $key) {
            throw new RuntimeException('Unable to generate P-256 EC keypair for VAPID.');
        }

        $details = openssl_pkey_get_details($key);
        if (! is_array($details) || empty($details['ec']['x']) || empty($details['ec']['y']) || empty($details['ec']['d'])) {
            throw new RuntimeException('Unable to extract EC key coordinates for VAPID.');
        }

        $pubRaw = "\x04"
            .str_pad($details['ec']['x'], 32, "\x00", STR_PAD_LEFT)
            .str_pad($details['ec']['y'], 32, "\x00", STR_PAD_LEFT);
        $privRaw = str_pad($details['ec']['d'], 32, "\x00", STR_PAD_LEFT);

        return [
            'public_key' => $this->base64UrlEncode($pubRaw),
            'private_key' => $this->base64UrlEncode($privRaw),
        ];
    }

    /**
     * @param  array{title: string, body?: ?string, url?: ?string, icon?: string, badge?: string, tag?: ?string}  $payload
     */
    public function sendToSubscription(PushSubscription $subscription, array $payload): bool
    {
        if (! self::isAllowedPushEndpoint((string) $subscription->endpoint)) {
            Log::warning('Blocked Web Push delivery to disallowed endpoint.', [
                'subscription_id' => $subscription->id,
            ]);

            return false;
        }

        $vapid = $this->getVapidKeys();
        $json = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if ($json === false) {
            return false;
        }

        $encrypted = $this->encryptPayload(
            $json,
            $subscription->public_key,
            $subscription->auth_token
        );

        $authHeader = $this->buildVapidAuthorizationHeader($subscription->endpoint, $vapid);

        $response = Http::timeout(8)
            ->withOptions(['allow_redirects' => false])
            ->withHeaders([
                'Authorization' => $authHeader,
                'Content-Encoding' => 'aes128gcm',
                'TTL' => '86400',
                'Urgency' => 'normal',
            ])
            ->withBody($encrypted, 'application/octet-stream')
            ->post($subscription->endpoint);

        if (in_array($response->status(), [404, 410], true)) {
            $subscription->delete();

            return false;
        }

        if ($response->successful()) {
            $subscription->forceFill(['last_used_at' => now()])->save();

            return true;
        }

        Log::warning('Web Push delivery failed.', [
            'subscription_id' => $subscription->id,
            'status' => $response->status(),
            'body' => substr($response->body(), 0, 300),
        ]);

        return false;
    }

    public function sendToUser(
        User $user,
        string $title,
        ?string $body = null,
        ?string $url = null,
        ?string $tag = null
    ): int {
        $subscriptions = $user->pushSubscriptions()->get();
        if ($subscriptions->isEmpty()) {
            return 0;
        }

        $payload = [
            'title' => $title,
            'body' => (string) ($body ?? ''),
            'url' => $url ?: route('dashboard.notifications.index'),
            'icon' => '/img/pwa-192.png',
            'badge' => '/img/pwa-192.png',
            'tag' => $tag ?: 'himatif-notif',
        ];

        $sent = 0;
        foreach ($subscriptions as $subscription) {
            try {
                if ($this->sendToSubscription($subscription, $payload)) {
                    $sent++;
                }
            } catch (Throwable $e) {
                Log::warning('Web Push exception while sending to subscription.', [
                    'subscription_id' => $subscription->id,
                    'user_id' => $user->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return $sent;
    }

    /**
     * Build RFC 8292 VAPID Authorization header with ES256 JWT.
     *
     * @param  array{public_key: string, private_key: string, subject: string}  $vapid
     */
    public function buildVapidAuthorizationHeader(string $endpoint, array $vapid): string
    {
        $parts = parse_url($endpoint);
        if (! is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
            throw new RuntimeException('Invalid push subscription endpoint URL.');
        }

        $audience = $parts['scheme'].'://'.$parts['host'].(isset($parts['port']) ? ':'.$parts['port'] : '');

        $header = $this->base64UrlEncode((string) json_encode(['typ' => 'JWT', 'alg' => 'ES256']));
        $claims = $this->base64UrlEncode((string) json_encode([
            'aud' => $audience,
            'exp' => time() + 43200,
            'sub' => $vapid['subject'],
        ], JSON_UNESCAPED_SLASHES));

        $signingInput = $header.'.'.$claims;

        $privRaw = $this->base64UrlDecode($vapid['private_key']);
        $pubRaw = $this->base64UrlDecode($vapid['public_key']);
        $pem = $this->buildEcPrivateKeyPem($privRaw, $pubRaw);

        $signatureDer = '';
        if (! openssl_sign($signingInput, $signatureDer, $pem, OPENSSL_ALGO_SHA256)) {
            throw new RuntimeException('Failed to sign VAPID JWT.');
        }

        $signatureRaw = $this->derSignatureToRaw($signatureDer);
        $jwt = $signingInput.'.'.$this->base64UrlEncode($signatureRaw);

        return 'vapid t='.$jwt.', k='.$vapid['public_key'];
    }

    /**
     * Encrypt payload using RFC 8291 (aes128gcm content encoding).
     */
    public function encryptPayload(string $payload, string $userPublicKeyB64, string $userAuthB64): string
    {
        $uaPubRaw = $this->base64UrlDecode($userPublicKeyB64);
        $authRaw = $this->base64UrlDecode($userAuthB64);

        if (strlen($uaPubRaw) !== 65 || ord($uaPubRaw[0]) !== 4) {
            throw new RuntimeException('Invalid subscriber p256dh public key.');
        }
        if (strlen($authRaw) !== 16) {
            throw new RuntimeException('Invalid subscriber auth secret.');
        }

        $asKey = openssl_pkey_new([
            'curve_name' => 'prime256v1',
            'private_key_type' => OPENSSL_KEYTYPE_EC,
        ]);
        if (! $asKey) {
            throw new RuntimeException('Failed to generate ephemeral EC key.');
        }

        $asDetails = openssl_pkey_get_details($asKey);
        if (! is_array($asDetails) || empty($asDetails['ec']['x']) || empty($asDetails['ec']['y'])) {
            throw new RuntimeException('Failed to extract ephemeral EC public key.');
        }

        $asPubRaw = "\x04"
            .str_pad($asDetails['ec']['x'], 32, "\x00", STR_PAD_LEFT)
            .str_pad($asDetails['ec']['y'], 32, "\x00", STR_PAD_LEFT);

        $uaPublicPem = $this->buildEcPublicKeyPem($uaPubRaw);
        $sharedSecret = openssl_pkey_derive($uaPublicPem, $asKey, 32);
        if ($sharedSecret === false || strlen($sharedSecret) !== 32) {
            throw new RuntimeException('ECDH key derivation failed.');
        }

        $keyInfo = "WebPush: info\x00".$uaPubRaw.$asPubRaw;
        $ikm = hash_hkdf('sha256', $sharedSecret, 32, $keyInfo, $authRaw);

        $salt = random_bytes(16);
        $cek = hash_hkdf('sha256', $ikm, 16, "Content-Encoding: aes128gcm\x00", $salt);
        $nonce = hash_hkdf('sha256', $ikm, 12, "Content-Encoding: nonce\x00", $salt);

        // Single final record with delimiter byte 0x02 (RFC 8188)
        $padded = $payload."\x02";
        $tag = '';
        $ciphertext = openssl_encrypt($padded, 'aes-128-gcm', $cek, OPENSSL_RAW_DATA, $nonce, $tag, '', 16);
        if ($ciphertext === false || strlen($tag) !== 16) {
            throw new RuntimeException('AES-128-GCM encryption failed.');
        }

        // Content coding header: salt (16) | rs (4) | idlen (1) | keyid (65)
        $header = $salt.pack('N', 4096).chr(strlen($asPubRaw)).$asPubRaw;

        return $header.$ciphertext.$tag;
    }

    private function buildEcPrivateKeyPem(string $privRaw, string $pubRaw): string
    {
        $privPadded = str_pad($privRaw, 32, "\x00", STR_PAD_LEFT);

        // SEC1 ECPrivateKey ASN.1 DER structure for prime256v1 (OID 1.2.840.10045.3.1.7)
        $version = "\x02\x01\x01";
        $octetPriv = "\x04\x20".$privPadded;
        $params = "\xa0\x0a\x06\x08\x2a\x86\x48\xce\x3d\x03\x01\x07";
        $pubBitString = "\xa1\x44\x03\x42\x00".$pubRaw;

        $body = $version.$octetPriv.$params.$pubBitString;
        $der = "\x30".$this->asn1Length(strlen($body)).$body;

        return "-----BEGIN EC PRIVATE KEY-----\n".chunk_split(base64_encode($der), 64, "\n")."-----END EC PRIVATE KEY-----\n";
    }

    private function buildEcPublicKeyPem(string $pubRaw): string
    {
        // SubjectPublicKeyInfo prefix for prime256v1 uncompressed EC point (65 bytes)
        $spkiPrefix = hex2bin('3059301306072a8648ce3d020106082a8648ce3d030107034200');
        $der = $spkiPrefix.$pubRaw;

        return "-----BEGIN PUBLIC KEY-----\n".chunk_split(base64_encode($der), 64, "\n")."-----END PUBLIC KEY-----\n";
    }

    private function derSignatureToRaw(string $der): string
    {
        $offset = 0;
        if (ord($der[$offset++]) !== 0x30) {
            throw new RuntimeException('Invalid DER signature sequence.');
        }

        $seqLen = ord($der[$offset++]);
        if ($seqLen & 0x80) {
            $offset += $seqLen & 0x7F;
        }

        // Read R
        if (ord($der[$offset++]) !== 0x02) {
            throw new RuntimeException('Invalid DER signature integer R.');
        }
        $rLen = ord($der[$offset++]);
        $r = substr($der, $offset, $rLen);
        $offset += $rLen;

        // Read S
        if (ord($der[$offset++]) !== 0x02) {
            throw new RuntimeException('Invalid DER signature integer S.');
        }
        $sLen = ord($der[$offset++]);
        $s = substr($der, $offset, $sLen);

        $r = ltrim($r, "\x00");
        $s = ltrim($s, "\x00");

        return str_pad($r, 32, "\x00", STR_PAD_LEFT).str_pad($s, 32, "\x00", STR_PAD_LEFT);
    }

    private function asn1Length(int $length): string
    {
        if ($length < 0x80) {
            return chr($length);
        }

        $hex = ltrim(pack('N', $length), "\x00");

        return chr(0x80 | strlen($hex)).$hex;
    }

    public function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    public function base64UrlDecode(string $data): string
    {
        $padded = str_pad(strtr($data, '-_', '+/'), (int) (ceil(strlen($data) / 4) * 4), '=');

        return (string) base64_decode($padded, true);
    }
}
