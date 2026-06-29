<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_reference')->unique(); // e.g., INV-20260524-XXXX
            $table->foreignId('user_id')->nullable()->constrained(); // Kasir yang melayani (null jika self-order)
            $table->foreignId('table_id')->nullable()->constrained(); // Null jika takeaway
            $table->enum('order_type', ['dine_in', 'takeaway'])->default('dine_in');
            $table->enum('order_method', ['cashier', 'self_order'])->default('cashier');
            $table->decimal('total_price', 12, 2);
            $table->enum('payment_method', ['cash', 'xendit_qris']);
            $table->enum('payment_status', ['pending', 'paid', 'failed', 'expired'])->default('pending');
            $table->string('xendit_external_id')->nullable(); // ID Transaksi untuk callback Xendit
            $table->string('xendit_qr_url')->nullable(); // URL QRIS dari Xendit jika self-order
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
