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
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('user_name')->nullable();
            $table->string('user_email')->nullable();
            $table->string('role', 50)->default('guest')->index(); // student, leader, admin, super_admin, guest
            $table->string('action', 100)->index();
            $table->string('category', 50)->default('system')->index(); // security, auth, billing, operations, system, facility, communication
            $table->string('severity', 20)->default('info')->index(); // info, warning, high, critical
            $table->text('description');
            $table->string('ip_address', 45)->nullable()->index();
            $table->text('user_agent')->nullable();
            $table->string('method', 10)->nullable();
            $table->text('url')->nullable();
            $table->string('status', 20)->default('success')->index(); // success, failed, blocked, warning
            $table->integer('status_code')->nullable();
            
            // Cyber Attack Intelligence Fields
            $table->boolean('is_attack')->default(false)->index();
            $table->string('attack_type', 50)->nullable()->index(); // SQL_INJECTION, XSS, PATH_TRAVERSAL, COMMAND_INJECTION, BRUTE_FORCE, UNAUTHORIZED_ACCESS, MALICIOUS_SCANNER
            $table->string('attack_vector', 255)->nullable();
            $table->text('attack_payload')->nullable();
            $table->text('attack_explanation')->nullable(); // Explains HOW the attack works (ភាសាខ្មែរ & English)
            $table->text('mitigation')->nullable(); // Defense mechanism applied
            $table->json('metadata')->nullable();
            
            $table->timestamps();

            // Compound performance indexes for filtering
            $table->index(['is_attack', 'created_at']);
            $table->index(['role', 'category', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
