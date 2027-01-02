<?php

use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Dashboard\AccountController;
use App\Http\Controllers\Dashboard\Admin\ActivityLogController as AdminActivityLogController;
use App\Http\Controllers\Dashboard\Admin\AlumniReviewController as AdminAlumniReviewController;
use App\Http\Controllers\Dashboard\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Dashboard\Admin\CertificateController as AdminCertificateController;
use App\Http\Controllers\Dashboard\Admin\CustomFormController as AdminCustomFormController;
use App\Http\Controllers\Dashboard\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Dashboard\Admin\DivisionController as AdminDivisionController;
use App\Http\Controllers\Dashboard\Admin\ElectionCandidateController as AdminElectionCandidateController;
use App\Http\Controllers\Dashboard\Admin\ElectionController as AdminElectionController;
use App\Http\Controllers\Dashboard\Admin\ElectionVoterController as AdminElectionVoterController;
use App\Http\Controllers\Dashboard\Admin\IthingsBatchController as AdminIthingsBatchController;
use App\Http\Controllers\Dashboard\Admin\IthingsCategoryController as AdminIthingsCategoryController;
use App\Http\Controllers\Dashboard\Admin\IthingsOrderController as AdminIthingsOrderController;
use App\Http\Controllers\Dashboard\Admin\IthingsProductController as AdminIthingsProductController;
use App\Http\Controllers\Dashboard\Admin\IthingsPromoController as AdminIthingsPromoController;
use App\Http\Controllers\Dashboard\Admin\IthingsSettingsController as AdminIthingsSettingsController;
use App\Http\Controllers\Dashboard\Admin\NimRecordController as AdminNimRecordController;
use App\Http\Controllers\Dashboard\Admin\PemiluKioskController as AdminPemiluKioskController;
use App\Http\Controllers\Dashboard\Admin\PeriodController as AdminPeriodController;
use App\Http\Controllers\Dashboard\Admin\PostController as AdminPostController;
use App\Http\Controllers\Dashboard\Admin\ProkerController as AdminProkerController;
use App\Http\Controllers\Dashboard\Admin\ShortUrlController as AdminShortUrlController;
use App\Http\Controllers\Dashboard\Admin\SiteSettingController as AdminSiteSettingController;
use App\Http\Controllers\Dashboard\Admin\TpsOperatorController as AdminTpsOperatorController;
use App\Http\Controllers\Dashboard\Admin\UserController as AdminUserController;
use App\Http\Controllers\Dashboard\AdoptionMonitorController;
use App\Http\Controllers\Dashboard\External\DashboardController as ExternalDashboardController;
use App\Http\Controllers\Dashboard\External\ProkerController as ExternalProkerController;
use App\Http\Controllers\Dashboard\GuideController;
use App\Http\Controllers\Dashboard\MeetingController;
use App\Http\Controllers\Dashboard\NotificationController;
use App\Http\Controllers\Dashboard\OnboardingController;
use App\Http\Controllers\Dashboard\Pengurus\DashboardController as PengurusDashboardController;
use App\Http\Controllers\Dashboard\Pengurus\JobdeskController as PengurusJobdeskController;
use App\Http\Controllers\Dashboard\Pengurus\PlottingController as PengurusPlottingController;
use App\Http\Controllers\Dashboard\Pengurus\ProkerController as PengurusProkerController;
use App\Http\Controllers\Dashboard\PlottingController as BphPlottingController;
use App\Http\Controllers\Dashboard\ProkerArchiveController;
use App\Http\Controllers\Dashboard\PublicationScheduleController;
use App\Http\Controllers\Dashboard\PublicationTicketController;
use App\Http\Controllers\Frontpage\BeritaController;
use App\Http\Controllers\Frontpage\CertificateController as FrontpageCertificateController;
use App\Http\Controllers\Frontpage\HomeController;
use App\Http\Controllers\Frontpage\IndonesiaRegionController;
use App\Http\Controllers\Frontpage\IthingsController;
use App\Http\Controllers\Frontpage\NimCheckerController;
use App\Http\Controllers\Frontpage\PemiluController;
use App\Http\Controllers\Frontpage\PengurusController;
use App\Http\Controllers\Frontpage\ProkerController;
use App\Http\Controllers\Frontpage\PublicFormController;
use App\Http\Controllers\Frontpage\ShortUrlRedirectController;
use Illuminate\Support\Facades\Route;

// Auth Routes
Route::middleware('guest')->group(function (): void {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])
        ->middleware('throttle:15,1')
        ->name('login.attempt');
    Route::get('/auth/google/redirect', [GoogleAuthController::class, 'redirect'])->name('auth.google.redirect');
    Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])->name('auth.google.callback');
    Route::get('/forgot-password', [PasswordResetController::class, 'showLinkRequestForm'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLinkEmail'])
        ->middleware('throttle:5,1')
        ->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])
        ->middleware('throttle:10,1')
        ->name('password.update');
});
Route::post('/logout', [LoginController::class, 'logout'])->middleware('auth')->name('logout');

// Admin Overview Route
Route::middleware(['auth', 'role:admin'])
    ->prefix('dashboard/admin')
    ->name('dashboard.admin.')
    ->group(function (): void {
        Route::get('/', [AdminDashboardController::class, 'index'])->name('index');
    });

