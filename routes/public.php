<?php

use App\Http\Controllers\McpController;
use App\Http\Controllers\SeoController;
use Illuminate\Support\Facades\Route;

// For crawlers and AI agents. Outside the web group: no session, cookies or CSRF.
Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('seo.sitemap');
Route::get('/llms.txt', [SeoController::class, 'llms'])->name('seo.llms');

Route::middleware('throttle:60,1')->group(function () {
    Route::post('/mcp', [McpController::class, 'handle'])->name('mcp');
    Route::get('/mcp/server-card', [McpController::class, 'serverCard'])->name('mcp.server-card');
    Route::get('/.well-known/ai-catalog.json', [McpController::class, 'catalog'])->name('mcp.catalog');
});
