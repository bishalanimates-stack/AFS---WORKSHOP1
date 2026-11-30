<!DOCTYPE html>
<html>
<head>
    <title>Edit Course</title>
</head>
<body>

<h1>Edit Course</h1>

@if($errors->any())
    <ul>
        @foreach($errors->all() as $error)
            <li>{{ $error }}</li>
        @endforeach
    </ul>
@endif

<form action="/courses/{{ $course->id }}" method="POST">
    @csrf
    @method('PUT')

    <label>Course Name</label>
    <input type="text" name="name" value="{{ old('name', $course->name) }}">
    <br><br>

    <label>Course Code</label>
    <input type="text" name="code" value="{{ old('code', $course->code) }}">
    <br><br>

    <label>Description</label>
    <textarea name="description">{{ old('description', $course->description) }}</textarea>
    <br><br>

    <button type="submit">Update Course</button>
</form>

</body>
</html>