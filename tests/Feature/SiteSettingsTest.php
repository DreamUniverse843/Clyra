<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SiteSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_appearance_images_and_palette_can_be_published_and_removed_by_admin(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs(User::factory()->create())->post('/system/appearance')->assertForbidden();
        $this->actingAs($admin)->get('/system/appearance')->assertOk()->assertSee('登录背景');
        $colors = ['navbar_color' => 'orange', 'sidebar_color' => 'indigo', 'sidebar_mode' => 'light'];
        $this->post('/system/appearance', ['logo' => UploadedFile::fake()->create('logo.svg')] + $colors)->assertSessionHasErrors('logo');
        $this->post('/system/appearance', ['logo' => UploadedFile::fake()->image('logo.jpg'), 'background' => UploadedFile::fake()->image('sky.png'), 'fixed_background' => 1] + $colors)->assertSessionHasNoErrors();
        $this->get('/workspaces')->assertSee('navbar-orange navbar-light')->assertSee('sidebar-light-indigo');
        $site = DB::table('installation')->first();
        $this->post('/logout');
        $this->get('/login')->assertSee($site->logo)->assertSee($site->background)->assertSee('no-repeat fixed');
        $this->get('/appearance/logo/'.$site->logo)->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->get('/appearance/logo/'.$site->background)->assertNotFound();
        $this->actingAs($admin)->post('/system/appearance', ['remove_logo' => 1] + $colors)->assertSessionHasNoErrors();
        Storage::disk('local')->assertMissing('appearance/'.$site->logo)->assertExists('appearance/'.$site->background);
    }

    public function test_footer_preview_is_private_and_public_footer_follows_the_language(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $settings = [
            'footer' => "主办单位 · {year} [{site_name}]({site_url})\n<script>bad()</script>",
            'footer_en' => 'Poetry Society', 'footer_credit' => 'heart', 'footer_credit_en' => 'hidden',
            'navbar_color' => 'navy', 'sidebar_color' => 'olive', 'sidebar_mode' => 'dark',
        ];
        $this->actingAs(User::factory()->create())->post('/system/appearance/footer-preview', $settings)->assertForbidden();
        $this->actingAs($admin)->post('/system/appearance/footer-preview', ['locale' => 'zh_CN'] + $settings)
            ->assertOk()->assertSee('主办单位')->assertSee(now()->format('Y'))->assertSee('❤')
            ->assertSeeHtml('href="http://localhost"')->assertDontSeeHtml('<script>bad()</script>');
        $creditLink = '<a href="https://github.com/DreamUniverse843/Clyra" target="_blank" rel="noopener noreferrer">Clyra</a>';
        $this->get('/workspaces')->assertDontSee('主办单位')->assertSeeHtml('由 '.$creditLink.' 强力驱动');
        $this->post('/system/appearance/footer-preview', ['locale' => 'en'])->assertOk()->assertSeeHtml('Powered by '.$creditLink);
        $this->post('/system/appearance', ['footer_credit' => 'invalid'] + $settings)->assertSessionHasErrors('footer_credit');
        $this->post('/system/appearance', $settings)->assertSessionHasNoErrors();
        $this->get('/workspaces')->assertSee('主办单位')->assertSee('❤');
        $this->post('/logout');
        $this->get('/login?lang=en')->assertSee('Poetry Society')->assertDontSee('主办单位')->assertDontSee('github.com/DreamUniverse843/Clyra');
        $this->get('/login?lang=zh_CN')->assertSee('主办单位')->assertDontSeeHtml('<script>bad()</script>');
    }

    public function test_site_settings_are_admin_only_and_apply_to_sign_in_and_the_workspace(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $guest = User::factory()->create();
        $data = [
            'name' => '诗词大赛', 'timezone' => 'Asia/Shanghai', 'description' => '赛务系统',
            'contact_email' => 'help@example.test', 'footer' => '诗词组委会', 'default_locale' => 'en',
            'site_url' => 'https://example.test', 'navbar_color' => 'navy', 'sidebar_color' => 'olive', 'upload_limit_mb' => 2,
        ];
        $this->actingAs($guest)->post('/system/settings', $data)->assertForbidden();
        $this->actingAs($admin)->get('/system?section=settings')->assertOk()->assertSee('界面配色');
        $this->post('/system/settings', ['site_url' => 'javascript:alert(1)', 'default_locale' => 'other',
            'sidebar_color' => 'invalid', 'upload_limit_mb' => 0] + $data)
            ->assertSessionHasErrors(['site_url', 'default_locale', 'sidebar_color', 'upload_limit_mb']);
        $this->assertDatabaseMissing('installation', ['name' => $data['name']]);
        $this->post('/system/settings', $data)->assertSessionHasNoErrors();
        $this->get('/workspaces')->assertSee('navbar-navy')->assertSee('sidebar-dark-olive')->assertSee('诗词组委会');
        $this->post('/manage/entries/00000000-0000-4000-8000-000000000001/materials', [
            'material' => UploadedFile::fake()->create('poem.pdf', 2049, 'application/pdf'),
        ])->assertSessionHasErrors('material');
        $this->post('/logout');
        $this->get('/login')->assertSee('Sign in to the review system')->assertSee('诗词大赛')
            ->assertSee('赛务系统')->assertSee('help@example.test')->assertSee('https://example.test');
        $this->get('/login?lang=zh_CN')->assertSee('登录评审系统');
        $this->assertSame(2, DB::table('installation')->value('upload_limit_mb'));
    }
}
