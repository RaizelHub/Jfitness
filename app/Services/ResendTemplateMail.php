<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Resend\Client;
use Resend\Exceptions\ErrorException;
use Symfony\Component\Mime\Address;
use Throwable;

class ResendTemplateMail
{
    private const CONTRACTS = [
        'verification' => ['MEMBER_NAME' => 'string', 'OTP_CODE' => 'string', 'EXPIRY_MINUTES' => 'number'],
        'welcome' => ['MEMBER_NAME' => 'string', 'MEMBER_NUMBER' => 'string'],
    ];

    public static function validRecipient(string $recipient): bool
    {
        return filter_var($recipient, FILTER_VALIDATE_EMAIL) !== false;
    }

    public static function usesResend(string $mailer): bool
    {
        return config('mail.mailers.'.$mailer.'.transport') === 'resend';
    }

    /** @return array{id: ?string, error: ?string} */
    public function verification(string $recipient, string $name, string $code, int $minutes): array
    {
        return $this->send('verification', $recipient, [
            'MEMBER_NAME' => $name,
            'OTP_CODE' => $code,
            'EXPIRY_MINUTES' => $minutes,
        ]);
    }

    /** @return array{id: ?string, error: ?string} */
    public function welcome(string $recipient, string $name, string $number, ?string $idempotencyKey = null): array
    {
        $variables = ['MEMBER_NAME' => $name, 'MEMBER_NUMBER' => $number];
        if (config('services.resend.welcome_requires_dashboard_url') === true) {
            $url = $this->dashboardUrl();
            if ($url === null) {
                return $this->failure('welcome', 'A trusted APP_URL is required for DASHBOARD_URL.');
            }

            $variables['DASHBOARD_URL'] = $url;
        }

        return $this->send('welcome', $recipient, $variables, $idempotencyKey);
    }

    /** @return array{dashboard: 'absent'|'optional'|'required', error: ?string} */
    public function inspect(string $template): array
    {
        $dashboard = 'absent';
        $id = $this->templateId($template);
        $expected = self::CONTRACTS[$template] ?? [];
        if ($id === null || $expected === [] || ! $this->hasApiKey()) {
            return compact('dashboard') + ['error' => 'The template ID or API key is missing or invalid.'];
        }

        try {
            $metadata = app(Client::class)->templates->get($id)->toArray();
        } catch (ErrorException $error) {
            return compact('dashboard') + ['error' => $this->providerError($error)];
        } catch (Throwable) {
            return compact('dashboard') + ['error' => 'The Resend template metadata request could not be completed.'];
        }

        if (($metadata['status'] ?? null) !== 'published' || ! is_array($metadata['variables'] ?? null)) {
            return compact('dashboard') + ['error' => 'Resend did not return a published template with variable metadata.'];
        }

        $found = [];
        $unexpected = false;
        foreach ($metadata['variables'] as $variable) {
            if (! is_array($variable) || ! is_string($name = $variable['key'] ?? null)) {
                return compact('dashboard') + ['error' => 'Resend returned an invalid template variable definition.'];
            }

            $type = $variable['type'] ?? null;
            $required = ($variable['fallback_value'] ?? null) === null;
            if ($template === 'welcome' && $name === 'DASHBOARD_URL' && $type === 'string') {
                $dashboard = $required ? 'required' : 'optional';
            } elseif (array_key_exists($name, $expected)) {
                $found[$name] = $type === $expected[$name];
            } else {
                $unexpected = $unexpected || $required || $name === 'DASHBOARD_URL';
            }
        }

        $error = match (true) {
            $unexpected => 'The template declares an unexpected required variable or an invalid DASHBOARD_URL.',
            count($expected) !== count(array_filter($found)) => 'The template keys or types do not match: '.implode(', ', array_keys($expected)).'.',
            $template === 'welcome' && ($dashboard === 'required') !== (config('services.resend.welcome_requires_dashboard_url') === true) => 'Set RESEND_WELCOME_REQUIRES_DASHBOARD_URL to match the published template.',
            $dashboard === 'required' && $this->dashboardUrl() === null => 'A trusted APP_URL is required for DASHBOARD_URL.',
            default => null,
        };

        return compact('dashboard', 'error');
    }

