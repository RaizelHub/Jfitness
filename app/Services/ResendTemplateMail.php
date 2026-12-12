<?php

namespace App\Services;

use App\Enums\EmailTemplate;
use Illuminate\Support\Facades\Log;
use Resend\Client;
use Resend\Exceptions\ErrorException;
use Symfony\Component\Mime\Address;
use Throwable;

class ResendTemplateMail
{
    public static function validRecipient(string $recipient): bool
    {
        return filter_var($recipient, FILTER_VALIDATE_EMAIL) !== false;
    }

    public static function usesResend(string $mailer): bool
    {
        return config('mail.mailers.'.$mailer.'.transport') === 'resend';
    }

    /** @return array{id: ?string, error: ?string, retryable: bool} */
    public function verification(string $recipient, string $name, string $code, int $minutes, ?string $eventKey = null): array
    {
        return $this->deliver(EmailTemplate::Verification, $recipient, [
            'MEMBER_NAME' => $name,
            'OTP_CODE' => $code,
            'EXPIRY_MINUTES' => $minutes,
        ], $eventKey);
    }

    /** @return array{id: ?string, error: ?string, retryable: bool} */
    public function welcome(string $recipient, string $name, string $number, ?string $idempotencyKey = null): array
    {
        return $this->deliver(EmailTemplate::Welcome, $recipient, [
            'MEMBER_NAME' => $name, 'MEMBER_NUMBER' => $number,
        ], $idempotencyKey);
    }

    /** @return array{dashboard: 'absent'|'optional'|'required', error: ?string} */
    public function inspect(string $template): array
    {
        $dashboard = 'absent';
        $kind = EmailTemplate::tryFrom($template);
        $id = $kind === null ? null : $this->templateId($kind);
        if ($id === null || ! $this->hasApiKey()) {
            return compact('dashboard') + ['error' => 'The template ID or API key is missing or invalid.'];
        }
        $expected = $kind->contract();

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
            $dashboard === 'required' && $this->applicationUrl(route('member.dashboard', absolute: false), allowLoopback: true) === null => 'A trusted APP_URL is required for DASHBOARD_URL.',
            default => null,
        };

        return compact('dashboard', 'error');
    }

    /** @param array<string, string|int> $variables */
    public function validate(EmailTemplate $template, array $variables): ?string
    {
        if ($this->templateId($template) === null || ! $this->hasApiKey()) {
            return 'The template ID or API key is missing or invalid.';
        }
        $contract = $template->contract();
        if (array_diff_key($contract, $variables) !== [] || array_diff_key($variables, $contract) !== []) {
            return 'The template payload does not match the configured variable contract.';
        }
        foreach ($contract as $key => $type) {
            $value = $variables[$key];
            if ($type === 'number' ? ! is_int($value) : ! is_string($value)) {
                return 'The template payload contains an invalid variable type.';
            }
        }

        return null;
    }

    /** @param array<string, string|int> $variables
     * @return array{id: ?string, error: ?string, retryable: bool}
     */
    public function deliver(EmailTemplate $template, string $recipient, array $variables, ?string $idempotencyKey = null): array
    {
        if (! self::validRecipient($recipient)) {
            return $this->failure($template->value, 'Enter one valid recipient email address.');
        }

        $error = $this->validate($template, $variables);
        if ($error !== null) {
            return $this->failure($template->value, $error);
        }
        if ($template === EmailTemplate::Welcome && config('services.resend.welcome_requires_dashboard_url') === true) {
            $url = $this->applicationUrl(route('member.dashboard', absolute: false), allowLoopback: true);
            if ($url === null) {
                return $this->failure($template->value, 'A trusted APP_URL is required for DASHBOARD_URL.');
            }

            $variables['DASHBOARD_URL'] = $url;
        }
        $id = $this->templateId($template);
        $sender = $this->sender($template);
        $senderName = config('mail.from.name');
        if ($sender === null || ! is_string($senderName) || preg_match('/[\r\n]/', $senderName)) {
            return $this->failure($template->value, 'The sender configuration is invalid.');
        }

        try {
            $response = app(Client::class)->emails->send([
                'from' => (new Address($sender, $senderName))->toString(),
                'to' => [$recipient],
                'template' => ['id' => $id, 'variables' => array_map(
                    fn (string|int $value) => is_int($value) ? $value : htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),
                    $variables,
                )],
                ...($idempotencyKey === null ? [] : ['tags' => [['name' => 'jfitness_event', 'value' => $idempotencyKey]]]),
            ], $idempotencyKey === null ? [] : ['idempotency_key' => $idempotencyKey]);
            $messageId = $response->toArray()['id'] ?? null;
            if (! is_string($messageId) || ! preg_match('/\A[0-9a-f]{8}(?:-[0-9a-f]{4}){3}-[0-9a-f]{12}\z/i', $messageId)) {
                return $this->failure($template->value, 'Resend returned no valid email ID.', retryable: true);
            }
        } catch (ErrorException $error) {
            return $this->failure($template->value, $this->providerError($error, $template === EmailTemplate::Welcome), $this->retryable($error));
        } catch (Throwable) {
            return $this->failure($template->value, 'The Resend request could not be completed.', retryable: true);
        }

        Log::info('Resend accepted template email.', ['template' => $template->value, 'email_id' => $messageId]);

        return ['id' => $messageId, 'error' => null, 'retryable' => false];
    }

    private function templateId(EmailTemplate $template): ?string
    {
        $id = config('services.resend.templates.'.$template->configKey());
        if (is_string($id) && preg_match('~\Ahttps://resend\.com/templates/([0-9a-f-]{36})/?\z~i', $id, $match)) {
            $id = $match[1];
        }

        return is_string($id) && preg_match('/\A[a-zA-Z0-9_-]{1,128}\z/', $id) ? $id : null;
    }

    private function hasApiKey(): bool
    {
        $key = config('services.resend.key');

        return is_string($key) && trim($key) !== '';
    }

    public function passwordRecoveryReady(): bool
    {
        $sender = $this->sender(EmailTemplate::PasswordReset);

        return $sender !== null && ! str_ends_with(strtolower($sender), '@resend.dev')
            && config('services.resend.password_reset_untracked') === true && $this->applicationUrl('/') !== null;
    }

    private function sender(EmailTemplate $template): ?string
    {
        $address = $template === EmailTemplate::PasswordReset
            ? (config('services.resend.password_reset_from') ?: config('mail.from.address'))
            : config('mail.from.address');

        return is_string($address) && self::validRecipient($address) ? $address : null;
    }

    public function applicationUrl(string $path, bool $allowLoopback = false): ?string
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
        $loopback = $allowLoopback && ($parts['scheme'] ?? '') === 'http' && app()->environment(['local', 'testing'])
            && in_array($parts['host'] ?? '', ['localhost', '127.0.0.1', '[::1]'], true);

        return $secure || $loopback ? rtrim($url, '/').$path : null;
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

    private function retryable(ErrorException $error): bool
    {
        try {
            return $error->getErrorCode() >= 500 || in_array($error->getErrorType(), ['rate_limit_exceeded', 'concurrent_idempotent_requests'], true);
        } catch (Throwable) {
            return false;
        }
    }

    /** @return array{id: null, error: string, retryable: bool} */
    private function failure(string $template, string $reason, bool $retryable = false): array
    {
        Log::warning('Resend template email failed.', ['template' => $template, 'reason' => $reason]);

        return ['id' => null, 'error' => $reason, 'retryable' => $retryable];
    }
}
