<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocalizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_setup_and_validation_follow_the_language_choice(): void
    {
        $this->get('/setup')->assertOk()->assertSee('检查运行环境');
        $this->get('/setup?lang=en')->assertOk()->assertSee('Check system requirements')->assertSee('Storage directory');
        $this->post('/setup', ['token' => 'wrong'])->assertSessionHasErrors(['token' => 'Invalid setup token. Run php artisan clyra:setup-token on the server.']);
        $this->get('/setup?lang=zh_CN')->assertSee('检查运行环境');
        $this->post('/setup')->assertSessionHasErrors(['token' => '请填写初始化凭据。']);
    }

    public function test_language_persists_across_pages_and_the_guide_covers_each_role(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'name' => '管理员甲']);
        $this->get('/manual')->assertRedirect('/login');
        $this->get('/login?lang=en')->assertOk()->assertSee('Sign in to the review system');
        $this->post('/login', ['email' => $admin->email, 'password' => 'password'])->assertRedirect('/');
        foreach ([
            '/workspaces' => 'Competition overview', '/profile' => 'Save photo',
            '/manage/competitions/new' => 'Reviews per entry', '/system/users/new' => 'School coordinator',
            '/system/users' => 'Search by UID', '/system?section=settings' => 'Site name',
            '/system/appearance' => 'Sign-in background', '/system/mailbox/settings' => 'Mailbox settings',
            '/manual' => 'Getting started', '/manual/contestant' => 'Track and resubmit',
            '/manual/school' => 'Enroll contestants', '/manual/review-manager' => 'Assign and reassign',
            '/manual/reviewer' => 'Save a draft and submit', '/manual/admin' => 'Verify and publish',
        ] as $url => $heading) {
            $response = $this->get($url)->assertOk()->assertHeader('Content-Language', 'en')
                ->assertSee($heading)->assertSee('管理员甲')->assertSee('User guide');
            $content = str_replace(['管理员甲', '简体中文'], '', $response->getContent());
            $this->assertDoesNotMatchRegularExpression('/\p{sc:Han}/u', $content, $url);
        }
        $this->get('/manual/unknown')->assertNotFound();
        $this->get('/manual/school?lang=zh_CN')->assertOk()->assertSee('审核与退回');
        $this->get('/manual/contestant?lang=unknown')->assertOk()->assertSee('跟踪进度与重交');
        $this->get('/workspaces')->assertSee('操作手册');
        $this->get('/workspaces?lang=en')->assertSee('Dashboard');
        $this->post('/logout')->assertRedirect('/login');
        $this->get('/login')->assertSee('Sign in to the review system');
    }
}
