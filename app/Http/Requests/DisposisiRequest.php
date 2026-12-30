<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class DisposisiRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('create_disposisi');
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'surat_masuk_id' => 'nullable|exists:surat_masuks,id',
            'surat_keluar_id' => 'nullable|exists:surat_keluars,id',
            'dari_user_id' => 'required|exists:users,id',
            'kepada_user_id' => 'required|exists:users,id',
            'instruksi' => 'required|string',
            'prioritas' => 'required|in:Rendah,Sedang,Tinggi,Urgen',
            'status' => 'required|in:Pending,Diterima,Diproses,Diteruskan,Selesai,Dikembalikan',
            'batas_waktu' => 'nullable|date',
            'catatan_pengembalian' => 'nullable|string',
        ];
    }
}
