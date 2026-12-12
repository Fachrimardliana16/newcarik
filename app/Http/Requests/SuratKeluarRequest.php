<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class SuratKeluarRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('create_surat::keluar');
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'nomor_surat' => 'required|string|max:255|unique:surat_keluars,nomor_surat',
            'tanggal_surat' => 'required|date',
            'tujuan' => 'required|string|max:255',
            'is_internal' => 'boolean',
            'tujuan_user_id' => 'nullable|exists:users,id',
            'perihal' => 'required|string|max:255',
            'sifat' => 'required|in:Biasa,Segera,Sangat Segera,Rahasia',
            'status' => 'required|in:Draft,Review,Signed,Sent,Archived',
            'isi_surat' => 'required|string',
            'tembusan' => 'nullable|array',
            'file_path' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:10240',
            'penandatangan_id' => 'nullable|exists:users,id',
            'template_id' => 'nullable|exists:template_surats,id',
            'klasifikasi_arsip_id' => 'nullable|exists:klasifikasi_arsips,id',
            'status_surat_id' => 'nullable|exists:status_surats,id',
            'tampilkan_header' => 'boolean',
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
            'file_path.mimes' => 'File harus berformat PDF, JPG, atau PNG.',
            'file_path.max' => 'Ukuran file maksimal 10MB.',
        ];
    }
}
