<?php

use App\Models\Course;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('courses index displays layout navbar, footer, and empty message', function () {
    $response = $this->get(route('courses.index'));

    $response->assertOk()
        ->assertSee('Training Institute')
        ->assertSee('Students')
        ->assertSee('Courses')
        ->assertSee('Training Institute Management System')
        ->assertSee('No courses found.');
});

test('a course can be created, viewed, edited, and deleted', function () {
    $this->get(route('courses.create'))
        ->assertOk()
        ->assertSee('Create Course');

    $storeResponse = $this->post(route('courses.store'), [
        'name' => 'Laravel Fundamentals',
        'code' => 'LAR101',
        'description' => 'Introductory Laravel course',
    ]);

    $storeResponse->assertRedirect(route('courses.index'))
        ->assertSessionHas('success', 'Course Laravel Fundamentals created successfully!');

    $course = Course::where('code', 'LAR101')->firstOrFail();

    $this->get(route('courses.index'))
        ->assertOk()
        ->assertSee('Laravel Fundamentals')
        ->assertSee('LAR101')
        ->assertSee('Course Laravel Fundamentals created successfully!');

    $this->get(route('courses.show', $course))
        ->assertOk()
        ->assertSee('Laravel Fundamentals')
        ->assertSee('Introductory Laravel course');

    $this->get(route('courses.edit', $course))
        ->assertOk()
        ->assertSee('LAR101');

    $updateResponse = $this->put(route('courses.update', $course), [
        'name' => 'Laravel Advanced',
        'code' => 'LAR101',
        'description' => 'Updated description',
    ]);

    $updateResponse->assertRedirect(route('courses.show', $course))
        ->assertSessionHas('success', 'Course updated successfully!');

    expect($course->fresh()->name)->toBe('Laravel Advanced');

    $deleteResponse = $this->delete(route('courses.destroy', $course));

    $deleteResponse->assertRedirect(route('courses.index'))
        ->assertSessionHas('success', 'Course deleted successfully!');

    expect(Course::find($course->id))->toBeNull();
});

test('course validation rejects empty input and duplicate code', function () {
    $this->post(route('courses.store'), [])
        ->assertSessionHasErrors(['name', 'code']);

    Course::create([
        'name' => 'Existing Course',
        'code' => 'CS101',
        'description' => 'First',
    ]);

    $this->from(route('courses.create'))
        ->post(route('courses.store'), [
            'name' => 'Duplicate Course',
            'code' => 'CS101',
        ])
        ->assertRedirect(route('courses.create'))
        ->assertSessionHasErrors(['code']);
});

test('missing course returns 404', function () {
    $this->get('/courses/9999')->assertNotFound();
});
