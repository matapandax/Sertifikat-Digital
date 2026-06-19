<?php

use App\Http\Controllers\CertificateDashboardController;
use App\Http\Controllers\CertificateDesignController;
use App\Http\Controllers\CredentialActionController;
use App\Http\Controllers\CreditController;
use App\Http\Controllers\IntegrationController;
use App\Http\Controllers\PlatformPageController;
use Illuminate\Support\Facades\Route;

Route::get('/', CertificateDashboardController::class)->name('credentials.index');
Route::get('/groups', [PlatformPageController::class, 'groups'])->name('groups.index');
Route::get('/designs', [CertificateDesignController::class, 'index'])->name('designs.index');
Route::get('/designs/create', [CertificateDesignController::class, 'create'])->name('designs.create');
Route::get('/designs/editor', [CertificateDesignController::class, 'editor'])->name('designs.editor');
Route::get('/designs/{certificateDesign}/editor', [CertificateDesignController::class, 'edit'])->name('designs.edit');
Route::post('/designs', [CertificateDesignController::class, 'store'])->name('designs.store');
Route::put('/designs/{certificateDesign}', [CertificateDesignController::class, 'update'])->name('designs.update');
Route::delete('/designs/{certificateDesign}', [CertificateDesignController::class, 'destroy'])->name('designs.destroy');
Route::get('/collections', [PlatformPageController::class, 'collections'])->name('collections.index');
Route::get('/pathways', [PlatformPageController::class, 'pathways'])->name('pathways.index');
Route::get('/emails', [PlatformPageController::class, 'emails'])->name('emails.index');
Route::get('/analytics', [PlatformPageController::class, 'analytics'])->name('analytics.index');
Route::post('/credits/topup', [CreditController::class, 'store'])->name('credits.topup');
Route::get('/integrations', [IntegrationController::class, 'index'])->name('integrations.index');
Route::put('/integrations/{integration}', [IntegrationController::class, 'update'])->name('integrations.update');
Route::post('/integrations/{integration}/test', [IntegrationController::class, 'test'])->name('integrations.test');
Route::get('/credentials/create', [CredentialActionController::class, 'create'])->name('credentials.create');
Route::get('/credentials/export', [CredentialActionController::class, 'export'])->name('credentials.export');
Route::get('/credentials/template', [CredentialActionController::class, 'template'])->name('credentials.template');
Route::get('/verify/{verificationKey}', [CredentialActionController::class, 'verify'])->name('credentials.verify');
Route::get('/credentials/verify/{blockHash}', [CredentialActionController::class, 'verifyBlockchain'])->name('credentials.verify.blockchain');
Route::post('/credentials/bulk', [CredentialActionController::class, 'bulk'])->name('credentials.bulk');
Route::post('/credentials/import', [CredentialActionController::class, 'import'])->name('credentials.import');
Route::get('/credentials/{credential}', [CredentialActionController::class, 'show'])->name('credentials.show');
