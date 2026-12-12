<?php

namespace App\Console\Commands;

use App\Enums\EmailTemplate;
use App\Services\ContactVerification;
use App\Services\ResendTemplateMail;
use App\Support\DisposableDatabase;
use Illuminate\Console\Command;

class TestResendEmail extends Command
{
    protected $signature = 'jfitness:email-test
        {template=all : A transactional template name or all}
        {--to= : A single explicit test recipient}
        {--dry-run : Validate local template configuration and synthetic variables without sending}
        {--confirm-all : Confirm sending all twelve templates to the single recipient}
        {--check : Verify published template metadata without sending email}';

    protected $description = 'Check Resend template metadata or send synthetic JFitness authentication emails';

    public function handle(ResendTemplateMail $mail): int
    {
        if (! app()->environment('local') && ! DisposableDatabase::configured()) {
            $this->error('This command is available in the local and isolated testing environments.');

            return self::FAILURE;
        }

        $selected = $this->argument('template');
        $template = EmailTemplate::tryFrom($selected);
        if ($template === null && $selected !== 'all') {
            $this->error('Choose a supported template name or all.');

            return self::INVALID;
        }

        $templates = $template === null ? EmailTemplate::cases() : [$template];
        if ($this->option('check')) {
            return $this->checkTemplates($mail, $templates);
        }

        if ($this->option('dry-run')) {
            $failed = false;
            foreach ($templates as $kind) {
                $error = $mail->validate($kind, $this->synthetic($kind));
                if ($error === null) {
                    $this->info($kind->value.': local template configuration and payload valid.');
                } else {
                    $failed = true;
                    $this->error($kind->value.': '.$error);
                }
            }

            return $failed ? self::FAILURE : self::SUCCESS;
        }

        $recipient = $this->option('to');
        if (! is_string($recipient) || ! ResendTemplateMail::validRecipient($recipient)) {
            $this->error('Supply one valid email address with --to=EMAIL.');

            return self::INVALID;
        }
        if ($selected === 'all' && ! $this->option('confirm-all')) {
            $this->error('Pass --confirm-all to send all twelve test emails to this recipient.');

            return self::INVALID;
        }

        $failed = false;
        foreach ($templates as $index => $template) {
            if ($index > 0 && ! app()->environment('testing')) {
                usleep(550000);
            }
            $result = $mail->deliver($template, $recipient, $this->synthetic($template));
            if ($result['id'] === null) {
                $failed = true;
                $this->error($template->value.': '.$result['error']);

                continue;
            }

            $this->info($template->value.': Resend accepted the request. Email ID '.$result['id']);
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }

    /** @param list<EmailTemplate> $templates */
    private function checkTemplates(ResendTemplateMail $mail, array $templates): int
    {
        $failed = false;
        foreach ($templates as $index => $template) {
            if ($index > 0 && ! app()->environment('testing')) {
                usleep(550000);
            }
            $result = $mail->inspect($template->value);
            if ($result['error'] === null) {
                $this->info($template->value.': published template and variable types verified.');
            } else {
                $failed = true;
                $this->error($template->value.': '.$result['error']);
            }
            if ($template === EmailTemplate::Welcome && $result['dashboard'] !== 'absent') {
                $this->line('DASHBOARD_URL is '.$result['dashboard'].' in the published welcome template.');
            }
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }

    /** @return array<string, string|int> */
    private function synthetic(EmailTemplate $template): array
    {
        $samples = [
            'MEMBER_NAME' => 'Synthetic JFitness Member', 'MEMBER_NUMBER' => 'JF-TEST',
            'OTP_CODE' => str_pad((string) random_int(0, 99999), 6, '0', STR_PAD_LEFT),
            'EXPIRY_MINUTES' => $template === EmailTemplate::Verification ? ContactVerification::EXPIRY_MINUTES : 60,
            'RESET_URL' => 'https://jfitness.example.test/reset-password/synthetic-preview',
            'AMOUNT_PAID' => '₱1,250.00', 'AMOUNT_SUBMITTED' => '₱1,250.00', 'SUBTOTAL' => '₱1,350.00',
            'DISCOUNT_AMOUNT' => '₱100.00', 'TRANSACTION_REFERENCE' => 'SYNTHETIC-REFERENCE', 'RECEIPT_NUMBER' => 'JF-R-TEST',
            'SERVICE_NAME' => 'Synthetic Fitness Plan', 'PAYMENT_METHOD' => 'Synthetic Cash',
            'REJECTION_REASON' => 'Synthetic payment details need review.',
            'CONFIRMED_AT' => 'Jan 4, 2030, 3:30 PM Manila time', 'REJECTED_AT' => 'Jan 4, 2030, 3:30 PM Manila time',
            'ISSUED_AT' => 'Jan 4, 2030, 3:30 PM Manila time', 'MEMBERSHIP_PLAN' => 'Synthetic Fitness Plan',
            'START_DATE' => 'Jan 4, 2030', 'END_DATE' => 'Feb 4, 2030', 'EXPIRATION_DATE' => 'Feb 4, 2030', 'DAYS_REMAINING' => 3,
            'SESSION_NAME' => 'Synthetic Strength Class', 'SESSION_MONTH' => 'Jan', 'SESSION_DAY' => '4',
            'SESSION_DATE' => 'Friday, January 4, 2030', 'SESSION_TIME' => '3:30 PM Manila time', 'BOOKING_REFERENCE' => 'TEST-BOOKING',
            'CANCELLATION_REASON' => 'Synthetic reservation cancellation.', 'REMINDER_LABEL' => 'Upcoming session',
        ];

        return array_intersect_key($samples, $template->contract());
    }
}
