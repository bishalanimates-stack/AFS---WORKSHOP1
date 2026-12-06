<?php

use App\Models\Course;
use App\Models\User;
use Database\Seeders\AdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

test('home page renders Training Institute layout and redirects authenticated guests from login', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('Training Institute Management System')
        ->assertSee('Login')
        ->assertSee('Register')
        ->assertDontSee('Deploy now');

    $user = User::factory()->create(['name' => 'Alex']);

    $this->actingAs($user)
        ->get('/')
        ->assertOk()
        ->assertSee('Welcome back, Alex.')
        ->assertSee('Manage Courses')
        ->assertSee('Manage Students');

    $this->actingAs($user)
        ->get(route('login'))
        ->assertRedirect(route('courses.index'));
});

test('guest sees register and login links in navbar and cannot access protected routes', function () {

    $this->get(route('login'))
        ->assertOk()
        ->assertSee('Register')
        ->assertSee('Login')
        ->assertDontSee('Log Out');

    $this->get(route('courses.index'))->assertRedirect(route('login'));
    $this->get(route('courses.create'))->assertRedirect(route('login'));
    $this->get(route('students.index'))->assertRedirect(route('login'));
    $this->get(route('students.create'))->assertRedirect(route('login'));
});

test('user can register with hashed password and receives default user role even if role=admin is sent', function () {
    $response = $this->post(route('register.post'), [
        'name' => 'Staff Member',
        'email' => 'staff@example.com',
        'password' => 'Secret@123',
        'password_confirmation' => 'Secret@123',
        'role' => 'admin',
    ]);

    $response->assertRedirect(route('courses.index'));
    $this->assertAuthenticated();

    $user = User::where('email', 'staff@example.com')->firstOrFail();

    expect($user->role)->toBe('user')
        ->and($user->password)->not->toBe('Secret@123')
        ->and(Hash::check('Secret@123', $user->password))->toBeTrue();
});

test('registration validation rejects invalid email, missing fields, mismatched passwords, and duplicate email', function () {
    $this->post(route('register.post'), [])
        ->assertSessionHasErrors(['name', 'email', 'password']);

    $this->post(route('register.post'), [
        'name' => 'Bad Email',
        'email' => 'not-an-email',
        'password' => 'Secret@123',
        'password_confirmation' => 'Mismatch@123',
    ])->assertSessionHasErrors(['email', 'password']);

    User::factory()->create(['email' => 'existing@example.com']);

    $this->post(route('register.post'), [
        'name' => 'Duplicate',
        'email' => 'existing@example.com',
        'password' => 'Secret@123',
        'password_confirmation' => 'Secret@123',
    ])->assertSessionHasErrors(['email']);
});

test('login authenticates valid credentials, regenerates session, and rejects invalid credentials', function () {
    $user = User::factory()->create([
        'email' => 'loginuser@example.com',
        'password' => 'Secret@123',
        'role' => 'user',
    ]);

    $this->from(route('login'))
        ->post(route('login.post'), [
            'email' => 'loginuser@example.com',
            'password' => 'wrong-password',
        ])
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors(['email']);

    $this->assertGuest();

    $oldSessionId = session()->getId();

    $this->post(route('login.post'), [
        'email' => 'loginuser@example.com',
        'password' => 'Secret@123',
    ])->assertRedirect(route('courses.index'));

    $this->assertAuthenticatedAs($user);
    expect(session()->getId())->not->toBe($oldSessionId);
});

test('logout invalidates session and blocks protected routes', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('logout'))
        ->assertRedirect(route('login'));

    $this->assertGuest();
    $this->get(route('courses.index'))->assertRedirect(route('login'));
    $this->get(route('students.index'))->assertRedirect(route('login'));
});

test('course ownership isolation and admin full access via gate', function () {
    $userA = User::factory()->create(['role' => 'user']);
    $userB = User::factory()->create(['role' => 'user']);

    $this->seed(AdminSeeder::class);
    $admin = User::where('email', 'admin@example.com')->firstOrFail();

    expect($admin->role)->toBe('admin')
        ->and(Hash::check('Admin@123', $admin->password))->toBeTrue();

    // User A creates a course; spoofed user_id in request is ignored
    $this->actingAs($userA)
        ->post(route('courses.store'), [
            'name' => 'User A Course',
            'code' => 'UA101',
            'description' => 'Private to User A',
            'user_id' => $userB->id,
        ])
        ->assertRedirect(route('courses.index'));

    $courseA = Course::where('code', 'UA101')->firstOrFail();
    expect($courseA->user_id)->toBe($userA->id);

    $this->actingAs($userA)
        ->get(route('courses.index'))
        ->assertOk()
        ->assertSee('User A Course');

    session()->flush();

    // User B cannot see User A's course in index or access show/edit/update/destroy
    $this->actingAs($userB)
        ->get(route('courses.index'))
        ->assertOk()
        ->assertSee('No courses found.')
        ->assertDontSee('User A Course');

    $this->actingAs($userB)->get(route('courses.show', $courseA))->assertForbidden();
    $this->actingAs($userB)->get(route('courses.edit', $courseA))->assertForbidden();
    $this->actingAs($userB)->put(route('courses.update', $courseA), [
        'name' => 'Hacked',
        'code' => 'UA101',
    ])->assertForbidden();
    $this->actingAs($userB)->delete(route('courses.destroy', $courseA))->assertForbidden();

    // Admin can see, view, edit, update, and delete User A's course
    $this->actingAs($admin)
        ->get(route('courses.index'))
        ->assertOk()
        ->assertSee('User A Course');

    $this->actingAs($admin)->get(route('courses.show', $courseA))->assertOk();
    $this->actingAs($admin)->get(route('courses.edit', $courseA))->assertOk();
    $this->actingAs($admin)->put(route('courses.update', $courseA), [
        'name' => 'Admin Updated Course',
        'code' => 'UA101',
    ])->assertRedirect(route('courses.show', $courseA));
    expect($courseA->fresh()->name)->toBe('Admin Updated Course');

    $this->actingAs($admin)->delete(route('courses.destroy', $courseA))
        ->assertRedirect(route('courses.index'));
    expect(Course::find($courseA->id))->toBeNull();
});

test('students are shared across all authenticated users', function () {
    $userA = User::factory()->create(['role' => 'user']);
    $userB = User::factory()->create(['role' => 'user']);

    $this->actingAs($userA)->post(route('students.store'), [
        'name' => 'Shared Student',
        'email' => 'shared@example.com',
        'phone' => '1234567890',
    ])->assertRedirect(route('students.index'));

    $this->actingAs($userB)
        ->get(route('students.index'))
        ->assertOk()
        ->assertSee('Shared Student');
});
