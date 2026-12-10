<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreGraduationEventRequest extends FormRequest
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
        return [
            'name' => ['required', 'string', 'max:255'],
            'date' => ['required', 'date', 'after_or_equal:today'],
            'time' => ['required', 'date_format:H:i'],
            'waktu_selesai' => ['nullable', 'date_format:H:i', 'after:time'],
            'waktu_tamu' => ['nullable', 'date_format:H:i'],
            'waktu_tamu_selesai' => ['nullable', 'date_format:H:i', 'after:' . ($this->filled('waktu_tamu') ? 'waktu_tamu' : 'time')],
            'location_name' => ['required', 'string', 'max:255'],
            'location_address' => ['required', 'string'],
            'location_lat' => ['nullable', 'numeric', 'between:-90,90'],
            'location_lng' => ['nullable', 'numeric', 'between:-180,180'],
            'maps_url' => ['nullable', 'url', 'max:2048'],
            'is_active' => ['boolean'],
            'status' => ['required', 'in:upcoming,active,completed'],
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
            'name.required' => 'Nama acara wajib diisi',
            'date.required' => 'Tanggal acara wajib diisi',
            'date.after_or_equal' => 'Tanggal acara tidak boleh di masa lalu',
            'time.required' => 'Waktu acara wajib diisi',
            'time.date_format' => 'Format waktu tidak valid (gunakan HH:MM)',
            'waktu_tamu.date_format' => 'Format jam hadir tamu tidak valid (gunakan HH:MM)',
            'waktu_selesai.date_format' => 'Format jam selesai tidak valid (gunakan HH:MM)',
            'waktu_selesai.after' => 'Jam selesai harus setelah jam mulai acara',
            'waktu_tamu_selesai.date_format' => 'Format jam selesai tamu tidak valid (gunakan HH:MM)',
            'waktu_tamu_selesai.after' => 'Jam selesai tamu harus setelah jam hadir tamu',
            'location_name.required' => 'Nama lokasi wajib diisi',
            'location_address.required' => 'Alamat lokasi wajib diisi',
            'location_lat.between' => 'Latitude harus antara -90 dan 90',
            'location_lng.between' => 'Longitude harus antara -180 dan 180',
        ];
    }
}
