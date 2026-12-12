<?php

namespace App\Console\Commands;

use App\Services\ContactVerification;
use App\Services\ResendTemplateMail;
use App\Support\DisposableDatabase;
use Illuminate\Console\Command;

class TestResendEmail extends Command
{
    protected $signature = 'jfitness:email-test
        {template=all : verification, welcome, or all}
        {--to= : A single explicit test recipient}
        {--check : Verify published template metadata without sending email}';

    protected $description = 'Check Resend template metadata or send synthetic JFitness authentication emails';

    public function handle(ResendTemplateMail $mail): int
    {
        if (! app()->environment('local') && ! DisposableDatabase::configured()) {
            $this->error('This command is available in the local and isolated testing environments.');

            return self::FAILURE;
        }

        $selected = $this->argument('template');
        if (! in_array($selected, ['verification', 'welcome', 'all'], true)) {
            $this->error('Choose verification, welcome, or all.');

            return self::INVALID;
        }

        $templates = $selected === 'all' ? ['verification', 'welcome'] : [$selected];
        if ($this->option('check')) {
            return $this->checkTemplates($mail, $templates);
        }

        $recipient = $this->option('to');
        if (! is_string($recipient) || ! ResendTemplateMail::validRecipient($recipient)) {
            $this->error('Supply one valid email address with --to=EMAIL.');

            return self::INVALID;
        }

        $failed = false;
        foreach ($templates as $template) {
            $result = $template === 'verification'
                ? $mail->verification($recipient, 'Synthetic JFitness Member', str_pad((string) random_int(0, 99999), 6, '0', STR_PAD_LEFT), ContactVerification::EXPIRY_MINUTES)
                : $mail->welcome($recipient, 'Synthetic JFitness Member', 'JF-TEST');
            if ($result['id'] === null) {
                $failed = true;
                $this->error($template.': '.$result['error']);

                continue;
            }

            $this->info($template.': Resend accepted the request. Email ID '.$result['id']);
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }

    /** @param list<string> $templates */
    private function checkTemplates(ResendTemplateMail $mail, array $templates): int
    {
        $failed = false;
        foreach ($templates as $template) {
            $result = $mail->inspect($template);
            if ($result['error'] === null) {
                $this->info($template.': published template and variable types verified.');
            } else {
                $failed = true;
                $this->error($template.': '.$result['error']);
            }
            if ($template === 'welcome' && $result['dashboard'] !== 'absent') {
                $this->line('DASHBOARD_URL is '.$result['dashboard'].' in the published welcome template.');
            }
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
