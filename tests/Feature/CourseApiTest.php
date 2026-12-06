<?php

use App\Models\Course;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('courses api lists, creates, shows, updates, and deletes courses', function () {
    $this->getJson('/api/courses')
        ->assertOk()
        ->assertExactJson(['data' => []]);

    $createResponse = $this->postJson('/api/courses', [
        'name' => 'REST APIs in Laravel',
        'code' => 'API201',
        'description' => 'Building RESTful services',
    ]);

    $createResponse->assertCreated()
        ->assertJsonStructure([
            'data' => ['id', 'name', 'code', 'description'],
        ])
        ->assertJsonPath('data.name', 'REST APIs in Laravel')
        ->assertJsonPath('data.code', 'API201');

    $courseId = $createResponse->json('data.id');

    $this->getJson('/api/courses')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $courseId);

    $this->getJson("/api/courses/{$courseId}")
        ->assertOk()
        ->assertJsonPath('data.id', $courseId)
        ->assertJsonPath('data.code', 'API201');

    $this->putJson("/api/courses/{$courseId}", [
        'name' => 'REST APIs Mastery',
        'code' => 'API201',
        'description' => 'Updated course description',
    ])
        ->assertOk()
        ->assertJsonPath('data.name', 'REST APIs Mastery')
        ->assertJsonPath('data.description', 'Updated course description');

    $this->deleteJson("/api/courses/{$courseId}")
        ->assertNoContent();

    expect(Course::find($courseId))->toBeNull();
});

test('courses api returns 422 on invalid input or duplicate code and 404 when missing', function () {
    $this->postJson('/api/courses', [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name', 'code']);

    $existing = Course::create([
        'name' => 'Course One',
        'code' => 'CS101',
        'description' => 'Intro',
    ]);

    $this->postJson('/api/courses', [
        'name' => 'Course Two',
        'code' => 'CS101',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['code']);

    $other = Course::create([
        'name' => 'Course Three',
        'code' => 'CS102',
    ]);

    $this->putJson("/api/courses/{$other->id}", [
        'name' => 'Course Three',
        'code' => $existing->code,
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['code']);

    $this->getJson('/api/courses/9999')->assertNotFound();
});
