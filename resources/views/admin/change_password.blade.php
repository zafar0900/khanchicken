@extends('layouts.admin')

@section('title', 'Change password')

@section('content')
    <div class="mx-auto max-w-xl">
        <a data-animate href="{{ route('admin.dashboard') }}" class="text-sm font-semibold text-navy-700/70 hover:text-ember-600">&larr; Back to dashboard</a>

        <div data-animate class="mt-4 rounded-3xl bg-white p-6 shadow-sm ring-1 ring-navy-100 sm:p-8">
            <h1 class="font-display text-3xl font-extrabold text-navy-800">Change password</h1>
            <p class="mt-1 text-navy-700/70">Use at least 8 characters. Pick something you don't use anywhere else.</p>

            <form method="POST" action="{{ route('admin.password.update') }}" class="mt-8 space-y-5">
                @csrf
                @method('PUT')

                @foreach ([
                    ['name' => 'current_password', 'label' => 'Current password', 'autocomplete' => 'current-password'],
                    ['name' => 'new_password', 'label' => 'New password', 'autocomplete' => 'new-password'],
                    ['name' => 'new_password_confirmation', 'label' => 'Confirm new password', 'autocomplete' => 'new-password'],
                ] as $field)
                    <div>
                        <label for="{{ $field['name'] }}" class="text-sm font-semibold text-navy-800">{{ $field['label'] }}</label>
                        <input id="{{ $field['name'] }}" name="{{ $field['name'] }}" type="password" autocomplete="{{ $field['autocomplete'] }}" required
                               @class([
                                   'mt-2 w-full rounded-2xl border bg-white px-4 py-3.5 text-navy-800 outline-none transition focus:border-ember-500 focus:ring-4 focus:ring-ember-300/40',
                                   'border-comb-500' => $errors->has($field['name']),
                                   'border-navy-100' => ! $errors->has($field['name']),
                               ])>
                        @error($field['name'])
                            <p class="mt-1.5 text-sm text-comb-500">{{ $message }}</p>
                        @enderror
                    </div>
                @endforeach

                <div class="flex flex-col-reverse gap-3 pt-2 sm:flex-row sm:justify-end">
                    <a href="{{ route('admin.dashboard') }}" class="btn-ghost justify-center !py-3">Cancel</a>
                    <button type="submit" class="btn-primary justify-center">Update password</button>
                </div>
            </form>
        </div>
    </div>
@endsection
