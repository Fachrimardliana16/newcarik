<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class NotaDinasRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('create_nota_dinas');
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'nomor' => 'required|string|max:255|unique:nota_dinas,nomor',
            'tanggal' => 'required|date',
            'kategori_nota_dinas_id' => 'required|exists:kategori_nota_dinas,id',
            'perihal' => 'required|string|max:255',
            'jenis' => 'required|in:permohonan_pengajuan,pemberitahuan_informasi,undangan_internal,instruksi_penugasan,laporan,tanggapan,koordinasi',
            'isi' => 'required|string',
            'dari_user_id' => 'required|exists:users,id',
            'kepada_user_id' => 'nullable|exists:users,id',
            'status' => 'required|in:Draft,Diajukan,Disetujui,Ditolak',
            'file_path' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:10240',
        ];
    }
}
