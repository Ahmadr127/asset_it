<?php

use App\Http\Controllers\MaintenanceController;
use App\Models\MaintenanceRecord;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$previewViews = storage_path('framework/views-preview');
if (! is_dir($previewViews)) {
    mkdir($previewViews, 0777, true);
}
config(['view.compiled' => $previewViews]);

DB::beginTransaction();

try {
    $user = User::query()->firstOrFail();
    $record = MaintenanceRecord::query()->whereHas('checklistResults')->latest('id')->firstOrFail();

    Auth::login($user);
    view()->share('errors', new Illuminate\Support\ViewErrorBag);

    $request = Illuminate\Http\Request::create('/maintenance/'.$record->id, 'GET');
    $request->setLaravelSession(app('session.store'));
    app()->instance('request', $request);

    $html = app(MaintenanceController::class)->show($record)->render();

    $manifest = json_decode(file_get_contents(public_path('build/manifest.json')), true);
    $css = 'file:///C:/programming/asset_it/public/build/'.$manifest['resources/css/app.css']['file'];
    $js = 'file:///C:/programming/asset_it/public/build/'.$manifest['resources/js/app.js']['file'];

    $html = preg_replace('#<script[^>]*src="http://\[::1\]:5173/@vite/client"[^>]*></script>#', '', $html);
    $html = preg_replace('#<link[^>]*href="http://\[::1\]:5173/resources/css/app\.css"[^>]*>#', '<link rel="stylesheet" href="'.$css.'">', $html);
    $html = preg_replace('#<script[^>]*src="http://\[::1\]:5173/resources/js/app\.js"[^>]*></script>#', '<script type="module" src="'.$js.'"></script>', $html);

    echo 'record: '.$record->maintenance_no.' status='.$record->status."\n";
    foreach ($record->checklistResults as $r) {
        echo 'checklist: '.$r->checklist_name.' = '.$r->status."\n";
    }
    echo 'badge green: '.substr_count($html, 'bg-green-100')."\n";
    echo 'badge gray: '.substr_count($html, 'bg-gray-100')."\n";
    echo 'badge red: '.substr_count($html, 'bg-red-100')."\n";
    echo 'badge amber: '.substr_count($html, 'bg-amber-100')."\n";

    file_put_contents(__DIR__.'/preview_show.html', $html);
} finally {
    DB::rollBack();
}
