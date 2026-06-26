<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use App\Models\User;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

//runs daily and deletes all of the invalidated accounts older than 24 hours
Schedule::call(function () {
    User::whereNull('email_verified_at')
        ->where('created_at', '<', now()->subHours(24))
        ->delete();
})->daily();