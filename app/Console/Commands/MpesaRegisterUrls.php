<?php

namespace App\Console\Commands;

use App\Services\MpesaService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('mpesa:register-urls')]
#[Description('Register the C2B validation & confirmation URLs with M-PESA Daraja')]
class MpesaRegisterUrls extends Command
{
    public function handle(MpesaService $mpesa): int
    {
        $this->info('Registering C2B URLs:');
        $this->line('  Confirmation: '.config('services.mpesa.confirmation_url'));
        $this->line('  Validation:   '.config('services.mpesa.validation_url'));

        try {
            $result = $mpesa->registerC2bUrls();
        } catch (\Throwable $e) {
            $this->error('Failed: '.$e->getMessage());

            return self::FAILURE;
        }

        $this->newLine();
        $this->info('Daraja responded:');
        $this->line(json_encode($result, JSON_PRETTY_PRINT));

        return self::SUCCESS;
    }
}
