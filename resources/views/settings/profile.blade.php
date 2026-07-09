@extends('master.master')

@section('title', 'My Profile')
@section('page_title', 'My Profile')

@section('content')
@php
    $profilePhoto = $user->photo ? asset('public/'.$user->photo) : asset('public/assets/images/default-avatar.png');
@endphp

<div class="settings-profile-page">
    <div class="card profile-card">
        <div class="card-header d-flex align-items-center justify-content-between gap-3">
            <div>
                <h5 class="mb-1">Profile & Security</h5>
                <p class="text-muted mb-0">Update your personal information, profile photo and password.</p>
            </div>
        </div>

        <div class="card-body">
            <form action="{{ route('settings.profile.update') }}" method="POST" enctype="multipart/form-data">
                @csrf

                <div class="row g-4 align-items-start">
                    <div class="col-lg-4">
                        <div class="profile-photo-card">
                            <img
                                src="{{ $profilePhoto }}"
                                id="profilePhotoPreview"
                                data-default-src="{{ $profilePhoto }}"
                                class="profile-photo-preview"
                                alt="Profile photo preview">

                            <div class="mt-3">
                                <label class="form-label">Profile Photo</label>
                                <input
                                    type="file"
                                    name="photo"
                                    class="form-control"
                                    accept="image/png,image/jpeg,image/webp"
                                    data-image-preview="#profilePhotoPreview"
                                    data-preview-default="{{ $profilePhoto }}">
                                <small class="form-hint">PNG, JPG, JPEG or WEBP. Preview will show before upload.</small>
                                @error('photo')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-8">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Name</label>
                                <input type="text" name="name" class="form-control" value="{{ old('name', $user->name) }}" required>
                                @error('name')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Email</label>
                                <input type="email" name="email" class="form-control" value="{{ old('email', $user->email) }}" required>
                                @error('email')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Phone</label>
                                <input type="text" name="phone" class="form-control" value="{{ old('phone', $user->phone) }}">
                                @error('phone')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Designation</label>
                                <select class="form-select" name="designation_id" data-choices data-placeholder="Select designation">
                                    <option value="">Select designation</option>
                                    @foreach($designations as $designation)
                                        <option value="{{ $designation->id }}" @selected(old('designation_id', $user->designation_id) == $designation->id)>
                                            {{ $designation->name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('designation_id')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">New Password</label>
                                <div class="input-icon-group">
                                    <input type="password" id="profilePassword" name="password" class="form-control" autocomplete="new-password">
                                    <i class="bi bi-eye toggle-password" data-target="#profilePassword"></i>
                                </div>
                                @error('password')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Confirm Password</label>
                                <div class="input-icon-group">
                                    <input type="password" id="profilePasswordConfirm" name="password_confirmation" class="form-control" autocomplete="new-password">
                                    <i class="bi bi-eye toggle-password" data-target="#profilePasswordConfirm"></i>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex justify-content-end mt-4">
                            <button class="btn btn-brand" type="submit">
                                <i class="bi bi-check2-circle me-1"></i> Update Profile
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
