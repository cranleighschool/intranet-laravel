<?php

use App\Enums\School;
use App\Models\User;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;

function fakeGoogleUser(string $email, string $id = '123'): void
{
    $googleUser = (new SocialiteUser)->map(['id' => $id, 'name' => 'Pat Example', 'email' => $email, 'avatar' => 'https://example.com/a.jpg']);

    Socialite::shouldReceive('driver->user')->andReturn($googleUser);
}

it('signs in a new Cranleigh user as staff', function () {
    fakeGoogleUser('pex@cranleigh.org');

    $this->get(route('auth.google.callback'))->assertRedirect(route('home'));

    $user = User::sole();
    $this->assertAuthenticatedAs($user);
    expect($user->hasRole('staff'))->toBeTrue()->and($user->google_id)->toBe('123');
});

it('uses the pupil email pattern for new users', function () {
    config(['intranet.pupil_email_pattern' => '/^\d{2}[a-z]+@cranleigh\.org$/']);
    fakeGoogleUser('24smithj@cranleigh.org');

    $this->get(route('auth.google.callback'));

    expect(User::sole()->hasRole('pupil'))->toBeTrue();
});

it('keeps roles for someone set up before they signed in', function () {
    $admin = schoolAdmin(School::Prep);
    $admin->update(['email' => 'pex@cranleigh.org', 'google_id' => null]);
    fakeGoogleUser('pex@cranleigh.org');

    $this->get(route('auth.google.callback'));

    expect(User::count())->toBe(1)->and($admin->fresh()->canAccessAdmin())->toBeTrue();
});

it('refuses accounts outside the Cranleigh domain', function () {
    fakeGoogleUser('someone@gmail.com');

    $this->get(route('auth.google.callback'))->assertRedirect(route('login'));

    $this->assertGuest();
    expect(User::count())->toBe(0);
});
