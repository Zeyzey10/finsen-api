<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Transaction, Budget, Notification et Pret (dictionnaire de données).
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $table->string('sens', 10);                  // entree, sortie
            $table->string('nature', 20);                // depot, retrait, virement, transfert, paiement
            $table->string('provenance', 30);            // banque, wave, orange_money, mixx, especes, autre
            $table->decimal('montant', 12, 2);
            $table->dateTime('date_transaction');
            $table->string('categorie', 50)->nullable(); // obligatoire pour une sortie (contrôlé par l'API)
            $table->string('description', 255)->nullable();
            $table->string('statut', 20)->default('validee'); // validee, annulee
            $table->string('nom_beneficiaire', 100)->nullable();
            $table->uuid('reference_virement')->nullable()->index(); // relie les deux lignes d'un virement
            $table->timestamps();

            $table->index(['client_id', 'date_transaction']);
        });

        Schema::create('budgets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $table->string('categorie', 50);
            $table->decimal('montant_alloue', 12, 2);
            $table->unsignedTinyInteger('mois');         // 1 à 12
            $table->unsignedSmallInteger('annee');
            $table->boolean('alerte_active')->default(true);
            $table->timestamps();

            // Un seul budget par catégorie et par mois.
            $table->unique(['client_id', 'categorie', 'mois', 'annee']);
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $table->text('message');
            $table->string('type', 30);                  // info, alerte_budget, securite
            $table->dateTime('date_envoi');
            $table->boolean('lu')->default(false);
            $table->timestamps();
        });

        Schema::create('prets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $table->decimal('montant_demande', 12, 2);
            $table->unsignedSmallInteger('duree_mois');
            $table->decimal('taux_interet', 5, 2);       // taux annuel en %
            $table->decimal('mensualite', 12, 2);
            $table->decimal('cout_total', 12, 2);
            $table->dateTime('date_simulation');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('prets');
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('budgets');
        Schema::dropIfExists('transactions');
    }
};
