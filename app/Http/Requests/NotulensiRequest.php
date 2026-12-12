<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class NotulensiRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('create_notulensi');
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'tanggal' => 'required|date',
            'tempat' => 'required|string|max:255',
            'agenda' => 'required|string|max:255',
            'pimpinan_rapat' => 'required|string|max:255',
            'notulis_id' => 'required|exists:users,id',
            'peserta' => 'nullable|array',
            'peserta.*' => 'exists:users,id',
            'isi_notulensi' => 'required|string',
            'file_path' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:10240',
            'status' => 'required|in:Draft,Menunggu Approval,Approved',
            'approved_by' => 'nullable|exists:users,id',
            'approved_at' => 'nullable|date',
        ];
    }
}