// System & Organization Management Routes (Admin + Divisi PEMTEK; aksi kritis/destruktif khusus Kasubdiv PEMTEK, Kadiv MEDIATEK, & Admin)
Route::middleware(['auth', 'can:manage-system'])
    ->prefix('dashboard/admin')
    ->name('dashboard.admin.')
    ->group(function (): void {
        // Operasional harian (semua anggota PEMTEK, Kasubdiv PEMTEK, Kadiv MEDIATEK, & Admin)
        Route::resource('periods', AdminPeriodController::class)->only(['index', 'edit', 'update']);

        Route::resource('divisions', AdminDivisionController::class)->only(['index']);

        Route::get('users/export', [AdminUserController::class, 'exportCsv'])->name('users.export');
        Route::resource('users', AdminUserController::class)->except(['show', 'destroy']);

        Route::post('prokers/{proker}/committee', [AdminProkerController::class, 'storeCommittee'])->name('prokers.committee.store');
        Route::resource('prokers', AdminProkerController::class)->except(['show', 'destroy']);

        Route::get('nim-records', [AdminNimRecordController::class, 'index'])->name('nim-records.index');
        Route::post('nim-records', [AdminNimRecordController::class, 'store'])->name('nim-records.store');
        Route::patch('nim-records/bulk-status', [AdminNimRecordController::class, 'bulkUpdateStatus'])->name('nim-records.bulk-status');
        Route::patch('nim-records/{nimRecord}/status', [AdminNimRecordController::class, 'updateStatus'])->name('nim-records.update-status');

        // Aksi kritis, struktural, & destruktif (khusus Kasubdiv PEMTEK, Kadiv MEDIATEK, & Admin)
        Route::middleware('can:manage-system-critical')->group(function (): void {
            Route::resource('periods', AdminPeriodController::class)->only(['store', 'destroy']);
            Route::post('periods/{period}/activate', [AdminPeriodController::class, 'activate'])->name('periods.activate');

            Route::resource('divisions', AdminDivisionController::class)->only(['create', 'store', 'edit', 'update', 'destroy']);

            Route::post('users/bulk-import', [AdminUserController::class, 'bulkImport'])->name('users.bulk-import');
            Route::get('users/transfer', [AdminUserController::class, 'transferForm'])->name('users.transfer');
            Route::post('users/transfer', [AdminUserController::class, 'transferStore'])->name('users.transfer.store');
            Route::post('users/{user}/toggle-status', [AdminUserController::class, 'toggleStatus'])->name('users.toggle-status');
            Route::post('users/{user}/period-assignments', [AdminUserController::class, 'storePeriodAssignment'])->name('users.period-assignments.store');
            Route::delete('users/{user}/period-assignments/{periodUser}', [AdminUserController::class, 'destroyPeriodAssignment'])->name('users.period-assignments.destroy');

            Route::delete('prokers/{proker}/committee/{prokerUser}', [AdminProkerController::class, 'destroyCommittee'])->name('prokers.committee.destroy');
            Route::delete('prokers/{proker}', [AdminProkerController::class, 'destroy'])->name('prokers.destroy');

            Route::post('nim-records/import', [AdminNimRecordController::class, 'importCsv'])->name('nim-records.import');
            Route::delete('nim-records/bulk-destroy', [AdminNimRecordController::class, 'bulkDestroy'])->name('nim-records.bulk-destroy');
            Route::delete('nim-records/{nimRecord}', [AdminNimRecordController::class, 'destroy'])->name('nim-records.destroy');

            Route::get('audit-logs', [AdminActivityLogController::class, 'index'])->name('audit-logs.index');
        });
    });

// Publikasi Routes (Admin + BPH Umum + Medfo + Medsos)
Route::middleware(['auth', 'can:manage-publication'])
    ->prefix('dashboard/admin')
    ->name('dashboard.admin.')
    ->group(function (): void {
        Route::resource('categories', AdminCategoryController::class)->only(['index', 'store', 'update', 'destroy']);

        Route::post('posts/import-gdocs', [AdminPostController::class, 'importGoogleDocs'])->middleware('throttle:15,1')->name('posts.import-gdocs');
        Route::post('posts/import-docx', [AdminPostController::class, 'importDocx'])->middleware('throttle:15,1')->name('posts.import-docx');
        Route::resource('posts', AdminPostController::class)->except(['show']);

        Route::resource('review-alumni', AdminAlumniReviewController::class)
            ->except(['show'])
            ->parameters(['review-alumni' => 'reviewAlumni']);

        Route::get('site-settings', [AdminSiteSettingController::class, 'index'])->name('site-settings.index');
        Route::post('site-settings/home-bph-photos', [AdminSiteSettingController::class, 'updateHomeBphPhotos'])->name('site-settings.home-bph-photos');
        Route::put('site-settings/{siteSetting}', [AdminSiteSettingController::class, 'update'])->name('site-settings.update');
    });

