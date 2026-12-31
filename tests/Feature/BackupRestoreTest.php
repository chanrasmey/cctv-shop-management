<?php

use App\Models\Category;
use App\Models\User;
use App\Services\System\BackupService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

function cleanupBackupsDir(): void
{
    $dir = storage_path('app/backups');
    if (File::isDirectory($dir)) {
        File::cleanDirectory($dir);
    }
}

beforeEach(function () {
    cleanupBackupsDir();
});

afterEach(function () {
    cleanupBackupsDir();
});

test('non-admin users without settings.manage cannot access backup and restore routes', function () {
    (new RolesAndPermissionsSeeder)->run();

    $cashier = User::factory()->create();
    $cashier->assignRole('Cashier');

    $this->actingAs($cashier)->get(route('settings.backups.index'))->assertForbidden();
    $this->actingAs($cashier)->post(route('settings.backups.store'))->assertForbidden();
    $this->actingAs($cashier)->post(route('settings.backups.restore'), [])->assertForbidden();
});

test('admin can create, download, and restore a portable backup including uploaded files', function () {
    Storage::fake('public');
    (new RolesAndPermissionsSeeder)->run();

    $admin = User::factory()->create();
    $admin->assignRole('Admin');

    Category::create([
        'name' => 'Original Cameras',
        'code' => 'ORIG-CAM',
        'status' => true,
    ]);
    Storage::disk('public')->put('company/test-logo.png', 'fake-png-bytes');

    // Create backup via UI endpoint
    $createResponse = $this->actingAs($admin)->post(route('settings.backups.store'));
    $createResponse->assertRedirect(route('settings.backups.index'));

    $backups = app(BackupService::class)->listBackups();
    expect($backups)->toHaveCount(1);
    $backupFilename = $backups[0]['filename'];

    // Download backup
    $downloadResponse = $this->actingAs($admin)->get(route('settings.backups.download', $backupFilename));
    $downloadResponse->assertOk();

    // Mutate state after backup
    Category::create([
        'name' => 'Temporary Category After Backup',
        'code' => 'TEMP-CAT',
        'status' => true,
    ]);
    Category::where('code', 'ORIG-CAM')->delete();
    Storage::disk('public')->delete('company/test-logo.png');
    Storage::disk('public')->put('company/other.png', 'other-bytes');

    expect(Category::where('code', 'ORIG-CAM')->exists())->toBeFalse();

    // Restore from stored backup
    $restoreResponse = $this->actingAs($admin)->post(route('settings.backups.restore'), [
        'stored_filename' => $backupFilename,
        'confirm_restore' => '1',
    ]);
    $restoreResponse->assertRedirect(route('settings.backups.index'));
    $restoreResponse->assertSessionHas('success');

    expect(Category::where('code', 'ORIG-CAM')->exists())->toBeTrue()
        ->and(Category::where('code', 'TEMP-CAT')->exists())->toBeFalse()
        ->and(Storage::disk('public')->exists('company/test-logo.png'))->toBeTrue()
        ->and(Storage::disk('public')->exists('company/other.png'))->toBeFalse()
        // Pre-restore safety backup was also created automatically
        ->and(count(app(BackupService::class)->listBackups()))->toBeGreaterThanOrEqual(2);
});

test('admin can restore from an uploaded backup zip file', function () {
    Storage::fake('public');
    (new RolesAndPermissionsSeeder)->run();

    $admin = User::factory()->create();
    $admin->assignRole('Admin');

    Category::create([
        'name' => 'Uploaded Backup Category',
        'code' => 'UP-CAT',
        'status' => true,
    ]);

    $created = app(BackupService::class)->createBackup('upload-test');
    $tempCopy = sys_get_temp_dir().DIRECTORY_SEPARATOR.'uploaded-backup-'.uniqid('', true).'.zip';
    copy($created['path'], $tempCopy);

    // Clear category before restoring from upload
    Category::where('code', 'UP-CAT')->delete();
    expect(Category::where('code', 'UP-CAT')->exists())->toBeFalse();

    $uploadedFile = new UploadedFile($tempCopy, 'backup.zip', 'application/zip', null, true);

    $response = $this->actingAs($admin)->post(route('settings.backups.restore'), [
        'backup_file' => $uploadedFile,
        'confirm_restore' => '1',
    ]);

    @unlink($tempCopy);

    $response->assertRedirect(route('settings.backups.index'));
    $response->assertSessionHas('success');
    expect(Category::where('code', 'UP-CAT')->exists())->toBeTrue();
});

test('artisan backup and restore commands succeed and install --only-if-empty preserves existing users', function () {
    Storage::fake('public');

    $existing = User::factory()->create(['email' => 'keepme@cctvshop.local']);

    $this->artisan('app:install', [
        '--admin-name' => 'Should Not Overwrite',
        '--admin-email' => 'newadmin@cctvshop.local',
        '--admin-password' => 'Secret@123',
        '--only-if-empty' => true,
    ])->assertSuccessful();

    expect(User::where('email', 'newadmin@cctvshop.local')->exists())->toBeFalse()
        ->and(User::where('email', 'keepme@cctvshop.local')->exists())->toBeTrue();

    $targetZip = storage_path('app/backups/cli-backup.zip');
    $this->artisan('app:backup', ['--path' => $targetZip])->assertSuccessful();
    expect(File::exists($targetZip))->toBeTrue();

    Category::create(['name' => 'Before CLI Restore', 'code' => 'CLI-TEMP', 'status' => true]);

    $this->artisan('app:restore', [
        'file' => $targetZip,
        '--no-safety-backup' => true,
    ])->assertSuccessful();

    expect(Category::where('code', 'CLI-TEMP')->exists())->toBeFalse();
});
