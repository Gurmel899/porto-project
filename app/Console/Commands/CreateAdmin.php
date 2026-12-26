<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Rules\SafePasswordLength;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

class CreateAdmin extends Command
{
    protected $signature = 'admin:create';

    protected $description = 'Buat akun admin baru tanpa mengubah akun yang sudah ada';

    public function handle(): int
    {
        $data = [
            'name' => trim((string) $this->ask('Nama')),
            'email' => trim((string) $this->ask('Email')),
            'password' => $this->secret('Kata sandi (12-72 karakter)'),
            'password_confirmation' => $this->secret('Ulangi kata sandi'),
        ];
        $validator = Validator::make($data, [
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:255|unique:users',
            'password' => ['required', 'string', 'min:12', 'max:72', 'confirmed', new SafePasswordLength],
        ]);
        if ($validator->fails()) {
            $this->error($validator->errors()->first());

            return self::FAILURE;
        }

        $admin = new User($validator->validated());
        $admin->is_admin = true;
        $admin->save();
        $this->info('Admin dibuat. Masuk melalui /admin/login.');

        return self::SUCCESS;
    }
}
