<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private function indexExists(string $table, string $indexName): bool
    {
        return DB::table('information_schema.statistics')
            ->where('table_schema', DB::getDatabaseName())
            ->where('table_name', $table)
            ->where('index_name', $indexName)
            ->exists();
    }

    private function addIndexIfMissing(string $table, array $columns, string $name): void
    {
        if ($this->indexExists($table, $name)) {
            return;
        }

        Schema::table($table, function (Blueprint $t) use ($columns, $name) {
            $t->index($columns, $name);
        });
    }

    private function dropIndexIfPresent(string $table, string $name): void
    {
        if (! $this->indexExists($table, $name)) {
            return;
        }

        Schema::table($table, function (Blueprint $t) use ($name) {
            $t->dropIndex($name);
        });
    }

    public function up(): void
    {
        // bookings_details — calendar, availability, worker reports
        $this->addIndexIfMissing('bookings_details', ['booking_id', 'status'], 'idx_bd_booking_status');
        $this->addIndexIfMissing('bookings_details', ['worker_id', '_date'], 'idx_bd_worker_date');
        $this->addIndexIfMissing('bookings_details', ['status', '_date'], 'idx_bd_status_date');

        // bookings — calendar + reports (SoftDeletes)
        $this->addIndexIfMissing('bookings', ['branch_id', 'deleted_at', 'booking_date'], 'idx_bookings_branch_del_date');
        $this->addIndexIfMissing('bookings', ['deleted_at', 'booking_date'], 'idx_bookings_del_date');
        $this->addIndexIfMissing('bookings', ['user_id', 'booking_date'], 'idx_bookings_user_date');

        // sales — reports, worker lists
        $this->addIndexIfMissing('sales', ['branch_id', 'deleted_at', 'created_at'], 'idx_sales_branch_del_created');
        $this->addIndexIfMissing('sales', ['worker_id', 'deleted_at', 'created_at'], 'idx_sales_worker_del_created');
        $this->addIndexIfMissing('sales', ['deleted_at', 'created_at'], 'idx_sales_del_created');
        $this->addIndexIfMissing('sales', ['client_id', 'created_at'], 'idx_sales_client_created');

        // sale_tips — tips reports
        $this->addIndexIfMissing('sale_tips', ['deleted_at', 'created_at'], 'idx_sale_tips_del_created');
        $this->addIndexIfMissing('sale_tips', ['worker_id', 'deleted_at', 'created_at'], 'idx_sale_tips_worker_del_created');

        // workers — dropdowns sorted by name
        $this->addIndexIfMissing('workers', ['branch_id', 'deleted_at', 'name'], 'idx_workers_branch_del_name');
        $this->addIndexIfMissing('workers', ['deleted_at', 'name'], 'idx_workers_del_name');

        // workers_services — worker-service mapping (no SoftDeletes)
        $this->addIndexIfMissing('workers_services', ['service_id', 'worker_id'], 'idx_ws_service_worker');

        // vacations — day lookups (no SoftDeletes)
        $this->addIndexIfMissing('vacations', ['day'], 'idx_vacations_day');
        $this->addIndexIfMissing('vacations', ['worker_id', 'day'], 'idx_vacations_worker_day');

        // wallets — coupon tab pagination
        $this->addIndexIfMissing('wallets', ['deleted_at', 'id'], 'idx_wallets_del_id');

        // users_wallets — wallet reports
        $this->addIndexIfMissing('users_wallets', ['deleted_at', 'created_at'], 'idx_users_wallets_del_created');
        $this->addIndexIfMissing('users_wallets', ['wallet_id', 'user_id'], 'idx_users_wallets_wallet_user');
        $this->addIndexIfMissing('users_wallets', ['branch_id', 'deleted_at', 'created_at'], 'idx_users_wallets_branch_del_created');

        // users — default user, branch scoping
        $this->addIndexIfMissing('users', ['is_default', 'deleted_at'], 'idx_users_default_del');
        $this->addIndexIfMissing('users', ['branch_id', 'deleted_at'], 'idx_users_branch_del');

        // users_used_wallet — daily report (SoftDeletes)
        $this->addIndexIfMissing('users_used_wallet', ['deleted_at', 'created_at'], 'idx_uwallet_del_created');
        $this->addIndexIfMissing('users_used_wallet', ['wallet_id', 'user_id', 'deleted_at'], 'idx_uwallet_wallet_user_del');
        $this->addIndexIfMissing('users_used_wallet', ['branch_id', 'deleted_at', 'created_at'], 'idx_uwallet_branch_del_created');

        // users_used_cards — daily report (no SoftDeletes)
        $this->addIndexIfMissing('users_used_cards', ['created_at'], 'idx_ucards_created');
        $this->addIndexIfMissing('users_used_cards', ['membershipcards_id', 'user_id'], 'idx_ucards_membership_user');

        // users_used_discount — daily report (no SoftDeletes)
        $this->addIndexIfMissing('users_used_discount', ['created_at'], 'idx_udiscount_created');
        $this->addIndexIfMissing('users_used_discount', ['discountcode_id', 'user_id'], 'idx_udiscount_discount_user');
    }

    public function down(): void
    {
        $indexes = [
            ['bookings_details', 'idx_bd_booking_status'],
            ['bookings_details', 'idx_bd_worker_date'],
            ['bookings_details', 'idx_bd_status_date'],
            ['bookings', 'idx_bookings_branch_del_date'],
            ['bookings', 'idx_bookings_del_date'],
            ['bookings', 'idx_bookings_user_date'],
            ['sales', 'idx_sales_branch_del_created'],
            ['sales', 'idx_sales_worker_del_created'],
            ['sales', 'idx_sales_del_created'],
            ['sales', 'idx_sales_client_created'],
            ['sale_tips', 'idx_sale_tips_del_created'],
            ['sale_tips', 'idx_sale_tips_worker_del_created'],
            ['workers', 'idx_workers_branch_del_name'],
            ['workers', 'idx_workers_del_name'],
            ['workers_services', 'idx_ws_service_worker'],
            ['vacations', 'idx_vacations_day'],
            ['vacations', 'idx_vacations_worker_day'],
            ['wallets', 'idx_wallets_del_id'],
            ['users_wallets', 'idx_users_wallets_del_created'],
            ['users_wallets', 'idx_users_wallets_wallet_user'],
            ['users_wallets', 'idx_users_wallets_branch_del_created'],
            ['users', 'idx_users_default_del'],
            ['users', 'idx_users_branch_del'],
            ['users_used_wallet', 'idx_uwallet_del_created'],
            ['users_used_wallet', 'idx_uwallet_wallet_user_del'],
            ['users_used_wallet', 'idx_uwallet_branch_del_created'],
            ['users_used_cards', 'idx_ucards_created'],
            ['users_used_cards', 'idx_ucards_membership_user'],
            ['users_used_discount', 'idx_udiscount_created'],
            ['users_used_discount', 'idx_udiscount_discount_user'],
        ];

        foreach ($indexes as [$table, $name]) {
            $this->dropIndexIfPresent($table, $name);
        }
    }
};