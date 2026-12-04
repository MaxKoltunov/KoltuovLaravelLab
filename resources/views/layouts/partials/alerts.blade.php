@if (session('success'))
    <div class="alert alert-success mt-3" role="status">
        {{ session('success') }}
    </div>
@endif

@if (session('warning'))
    <div class="alert alert-warning mt-3" role="alert">
        {{ session('warning') }}
    </div>
@endif

@error('restore')
    <div class="alert alert-danger mt-3" role="alert">{{ $message }}</div>
@enderror
