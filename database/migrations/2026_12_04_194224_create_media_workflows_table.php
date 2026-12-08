<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media_workflows', function (Blueprint $table) {
            $table->id();
            $table->string('name');

            // The steps in order, each a step type (App\MediaSteps) with its settings
            $table->json('steps');

            $table->timestamps();
        });
    }
};
