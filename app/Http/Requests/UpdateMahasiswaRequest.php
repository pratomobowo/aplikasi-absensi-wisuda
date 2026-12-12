<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMahasiswaRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        // Route model binding memberi objek Mahasiswa; jangan digabung ke string aturan
        // (hasilnya JSON berkoma yang merusak parameter unique), pakai Rule::unique.
        $mahasiswa = $this->route('mahasiswa');

        return [
            'npm' => ['required', 'string', 'max:20', Rule::unique('mahasiswa', 'npm')->ignore($mahasiswa), 'regex:/^[A-Z0-9]+$/'],
            'nama' => ['required', 'string', 'max:255', "regex:/^[\\pL\\s.,'`\\-]+$/u"],
            'program_studi' => ['required', 'string', 'max:255'],
            'fakultas' => ['sometimes', 'nullable', 'string', 'max:255'],
            'ipk' => ['required', 'numeric', 'between:0,4', 'regex:/^\d+(\.\d{1,2})?$/'],
            'yudisium' => ['nullable', 'string', Rule::in(StoreMahasiswaRequest::YUDISIUM)],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s()]+$/'],
            'graduation_event_id' => ['nullable', 'integer', 'exists:graduation_events,id'],
            'nomor_kursi' => ['nullable', 'string', 'max:20'],
            'judul_skripsi' => ['nullable', 'string', 'max:2000'],
            'password' => ['nullable', 'string', 'min:6', 'max:100'],
            'foto_wisuda' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'npm.required' => 'NPM wajib diisi',
            'npm.unique' => 'NPM sudah terdaftar',
            'npm.regex' => 'NPM hanya boleh berisi huruf kapital dan angka',
            'nama.required' => 'Nama wajib diisi',
            'nama.regex' => 'Nama hanya boleh berisi huruf, spasi, titik, koma, apostrof, dan tanda hubung',
            'program_studi.required' => 'Program studi wajib diisi',
            'ipk.required' => 'IPK wajib diisi',
            'ipk.numeric' => 'IPK harus berupa angka',
            'ipk.between' => 'IPK harus antara 0.00 dan 4.00',
            'ipk.regex' => 'IPK harus berupa angka dengan maksimal 2 desimal',
            'yudisium.in' => 'Yudisium harus salah satu dari: Dengan Pujian, Sangat Memuaskan, Memuaskan',
            'email.email' => 'Format email tidak valid',
            'phone.regex' => 'Format nomor telepon tidak valid',
        ];
    }
}
