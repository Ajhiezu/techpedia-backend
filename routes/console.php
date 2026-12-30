<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Illuminate\Support\Facades\Schedule::call(function () {
 App\Models\Post::where('status','scheduled')->whereNotNull('published_at')->where('published_at','<=',now())->update(['status'=>'published']);
})->name('publish-scheduled-posts')->everyMinute()->withoutOverlapping();
