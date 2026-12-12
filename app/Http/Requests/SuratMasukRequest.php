<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class SuratMasukRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('create_surat::masuk');
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'nomor_surat' => 'required|string|max:255|unique:surat_masuks,nomor_surat',
            'nomor_agenda' => 'required|string|max:255|unique:surat_masuks,nomor_agenda',
            'tanggal_surat' => 'required|date',
            'tanggal_diterima' => 'required|date',
            'pengirim' => 'required|string|max:255',
            'perihal' => 'required|string|max:255',
            'sifat' => 'required|in:Biasa,Segera,Sangat Segera,Rahasia',
            'status' => 'required|in:Pending,Didisposisi,Diproses,Selesai',
            'isi_ringkas' => 'nullable|string',
            'file_path' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:10240',
            'klasifikasi_arsip_id' => 'nullable|exists:klasifikasi_arsips,id',
            'status_surat_id' => 'nullable|exists:status_surats,id',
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
            'nomor_surat.unique' => 'Nomor surat sudah terdaftar.',
            'nomor_agenda.unique' => 'Nomor agenda sudah terdaftar.',
            'file_path.mimes' => 'File harus berformat PDF, JPG, atau PNG.',
            'file_path.max' => 'Ukuran file maksimal 10MB.',
        ];
    }
}
