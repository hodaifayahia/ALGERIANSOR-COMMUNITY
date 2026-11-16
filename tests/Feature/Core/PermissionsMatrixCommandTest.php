<?php

use Illuminate\Support\Facades\File;

beforeEach(function (): void {
    $this->matrixPath = 'storage/framework/testing/permissions-'.uniqid().'.md';
});

afterEach(function (): void {
    File::delete(base_path($this->matrixPath));
});

it('writes the permissions matrix grouped by subject with one column per role', function (): void {
    $this->artisan('asr:permissions-matrix', ['--path' => $this->matrixPath])->assertSuccessful();

    $markdown = File::get(base_path($this->matrixPath));

    expect($markdown)->toStartWith('# Permissions matrix')
        ->toContain('| Permission | Meaning | `admin` | `teacher` | `student` | `media_cell` |')
        ->toContain('### Users')
        ->toContain('### Faculties')
        ->toContain('### Settings pages')
        ->toContain('| `Access:AdminPanel` | Enter the admin panel | ✅ | — | — | ✅ |')
        ->toContain('| `Delete:User` | Delete users | ✅ | — | — | — |')
        ->toContain('| `View:ManageGeneralSettings` | Open the general settings page | ✅ | — | — | — |')
        ->toContain('## Panel access')
        ->toContain('## Business rules enforced in policies')
        ->toContain('مدير المنصة');

    foreach (config('asr-permissions.permissions') as $permission) {
        expect($markdown)->toContain("| `{$permission}` |");
    }
});

it('reports an outdated matrix in check mode', function (): void {
    $this->artisan('asr:permissions-matrix', ['--path' => $this->matrixPath, '--check' => true])->assertFailed();

    $this->artisan('asr:permissions-matrix', ['--path' => $this->matrixPath])->assertSuccessful();
    $this->artisan('asr:permissions-matrix', ['--path' => $this->matrixPath, '--check' => true])->assertSuccessful();

    File::append(base_path($this->matrixPath), 'manual edit');

    $this->artisan('asr:permissions-matrix', ['--path' => $this->matrixPath, '--check' => true])->assertFailed();
});

it('keeps docs/permissions.md in sync with the config', function (): void {
    $this->artisan('asr:permissions-matrix', ['--check' => true])->assertSuccessful();
});
