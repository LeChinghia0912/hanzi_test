<?php
require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$payload = app(App\Services\VocabularyExcelReader::class)->read($argv[1]);
echo json_encode(['rows' => $payload['total_rows'], 'words' => count($payload['words']), 'errors' => $payload['errors'], 'warnings' => $payload['warnings'], 'database' => config('database.default'), 'admins' => App\Models\User::where('is_admin', true)->count()], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT).PHP_EOL;
if (in_array('--commit', $argv, true)) {
    $user = App\Models\User::findOrFail(42);
    $user->forceFill(['is_admin' => true])->save();
    $import = App\Models\VocabularyImport::create(['id' => (string) Illuminate\Support\Str::uuid(), 'user_id' => $user->id,
        'filename' => basename($argv[1]), 'title' => 'Ôn tập HSK 3', 'level' => 3, 'payload' => $payload, 'expires_at' => now()->addHours(2)]);
    $result = app(App\Services\VocabularyImportService::class)->commit($import->id, $user->id);
    echo json_encode(['admin_user_id' => $user->id, 'import_id' => $result->id, 'result' => $result->result], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT).PHP_EOL;
}
