<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Alvo da FK composta de order_coupons. id já é PK; o par é o que o PostgreSQL exige.
        Schema::table('orders', function (Blueprint $table) {
            $table->unique(['tenant_id', 'id'], 'orders_tenant_id_id_unique');
        });

        Schema::create('coupons', function (Blueprint $table) {
            $table->uuid('id')->primary();

            // Catálogo da loja: some com o tenant, como produto e categoria.
            $table->foreignUuid('tenant_id')->index()->constrained('tenants')->cascadeOnDelete();

            // Maiúsculas: `verao` e `VERAO` são o mesmo cupom. O CHECK recusa o resto.
            $table->string('code', 32);
            $table->string('description', 200)->nullable();
            $table->string('status')->default('draft');
            $table->string('discount_type');
            $table->integer('percent_bps')->nullable();
            $table->unsignedBigInteger('amount_cents')->nullable();
            $table->boolean('free_shipping')->default(false);
            // Dia de calendário, como orders.scheduled_on. Sem hora.
            $table->date('expires_on')->nullable();
            $table->unsignedBigInteger('minimum_subtotal_cents')->nullable();
            $table->unsignedBigInteger('maximum_subtotal_cents')->nullable();
            $table->boolean('individual_use')->default(false);
            $table->boolean('exclude_sale_items')->default(false);
            $table->jsonb('phones')->default(DB::raw("'[]'::jsonb"));
            $table->integer('usage_limit')->nullable();
            $table->integer('usage_limit_per_customer')->nullable();
            $table->timestamps();

            // Alvo das FKs compostas dos pivôs e de order_coupons.
            $table->unique(['tenant_id', 'id']);
            $table->unique(['tenant_id', 'code']);
        });

        DB::statement(<<<'SQL'
            ALTER TABLE coupons ADD CONSTRAINT coupons_code_format
                CHECK (code ~ '^[A-Z0-9]{1,32}$')
        SQL);
        DB::statement("ALTER TABLE coupons ADD CONSTRAINT coupons_status_valid CHECK (status IN ('draft', 'published'))");
        DB::statement("ALTER TABLE coupons ADD CONSTRAINT coupons_discount_type_valid CHECK (discount_type IN ('percent', 'fixed'))");
        DB::statement('ALTER TABLE coupons ADD CONSTRAINT coupons_percent_bps_range CHECK (percent_bps IS NULL OR percent_bps BETWEEN 1 AND 10000)');
        DB::statement('ALTER TABLE coupons ADD CONSTRAINT coupons_amount_cents_positive CHECK (amount_cents IS NULL OR amount_cents > 0)');

        foreach (['minimum_subtotal_cents', 'maximum_subtotal_cents'] as $column) {
            DB::statement("ALTER TABLE coupons ADD CONSTRAINT coupons_{$column}_nonnegative CHECK ({$column} IS NULL OR {$column} >= 0)");
        }

        DB::statement('ALTER TABLE coupons ADD CONSTRAINT coupons_subtotal_bounds CHECK (minimum_subtotal_cents IS NULL OR maximum_subtotal_cents IS NULL OR minimum_subtotal_cents <= maximum_subtotal_cents)');

        // Porcentagem tem percent_bps e amount_cents nulo; fixo é o inverso.
        // Frete grátis sozinho (pode acompanhar o tipo escolhido) tem os dois nulos.
        DB::statement(<<<'SQL'
            ALTER TABLE coupons ADD CONSTRAINT coupons_discount_shape CHECK (
                (discount_type = 'percent' AND percent_bps IS NOT NULL AND amount_cents IS NULL)
                OR (discount_type = 'fixed' AND amount_cents IS NOT NULL AND percent_bps IS NULL)
                OR (free_shipping AND percent_bps IS NULL AND amount_cents IS NULL)
            )
        SQL);

        foreach (['usage_limit', 'usage_limit_per_customer'] as $column) {
            DB::statement("ALTER TABLE coupons ADD CONSTRAINT coupons_{$column}_min CHECK ({$column} IS NULL OR {$column} >= 1)");
        }

        Schema::create('coupon_product', function (Blueprint $table) {
            // FKs compostas (tenant_id, X_id) -> X (tenant_id, id), como category_product.
            // A linha só existe se cupom e produto são do tenant_id gravado aqui.
            $table->foreignUuid('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->uuid('coupon_id');
            $table->uuid('product_id');

            $table->primary(['tenant_id', 'coupon_id', 'product_id']);

            $table->index('coupon_id');
            $table->index('product_id');

            $table->foreign(['tenant_id', 'coupon_id'])
                ->references(['tenant_id', 'id'])->on('coupons')->cascadeOnDelete();
            $table->foreign(['tenant_id', 'product_id'])
                ->references(['tenant_id', 'id'])->on('products')->cascadeOnDelete();
        });

        Schema::create('coupon_category', function (Blueprint $table) {
            $table->foreignUuid('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->uuid('coupon_id');
            $table->uuid('category_id');

            $table->primary(['tenant_id', 'coupon_id', 'category_id']);

            $table->index('coupon_id');
            $table->index('category_id');

            $table->foreign(['tenant_id', 'coupon_id'])
                ->references(['tenant_id', 'id'])->on('coupons')->cascadeOnDelete();
            $table->foreign(['tenant_id', 'category_id'])
                ->references(['tenant_id', 'id'])->on('categories')->cascadeOnDelete();
        });

        Schema::create('order_coupons', function (Blueprint $table) {
            $table->uuid('id')->primary();

            // Documento do pedido: não some com o tenant por acidente (como order_items).
            $table->foreignUuid('tenant_id')->index()->constrained('tenants')->restrictOnDelete();
            $table->uuid('order_id');
            $table->uuid('coupon_id')->nullable();
            $table->string('code', 32);
            $table->unsignedBigInteger('discount_cents')->default(0);
            $table->boolean('free_shipping')->default(false);
            $table->string('customer_phone')->nullable();
            $table->integer('position')->default(0);
            $table->timestamps();

            $table->index(['tenant_id', 'order_id']);
            $table->index('coupon_id');

            // Some com o pedido, como o item. Pedido de outra loja não entra.
            $table->foreign(['tenant_id', 'order_id'])
                ->references(['tenant_id', 'id'])->on('orders')->cascadeOnDelete();

            // nullOnDelete só em coupon_id. SET NULL sem a lista também anularia tenant_id.
            $table->foreign(['tenant_id', 'coupon_id'])
                ->references(['tenant_id', 'id'])->on('coupons')
                ->onDelete('set null (coupon_id)');
        });

        DB::statement('ALTER TABLE order_coupons ADD CONSTRAINT order_coupons_discount_cents_nonnegative CHECK (discount_cents >= 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('order_coupons');
        Schema::dropIfExists('coupon_product');
        Schema::dropIfExists('coupon_category');
        Schema::dropIfExists('coupons');

        Schema::table('orders', function (Blueprint $table) {
            $table->dropUnique('orders_tenant_id_id_unique');
        });
    }
};
