<?php

return [
    'array' => ':Attribute harus berupa daftar.',
    'boolean' => ':Attribute harus bernilai ya atau tidak.',
    'confirmed' => 'Ulangan :attribute tidak sama.',
    'current_password' => 'Password saat ini salah.',
    'email' => ':Attribute harus berupa alamat email yang benar.',
    'distinct' => ':Attribute tidak boleh ganda.',
    'enum' => ':Attribute yang dipilih tidak tersedia.',
    'exists' => ':Attribute yang dipilih tidak tersedia.',
    'integer' => ':Attribute harus berupa angka.',
    'max' => [
        'string' => ':Attribute maksimal :max karakter.',
    ],
    'min' => [
        'string' => ':Attribute minimal :min karakter.',
    ],
    'password' => [
        'letters' => ':Attribute harus memuat huruf.',
        'numbers' => ':Attribute harus memuat angka.',
    ],
    'required' => ':Attribute wajib diisi.',
    'string' => ':Attribute harus berupa teks.',
    'unique' => ':Attribute sudah terdaftar.',

    'attributes' => [
        'name' => 'nama',
        'email' => 'email',
        'password' => 'password',
        'current_password' => 'password saat ini',
        'role_id' => 'role',
        'permissions' => 'hak akses',
        'permissions.*' => 'hak akses',
        'can_view_archive' => 'izin arsip 1.0',
    ],
];
