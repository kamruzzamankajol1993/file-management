@if(session('success'))
    <div class="alert app-alert alert-success alert-dismissible fade show" role="alert" data-auto-dismiss-alert>
        <div class="app-alert-icon"><i class="bi bi-check-circle-fill"></i></div>
        <div class="app-alert-content">{{ session('success') }}</div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

@if(session('warning'))
    <div class="alert app-alert alert-warning alert-dismissible fade show" role="alert" data-auto-dismiss-alert>
        <div class="app-alert-icon"><i class="bi bi-exclamation-triangle-fill"></i></div>
        <div class="app-alert-content">{{ session('warning') }}</div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

@if(session('error'))
    <div class="alert app-alert alert-danger alert-dismissible fade show" role="alert" data-auto-dismiss-alert>
        <div class="app-alert-icon"><i class="bi bi-x-circle-fill"></i></div>
        <div class="app-alert-content">{{ session('error') }}</div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

@if($errors->any())
    <div class="alert app-alert alert-danger alert-dismissible fade show" role="alert" data-auto-dismiss-alert>
        <div class="app-alert-icon"><i class="bi bi-x-circle-fill"></i></div>
        <div class="app-alert-content">
            <strong>Please fix the following errors:</strong>
            <ul class="mb-0 mt-1 ps-3">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif
