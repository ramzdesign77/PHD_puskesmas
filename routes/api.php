<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\EducationApiController;
use App\Http\Controllers\Api\LaporanWargaApiController;
use App\Http\Controllers\Api\MobileAuthController;
use App\Http\Controllers\Api\OfficerApiController;
use App\Http\Controllers\Api\ReportController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

/*
|--------------------------------------------------------------------------
| API Routes – Klinik Sanitasi Puskesmas
|--------------------------------------------------------------------------
| Endpoint ini digunakan oleh Flutter Mobile App (Warga).
| Tidak memerlukan autentikasi untuk pengiriman laporan.
| Prefix: /api
*/

// ── Autentikasi Flutter Mobile ────────────────────────────────────────────
Route::prefix('auth')->name('api.auth.')->group(function () {
    Route::post('/register', [MobileAuthController::class, 'register'])
        ->middleware('throttle:5,1')
        ->name('register');
    Route::post('/login', [MobileAuthController::class, 'login'])
        ->middleware('throttle:10,1')
        ->name('login');
    Route::post('/logout', [MobileAuthController::class, 'logout'])
        ->middleware('auth.mobile')
        ->name('logout');
});

Route::prefix('v1')->name('api.v1.')->group(function (): void {
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:10,1')
        ->name('login');
    Route::post('/register-warga', [AuthController::class, 'registerWarga'])
        ->middleware('throttle:5,1')
        ->name('register-warga');
    Route::post('/register', [AuthController::class, 'registerWarga'])
        ->middleware('throttle:5,1')
        ->name('register');
    Route::get('/desa', [LaporanWargaApiController::class, 'listDesa'])->name('desa.list');
    Route::get('/educations/image/{path}', function (string $path) {
        $path = ltrim($path, '/');

        if ($path === '' || str_contains($path, '..') || str_contains($path, '\\') || str_contains($path, "\0")) {
            abort(403);
        }

        $disk = Storage::disk('public');
        $storageRoot = realpath($disk->path(''));
        $fullPath = realpath($disk->path($path));

        if ($storageRoot === false || $fullPath === false || ! is_file($fullPath)) {
            abort(404);
        }

        $storageRoot = rtrim($storageRoot, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR;
        abort_unless(str_starts_with($fullPath, $storageRoot), 403);

        return response()->file($fullPath, [
            'Access-Control-Allow-Origin' => '*',
            'Cache-Control' => 'public, max-age=86400',
        ]);
    })->where('path', '.*')->name('educations.image');
    Route::get('/educations', [EducationApiController::class, 'index'])->name('educations.index');

    Route::middleware('auth.mobile')->group(function (): void {
        Route::get('/profile', [AuthController::class, 'profile'])->name('profile.show');
        Route::put('/profile', [AuthController::class, 'updateProfile'])->name('profile.update');
        Route::put('/profile/password', [AuthController::class, 'changePassword'])
            ->middleware('throttle:5,1')
            ->name('profile.password');
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    });

    Route::get('/laporan/track/{kode_tiket}', [LaporanWargaApiController::class, 'track'])
        ->middleware('throttle:10,1')
        ->name('laporan.track');
    Route::get('/laporan/history', [LaporanWargaApiController::class, 'myReports'])
        ->middleware('auth.mobile')
        ->name('laporan.history');
    Route::post('/laporan', [LaporanWargaApiController::class, 'store'])
        ->name('laporan.store');
});

$registerOfficerRoutes = static function (string $prefix, string $name): void {
    Route::prefix($prefix)
        ->name($name)
        ->middleware('mobile.token')
        ->group(function (): void {
            Route::get('/dashboard', [OfficerApiController::class, 'dashboard'])->name('dashboard');
            Route::get('/tasks', [OfficerApiController::class, 'tasks'])->name('tasks');
            Route::post('/reports/{id_laporan}/verify', [OfficerApiController::class, 'verifyReport'])
                ->name('reports.verify');
            Route::post('/inspections', [OfficerApiController::class, 'storeInspection'])->name('inspections.store');
            Route::get('/stbm-desa', [OfficerApiController::class, 'stbmDesa'])->name('stbm-desa');
        });
};

$registerOfficerRoutes('v1/officer', 'api.v1.officer.');
$registerOfficerRoutes('officer', 'api.officer.');

// ── Laporan Warga (tidak perlu auth) ──────────────────────────────────────
Route::post('/reports', [ReportController::class, 'store'])->name('api.reports.store');

Route::prefix('laporan')->name('api.laporan.')->group(function () {
    // POST /api/laporan — kirim laporan baru dari Flutter
    Route::post('/', [LaporanWargaApiController::class, 'store'])->name('store');

    // GET /api/laporan/history — riwayat laporan akun yang terautentikasi
    Route::get('/history', [LaporanWargaApiController::class, 'myReports'])
        ->middleware('auth.mobile')
        ->name('history');

    // GET /api/laporan/{kode_tiket} — cek status laporan by kode tiket
    Route::get('/{kode_tiket}', [LaporanWargaApiController::class, 'statusByTiket'])
        ->middleware('throttle:10,1')
        ->name('status');
});

// ── Referensi Data ────────────────────────────────────────────────────────
// GET /api/desa — daftar desa untuk dropdown Flutter
Route::get('/desa', [LaporanWargaApiController::class, 'listDesa'])->name('api.desa.list');
Route::get('/edukasi', [EducationApiController::class, 'index'])->name('api.edukasi.index');

Route::get('/get-image/{filename}', function ($filename) {
    $cleanFilename = str_starts_with($filename, 'educations/')
        ? substr($filename, strlen('educations/'))
        : $filename;

    abort_unless(
        $cleanFilename !== ''
        && ! str_contains($cleanFilename, '..')
        && ! str_contains($cleanFilename, '/')
        && ! str_contains($cleanFilename, '\\')
        && preg_match('/\A[A-Za-z0-9][A-Za-z0-9._-]*\z/D', $cleanFilename) === 1,
        404,
    );

    $path = 'educations/'.$cleanFilename;
    $disk = Storage::disk('public');

    if (! $disk->exists($path)) {
        abort(404, 'Gambar tidak ditemukan');
    }

    return response()->file($disk->path($path));
})->where('filename', '(?:educations/)?[A-Za-z0-9._-]+');
