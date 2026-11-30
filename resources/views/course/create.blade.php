<!DOCTYPE html>
<html>
<head>
    <title>Create Course</title>
</head>
<body>

<h1>Create Course</h1>

@if($errors->any())
    <ul>
        @foreach($errors->all() as $error)
            <li>{{ $error }}</li>
        @endforeach
    </ul>
@endif

<form action="/courses" method="POST">
    @csrf

    <label>Course Name</label>
    <input type="text" name="name" value="{{ old('name') }}">
    <br><br>

    <label>Course Code</label>
    <input type="text" name="code" value="{{ old('code') }}">
    <br><br>

    <label>Description</label>
    <textarea name="description">{{ old('description') }}</textarea>
    <br><br>

    <button type="submit">Create Course</button>
</form>

<br>
<a href="/courses">Back to Courses</a>

</body>
</html>