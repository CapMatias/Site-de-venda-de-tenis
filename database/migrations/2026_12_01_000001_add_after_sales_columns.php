<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('shipping_label_id', 64)->nullable()->after('label_url'); // carrier label id (Melhor Envio tracks by it)
            $table->timestamp('delivered_at')->nullable()->after('customer_ip');
            $table->timestamp('review_invited_at')->nullable()->after('delivered_at');
        });
        Schema::table('payments', function (Blueprint $table) {
            $table->timestamp('reminded_at')->nullable()->after('expires_at');
        });
        Schema::table('carts', function (Blueprint $table) {
            $table->unsignedTinyInteger('abandoned_emails')->default(0)->after('abandoned_notified_at');
        });
        Schema::table('return_requests', function (Blueprint $table) {
            $table->string('motive', 20)->default('exchange')->after('status');
            $table->string('reverse_label_id', 64)->nullable()->after('reverse_code');
        });
    }

    public function down(): void
    {
        Schema::table('orders', fn (Blueprint $table) => $table->dropColumn(['shipping_label_id', 'delivered_at', 'review_invited_at']));
        Schema::table('payments', fn (Blueprint $table) => $table->dropColumn('reminded_at'));
        Schema::table('carts', fn (Blueprint $table) => $table->dropColumn('abandoned_emails'));
        Schema::table('return_requests', fn (Blueprint $table) => $table->dropColumn(['motive', 'reverse_label_id']));
    }
};
