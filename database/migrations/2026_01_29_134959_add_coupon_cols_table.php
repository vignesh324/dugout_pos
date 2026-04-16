<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('coupon', function(Blueprint $table){
            $table->longText('description')->nullable();
            $table->text('influencer_name')->nullable();
            $table->longText('notes')->nullable();
            $table->tinyInteger('type')->nullable()->comment('Influencer or Corprate');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('coupon', function(Blueprint $table){
            $table->dropColumn(['description','influencer_name','notes','type']);
        });
    }
};
