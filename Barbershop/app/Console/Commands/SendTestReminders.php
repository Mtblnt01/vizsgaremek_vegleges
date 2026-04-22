<?php

namespace App\Console\Commands;

use App\Mail\BookingReminderMail;
use App\Models\Barber;
use App\Models\Booking;
use App\Models\Hairstyle;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Carbon\Carbon;

class SendTestReminders extends Command
{
    protected $signature = 'test:send-reminders {count=5}';
    protected $description = 'Send test booking reminder emails';

    public function handle(): void
    {
        $count = (int) $this->argument('count');
        $barbers = Barber::all();
        $hairstyles = Hairstyle::all();

        if ($barbers->isEmpty() || $hairstyles->isEmpty()) {
            $this->error('Nincsenek barberek vagy hairstyle-ok az adatbazisban!');
            return;
        }

        // Resolve Mailtrap via PHP dns_get_record (bypasses local DNS)
        $resolvedIp = null;
        $dnsResult = @dns_get_record('sandbox.smtp.mailtrap.io', DNS_A);
        if (!empty($dnsResult)) {
            $resolvedIp = $dnsResult[0]['ip'];
            $this->info("DNS feloldva: sandbox.smtp.mailtrap.io -> {$resolvedIp}");
        }

        if (!$resolvedIp) {
            $resolvedIp = '18.215.44.90';
            $this->warn("DNS fallback IP: {$resolvedIp}");
        }

        // Override mail config at runtime to use resolved IP with TLS verify disabled
        config([
            'mail.mailers.smtp.host' => $resolvedIp,
            'mail.mailers.smtp.port' => 2525,
            'mail.mailers.smtp.encryption' => null,
            'mail.mailers.smtp.verify_peer' => false,
        ]);

        // Purge cached mailer so it picks up new config
        Mail::purge('smtp');

        $names = ['Kovacs Janos', 'Szabo Anna', 'Nagy Peter', 'Toth Eva', 'Kiss Gabor'];
        $emails = ['kovacs@test.hu', 'szabo@test.hu', 'nagy@test.hu', 'toth@test.hu', 'kiss@test.hu'];

        for ($i = 0; $i < $count; $i++) {
            $barber = $barbers->random();
            $hairstyle = $hairstyles->random();

            $startAt = Carbon::tomorrow()->setHour(rand(9, 16))->setMinute(collect([0, 15, 30, 45])->random());

            $booking = Booking::create([
                'barber_id' => $barber->id,
                'customer_name' => $names[$i],
                'customer_email' => $emails[$i],
                'customer_phone' => '+36 70 ' . rand(1000000, 9999999),
                'start_at' => $startAt,
                'duration_min' => $hairstyle->duration_min,
                'note' => $hairstyle->name . ' - teszt emlekezteto',
                'status' => 'confirmed',
            ]);

            $booking->load('barber');

            try {
                Mail::mailer('smtp')->to($booking->customer_email)
                    ->send(new BookingReminderMail($booking));

                $this->info("#{$booking->id} Email elkuldve: {$booking->customer_name} -> {$barber->name} ({$hairstyle->name}) | {$startAt->format('Y-m-d H:i')}");
            } catch (\Exception $e) {
                $this->error("#{$booking->id} Hiba: " . $e->getMessage());
            }

            if ($i < $count - 1) {
                $this->info('  Varakozas 6 masodpercet...');
                sleep(6);
            }
        }

        $this->info("Kesz! {$count} emlekezteto email feldolgozva.");
    }
}
