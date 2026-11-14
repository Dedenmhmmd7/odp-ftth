<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('odps', function (Blueprint $t) {
            $t->id();
            $t->string('pon', 50);
            $t->unsignedSmallInteger('lantai');
            $t->unsignedInteger('nomor_odp');
            $t->string('nama');
            $t->string('lokasi')->default('');
            $t->enum('status', ['ACTIVE', 'MAINTENANCE', 'FAULT', 'OFFLINE', 'EMPTY'])->default('ACTIVE');
            $t->unsignedInteger('urutan')->default(0);
            $t->string('splitter1_ratio', 10)->default('1:8');
            $t->string('splitter2_ratio', 10)->default('NONE');
            $t->timestamps();
            $t->softDeletes();
            $t->index(['pon', 'lantai', 'nomor_odp']);
            $t->index('status');
        });

        Schema::create('customers', function (Blueprint $t) {
            $t->id();
            $t->foreignId('odp_id')->constrained('odps')->cascadeOnDelete();
            $t->unsignedSmallInteger('port_num');
            $t->string('customer_code', 50);
            $t->string('name');
            $t->string('service_number', 50);
            $t->text('remarks')->nullable();
            $t->timestamps();
            $t->softDeletes();
            $t->index(['odp_id', 'port_num']);
        });

        Schema::create('activity_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('action', 40);
            $t->string('object')->default('');
            $t->text('description')->nullable();
            $t->timestamp('created_at')->useCurrent();
            $t->index('created_at');
        });

        Schema::create('odp_snapshots', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('user_id')->nullable()->index();
            $t->longText('payload');
            $t->string('after_stamp', 40);
            $t->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('odp_snapshots');
        Schema::dropIfExists('activity_logs');
        Schema::dropIfExists('customers');
        Schema::dropIfExists('odps');
    }
};