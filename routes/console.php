<?php

use App\Actions\Admin\ApplyPromotions;
use App\Actions\AfterSales\NotifyStockAlerts;
use App\Actions\AfterSales\SendAbandonedCartEmails;
use App\Actions\AfterSales\SendPaymentReminders;
use App\Actions\AfterSales\SendReviewInvites;
use App\Actions\AfterSales\TrackShipments;
use App\Actions\Checkout\ExpireStaleOrders;
use App\Actions\Checkout\ReconcilePayments;
use App\Models\User;
use App\Support\AdminPermissions;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// docs/04 "Expiração e conciliação"
Schedule::call(fn () => app(ExpireStaleOrders::class)())->everyTenMinutes()->name('orders:expire')->withoutOverlapping();
Schedule::call(fn () => app(ReconcilePayments::class)())->dailyAt('03:00')->name('payments:reconcile')->withoutOverlapping();

// docs/05 §5.3 and §5.7
Schedule::call(fn () => app(TrackShipments::class)())->everySixHours()->name('shipments:track')->withoutOverlapping();
Schedule::call(fn () => app(SendPaymentReminders::class)())->everyFiveMinutes()->name('payments:remind')->withoutOverlapping();
Schedule::call(fn () => app(NotifyStockAlerts::class)())->everyTenMinutes()->name('stock-alerts:notify')->withoutOverlapping();
Schedule::call(fn () => app(SendAbandonedCartEmails::class)())->everyFifteenMinutes()->name('carts:abandoned')->withoutOverlapping();
Schedule::call(fn () => app(SendReviewInvites::class)())->dailyAt('10:00')->name('reviews:invite')->withoutOverlapping();
Schedule::call(fn () => app(ApplyPromotions::class)())->everyMinute()->name('promotions:apply')->withoutOverlapping();

// First admin: register on the site, then promote. 2FA setup is required on the first /admin visit.
Artisan::command('admin:promote {email}', function (string $email) {
    (new RolesSeeder)->run();
    $user = User::query()->where('email', $email)->firstOrFail();
    $user->forceFill(['is_staff' => true, 'deactivated_at' => null])->save();
    $user->syncRoles([AdminPermissions::ADMIN_ROLE]);
    $this->info("{$user->email} agora é Administrador. Acesse /admin para configurar o 2FA.");
})->purpose('Turn an existing user into an Administrador');
