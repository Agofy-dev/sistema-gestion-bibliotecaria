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
        Schema::table('users', function (Blueprint $table): void {
            $table->index('role_id', 'users_role_id_idx');
        });

        Schema::table('role_permissions', function (Blueprint $table): void {
            $table->index(['permission_id', 'role_id'], 'roleperms_perm_role_idx');
        });

        Schema::table('author_book', function (Blueprint $table): void {
            $table->index(['book_id', 'author_id'], 'authorbook_book_auth_idx');
        });

        Schema::table('book_category_book', function (Blueprint $table): void {
            $table->index(['book_id', 'book_category_id'], 'catbook_book_cat_idx');
        });

        Schema::table('books', function (Blueprint $table): void {
            $table->index('estado', 'books_estado_idx');
            $table->index('book_collection_id', 'books_collection_idx');
        });

        Schema::table('book_copies', function (Blueprint $table): void {
            $table->index(['book_id', 'status'], 'copies_book_status_idx');
            $table->index('cota', 'copies_cota_idx');
            $table->index('book_case_id', 'copies_case_idx');
            $table->index(['status', 'disable'], 'copies_status_disable_idx');
        });

        Schema::table('loans', function (Blueprint $table): void {
            $table->index(['user_id', 'estado'], 'loans_user_estado_idx');
            $table->index('book_id', 'loans_book_idx');
        });

        Schema::table('reservations', function (Blueprint $table): void {
            $table->index(['user_id', 'estado'], 'resvs_user_estado_idx');
            $table->index('book_id', 'resvs_book_idx');
        });

        Schema::table('fines', function (Blueprint $table): void {
            $table->index(['user_id', 'status', 'tipo'], 'fines_user_status_tipo_idx');
            $table->index(['status', 'tipo'], 'fines_status_tipo_idx');
            $table->index('suspension_hasta', 'fines_susp_hasta_idx');
            $table->index('transaction_id', 'fines_trx_id_idx');
            $table->index('book_copy_id', 'fines_copy_id_idx');
            $table->index('created_by', 'fines_created_by_idx');
            $table->index('loan_id', 'fines_loan_id_idx');
        });

        Schema::table('transactions', function (Blueprint $table): void {
            $table->index(['type', 'status'], 'trx_type_status_idx');
            $table->index('transaction_date', 'trx_date_idx');
            $table->index(['status', 'due_date'], 'trx_status_due_idx');
            $table->index('user_id', 'trx_user_id_idx');
            $table->index('donor_id', 'trx_donor_id_idx');
        });

        Schema::table('transaction_details', function (Blueprint $table): void {
            $table->index(['transaction_id', 'status'], 'trxdet_trx_status_idx');
            $table->index(['book_copy_id', 'status'], 'trxdet_copy_status_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('transaction_details', function (Blueprint $table): void {
            $table->dropIndex('trxdet_copy_status_idx');
            $table->dropIndex('trxdet_trx_status_idx');
        });

        Schema::table('transactions', function (Blueprint $table): void {
            $table->dropIndex('trx_donor_id_idx');
            $table->dropIndex('trx_user_id_idx');
            $table->dropIndex('trx_status_due_idx');
            $table->dropIndex('trx_date_idx');
            $table->dropIndex('trx_type_status_idx');
        });

        Schema::table('fines', function (Blueprint $table): void {
            $table->dropIndex('fines_loan_id_idx');
            $table->dropIndex('fines_created_by_idx');
            $table->dropIndex('fines_copy_id_idx');
            $table->dropIndex('fines_trx_id_idx');
            $table->dropIndex('fines_susp_hasta_idx');
            $table->dropIndex('fines_status_tipo_idx');
            $table->dropIndex('fines_user_status_tipo_idx');
        });

        Schema::table('reservations', function (Blueprint $table): void {
            $table->dropIndex('resvs_book_idx');
            $table->dropIndex('resvs_user_estado_idx');
        });

        Schema::table('loans', function (Blueprint $table): void {
            $table->dropIndex('loans_book_idx');
            $table->dropIndex('loans_user_estado_idx');
        });

        Schema::table('book_copies', function (Blueprint $table): void {
            $table->dropIndex('copies_status_disable_idx');
            $table->dropIndex('copies_case_idx');
            $table->dropIndex('copies_cota_idx');
            $table->dropIndex('copies_book_status_idx');
        });

        Schema::table('books', function (Blueprint $table): void {
            $table->dropIndex('books_collection_idx');
            $table->dropIndex('books_estado_idx');
        });

        Schema::table('book_category_book', function (Blueprint $table): void {
            $table->dropIndex('catbook_book_cat_idx');
        });

        Schema::table('author_book', function (Blueprint $table): void {
            $table->dropIndex('authorbook_book_auth_idx');
        });

        Schema::table('role_permissions', function (Blueprint $table): void {
            $table->dropIndex('roleperms_perm_role_idx');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropIndex('users_role_id_idx');
        });
    }
};
