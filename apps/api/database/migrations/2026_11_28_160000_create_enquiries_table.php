<?php

use App\Models\Setting;
use App\Support\Access;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/**
 * Enquiries from the website's forms. Each one is stored before any email is
 * sent, so a mail failure never loses an enquiry. Also gives the Editor
 * preset the new Enquiries permissions, and points the placeholder contact
 * addresses at the one inbox the club has today.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('enquiries', function (Blueprint $table) {
            $table->id();
            $table->string('type', 40);
            $table->string('name', 120);
            $table->string('email', 190);
            $table->string('phone', 40)->nullable();
            $table->string('organisation', 160)->nullable();
            $table->text('message');
            $table->string('routed_to', 190);
            $table->timestamp('consent_at');
            $table->string('source_page', 255)->nullable();
            $table->timestamp('notified_at')->nullable();      // club inbox email sent
            $table->timestamp('acknowledged_at')->nullable();  // thank-you email sent
            $table->string('status', 20)->default('new');      // new | handled
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('handled_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'created_at']);
        });

        Access::sync();
        foreach (['Editor' => ['enquiries.view', 'enquiries.edit'], 'Viewer' => ['enquiries.view']] as $role => $perms) {
            Role::where('name', $role)->first()?->givePermissionTo(
                Permission::whereIn('name', $perms)->get(),
            );
        }

        $contact = Setting::get('contact', []);
        foreach (['general', 'partnerships', 'media', 'players'] as $key) {
            if (blank($contact[$key] ?? null) || str_ends_with((string) $contact[$key], '@takeoverfc.com')) {
                $contact[$key] = 'online@takeovercreatives.com';
            }
        }
        Setting::put('contact', $contact, 'contact');
    }

    public function down(): void
    {
        Schema::dropIfExists('enquiries');
    }
};
