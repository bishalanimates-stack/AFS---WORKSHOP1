<?php

use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('students index displays layout navbar, footer, and empty message', function () {
    $user = User::factory()->create(['role' => 'user']);

    $response = $this->actingAs($user)->get(route('students.index'));

    $response->assertOk()
        ->assertSee('Training Institute')
        ->assertSee('Students')
        ->assertSee('Courses')
        ->assertSee('Log Out')
        ->assertSee('Training Institute Management System')
        ->assertSee('No students found.');
});

test('a student can be created, viewed, edited, and deleted', function () {
    $user = User::factory()->create(['role' => 'user']);
    $this->actingAs($user);

    $this->get(route('students.create'))
        ->assertOk()
        ->assertSee('Create Student');

    $storeResponse = $this->post(route('students.store'), [
        'name' => 'Alice Smith',
        'email' => 'alice@example.com',
        'phone' => '1234567890',
        'address' => '123 Main St',
        'date_of_birth' => '2000-05-15',
    ]);

    $storeResponse->assertRedirect(route('students.index'))
        ->assertSessionHas('success', 'Student Alice Smith created successfully!');

    $student = Student::where('email', 'alice@example.com')->firstOrFail();

    expect($student->date_of_birth)->not->toBeNull()
        ->and($student->date_of_birth->format('Y-m-d'))->toBe('2000-05-15')
        ->and($student->age)->toBeInt();

    $this->get(route('students.index'))
        ->assertOk()
        ->assertSee('Alice Smith')
        ->assertSee('Student Alice Smith created successfully!');

    $this->get(route('students.show', $student))
        ->assertOk()
        ->assertSee('Alice Smith')
        ->assertSee('15 May 2000');

    $this->get(route('students.edit', $student))
        ->assertOk()
        ->assertSee('2000-05-15');

    $updateResponse = $this->put(route('students.update', $student), [
        'name' => 'Alice Johnson',
        'email' => 'alice@example.com',
        'phone' => '0987654321',
        'address' => '456 Oak Ave',
        'date_of_birth' => '2000-05-15',
    ]);

    $updateResponse->assertRedirect(route('students.show', $student))
        ->assertSessionHas('success', 'Student updated successfully!');

    expect($student->fresh()->name)->toBe('Alice Johnson');

    $deleteResponse = $this->delete(route('students.destroy', $student));

    $deleteResponse->assertRedirect(route('students.index'))
        ->assertSessionHas('success', 'Student deleted successfully!');

    expect(Student::find($student->id))->toBeNull();
});

test('student validation rejects empty input and duplicate email', function () {
    $user = User::factory()->create(['role' => 'user']);
    $this->actingAs($user);

    $this->post(route('students.store'), [])
        ->assertSessionHasErrors(['name', 'email', 'phone']);

    Student::create([
        'name' => 'Existing Student',
        'email' => 'dup@example.com',
        'phone' => '1112223333',
    ]);

    $this->from(route('students.create'))
        ->post(route('students.store'), [
            'name' => 'Another Student',
            'email' => 'dup@example.com',
            'phone' => '4445556666',
        ])
        ->assertRedirect(route('students.create'))
        ->assertSessionHasErrors(['email']);
});

test('missing student returns 404', function () {
    $user = User::factory()->create(['role' => 'user']);

    $this->actingAs($user)->get('/students/9999')->assertNotFound();
});
