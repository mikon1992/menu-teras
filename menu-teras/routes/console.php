<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('teras:pengingat-tiket-telat')->everyMinute();
Schedule::command('pesanan:batalkan-kedaluwarsa')->everyMinute();
Schedule::command('teras:backup-database')->dailyAt('02:00')->timezone('Asia/Jakarta');
