<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProfileControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_users_can_view_profile_settings(): void
    {
        $user = User::factory()->create(['name' => 'Dormitory Manager']);

        $this->actingAs($user)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('Profile settings')
            ->assertSee('value="Dormitory Manager"', false)
            ->assertSee('name="current_password"', false)
            ->assertSee('name="password_confirmation"', false)
            ->assertSee('aria-label="Main navigation"', false)
            ->assertSee('Settings');
    }

    public function test_users_can_update_their_name_and_extra_fields_are_ignored(): void
    {
        $user = User::factory()->create([
            'name' => 'Old Name',
            'email' => 'manager@example.com',
        ]);

        $this->actingAs($user)
            ->put(route('profile.update'), [
                'name' => '  New Name  ',
                'email' => 'changed@example.com',
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas('success', 'Your profile name was updated.');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'New Name',
            'email' => 'manager@example.com',
        ]);
    }

    public function test_profile_name_is_required_and_invalid_updates_are_not_saved(): void
    {
        $user = User::factory()->create(['name' => 'Original Name']);

        $this->actingAs($user)
            ->from(route('profile.edit'))
            ->put(route('profile.update'), ['name' => '   '])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHasErrors([
                'name' => 'Enter your name.',
            ]);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Original Name',
        ]);
    }

    public function test_users_can_change_their_password_with_their_current_password(): void
    {
        $user = User::factory()->create(['password' => 'old-password']);

        $this->actingAs($user)
            ->put(route('profile.password.update'), [
                'current_password' => 'old-password',
                'password' => 'new-secure-password',
                'password_confirmation' => 'new-secure-password',
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas('success', 'Your password was updated.');

        $this->assertTrue(Hash::check('new-secure-password', $user->fresh()->password));
    }

    public function test_password_change_rejects_an_incorrect_current_password(): void
    {
        $user = User::factory()->create(['password' => 'old-password']);

        $this->actingAs($user)
            ->from(route('profile.edit'))
            ->put(route('profile.password.update'), [
                'current_password' => 'incorrect-password',
                'password' => 'new-secure-password',
                'password_confirmation' => 'new-secure-password',
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHasErrors([
                'current_password' => 'Your current password is incorrect.',
            ]);

        $this->assertTrue(Hash::check('old-password', $user->fresh()->password));
    }

    public function test_password_change_requires_the_current_password(): void
    {
        $user = User::factory()->create(['password' => 'old-password']);

        $this->actingAs($user)
            ->from(route('profile.edit'))
            ->put(route('profile.password.update'), [
                'password' => 'new-secure-password',
                'password_confirmation' => 'new-secure-password',
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHasErrors([
                'current_password' => 'Enter your current password.',
            ]);

        $this->assertTrue(Hash::check('old-password', $user->fresh()->password));
    }

    public function test_password_change_rejects_passwords_that_do_not_match_confirmation(): void
    {
        $user = User::factory()->create(['password' => 'old-password']);

        $this->actingAs($user)
            ->from(route('profile.edit'))
            ->put(route('profile.password.update'), [
                'current_password' => 'old-password',
                'password' => 'new-secure-password',
                'password_confirmation' => 'different-password',
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHasErrors([
                'password' => 'The new password confirmation does not match.',
            ]);

        $this->assertTrue(Hash::check('old-password', $user->fresh()->password));
    }

    public function test_password_change_rejects_passwords_shorter_than_eight_characters(): void
    {
        $user = User::factory()->create(['password' => 'old-password']);

        $this->actingAs($user)
            ->from(route('profile.edit'))
            ->put(route('profile.password.update'), [
                'current_password' => 'old-password',
                'password' => 'short',
                'password_confirmation' => 'short',
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('old-password', $user->fresh()->password));
    }

    public function test_guests_are_redirected_to_login_from_profile_settings(): void
    {
        $this->get(route('profile.edit'))
            ->assertRedirect(route('login'));

        $this->put(route('profile.password.update'), [
            'current_password' => 'old-password',
            'password' => 'new-secure-password',
            'password_confirmation' => 'new-secure-password',
        ])->assertRedirect(route('login'));
    }
}
