<?php

use App\Models\User;
use Illuminate\Support\Env;

it('shows the admin area in German', function () {
    $this->actingAs(User::factory()->superAdmin()->create())
        ->get('/admin')
        ->assertOk()
        ->assertSee('Schichten heute')
        ->assertSee('Abmelden')
        ->assertDontSee('Welcome')
        ->assertDontSee('Sign out');
});

it('uses German validation messages', function () {
    $this->post('/anmelden/link', ['email' => ''])
        ->assertSessionHasErrors(['email' => 'E-Mail-Adresse muss ausgefüllt werden.']);
});

it('defaults to German when APP_LOCALE is empty', function () {
    $config = (function () {
        $_ENV['APP_LOCALE'] = $_SERVER['APP_LOCALE'] = '';
        putenv('APP_LOCALE=');
        Env::getRepository()->set('APP_LOCALE', '');

        return require base_path('config/app.php');
    })();

    expect($config['locale'])->toBe('de');
})->after(function () {
    Env::getRepository()->clear('APP_LOCALE');
});