// Short URL Routes (Admin + BPH Umum + PEMTEK + Medfo + Medsos)
Route::middleware(['auth', 'can:manage-short-urls'])
    ->prefix('dashboard/admin')
    ->name('dashboard.admin.')
    ->group(function (): void {
        Route::post('short-urls/{shortUrl}/toggle-status', [AdminShortUrlController::class, 'toggleStatus'])->name('short-urls.toggle-status');
        Route::resource('short-urls', AdminShortUrlController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->parameters(['short-urls' => 'shortUrl']);
    });

// Formulir (GForm) Routes (Semua Pengurus Aktif & Admin; ACC penayangan ke Proker khusus Kasubdiv PEMTEK, Kadiv MEDIATEK & Admin)
Route::middleware(['auth', 'can:manage-forms'])
    ->prefix('dashboard/admin')
    ->name('dashboard.admin.')
    ->group(function (): void {
        Route::get('forms/{customForm}/responses', [AdminCustomFormController::class, 'responses'])->name('forms.responses');
        Route::get('forms/{customForm}/export', [AdminCustomFormController::class, 'exportResponses'])->name('forms.export');
        Route::get('forms/{customForm}/answers/{answer}/file', [AdminCustomFormController::class, 'downloadAnswerFile'])->name('forms.answers.file');
        Route::delete('forms/{customForm}/submissions/{submission}', [AdminCustomFormController::class, 'destroySubmission'])->name('forms.submissions.destroy');
        Route::post('forms/{customForm}/approve-proker-link', [AdminCustomFormController::class, 'approveProkerLink'])
            ->middleware('can:manage-system-critical')
            ->name('forms.approve-proker-link');
        Route::post('forms/{customForm}/reject-proker-link', [AdminCustomFormController::class, 'rejectProkerLink'])
            ->middleware('can:manage-system-critical')
            ->name('forms.reject-proker-link');
        Route::resource('forms', AdminCustomFormController::class)
            ->except(['show'])
            ->parameters(['forms' => 'customForm']);
    });

// E-Sertifikat Routes (Admin + BPH Umum + PEMTEK + BPH Proker scoped to own prokers)
Route::middleware(['auth', 'can:manage-certificates'])
    ->prefix('dashboard/admin')
    ->name('dashboard.admin.')
    ->group(function (): void {
        Route::post('certificates/templates', [AdminCertificateController::class, 'storeTemplate'])->name('certificates.templates.store');
        Route::put('certificates/templates/{template}', [AdminCertificateController::class, 'updateTemplate'])->name('certificates.templates.update');
        Route::delete('certificates/templates/{template}', [AdminCertificateController::class, 'destroyTemplate'])->name('certificates.templates.destroy');
        Route::post('certificates/sync-proker', [AdminCertificateController::class, 'syncFromProker'])->name('certificates.sync-proker');
        Route::post('certificates/sync-pengurus', [AdminCertificateController::class, 'syncFromPeriod'])->name('certificates.sync-pengurus');
        Route::post('certificates/bulk-import', [AdminCertificateController::class, 'bulkImport'])->name('certificates.bulk-import');
        Route::delete('certificates/bulk-destroy', [AdminCertificateController::class, 'bulkDestroy'])->name('certificates.bulk-destroy');
        Route::resource('certificates', AdminCertificateController::class)
            ->only(['index', 'store', 'update', 'destroy']);
    });

// Pemilu Management Routes (Admin + BPH Umum + Official BPH Proker / CO Divisi of Pemilu)
Route::middleware(['auth', 'can:manage-pemilu'])
    ->prefix('dashboard/admin')
    ->name('dashboard.admin.')
    ->group(function (): void {
        // Admin, BPH Umum & BPH Proker Pemilu only (full election control & sensitive actions)
        Route::middleware('can:manage-pemilu-full')->group(function (): void {
            Route::post('elections/{election}/activate', [AdminElectionController::class, 'activate'])->name('elections.activate');
            Route::post('elections/{election}/toggle-results', [AdminElectionController::class, 'toggleResults'])->name('elections.toggle-results');
            Route::resource('elections', AdminElectionController::class)->only(['create', 'store', 'edit', 'update', 'destroy']);
            Route::post('elections/{election}/voters/reset-all', [AdminElectionVoterController::class, 'resetAll'])->name('elections.voters.reset-all');
        });

        // Operational election management (accessible to Admin, BPH, and CO Pemilu)
        Route::get('elections/{election}/settings', [AdminElectionController::class, 'settings'])->name('elections.settings.edit');
        Route::put('elections/{election}/settings', [AdminElectionController::class, 'updateSettings'])->name('elections.settings.update');
        Route::resource('elections', AdminElectionController::class)->only(['index', 'show']);

        Route::get('elections/{election}/candidates', [AdminElectionCandidateController::class, 'index'])->name('elections.candidates.index');
        Route::post('elections/{election}/candidates', [AdminElectionCandidateController::class, 'store'])->name('elections.candidates.store');
        Route::put('elections/{election}/candidates/{candidate}', [AdminElectionCandidateController::class, 'update'])->name('elections.candidates.update');
        Route::delete('elections/{election}/candidates/{candidate}', [AdminElectionCandidateController::class, 'destroy'])->name('elections.candidates.destroy');

        Route::get('elections/{election}/voters', [AdminElectionVoterController::class, 'index'])->name('elections.voters.index');
        Route::post('elections/{election}/voters', [AdminElectionVoterController::class, 'store'])->name('elections.voters.store');
        Route::post('elections/{election}/voters/import', [AdminElectionVoterController::class, 'importCsv'])->name('elections.voters.import');
        Route::post('elections/{election}/voters/sync-nim', [AdminElectionVoterController::class, 'syncFromNimRecords'])->name('elections.voters.sync-nim');
        Route::get('elections/{election}/voters/export', [AdminElectionVoterController::class, 'exportCsv'])->name('elections.voters.export');
        Route::get('elections/{election}/voters/template', [AdminElectionVoterController::class, 'downloadTemplate'])->name('elections.voters.template');
        Route::post('elections/{election}/voters/send-all', [AdminElectionVoterController::class, 'sendAllPending'])->name('elections.voters.send-all');
        Route::post('elections/{election}/voters/send-failed', [AdminElectionVoterController::class, 'sendAllFailed'])->name('elections.voters.send-failed');
        Route::post('elections/{election}/voters/bulk-destroy', [AdminElectionVoterController::class, 'bulkDestroySelected'])->name('elections.voters.bulk-destroy');
        Route::post('elections/{election}/voters/destroy-unvoted', [AdminElectionVoterController::class, 'destroyUnvoted'])->name('elections.voters.destroy-unvoted');
        Route::post('elections/{election}/voters/{voter}/send-token', [AdminElectionVoterController::class, 'sendToken'])->name('elections.voters.send-token');
        Route::post('elections/{election}/voters/{voter}/regenerate-token', [AdminElectionVoterController::class, 'regenerateToken'])->name('elections.voters.regenerate-token');
        Route::post('elections/{election}/voters/{voter}/toggle-mode', [AdminElectionVoterController::class, 'toggleMode'])->name('elections.voters.toggle-mode');
        Route::delete('elections/{election}/voters/{voter}', [AdminElectionVoterController::class, 'destroy'])->name('elections.voters.destroy');

        // TPS Operator & Desktop Kiosk Mode (exempt from frontpage vote throttle)
        Route::get('elections/{election}/tps', [AdminTpsOperatorController::class, 'index'])->name('elections.tps.index');
        Route::get('elections/{election}/tps/status', [AdminTpsOperatorController::class, 'status'])->name('elections.tps.status');
        Route::get('elections/{election}/tps/lookup', [AdminTpsOperatorController::class, 'lookupVoter'])->name('elections.tps.lookup');
        Route::post('elections/{election}/tps/unlock', [AdminTpsOperatorController::class, 'unlockKiosk'])->name('elections.tps.unlock');
        Route::post('elections/{election}/tps/kiosks', [AdminTpsOperatorController::class, 'storeKiosk'])->name('elections.tps.kiosks.store');
        Route::post('elections/{election}/tps/kiosks/{kiosk}/lock', [AdminTpsOperatorController::class, 'lockKiosk'])->name('elections.tps.kiosks.lock');
        Route::post('elections/{election}/tps/kiosks/{kiosk}/clear-tamper', [AdminTpsOperatorController::class, 'clearTamper'])->name('elections.tps.kiosks.clear-tamper');
        Route::post('elections/{election}/tps/kiosks/{kiosk}/rotate-token', [AdminTpsOperatorController::class, 'rotateToken'])->name('elections.tps.kiosks.rotate-token');
        Route::delete('elections/{election}/tps/kiosks/{kiosk}', [AdminTpsOperatorController::class, 'destroyKiosk'])->name('elections.tps.kiosks.destroy');

        Route::get('elections-kiosk', [AdminPemiluKioskController::class, 'index'])->name('elections.kiosk.index');
        Route::post('elections-kiosk/{kiosk}/heartbeat', [AdminPemiluKioskController::class, 'heartbeat'])
            ->middleware('throttle:60,1,kiosk-heartbeat')
            ->name('elections.kiosk.heartbeat');
        Route::post('elections-kiosk/{kiosk}/vote', [AdminPemiluKioskController::class, 'submitVote'])
            ->middleware('throttle:30,1,kiosk-vote')
            ->name('elections.kiosk.vote');
        Route::post('elections-kiosk/{kiosk}/verify-pin', [AdminPemiluKioskController::class, 'verifyExitPin'])
            ->middleware('throttle:5,1,kiosk-verify-pin')
            ->name('elections.kiosk.verify-pin');
        Route::post('elections-kiosk/{kiosk}/tamper', [AdminPemiluKioskController::class, 'reportTamper'])
            ->middleware('throttle:30,1,kiosk-tamper')
            ->name('elections.kiosk.tamper');
    });

// iThings Management Routes (Admin, PEMTEK, BPH Umum + Official Committee of active iThings proker)
Route::middleware(['auth', 'can:manage-ithings'])
    ->prefix('dashboard/admin')
    ->name('dashboard.admin.')
    ->group(function (): void {
        Route::resource('ithings-categories', AdminIthingsCategoryController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->parameters(['ithings-categories' => 'ithingsCategory']);
        Route::resource('ithings-products', AdminIthingsProductController::class)
            ->except(['show'])
            ->parameters(['ithings-products' => 'ithingsProduct']);

        Route::get('ithings-orders', [AdminIthingsOrderController::class, 'index'])->name('ithings-orders.index');
        Route::get('ithings-orders/export', [AdminIthingsOrderController::class, 'exportCsv'])->name('ithings-orders.export');
        Route::get('ithings-orders/export-recap', [AdminIthingsOrderController::class, 'exportProductionRecapCsv'])->name('ithings-orders.export-recap');
        Route::get('ithings-orders/{ithingsOrder}', [AdminIthingsOrderController::class, 'show'])->name('ithings-orders.show');
        Route::put('ithings-orders/{ithingsOrder}', [AdminIthingsOrderController::class, 'update'])->name('ithings-orders.update');
        Route::patch('ithings-orders/{ithingsOrder}/complete', [AdminIthingsOrderController::class, 'quickComplete'])->name('ithings-orders.complete');
        Route::get('ithings-orders/{ithingsOrder}/payment-proof', [AdminIthingsOrderController::class, 'paymentProof'])->name('ithings-orders.payment-proof');
        Route::delete('ithings-orders/{ithingsOrder}', [AdminIthingsOrderController::class, 'destroy'])->name('ithings-orders.destroy');

        Route::get('ithings-batches', [AdminIthingsBatchController::class, 'index'])->name('ithings-batches.index');
        Route::post('ithings-batches', [AdminIthingsBatchController::class, 'store'])->name('ithings-batches.store');
        Route::put('ithings-batches/{ithingsBatch}', [AdminIthingsBatchController::class, 'update'])->name('ithings-batches.update');
        Route::patch('ithings-batches/{ithingsBatch}/activate', [AdminIthingsBatchController::class, 'activate'])->name('ithings-batches.activate');
        Route::delete('ithings-batches/{ithingsBatch}', [AdminIthingsBatchController::class, 'destroy'])->name('ithings-batches.destroy');

        Route::get('ithings-settings', [AdminIthingsSettingsController::class, 'edit'])->name('ithings-settings.edit');
        Route::put('ithings-settings', [AdminIthingsSettingsController::class, 'update'])->name('ithings-settings.update');

        Route::get('ithings-promos', [AdminIthingsPromoController::class, 'index'])->name('ithings-promos.index');
        Route::post('ithings-promos', [AdminIthingsPromoController::class, 'store'])->name('ithings-promos.store');
        Route::put('ithings-promos/{ithingsPromo}', [AdminIthingsPromoController::class, 'update'])->name('ithings-promos.update');
        Route::patch('ithings-promos/{ithingsPromo}/toggle', [AdminIthingsPromoController::class, 'toggle'])->name('ithings-promos.toggle');
        Route::delete('ithings-promos/{ithingsPromo}', [AdminIthingsPromoController::class, 'destroy'])->name('ithings-promos.destroy');
    });

// BPH Umum (Pantau Read-Only) & BPH Inti / Admin (Aksi Penuh) Plotting Routes
Route::middleware(['auth', 'can:manage-plotting'])
    ->prefix('dashboard/plotting')
    ->name('dashboard.plotting.')
    ->group(function (): void {
        Route::get('/', [BphPlottingController::class, 'index'])->name('index');

        Route::middleware('can:manage-plotting-actions')->group(function (): void {
            Route::put('window', [BphPlottingController::class, 'updateWindow'])->name('window.update');
            Route::put('prokers/{proker}/save-all', [BphPlottingController::class, 'saveProkerPlotting'])->name('prokers.save-all');
            Route::patch('prokers/{proker}/settings', [BphPlottingController::class, 'updateProkerSettings'])->name('prokers.settings');
            Route::put('prokers/{proker}/quotas', [BphPlottingController::class, 'updateQuotas'])->name('quotas.update');
            Route::post('prokers/{proker}/bph', [BphPlottingController::class, 'assignBphProker'])->name('bph.assign');
            Route::post('manual-assign', [BphPlottingController::class, 'manualAssign'])->name('manual-assign');
            Route::post('auto-fill/preview', [BphPlottingController::class, 'autoFillPreview'])->name('auto-fill.preview');
            Route::post('auto-fill', [BphPlottingController::class, 'autoFillCommit'])->name('auto-fill.commit');
            Route::patch('assignments/{prokerUser}', [BphPlottingController::class, 'updateAssignment'])->name('assignments.update');
            Route::patch('delegations/{user}', [BphPlottingController::class, 'updateDelegation'])->name('delegations.update');
            Route::post('finalize', [BphPlottingController::class, 'finalize'])->name('finalize');
            Route::post('reopen', [BphPlottingController::class, 'reopen'])->name('reopen');
            Route::post('reset', [BphPlottingController::class, 'reset'])->name('reset');
            Route::post('divisions', [BphPlottingController::class, 'storeDivision'])->name('divisions.store');
            Route::delete('divisions/{prokerDivision}', [BphPlottingController::class, 'destroyDivision'])->name('divisions.destroy');
        });
    });

// Tahap 3: Pipeline Approval Publikasi (Humas -> Medsos -> PDD -> Medfo -> Ketupel -> BPH Umum)
Route::middleware(['auth', 'role:admin,pengurus'])
    ->prefix('dashboard/publikasi-tiket')
    ->name('dashboard.publications.')
    ->group(function (): void {
        Route::get('/', [PublicationTicketController::class, 'index'])->name('index');
        Route::post('/', [PublicationTicketController::class, 'store'])
            ->middleware('throttle:20,1')
            ->name('store');
        Route::post('{ticket}/script', [PublicationTicketController::class, 'submitScript'])->name('submit-script');
        Route::post('{ticket}/design', [PublicationTicketController::class, 'submitDesign'])->name('submit-design');
        Route::post('{ticket}/submit-bph', [PublicationTicketController::class, 'submitToBph'])->name('submit-bph');
        Route::post('{ticket}/review', [PublicationTicketController::class, 'review'])->name('review');
        Route::post('{ticket}/rollback', [PublicationTicketController::class, 'rollbackApproval'])->name('rollback');
        Route::post('{ticket}/react', [PublicationTicketController::class, 'toggleReaction'])->name('react');
        Route::post('{ticket}/comment', [PublicationTicketController::class, 'comment'])->name('comment');
        Route::post('{ticket}/publish', [PublicationTicketController::class, 'publish'])->name('publish');
        Route::delete('{ticket}', [PublicationTicketController::class, 'destroy'])->name('destroy');
    });

Route::middleware(['auth', 'role:admin,pengurus'])
    ->prefix('dashboard/publikasi-timeline')
    ->name('dashboard.publications.timeline.')
    ->group(function (): void {
        Route::get('/', [PublicationScheduleController::class, 'index'])->name('index');
        Route::post('/', [PublicationScheduleController::class, 'store'])->name('store');
        Route::put('{schedule}', [PublicationScheduleController::class, 'update'])->name('update');
        Route::patch('{schedule}/review', [PublicationScheduleController::class, 'review'])->name('review');
        Route::delete('{schedule}', [PublicationScheduleController::class, 'destroy'])->name('destroy');
    });

// Akun Saya, Onboarding, Panduan & Pantauan Adopsi
Route::middleware(['auth'])
    ->prefix('dashboard')
    ->name('dashboard.')
    ->group(function (): void {
        Route::get('akun', [AccountController::class, 'show'])->name('account.show');
        Route::put('akun/profil', [AccountController::class, 'updateProfile'])->name('account.profile.update');
        Route::put('akun/password', [AccountController::class, 'updatePassword'])->name('account.password.update');
        Route::post('akun/password-setup-link', [AccountController::class, 'sendPasswordSetupLink'])
            ->middleware('throttle:3,1')
            ->name('account.password-setup-link');
        Route::post('akun/logout-other-devices', [AccountController::class, 'logoutOtherDevices'])
            ->middleware('throttle:5,1')
            ->name('account.logout-other-devices');
        Route::post('akun/reset-tour', [AccountController::class, 'resetTour'])->name('account.reset-tour');
        Route::get('akun/{user}', [AccountController::class, 'showMember'])->name('account.member');

        Route::get('onboarding', [OnboardingController::class, 'show'])->middleware('role:pengurus')->name('onboarding.show');
        Route::post('onboarding', [OnboardingController::class, 'complete'])->middleware('role:pengurus')->name('onboarding.complete');
        Route::post('onboarding/tour-complete', [OnboardingController::class, 'completeTour'])->name('onboarding.tour-complete');

        Route::get('panduan', [GuideController::class, 'index'])->middleware('role:admin,pengurus')->name('guide.index');
        Route::get('panduan/{slug}', [GuideController::class, 'show'])->middleware('role:admin,pengurus')->name('guide.show');
        Route::get('adopsi', [AdoptionMonitorController::class, 'index'])->middleware('role:admin,pengurus')->name('adoption.index');

        Route::get('notifikasi', [NotificationController::class, 'index'])->name('notifications.index');
        Route::get('notifikasi/{notification}/buka', [NotificationController::class, 'open'])->name('notifications.open');
        Route::post('notifikasi/baca-semua', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');
        Route::post('notifikasi/push/subscribe', [NotificationController::class, 'subscribePush'])->name('notifications.push.subscribe');
        Route::delete('notifikasi/push/unsubscribe', [NotificationController::class, 'unsubscribePush'])->name('notifications.push.unsubscribe');
        Route::post('notifikasi/push/test', [NotificationController::class, 'testPush'])
            ->middleware('throttle:5,1')
            ->name('notifications.push.test');

        // Bank Referensi Proker Lintas Periode (Read-Only)
        Route::get('arsip-proker', [ProkerArchiveController::class, 'bankIndex'])->middleware('role:admin,pengurus')->name('archives.bank.index');
        Route::get('arsip-proker/{proker}', [ProkerArchiveController::class, 'bankShow'])->middleware('role:admin,pengurus')->name('archives.bank.show');

        // Jadwal Rapat & Notulensi
        Route::get('rapat', [MeetingController::class, 'index'])->name('meetings.index');
        Route::post('rapat', [MeetingController::class, 'store'])->name('meetings.store');
        Route::patch('rapat/{meeting}/notulensi', [MeetingController::class, 'updateNotulensi'])->name('meetings.notulensi');
        Route::delete('rapat/{meeting}', [MeetingController::class, 'destroy'])->name('meetings.destroy');

        // Unduh / Pratinjau Privat Lampiran Jobdesk
        Route::get('prokers/{proker}/jobdesks/{jobdesk}/file', [PengurusJobdeskController::class, 'downloadFile'])
            ->name('prokers.jobdesks.file');
    });

// Pengurus Dashboard Routes
Route::middleware(['auth', 'role:pengurus'])
    ->prefix('dashboard/pengurus')
    ->name('dashboard.pengurus.')
    ->group(function (): void {
        Route::get('/', [PengurusDashboardController::class, 'index'])->name('index');
        Route::get('plotting', [PengurusPlottingController::class, 'index'])->name('plotting.index');
        Route::post('plotting/draft', [PengurusPlottingController::class, 'saveDraft'])
            ->middleware('throttle:30,1')
            ->name('plotting.draft');
        Route::post('plotting/submit', [PengurusPlottingController::class, 'submit'])
            ->middleware('throttle:20,1')
            ->name('plotting.submit');
        Route::post('plotting/{proker}/apply', [PengurusPlottingController::class, 'apply'])
            ->middleware('throttle:15,1')
            ->name('plotting.apply');
        Route::delete('plotting/{prokerUser}', [PengurusPlottingController::class, 'cancel'])->name('plotting.cancel');
        Route::get('prokers', [PengurusProkerController::class, 'index'])->name('prokers.index');
        Route::get('prokers/{proker}/edit', [PengurusProkerController::class, 'edit'])->name('prokers.edit');
        Route::put('prokers/{proker}', [PengurusProkerController::class, 'update'])->name('prokers.update');
        Route::put('prokers/{proker}/timeline', [PengurusProkerController::class, 'updateTimeline'])->name('prokers.timeline.update');
        Route::post('prokers/{proker}/committee', [PengurusProkerController::class, 'storeCommittee'])->name('prokers.committee.store');
        Route::post('prokers/{proker}/committee/bulk-external', [PengurusProkerController::class, 'bulkStoreExternalCommittee'])->name('prokers.committee.bulk-external');
        Route::patch('prokers/{proker}/committee/{prokerUser}', [PengurusProkerController::class, 'updateCommittee'])->name('prokers.committee.update');
        Route::delete('prokers/{proker}/committee/{prokerUser}', [PengurusProkerController::class, 'destroyCommittee'])->name('prokers.committee.destroy');
        Route::post('prokers/{proker}/jobdesks', [PengurusJobdeskController::class, 'store'])->name('prokers.jobdesks.store');
        Route::post('prokers/{proker}/jobdesks/bulk', [PengurusJobdeskController::class, 'bulkStore'])->name('prokers.jobdesks.bulk');
        Route::post('prokers/{proker}/jobdesks/import-preview', [PengurusJobdeskController::class, 'importPreview'])->name('prokers.jobdesks.import-preview');
        Route::post('prokers/{proker}/jobdesks/import-commit', [PengurusJobdeskController::class, 'importCommit'])->name('prokers.jobdesks.import-commit');
        Route::post('prokers/{proker}/jobdesks/transfer', [PengurusJobdeskController::class, 'transferFromPrevious'])->name('prokers.jobdesks.transfer');
        Route::post('prokers/{proker}/archives/core', [ProkerArchiveController::class, 'saveCoreSlots'])->name('prokers.archives.core');
        Route::post('prokers/{proker}/archives', [ProkerArchiveController::class, 'store'])->name('prokers.archives.store');
        Route::delete('prokers/{proker}/archives/{archive}', [ProkerArchiveController::class, 'destroy'])->name('prokers.archives.destroy');
        Route::patch('prokers/{proker}/jobdesks/{jobdesk}', [PengurusJobdeskController::class, 'update'])->name('prokers.jobdesks.update');
        Route::post('prokers/{proker}/jobdesks/{jobdesk}/submit', [PengurusJobdeskController::class, 'submit'])
            ->middleware('throttle:20,1')
            ->name('prokers.jobdesks.submit');
        Route::post('prokers/{proker}/jobdesks/{jobdesk}/review', [PengurusJobdeskController::class, 'review'])->name('prokers.jobdesks.review');
        Route::delete('prokers/{proker}/jobdesks/{jobdesk}', [PengurusJobdeskController::class, 'destroy'])->name('prokers.jobdesks.destroy');
    });

// Panitia Eksternal Portal Routes (Strictly Scoped per Assigned Active Proker)
Route::middleware(['auth', 'role:external'])
    ->prefix('dashboard/panitia')
    ->name('dashboard.external.')
    ->group(function (): void {
        Route::get('/', [ExternalDashboardController::class, 'index'])->name('index');
        Route::get('prokers', [ExternalProkerController::class, 'index'])->name('prokers.index');
        Route::get('prokers/{proker}', [ExternalProkerController::class, 'show'])->name('prokers.show');
        Route::post('prokers/{proker}/jobdesks/{jobdesk}/submit', [ExternalProkerController::class, 'submitJobdesk'])
            ->middleware('throttle:20,1')
            ->name('prokers.jobdesks.submit');
    });

// Frontpage Routes
Route::name('frontpage.')->group(function (): void {
    Route::get('/', [HomeController::class, 'homepage'])->name('homepage');
    Route::get('/tentang', [HomeController::class, 'about'])->name('about');

    Route::get('/pengurus', [PengurusController::class, 'index'])->name('pengurus');
    Route::get('/pengurus/filter', [PengurusController::class, 'filter'])
        ->middleware('throttle:60,1')
        ->name('pengurus.filter');

    Route::get('/proker', [ProkerController::class, 'index'])->name('proker');
    Route::get('/proker/{proker}', [ProkerController::class, 'show'])->name('proker.show');

    Route::get('/berita', [BeritaController::class, 'index'])->name('berita');
    Route::get('/berita/{slug}', [BeritaController::class, 'show'])->name('berita.show');

    Route::get('/ithings', [IthingsController::class, 'index'])->name('ithings.index');
    Route::get('/ithings/checkout', [IthingsController::class, 'checkout'])->name('ithings.checkout');
    Route::post('/ithings/promo/check', [IthingsController::class, 'checkPromo'])
        ->middleware('throttle:10,1')
        ->name('ithings.promo.check');
    Route::post('/ithings/checkout', [IthingsController::class, 'storeOrder'])
        ->middleware('throttle:10,1')
        ->name('ithings.checkout.store');
    Route::post('/ithings/checkout/preview', [IthingsController::class, 'checkoutPreview'])
        ->middleware('throttle:15,1')
        ->name('ithings.checkout.preview');
    Route::get('/ithings/pembayaran', [IthingsController::class, 'paymentPage'])
        ->name('ithings.payment');
    Route::post('/ithings/pembayaran/pesan', [IthingsController::class, 'placeDraftOrder'])
        ->middleware('throttle:10,1')
        ->name('ithings.payment.place');
    Route::post('/ithings/pembayaran/batal', [IthingsController::class, 'cancelDraftOrder'])
        ->middleware('throttle:15,1')
        ->name('ithings.payment.cancel');
    Route::get('/ithings/pesanan/{orderCode}', [IthingsController::class, 'orderSuccess'])
        ->middleware('throttle:15,1')
        ->name('ithings.order.success');
    Route::post('/ithings/pesanan/{orderCode}/konfirmasi', [IthingsController::class, 'confirmOrder'])
        ->middleware('throttle:10,1')
        ->name('ithings.order.confirm');
    Route::post('/ithings/pesanan/{orderCode}/batal', [IthingsController::class, 'cancelOrder'])
        ->middleware('throttle:10,1')
        ->name('ithings.order.cancel');
    Route::get('/ithings/lacak', [IthingsController::class, 'track'])->name('ithings.track');
    Route::post('/ithings/lacak', [IthingsController::class, 'trackLookup'])
        ->middleware('throttle:15,1')
        ->name('ithings.track.lookup');
    Route::post('/ithings/lacak/{orderCode}/bukti-bayar', [IthingsController::class, 'uploadPaymentProof'])
        ->middleware('throttle:10,1')
        ->name('ithings.track.payment-proof');
    Route::get('/ithings/wilayah/provinces', [IndonesiaRegionController::class, 'provinces'])
        ->middleware('throttle:60,1')
        ->name('ithings.regions.provinces');
    Route::get('/ithings/wilayah/regencies/{provinceId}', [IndonesiaRegionController::class, 'regencies'])
        ->middleware('throttle:60,1')
        ->name('ithings.regions.regencies');
    Route::get('/ithings/wilayah/districts/{regencyId}', [IndonesiaRegionController::class, 'districts'])
        ->middleware('throttle:60,1')
        ->name('ithings.regions.districts');
    Route::get('/ithings/wilayah/villages/{districtId}', [IndonesiaRegionController::class, 'villages'])
        ->middleware('throttle:60,1')
        ->name('ithings.regions.villages');
    Route::get('/ithings/wilayah/postal-codes', [IndonesiaRegionController::class, 'postalCodes'])
        ->middleware('throttle:60,1')
        ->name('ithings.regions.postal-codes');
    Route::get('/ithings/{slug}', [IthingsController::class, 'show'])->name('ithings.show');

    Route::get('/nim-checker', [NimCheckerController::class, 'index'])
        ->middleware('throttle:60,1')
        ->name('nim-checker');

    Route::get('/pemilu/info', [PemiluController::class, 'info'])->name('pemilu.info');
    Route::get('/pemilu/kiosk', fn () => redirect()->route('dashboard.admin.elections.kiosk.index'))
        ->middleware(['auth', 'can:manage-pemilu'])
        ->name('pemilu.kiosk');

    // Isolated Standalone Booth Routes (token-authenticated, zero dashboard session exposure)
    Route::get('/pemilu/bilik/{token}', [AdminPemiluKioskController::class, 'showByToken'])
        ->where('token', '[A-Za-z0-9]{24,64}')
        ->name('pemilu.bilik.show');
    Route::post('/pemilu/bilik/{token}/heartbeat', [AdminPemiluKioskController::class, 'heartbeatByToken'])
        ->where('token', '[A-Za-z0-9]{24,64}')
        ->middleware('throttle:60,1,kiosk-heartbeat')
        ->name('pemilu.bilik.heartbeat');
    Route::post('/pemilu/bilik/{token}/vote', [AdminPemiluKioskController::class, 'submitVoteByToken'])
        ->where('token', '[A-Za-z0-9]{24,64}')
        ->middleware('throttle:30,1,kiosk-vote')
        ->name('pemilu.bilik.vote');
    Route::post('/pemilu/bilik/{token}/verify-pin', [AdminPemiluKioskController::class, 'verifyExitPinByToken'])
        ->where('token', '[A-Za-z0-9]{24,64}')
        ->middleware('throttle:5,1,kiosk-verify-pin')
        ->name('pemilu.bilik.verify-pin');
    Route::post('/pemilu/bilik/{token}/tamper', [AdminPemiluKioskController::class, 'reportTamperByToken'])
        ->where('token', '[A-Za-z0-9]{24,64}')
        ->middleware('throttle:30,1,kiosk-tamper')
        ->name('pemilu.bilik.tamper');

    Route::middleware('voting.period')->group(function (): void {
        Route::get('/pemilu', [PemiluController::class, 'index'])->name('pemilu');
        Route::get('/pemilu/vote', [PemiluController::class, 'voteForm'])->name('pemilu.vote');
        Route::post('/pemilu/vote/submit', [PemiluController::class, 'submitVote'])
            ->middleware('throttle:10,1')
            ->name('pemilu.submitVote');
    });

    Route::get('/s/{code}', ShortUrlRedirectController::class)
        ->where('code', '[A-Za-z0-9_-]+(?:/[A-Za-z0-9_-]+)*')
        ->middleware('throttle:90,1')
        ->name('short-url.redirect');

    Route::get('/f/{slug}', [PublicFormController::class, 'show'])->name('forms.show');
    Route::post('/f/{slug}', [PublicFormController::class, 'submit'])
        ->middleware('throttle:10,1')
        ->name('forms.submit');

    Route::get('/sertifikat', [FrontpageCertificateController::class, 'index'])
        ->middleware('throttle:60,1')
        ->name('certificates.index');
    Route::get('/sertifikat/unduh/{token}', [FrontpageCertificateController::class, 'download'])->name('certificates.download');
    Route::post('/sertifikat/{certificate:public_token}/send-email', [FrontpageCertificateController::class, 'sendEmail'])
        ->middleware('throttle:5,1')
        ->name('certificates.send-email');

    // Custom path shortlinks without /s/ prefix (e.g. /oprec/namalink)
    Route::get('/{code}', ShortUrlRedirectController::class)
        ->where('code', '[A-Za-z0-9_-]+(?:/[A-Za-z0-9_-]+)*')
        ->middleware('throttle:90,1')
        ->name('short-url.custom');
});
