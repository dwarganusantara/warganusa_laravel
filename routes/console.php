<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('commerce:send')
    ->everyMinute()
    ->withoutOverlapping()
    ->when(fn () => config('dwn_runtime.send_outbox'));
