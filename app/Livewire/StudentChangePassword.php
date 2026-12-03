<?php

namespace App\Livewire;

use App\Services\ActivityLogService;
use Livewire\Component;
use Illuminate\Support\Facades\Hash;

class StudentChangePassword extends Component
{
    public $current_password = '';
    public $new_password = '';
    public $confirm_password = '';
    public $message = '';
    public $message_type = '';


    public function rules()
    {
        return [
            'current_password' => 'required|min:1',
            'new_password' => 'required|min:8|different:current_password',
            'confirm_password' => 'required|same:new_password',
        ];
    }

    public function messages()
    {
        return [
            'current_password.required' => 'Isi password yang Anda pakai untuk masuk tadi',
            'new_password.required' => 'Isi password baru, minimal 8 karakter',
            'new_password.min' => 'Password baru minimal 8 karakter. Tambahkan beberapa karakter lagi',
            'new_password.different' => 'Pilih password baru yang berbeda dari password saat ini',
            'confirm_password.required' => 'Ulangi password baru di sini',
            'confirm_password.same' => 'Belum sama dengan password baru. Ketik ulang password baru yang sama',
        ];
    }

    public function changePassword()
    {
        $this->validate();

        $mahasiswa = auth('mahasiswa')->user();

        // Verify current password
        // Galat ditautkan ke isiannya, supaya fokus dan pembaca layar langsung menunjuk kolom yang salah.
        if (!Hash::check($this->current_password, $mahasiswa->password)) {
            $this->addError('current_password', 'Password saat ini salah. Periksa lagi, atau hubungi panitia bila lupa.');
            return;
        }

        // Update password and mark as changed
        $mahasiswa->update([
            'password' => Hash::make($this->new_password),
            'password_changed_at' => now(),
        ]);

        // Log password change activity
        ActivityLogService::logPasswordChange(
            "Changed password for mahasiswa: {$mahasiswa->nama} (NPM: {$mahasiswa->npm})"
        );

        $this->message = 'Password baru tersimpan. Membuka dashboard…';
        $this->message_type = 'success';

        // Redirect to dashboard using Livewire redirect
        return $this->redirect(route('student.dashboard'), navigate: true);
    }

    public function render()
    {
        return view('livewire.student-change-password')
            ->layout('layouts.student')
            ->title('Ubah Password - E-Wisuda');
    }
}
