<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transaksi_mutasi', function (Blueprint $table) {
            $table->unsignedBigInteger('stock_opname_header_id')->nullable()->index();
        });

        Schema::table('stock_opname', function (Blueprint $table) {
            $table->unsignedBigInteger('stock_opname_header_id')->nullable()->index();
        });

        Schema::create('stock_opname_snapshots', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('stock_opname_header_id');
            $table->unsignedBigInteger('batch_id');
            $table->integer('sisa_stok_sebelum');
            $table->timestamps();

            $table->unique(['stock_opname_header_id', 'batch_id'], 'so_snapshot_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_opname_snapshots');

        Schema::table('stock_opname', function (Blueprint $table) {
            $table->dropColumn('stock_opname_header_id');
        });

        Schema::table('transaksi_mutasi', function (Blueprint $table) {
            $table->dropColumn('stock_opname_header_id');
        });
    }
};
