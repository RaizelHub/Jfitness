<?php

namespace App\Http\Controllers;

use App\Models\EmailDelivery;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Resend\WebhookSignature;
use Throwable;

class ResendWebhookController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $secret = config('services.resend.webhook_secret');
        abort_unless(is_string($secret) && str_starts_with($secret, 'whsec_')
            && strlen(base64_decode(substr($secret, 6), true) ?: '') >= 16, 404);
        $body = $request->getContent();
        abort_if(strlen($body) > 65536, 413);

        try {
            WebhookSignature::verify($body, [
                'svix-id' => $request->header('svix-id'),
                'svix-timestamp' => $request->header('svix-timestamp'),
                'svix-signature' => $request->header('svix-signature'),
            ], $secret);
            $event = json_decode($body, true, flags: JSON_THROW_ON_ERROR);
        } catch (Throwable) {
            abort(400);
        }

        $kind = $event['type'] ?? null;
        $id = $event['data']['email_id'] ?? null;
        if (! is_string($id) || ! preg_match('/\A[0-9a-f]{8}(?:-[0-9a-f]{4}){3}-[0-9a-f]{12}\z/i', $id)
            || ! in_array($kind, ['email.delivered', 'email.bounced', 'email.failed', 'email.suppressed'], true)) {
            return response()->noContent();
        }

        $key = $event['data']['tags']['jfitness_event'] ?? null;
        DB::transaction(function () use ($kind, $id, $key): void {
            $query = EmailDelivery::query();
            if (is_string($key) && preg_match('/\A[0-9a-f]{64}\z/', $key)) {
                $query->where('event_key', $key);
            } else {
                $query->where('provider_id', $id);
            }

            $row = $query->lockForUpdate()->first();
            if ($row === null || $row->status === 'delivered' || ($row->provider_id !== null && $row->provider_id !== $id)) {
                return;
            }
            if ($kind !== 'email.delivered' && $row->status === 'failed' && $row->provider_id !== null) {
                return;
            }

            $row->update([
                'provider_id' => $id, 'accepted_at' => $row->accepted_at ?? now(), 'reset_token' => null,
                ...($kind === 'email.delivered'
                    ? ['status' => 'delivered', 'delivered_at' => now(), 'failed_at' => null, 'failure' => null]
                    : ['status' => 'failed', 'failed_at' => now(), 'failure' => 'Resend reported a delivery failure.']),
            ]);
        });

        return response()->noContent();
    }
}
