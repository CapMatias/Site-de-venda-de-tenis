<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('number', 20)->unique();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('status', 30)->index();
            $table->json('shipping_address'); // snapshot
            $table->string('shipping_service', 10);
            $table->unsignedInteger('shipping_cents');
            $table->unsignedSmallInteger('shipping_days');
            $table->boolean('shipping_fallback')->default(false);
            $table->unsignedInteger('subtotal_cents');
            $table->unsignedInteger('discount_cents')->default(0);
            $table->unsignedInteger('pix_discount_cents')->default(0);
            $table->unsignedInteger('total_cents');
            $table->string('coupon_code', 40)->nullable();
            $table->string('tracking_code', 40)->nullable()->index();
            $table->string('label_url')->nullable();
            $table->string('invoice_number', 20)->nullable();
            $table->string('invoice_key', 44)->nullable();
            $table->string('invoice_url')->nullable();
            $table->string('invoice_status', 20)->nullable();
            $table->ipAddress('customer_ip')->nullable();
            $table->timestamps();
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('variant_id')->nullable()->constrained()->nullOnDelete();
            $table->string('product_name');
            $table->string('color_name', 60);
            $table->string('size', 5);
            $table->string('sku', 40);
            $table->string('image_path')->nullable();
            $table->unsignedInteger('unit_cents');
            $table->unsignedSmallInteger('quantity');
            $table->timestamps();
        });

        Schema::create('order_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('status', 30);
            $table->string('note')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('visible_to_customer')->default(true);
            $table->timestamps();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('provider', 30);
            $table->string('provider_id')->nullable()->unique();
            $table->string('method', 20);
            $table->string('status', 20)->index();
            $table->unsignedInteger('amount_cents');
            $table->unsignedTinyInteger('installments')->default(1);
            $table->string('card_brand', 20)->nullable();
            $table->char('card_last4', 4)->nullable();
            $table->text('pix_qr_code')->nullable();
            $table->longText('pix_qr_base64')->nullable();
            $table->string('boleto_url')->nullable();
            $table->string('boleto_barcode', 60)->nullable();
            $table->timestamp('expires_at')->nullable()->index();
            $table->json('raw_response')->nullable();
            $table->timestamps();
        });

        Schema::create('refunds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('amount_cents');
            $table->string('provider_refund_id')->nullable();
            $table->string('reason')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('webhook_events', function (Blueprint $table) {
            $table->id();
            $table->string('provider', 30);
            $table->string('external_id');
            $table->string('type', 60);
            $table->json('payload');
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();

            $table->unique(['provider', 'external_id', 'type']); // idempotency
        });

        Schema::create('tracking_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('status', 60);
            $table->string('description')->nullable();
            $table->string('location')->nullable();
            $table->timestamp('happened_at');
            $table->timestamps();
        });

        Schema::create('coupon_redemptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('coupon_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['coupon_redemptions', 'tracking_events', 'webhook_events', 'refunds', 'payments', 'order_events', 'order_items', 'orders'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
