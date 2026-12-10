<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->string('dispute_reason_code')->nullable()->after('payment_method');
            $table->text('dispute_reason')->nullable()->after('dispute_reason_code');
            $table->json('dispute_evidence')->nullable()->after('dispute_reason');
            $table->string('dispute_decision')->nullable()->after('dispute_evidence');
            $table->foreignId('dispute_decided_by')->nullable()->constrained('users')->nullOnDelete()->after('dispute_decision');
            $table->timestamp('dispute_decided_at')->nullable()->after('dispute_decided_by');
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('dispute_decided_by');
            $table->dropColumn([
                'dispute_reason_code',
                'dispute_reason',
                'dispute_evidence',
                'dispute_decision',
                'dispute_decided_at',
            ]);
        });
    }
};
