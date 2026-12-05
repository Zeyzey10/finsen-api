<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Classe mère Utilisateur : attributs communs au Client et à l'Admin.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('nom', 50);
            $table->string('prenom', 50);
            $table->string('email', 100)->unique();
            $table->string('mot_de_passe', 255);          // haché avec Bcrypt
            $table->string('telephone', 20)->unique();
            $table->date('date_naissance');
            $table->boolean('biometrie_activee')->default(false);
            $table->string('langue', 5)->default('fr');
            $table->string('type', 10)->default('client'); // 'client' ou 'admin'
            $table->string('fcm_token', 255)->nullable();  // jeton du téléphone pour les notifications push
            $table->timestamps();                          // created_at = dateCreation
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('users');
    }
};
