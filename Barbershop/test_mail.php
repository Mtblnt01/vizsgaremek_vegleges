<?php
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

Illuminate\Support\Facades\Mail::raw('Teszt email Mailtrap-be! A Barbershop foglalási rendszer e-mailjei mőködenek.', function($m) {
    $m->to('test@example.com')->subject('Barbershop – Mailtrap teszt');
});

echo "E-mail sikeresen elküldve a Mailtrap sandboxba!\n";
