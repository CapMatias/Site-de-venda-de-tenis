<?php

use App\Http\Controllers\Admin\AuditController;
use App\Http\Controllers\Admin\CatalogTaxonomyController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\MarketingController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\PageController;
use App\Http\Controllers\Admin\ProductColorController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\ProductCsvController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\ReturnController;
use App\Http\Controllers\Admin\ReviewController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\StockController;
use App\Http\Controllers\Admin\TeamController;
use App\Http\Controllers\Admin\TwoFactorController;
use Illuminate\Support\Facades\Route;

/*
| Painel do lojista (docs/06). Every route: auth + active staff + 2FA (EnsureStaff),
| then the permission of the matrix. The Vue menu only hides links.
*/

Route::prefix('admin')->name('admin.')->middleware(['auth', 'staff:setup'])->group(function () {
    Route::get('/2fa/configurar', [TwoFactorController::class, 'setup'])->name('2fa.setup');
    Route::post('/2fa/configurar', [TwoFactorController::class, 'confirm'])->middleware('throttle:10,1')->name('2fa.confirm');
    Route::get('/2fa', [TwoFactorController::class, 'challenge'])->name('2fa.challenge');
    Route::post('/2fa', [TwoFactorController::class, 'verify'])->middleware('throttle:5,1')->name('2fa.verify');
});

