<!DOCTYPE html>
<html>
<head>
    <title>Courses</title>
</head>
<body>

<h1>Courses</h1>

@if(session('success'))
    <p>{{ session('success') }}</p>
@endif

<a href="/courses/create">Create Course</a>

<table border="1" cellpadding="10">
    <tr>
        <th>ID</th>
        <th>Name</th>
        <th>Code</th>
        <th>Actions</th>
    </tr>

    @forelse($courses as $course)
        <tr>
            <td>{{ $course->id }}</td>
            <td>{{ $course->name }}</td>
            <td>{{ $course->code }}</td>
            <td>
                <a href="/courses/{{ $course->id }}">View</a>
                <a href="/courses/{{ $course->id }}/edit">Edit</a>

                <form action="/courses/{{ $course->id }}" method="POST" style="display:inline">
                    @csrf
                    @method('DELETE')
                    <button type="submit">Delete</button>
                </form>
            </td>
        </tr>
    @empty
        <tr>
            <td colspan="4">No courses found.</td>
        </tr>
    @endforelse
</table>

</body>
</html>