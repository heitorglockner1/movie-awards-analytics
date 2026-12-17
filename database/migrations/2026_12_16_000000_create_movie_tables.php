<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('movies', function (Blueprint $table): void {
            $table->id();
            $table->integer('year');
            $table->string('title');
            $table->string('studios');
            $table->boolean('winner');
        });

        Schema::create('producers', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('identity_key')->unique();
        });

        Schema::create('movie_producer', function (Blueprint $table): void {
            $table->foreignId('movie_id')->constrained();
            $table->foreignId('producer_id')->constrained();
            $table->primary(['movie_id', 'producer_id']);
        });
    }
};