Route::prefix('admin')->name('admin.')->middleware(['auth', 'staff'])->group(function () {
    Route::get('/', DashboardController::class)->name('dashboard');

    Route::middleware('permission:users.manage')->group(function () {
        Route::get('/equipe', [TeamController::class, 'index'])->name('team.index');
        Route::post('/equipe', [TeamController::class, 'invite'])->middleware('throttle:20,1')->name('team.invite');
        Route::patch('/equipe/{member}', [TeamController::class, 'update'])->name('team.update');
        Route::delete('/equipe/{member}', [TeamController::class, 'remove'])->name('team.remove');
        Route::post('/perfis', [TeamController::class, 'storeRole'])->name('roles.store');
        Route::put('/perfis/{role}', [TeamController::class, 'updateRole'])->name('roles.update');
        Route::delete('/perfis/{role}', [TeamController::class, 'destroyRole'])->name('roles.destroy');
    });

    Route::get('/auditoria', AuditController::class)->middleware('permission:audit.view')->name('audit');

    // Catálogo
    Route::get('/produtos', [ProductController::class, 'index'])->middleware('permission:products.view')->name('products.index');
    Route::middleware('permission:products.manage')->group(function () {
        Route::get('/produtos/novo', [ProductController::class, 'create'])->name('products.create');
        Route::post('/produtos', [ProductController::class, 'store'])->name('products.store');
        Route::get('/produtos/exportar', [ProductCsvController::class, 'export'])->name('products.export');
        Route::post('/produtos/importar', [ProductCsvController::class, 'import'])->name('products.import');
        Route::post('/produtos/lote', [ProductController::class, 'bulk'])->name('products.bulk');
        Route::get('/produtos/{product:id}', [ProductController::class, 'edit'])->name('products.edit');
        Route::put('/produtos/{product:id}', [ProductController::class, 'update'])->name('products.update');
        Route::post('/produtos/{product:id}/duplicar', [ProductController::class, 'duplicate'])->name('products.duplicate');
        Route::post('/produtos/{product:id}/cores', [ProductColorController::class, 'store'])->name('colors.store');
        Route::put('/cores/{color}', [ProductColorController::class, 'update'])->name('colors.update');
        Route::delete('/cores/{color}', [ProductColorController::class, 'destroy'])->name('colors.destroy');
        Route::post('/cores/{color}/fotos', [ProductColorController::class, 'uploadImages'])->name('colors.images');
        Route::post('/cores/{color}/grade', [ProductColorController::class, 'generateGrid'])->name('colors.grid.generate');
        Route::put('/cores/{color}/grade', [ProductColorController::class, 'saveGrid'])->name('colors.grid.save');
        Route::put('/fotos/{image}', [ProductColorController::class, 'updateImage'])->name('images.update');
        Route::delete('/fotos/{image}', [ProductColorController::class, 'destroyImage'])->name('images.destroy');

        Route::get('/catalogo', [CatalogTaxonomyController::class, 'index'])->name('taxonomy');
        Route::post('/marcas', [CatalogTaxonomyController::class, 'saveBrand'])->name('brands.store');
        Route::put('/marcas/{brand:id}', [CatalogTaxonomyController::class, 'saveBrand'])->name('brands.update');
        Route::delete('/marcas/{brand:id}', [CatalogTaxonomyController::class, 'destroyBrand'])->name('brands.destroy');
        Route::post('/categorias', [CatalogTaxonomyController::class, 'saveCategory'])->name('categories.store');
        Route::put('/categorias/{category:id}', [CatalogTaxonomyController::class, 'saveCategory'])->name('categories.update');
        Route::delete('/categorias/{category:id}', [CatalogTaxonomyController::class, 'destroyCategory'])->name('categories.destroy');
    });

    // Estoque
    Route::middleware('permission:stock.manage')->group(function () {
        Route::get('/estoque', [StockController::class, 'index'])->name('stock.index');
        Route::post('/estoque/{variant}', [StockController::class, 'adjust'])->name('stock.adjust');
        Route::get('/estoque/{variant}/historico', [StockController::class, 'history'])->name('stock.history');
    });

    // Pedidos
    Route::middleware('permission:orders.fulfill')->group(function () {
        Route::get('/pedidos/separacao', [OrderController::class, 'pickList'])->name('orders.picklist');
        Route::post('/pedidos/etiquetas', [OrderController::class, 'printLabels'])->name('orders.labels');
        Route::post('/pedidos/{order:id}/separar', [OrderController::class, 'prepare'])->name('orders.prepare');
        Route::post('/pedidos/{order:id}/etiqueta', [OrderController::class, 'label'])->middleware('throttle:20,1')->name('orders.label');
        Route::post('/pedidos/{order:id}/rastreio', [OrderController::class, 'tracking'])->name('orders.tracking');
        Route::post('/pedidos/{order:id}/entregue', [OrderController::class, 'delivered'])->name('orders.delivered');
        Route::post('/pedidos/{order:id}/nota-fiscal', [OrderController::class, 'invoice'])->name('orders.invoice');
    });
    Route::middleware('permission:orders.view')->group(function () {
        Route::get('/pedidos', [OrderController::class, 'index'])->name('orders.index');
        Route::get('/pedidos/{order:id}', [OrderController::class, 'show'])->name('orders.show');
        Route::get('/pedidos/{order:id}/nota-fiscal', [OrderController::class, 'invoiceFile'])->name('orders.invoice.file');
        Route::post('/pedidos/{order:id}/email', [OrderController::class, 'resend'])->middleware('throttle:10,1')->name('orders.resend');
        Route::post('/pedidos/{order:id}/nota', [OrderController::class, 'note'])->name('orders.note');
    });
    Route::post('/pedidos/{order:id}/cancelar', [OrderController::class, 'cancel'])->middleware('permission:orders.cancel')->name('orders.cancel');
    Route::post('/pedidos/{order:id}/estorno', [OrderController::class, 'refund'])->middleware(['permission:orders.refund', 'throttle:10,1'])->name('orders.refund');

    // Trocas e devoluções
    Route::get('/trocas', [ReturnController::class, 'index'])->middleware('permission:returns.approve|returns.receive')->name('returns.index');
    Route::middleware('permission:returns.approve')->group(function () {
        Route::post('/trocas/{return}/aprovar', [ReturnController::class, 'approve'])->name('returns.approve');
        Route::post('/trocas/{return}/recusar', [ReturnController::class, 'reject'])->name('returns.reject');
        Route::post('/trocas/{return}/etiqueta', [ReturnController::class, 'reissue'])->middleware('throttle:10,1')->name('returns.reissue');
        Route::post('/trocas/{return}/concluir', [ReturnController::class, 'resolve'])->name('returns.resolve');
    });
    Route::post('/trocas/{return}/receber', [ReturnController::class, 'receive'])->middleware('permission:returns.receive')->name('returns.receive');

    // Clientes
    Route::middleware('permission:customers.view')->group(function () {
        Route::get('/clientes', [CustomerController::class, 'index'])->name('customers.index');
        Route::get('/clientes/{customer}', [CustomerController::class, 'show'])->name('customers.show');
    });
    Route::middleware('permission:customers.export_delete')->group(function () {
        Route::get('/clientes/{customer}/exportar', [CustomerController::class, 'export'])->name('customers.export');
        Route::post('/clientes/{customer}/anonimizar', [CustomerController::class, 'anonymize'])->name('customers.anonymize');
    });

    // Marketing
    Route::middleware('permission:marketing.manage')->group(function () {
        Route::get('/marketing', [MarketingController::class, 'index'])->name('marketing');
        Route::post('/cupons', [MarketingController::class, 'storeCoupon'])->name('coupons.store');
        Route::put('/cupons/{coupon}', [MarketingController::class, 'updateCoupon'])->name('coupons.update');
        Route::delete('/cupons/{coupon}', [MarketingController::class, 'destroyCoupon'])->name('coupons.destroy');
        Route::post('/promocoes', [MarketingController::class, 'storePromotion'])->name('promotions.store');
        Route::post('/promocoes/{promotion}/encerrar', [MarketingController::class, 'endPromotion'])->name('promotions.end');
        Route::post('/banners', [MarketingController::class, 'saveBanner'])->name('banners.store');
        Route::post('/banners/{banner}', [MarketingController::class, 'saveBanner'])->name('banners.update'); // POST: multipart upload
        Route::delete('/banners/{banner}', [MarketingController::class, 'destroyBanner'])->name('banners.destroy');
        Route::put('/home', [MarketingController::class, 'saveHome'])->name('home');
    });

    // Avaliações
    Route::middleware('permission:reviews.moderate')->group(function () {
        Route::get('/avaliacoes', [ReviewController::class, 'index'])->name('reviews.index');
        Route::post('/avaliacoes/{review}', [ReviewController::class, 'moderate'])->name('reviews.moderate');
    });

    // Relatórios
    Route::middleware('permission:reports.view')->group(function () {
        Route::get('/relatorios', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/relatorios/{report}', [ReportController::class, 'export'])->middleware('throttle:30,1')->name('reports.export');
    });

    // Configurações
    Route::middleware('permission:settings.manage')->group(function () {
        Route::get('/configuracoes', [SettingsController::class, 'edit'])->name('settings.edit');
        Route::put('/configuracoes', [SettingsController::class, 'update'])->name('settings.update');
        Route::get('/paginas/{page:slug?}', [PageController::class, 'edit'])->name('pages.edit');
        Route::put('/paginas/{page:slug}', [PageController::class, 'update'])->name('pages.update');
    });
});
