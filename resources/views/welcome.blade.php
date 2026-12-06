<x-layouts.app title="Home">
    <h1>Training Institute Management System</h1>

    @auth
        <p>Welcome back, {{ auth()->user()->name }}.</p>
        <p>
            <a href="{{ route('courses.index') }}" class="btn">Manage Courses</a>
            <a href="{{ route('students.index') }}" class="btn">Manage Students</a>
        </p>
    @else
        <p>Please log in or register to manage courses and students.</p>
        <p>
            <a href="{{ route('login') }}" class="btn">Login</a>
            <a href="{{ route('register') }}" class="btn">Register</a>
        </p>
    @endauth
</x-layouts.app>
