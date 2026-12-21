<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Các bảng của hệ thống cũ, giữ làm LƯU TRỮ và để chống trùng với dữ liệu cũ.
 *
 * Trên server thật các bảng này đã có sẵn (nhập từ file SQL cũ) nên migration chỉ thêm index.
 * Trên máy lập trình / khi chạy test thì tạo bảng rỗng đúng cấu trúc cũ.
 * down() KHÔNG xóa bảng cũ.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('link_unit')) {
            Schema::create('link_unit', function (Blueprint $t) {
                $t->string('unit_id', 100)->primary();
                $t->string('descript')->nullable();
            });
        }

        if (! Schema::hasTable('link_unit_accounting')) {
            Schema::create('link_unit_accounting', function (Blueprint $t) {
                $t->string('unit', 100)->nullable()->index();
                $t->string('id_class', 45)->nullable();
                $t->string('id_group', 45)->nullable();
                $t->string('class_name', 300)->nullable();
                $t->string('id_contract', 45)->nullable();
                $t->string('year_contract', 45)->nullable();
                $t->string('tier')->nullable();
                $t->string('full_tier')->nullable();
                $t->string('percent_accounting', 45)->nullable();
            });
        }

        if (! Schema::hasTable('elo_link_unit_accounting')) {
            Schema::create('elo_link_unit_accounting', function (Blueprint $t) {
                $t->string('id_unit', 100)->primary();
                $t->string('name_unit')->nullable();
                $t->string('id_contract', 100)->nullable();
                $t->string('year_contract', 100)->nullable();
                $t->string('tier', 45)->nullable();
                $t->string('full_tier', 100)->nullable();
                $t->string('percent_accounting', 10)->nullable();
            });
        }

        if (! Schema::hasTable('accounting')) {
            Schema::create('accounting', function (Blueprint $t) {
                $t->string('ID_accounting', 100)->primary();
                $t->string('ma_dvlk', 45)->nullable();
                $t->string('dvlk')->nullable();
                $t->string('dvlk_detail')->nullable();
                $t->string('tier', 100)->nullable();
                $t->date('create_day')->nullable();
                $t->string('year', 100)->nullable();
                $t->string('round', 100)->nullable();
                $t->string('total', 100)->default('0');
                $t->string('total_discount', 100)->nullable();
                $t->boolean('dvlk_confirm')->nullable();
                $t->boolean('ou_confirm')->nullable();
                $t->date('accounting_day')->nullable();
                $t->string('user_create', 100)->nullable();
                $t->string('dateRange', 45)->nullable();
                $t->tinyInteger('status')->nullable();
                $t->string('percent_another', 45)->nullable();
                $t->string('total_real', 100)->nullable();
                $t->string('note')->nullable();
            });
        }

        if (! Schema::hasTable('student_accounting')) {
            Schema::create('student_accounting', function (Blueprint $t) {
                $t->string('mssv', 45);
                $t->string('first_name', 100)->nullable();
                $t->string('last_name', 100)->nullable();
                $t->string('id_group', 100)->nullable();
                $t->string('id_bill', 100);
                $t->string('fee_bill', 100)->nullable();
                $t->string('pay_date', 100)->nullable();
                $t->string('ghiChu', 500)->nullable();
                $t->string('ID_accounting', 100)->nullable()->index();
            });
        }

        if (! Schema::hasTable('elo_accounting')) {
            Schema::create('elo_accounting', function (Blueprint $t) {
                $t->string('ID_accounting', 100)->primary();
                $t->string('ma_dvlk', 45)->nullable();
                $t->string('dvlk')->nullable();
                $t->string('dvlk_detail')->nullable();
                $t->string('tier', 100)->nullable();
                $t->string('id_nhhk', 45)->nullable();
                $t->date('create_day')->nullable();
                $t->string('total', 100)->default('0');
                $t->string('percent', 45)->nullable();
                $t->string('total_discount', 100)->nullable();
                $t->boolean('dvlk_confirm')->nullable();
                $t->boolean('ou_confirm')->nullable();
                $t->date('accounting_day')->nullable();
                $t->string('user_create', 100)->nullable();
                $t->tinyInteger('status')->nullable();
                $t->string('percent_another', 45)->nullable();
                $t->string('total_real', 100)->nullable();
                $t->string('note')->nullable();
            });
        }

        if (! Schema::hasTable('elo_student_accounting')) {
            Schema::create('elo_student_accounting', function (Blueprint $t) {
                $t->string('id_nhhk', 100);
                $t->string('mssv', 45);
                $t->string('first_name', 100);
                $t->string('last_name', 100);
                $t->string('id_class', 100);
                $t->string('name_class', 100);
                $t->string('id_subject', 45);
                $t->string('name_subject', 200);
                $t->string('fee_bill', 100);
                $t->string('pay_date', 100)->nullable();
                $t->string('ghiChu', 500)->nullable();
                $t->string('id_bill', 100);
                $t->string('ID_accounting', 100)->index();
            });
        }

        if (! Schema::hasTable('user')) {
            Schema::create('user', function (Blueprint $t) {
                $t->string('mail', 200)->primary();
                $t->string('password1', 500)->nullable();
                $t->string('password2', 500)->nullable();
                $t->string('full_name', 200)->nullable();
                $t->string('phone', 20)->nullable();
                $t->string('function', 100)->nullable();
                $t->string('status', 20)->nullable();
            });
        }

        if (! Schema::hasTable('user_link_unit')) {
            Schema::create('user_link_unit', function (Blueprint $t) {
                $t->string('mail', 200);
                $t->string('unit_id', 45);
                $t->primary(['mail', 'unit_id']);
            });
        }

        if (! Schema::hasTable('user_action')) {
            Schema::create('user_action', function (Blueprint $t) {
                $t->string('mail', 200);
                $t->string('action_id', 100);
                $t->primary(['mail', 'action_id']);
            });
        }

        if (! Schema::hasTable('user_permission')) {
            Schema::create('user_permission', function (Blueprint $t) {
                $t->increments('ID');
                $t->string('mail', 200);
                $t->string('permission_id', 100);
            });
        }

        // Index để kiểm tra trùng với dữ liệu cũ chạy nhanh.
        if (! Schema::hasIndex('student_accounting', 'luu_tru_sa_bill')) {
            Schema::table('student_accounting', fn (Blueprint $t) => $t->index(['id_bill'], 'luu_tru_sa_bill'));
        }
        if (! Schema::hasIndex('elo_student_accounting', 'luu_tru_esa_bill')) {
            Schema::table('elo_student_accounting', fn (Blueprint $t) => $t->index(['id_bill', 'id_subject'], 'luu_tru_esa_bill'));
        }
    }

    public function down(): void
    {
        // Không xóa bảng của hệ thống cũ.
    }
};
