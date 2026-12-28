<?php

declare(strict_types=1);

namespace RubikaWS\Console\Commands;

use Illuminate\Console\Command;
use RubikaWS\Exceptions\RubikaWSException;
use RubikaWS\Facades\RubikaWS;

class RubikaLoginCommand extends Command
{
    protected $signature = 'rubika:login {phone? : شماره موبایل حساب روبیکا}';

    protected $description = 'ورود تعاملی به سرویس وب روبیکا از طریق کد تایید (OTP)';

    public function handle(): int
    {
        try {
            if (RubikaWS::isLoggedIn()) {
                $this->info('حساب روبیکا هم‌اکنون لاگین است.');
                return self::SUCCESS;
            }

            $phone = (string) ($this->argument('phone') ?: $this->ask('شماره موبایل روبیکا را وارد کنید'));
            $phone = trim($phone);

            if ($phone === '') {
                $this->error('شماره موبایل نامعتبر است.');
                return self::FAILURE;
            }

            $this->line('در حال ارسال درخواست کد تایید...');
            $otpRes = RubikaWS::login(phone: $phone);

            if (($otpRes['status'] ?? null) === 'already_logged_in') {
                $this->info('حساب روبیکا هم‌اکنون لاگین است.');
                return self::SUCCESS;
            }

            $code = trim((string) $this->ask('کد تایید (OTP) ارسال‌شده را وارد کنید'));

            if ($code === '') {
                $this->error('کد تایید وارد نشد.');
                return self::FAILURE;
            }

            $this->line('در حال ثبت کد تایید...');
            $res = RubikaWS::login(code: $code);

            if (($res['status'] ?? null) === 'logged_in' || RubikaWS::isLoggedIn()) {
                $this->info('ورود به روبیکا با موفقیت انجام شد.');
                return self::SUCCESS;
            }

            $this->warn('پاسخ سرور: ' . json_encode($res, JSON_UNESCAPED_UNICODE));
            return self::FAILURE;
        } catch (RubikaWSException $e) {
            $this->error('خطای RubikaWS: ' . $e->getMessage());
            return self::FAILURE;
        }
    }
}
