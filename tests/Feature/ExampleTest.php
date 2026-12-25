<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_public_routing_and_admin_authentication(): void
    {
        $this->get('/demo')->assertRedirect('/produk#demo')->assertStatus(301);
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/admin/faq')->assertRedirect('/admin/login');
        $this->get('/admin/login')->assertOk()->assertSee('admin-login-form', false);
        $this->get('/unknown-page')->assertNotFound()->assertSee('Halaman tidak ditemukan');
    }

    public function test_existing_account_can_sign_in_and_manage_faq(): void
    {
        config()->set('database.connections.dwn_test', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => true,
        ]);
        DB::setDefaultConnection('dwn_test');
        $this->assertSame('sqlite', DB::connection()->getPdo()->getAttribute(\PDO::ATTR_DRIVER_NAME));
        $this->assertSame('', DB::selectOne('PRAGMA database_list')->file);

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email');
            $table->string('username')->nullable();
            $table->string('password');
            $table->rememberToken();
            $table->timestamps();
        });
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('action');
            $table->timestamps();
        });
        Schema::create('inquiries', function (Blueprint $table) {
            $table->id();
            foreach (['name', 'organization', 'product', 'package', 'message', 'phone'] as $column) {
                $table->string($column);
            }
            $table->string('email')->nullable();
            $table->boolean('is_read')->default(false);
            $table->timestamps();
        });
        Schema::create('website_faqs', function (Blueprint $table) {
            $table->id();
            $table->string('question');
            $table->text('answer');
            $table->string('icon');
            $table->string('status');
            $table->integer('sort_order');
            $table->boolean('show_contact');
            $table->integer('created_by');
            $table->integer('updated_by');
            $table->timestamps();
        });
        Schema::create('settings', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->text('value')->nullable();
        });
        Schema::create('media', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('path');
            $table->timestamps();
        });
        Schema::create('contents', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('type');
            $table->string('title');
            foreach (['subtitle', 'body', 'features', 'image', 'url', 'label'] as $column) {
                $table->text($column)->nullable();
            }
            $table->timestamps();
        });
        Schema::create('product_videos', function (Blueprint $table) {
            $table->id();
            $table->integer('product_id')->nullable();
            $table->integer('display_order');
            $table->integer('duration_seconds')->nullable();
            foreach (['title', 'short_description', 'video_source', 'video_path', 'youtube_video_id', 'poster_path', 'demo_url', 'publication_status', 'published_from', 'published_until'] as $column) {
                $table->string($column)->nullable();
            }
            $table->integer('created_by')->nullable();
            $table->integer('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        DB::table('users')->insert([
            'name' => 'Uji Admin', 'email' => 'admin@example.test', 'username' => 'penguji',
            'password' => password_hash('contoh-sandi-lokal', PASSWORD_BCRYPT, ['cost' => 4]),
        ]);
        $this->get('/admin/faq')->assertRedirect('/admin/login');
        $this->post('/admin/login', ['email' => 'penguji', 'password' => 'contoh-sandi-lokal'])
            ->assertRedirect('/admin/faq')->assertStatus(303);
        $this->get('/admin/faq')->assertOk()->assertSee('FAQ Website');
        $this->post('/admin/faq', [
            'question' => 'Bagaimana cara memulai?', 'answer' => 'Silakan buka halaman kontak.',
            'icon' => 'help-circle', 'status' => 'published', 'sort_order' => '1', 'show_contact' => '1',
        ])->assertRedirect('/admin/faq')->assertStatus(303);
        $id = DB::table('website_faqs')->value('id');
        $this->patch("/admin/faq/{$id}/status", ['status' => 'inactive'])->assertStatus(303);
        $this->assertDatabaseHas('website_faqs', ['id' => $id, 'status' => 'inactive']);
        $this->delete("/admin/faq/{$id}/hapus")->assertStatus(303);
        $this->assertDatabaseMissing('website_faqs', ['id' => $id]);
        $message = DB::table('inquiries')->insertGetId([
            'name' => 'Pengunjung Uji', 'organization' => 'Organisasi Uji', 'product' => 'RT/RW Digital',
            'package' => 'Reguler', 'message' => 'Mohon informasi produk.', 'phone' => '081234567890',
            'created_at' => '2026-01-01 00:00:00',
        ]);
        $this->get('/admin/pesan?q=Organisasi&status=unread')->assertOk()->assertSee('Pengunjung Uji');
        $this->patch("/admin/pesan/{$message}")->assertRedirect('/admin/pesan')->assertStatus(303);
        $this->assertDatabaseHas('inquiries', ['id' => $message, 'is_read' => 1]);
        $this->get('/admin/pengguna')->assertOk()->assertSee('Uji Admin');
        $this->put('/admin/profil', ['name' => 'Admin DWN', 'email' => 'ADMIN@example.test'])->assertStatus(303);
        $this->assertDatabaseHas('users', ['id' => 1, 'name' => 'Admin DWN', 'email' => 'admin@example.test']);
        $this->put('/admin/password', [
            'current_password' => 'contoh-sandi-lokal', 'password' => 'SandiBaru012345',
            'password_confirmation' => 'SandiBaru012345',
        ])->assertStatus(303);
        $this->assertTrue(password_verify('SandiBaru012345', DB::table('users')->where('id', 1)->value('password')));
        $this->get('/admin/media')->assertOk();
        $this->post('/admin/media')->assertSessionHasErrors('image');
        $this->get('/admin/tampilan')->assertOk();
        $art = [];
        foreach (config('dwn.slots') as $slot => $label) {
            $art[$slot] = ['source' => $slot, 'fit' => 'cover', 'x' => 50, 'y' => 50];
        }
        $this->put('/admin/tampilan', ['colors' => config('dwn.colors'), 'art' => $art, 'leaves' => '1'])
            ->assertStatus(303)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('settings', ['key' => 'appearance']);
        $this->post('/admin/tampilan/reset')->assertStatus(303);
        $this->assertDatabaseMissing('settings', ['key' => 'appearance']);
        $this->get('/admin/konten?type=product')->assertOk();
        $this->get('/admin/konten/baru')->assertOk();
        $this->post('/admin/konten', [
            'type' => 'product', 'title' => 'Produk Uji', 'slug' => 'produk-uji',
            'catalog_name' => 'Produk Uji', 'catalog_category' => 'komunitas',
            'catalog_order' => 10, 'catalog_active' => '1',
        ])->assertStatus(303)->assertSessionHasNoErrors();
        $content = DB::table('contents')->where('slug', 'produk-uji')->first();
        $this->get("/admin/konten/{$content->id}/edit")->assertOk()->assertSee('Produk Uji');
        $this->put("/admin/konten/{$content->id}", ['title' => 'Produk Baru'])
            ->assertStatus(303)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('contents', ['id' => $content->id, 'title' => 'Produk Baru']);
        $this->get('/admin/video-demo')->assertOk();
        $this->get('/admin/video-demo/baru')->assertOk();
        $this->post('/admin/video-demo', [
            'product_id' => $content->id, 'title' => 'Video demo uji', 'video_source' => 'youtube',
            'youtube_url' => 'https://www.youtube.com/watch?v=abcdefghijk', 'intent' => 'draft',
        ])->assertStatus(303)->assertSessionHasNoErrors();
        $videoId = DB::table('product_videos')->value('id');
        $this->get("/admin/video-demo/{$videoId}/edit")->assertOk()->assertSee('Video demo uji');
        $this->patch("/admin/video-demo/{$videoId}/status", ['publication_status' => 'published'])->assertSessionHasErrors('publication_status');
        $this->assertDatabaseHas('product_videos', ['id' => $videoId, 'publication_status' => 'draft']);
        $this->delete("/admin/video-demo/{$videoId}/hapus")->assertStatus(303);
        $this->assertSoftDeleted('product_videos', ['id' => $videoId]);
        $this->delete("/admin/konten/{$content->id}/hapus")->assertStatus(303);
        $this->assertDatabaseMissing('contents', ['id' => $content->id]);
        $this->post('/admin/logout')->assertRedirect('/admin/login');
        $this->get('/admin/faq')->assertRedirect('/admin/login');
    }
}