    /** @param array<string, string|int> $variables
     * @return array{id: ?string, error: ?string}
     */
    private function send(string $template, string $recipient, array $variables, ?string $idempotencyKey = null): array
    {
        if (! self::validRecipient($recipient)) {
            return $this->failure($template, 'Enter one valid recipient email address.');
        }

        $id = $this->templateId($template);
        $sender = config('mail.from.address');
        $senderName = config('mail.from.name');
        if ($id === null || ! $this->hasApiKey()) {
            return $this->failure($template, 'The template ID or API key is missing or invalid.');
        }
        if (! is_string($sender) || ! self::validRecipient($sender) || ! is_string($senderName) || preg_match('/[\r\n]/', $senderName)) {
            return $this->failure($template, 'The sender configuration is invalid.');
        }

        try {
            $response = app(Client::class)->emails->send([
                'from' => (new Address($sender, $senderName))->toString(),
                'to' => [$recipient],
                'template' => ['id' => $id, 'variables' => $variables],
            ], $idempotencyKey === null ? [] : ['idempotency_key' => $idempotencyKey]);
            $messageId = $response->toArray()['id'] ?? null;
            if (! is_string($messageId) || ! preg_match('/\A[0-9a-f]{8}(?:-[0-9a-f]{4}){3}-[0-9a-f]{12}\z/i', $messageId)) {
                return $this->failure($template, 'Resend returned no valid email ID.');
            }
        } catch (ErrorException $error) {
            return $this->failure($template, $this->providerError($error, $template === 'welcome'));
        } catch (Throwable) {
            return $this->failure($template, 'The Resend request could not be completed.');
        }

        Log::info('Resend accepted template email.', ['template' => $template, 'email_id' => $messageId]);

        return ['id' => $messageId, 'error' => null];
    }

    private function templateId(string $template): ?string
    {
        $id = config('services.resend.templates.'.$template);

        return is_string($id) && preg_match('/\A[a-zA-Z0-9_-]{1,128}\z/', $id) ? $id : null;
    }

    private function hasApiKey(): bool
    {
        $key = config('services.resend.key');

        return is_string($key) && trim($key) !== '';
    }

    private function dashboardUrl(): ?string
    {
        $url = config('app.url');
        if (! is_string($url) || ! filter_var($url, FILTER_VALIDATE_URL)) {
            return null;
        }

        $parts = parse_url($url);
        if ($parts === false || array_intersect_key($parts, array_flip(['user', 'pass', 'query', 'fragment'])) !== []) {
            return null;
        }

        $secure = ($parts['scheme'] ?? '') === 'https';
        $loopback = ($parts['scheme'] ?? '') === 'http' && app()->environment(['local', 'testing'])
            && in_array($parts['host'] ?? '', ['localhost', '127.0.0.1', '[::1]'], true);

        return $secure || $loopback ? rtrim($url, '/').route('member.dashboard', absolute: false) : null;
    }

    private function providerError(ErrorException $error, bool $welcome = false): string
    {
        try {
            $type = $error->getErrorType();
            if ($welcome && in_array($type, ['validation_error', 'missing_required_field'], true)
                && preg_match('/\bDASHBOARD_URL\b/', $error->getMessage())
                && preg_match('/\b(?:missing|required)\b/i', $error->getMessage())) {
                return 'Resend requires DASHBOARD_URL for the welcome template. Confirm its metadata and configure the trusted app URL.';
            }

            return match ($type) {
                'restricted_api_key' => 'Resend denied this operation for the configured key.',
                'invalid_api_key', 'missing_api_key' => 'Resend rejected the API credentials.',
                'not_found' => 'Resend could not find the configured resource.',
                'rate_limit_exceeded', 'daily_quota_exceeded', 'monthly_quota_exceeded' => 'Resend rate or quota limit reached.',
                default => 'Resend rejected the request. Check the published template, sender and recipient.',
            };
        } catch (Throwable) {
            return 'Resend rejected the request.';
        }
    }

    /** @return array{id: null, error: string} */
    private function failure(string $template, string $reason): array
    {
        Log::warning('Resend template email failed.', ['template' => $template, 'reason' => $reason]);

        return ['id' => null, 'error' => $reason];
    }
}
