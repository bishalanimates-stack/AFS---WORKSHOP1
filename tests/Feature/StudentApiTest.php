<?php

use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('students api lists, creates, shows, updates, and deletes students', function () {
    $this->getJson('/api/students')
        ->assertOk()
        ->assertExactJson(['data' => []]);

    $createResponse = $this->postJson('/api/students', [
        'name' => 'Jane Doe',
        'email' => 'jane@example.com',
        'phone' => '5551234567',
        'address' => '789 Pine Rd',
        'date_of_birth' => '2001-03-10',
    ]);

    $createResponse->assertCreated()
        ->assertJsonStructure([
            'data' => ['id', 'name', 'email', 'phone', 'address', 'date_of_birth', 'age'],
        ])
        ->assertJsonPath('data.name', 'Jane Doe')
        ->assertJsonPath('data.email', 'jane@example.com')
        ->assertJsonPath('data.date_of_birth', '2001-03-10');

    $studentId = $createResponse->json('data.id');

    $this->getJson('/api/students')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $studentId);

    $this->getJson("/api/students/{$studentId}")
        ->assertOk()
        ->assertJsonPath('data.id', $studentId)
        ->assertJsonPath('data.name', 'Jane Doe');

    $this->putJson("/api/students/{$studentId}", [
        'name' => 'Jane Updated',
        'email' => 'jane@example.com',
        'phone' => '5559876543',
        'address' => '101 Elm St',
        'date_of_birth' => '2001-03-10',
    ])
        ->assertOk()
        ->assertJsonPath('data.name', 'Jane Updated')
        ->assertJsonPath('data.phone', '5559876543');

    $this->deleteJson("/api/students/{$studentId}")
        ->assertNoContent();

    expect(Student::find($studentId))->toBeNull();
});

test('students api returns 422 on invalid input or duplicate email and 404 when missing', function () {
    $this->postJson('/api/students', [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name', 'email', 'phone']);

    $existing = Student::create([
        'name' => 'First',
        'email' => 'taken@example.com',
        'phone' => '1112223333',
    ]);

    $this->postJson('/api/students', [
        'name' => 'Second',
        'email' => 'taken@example.com',
        'phone' => '4445556666',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['email']);

    $other = Student::create([
        'name' => 'Other',
        'email' => 'other@example.com',
        'phone' => '7778889999',
    ]);

    $this->putJson("/api/students/{$other->id}", [
        'name' => 'Other',
        'email' => $existing->email,
        'phone' => '7778889999',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['email']);

    $this->getJson('/api/students/9999')->assertNotFound();
});
