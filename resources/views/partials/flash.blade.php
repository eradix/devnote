@if (session('status'))
    <div class="alert-ok mb-6">{{ session('status') }}</div>
@endif

@if ($errors->any())
    <div class="alert-error mb-6">
        <ul class="list-inside list-disc space-y-1">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
