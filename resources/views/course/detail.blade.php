<x-layouts.app title="Course Details">
    <h1>Course Details</h1>

    <p><strong>ID:</strong> {{ $course->id }}</p>
    <p><strong>Name:</strong> {{ $course->name }}</p>
    <p><strong>Code:</strong> {{ $course->code }}</p>
    <p><strong>Description:</strong> {{ $course->description }}</p>

    <a href="{{ route('courses.edit', $course) }}" class="btn">Edit Course</a>
    <a href="{{ route('courses.index') }}">Back to Courses</a>
</x-layouts.app>
