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
        Schema::create('listings', function (Blueprint $table) {
            $table->id();
            $table->string('uuid')->unique();
            $table->string('ref_number');
            $table->string('old_crm_id', 50)->nullable();
            $table->string('old_crm_ref_number', 50)->nullable();
            $table->string('title', 255)->nullable();
            $table->string('title_ar', 255)->nullable();
            $table->text('description')->nullable();
            $table->text('description_ar')->nullable();
            $table->enum('purpose', ['Rent', 'Sale'])->nullable();
            $table->string('unit_number', 100)->nullable();
            $table->string('title_deed_number', 100)->nullable();
            $table->double('plot_size')->nullable();
            $table->double('built_size')->nullable();
            $table->enum('size_unit', ['Sqft', 'Sqm'])->nullable();
            $table->bigInteger('price')->nullable();
            $table->enum('price_frequency', ['Yearly', 'Monthly', 'Weekly', 'Daily'])->nullable();
            $table->boolean('hide_price')->default(false);
            $table->boolean('changes_pending')->default(false);
            $table->integer('service_charges')->nullable();
            $table->enum('payment_method', ['Cash', 'Installments', 'Cash, Installments'])->nullable();
            $table->bigInteger('down_payment_price')->nullable();
            $table->integer('cheques')->nullable();
            $table->enum('completion_status', ['Ready Primary', 'Ready Secondary', 'Off-Plan Primary', 'Off-Plan Secondary'])->nullable();
            $table->integer('built_year')->nullable();
            $table->integer('floor_number')->nullable();
            $table->integer('building_stories')->nullable();
            $table->integer('parkings')->nullable();
            $table->enum('furnished', ['Furnished', 'Semi-Furnished', 'Unfurnished'])->nullable();
            $table->enum('status', ['Archived', 'Refused', 'Draft', 'Pending', 'Published', 'Unpublished', 'Unpublished Pending'])->nullable();
            $table->enum('state', ['Live', 'Pocket', 'Developer'])->nullable();
            $table->string('view_360_url', 255)->nullable();
            $table->string('video_url', 255)->nullable();
            $table->string('short_link', 255)->nullable();
            $table->date('availability_date')->nullable();
            $table->string('permit_number', 100)->nullable();
            $table->string('permit_qr_image', 250)->nullable();
            $table->boolean('permit_validity')->default(0);
            $table->timestampTz('permit_issue_date')->nullable();
            $table->timestampTz('permit_expiry_date')->nullable();
            $table->string('meta_title', 255)->nullable();
            $table->text('meta_description')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_exclusive')->default(false);
            $table->date('exclusive_start_date')->nullable();
            $table->date('exclusive_end_date')->nullable();
            $table->date('contract_start_date')->nullable();
            $table->date('contract_end_date')->nullable();
            $table->foreignId('bed_id')->nullable()->constrained('beds')->cascadeOnUpdate()->nullOnDelete();
            $table->foreignId('bath_id')->nullable()->constrained('baths')->cascadeOnUpdate()->nullOnDelete();
            $table->foreignId('location_id')->nullable()->constrained('locations')->cascadeOnUpdate()->nullOnDelete();

            $table->foreignId('developer_id')->nullable()->constrained('developers')->cascadeOnUpdate()->nullOnDelete();
            $table->foreignId('project_id')->nullable()->constrained('projects')->cascadeOnUpdate()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->cascadeOnUpdate()->nullOnDelete();
            $table->foreignId('source_id')->nullable()->constrained('sources')->cascadeOnUpdate()->nullOnDelete();
            $table->foreignId('category_id')->nullable()->constrained('categories')->cascadeOnUpdate()->nullOnDelete();
            $table->foreignId('occupancy_id')->nullable()->constrained('occupancies')->cascadeOnUpdate()->nullOnDelete();
            $table->foreignId('entity_id')->nullable()->constrained('entities')->cascadeOnUpdate()->nullOnDelete();

            $table->jsonb('meta')->nullable();
            $table->jsonb('score_meta')->nullable();
            $table->timestampTz('created_at')->nullable();
            $table->timestampTz('updated_at')->nullable();
            $table->timestampTz('archived_at')->nullable();
            $table->timestampTz('published_at')->nullable();
            $table->timestampTz('unpublished_at')->nullable();
            $table->foreignId('created_by_id')->nullable()->constrained('users');
            $table->foreignId('updated_by_id')->nullable()->constrained('users');
            $table->softDeletesTz();

            $table->index('updated_at');
            $table->index('ref_number');
            $table->index('price');
            $table->index('availability_date');
            $table->index('location_id');
            $table->index('developer_id');
            $table->index('project_id');
            $table->index('user_id');
            $table->index('source_id');
            $table->index('status');
            $table->index('state');
            $table->index('changes_pending');
            $table->index('category_id');
            $table->index('occupancy_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('listings');
    }
};
