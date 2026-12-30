<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TemplateSurat extends Model
{
    use HasFactory;

    public const KATEGORI = [
        'undangan' => 'Undangan',
        'pemberitahuan' => 'Pemberitahuan',
        'permohonan' => 'Permohonan',
        'penawaran' => 'Penawaran',
        'tagihan' => 'Tagihan',
        'teguran' => 'Teguran',
        'kuasa' => 'Kuasa',
        'perjanjian-kerja-sama' => 'Perjanjian Kerja Sama',
    ];

    protected $fillable = [
        'name', 'kategori', 'content', 'description', 'kop_surat', 'logo_surat',
        'fields', 'file_path', 'original_name', 'mime_type', 'file_size',
        'file_size_asli', 'file_hash', 'aktif',
    ];

    protected $casts = [
        'aktif' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $model) {
            if ($model->content === null) {
                $model->content = '';
            }
        });
    }

    public function getKategoriLabelAttribute(): string
    {
        return self::KATEGORI[$this->kategori] ?? ucfirst((string) $this->kategori);
    }

    /**
     * Form variabel template. Input textarea per baris: nama_field|Label.
     * Disimpan sebagai JSON [{key,label}].
     */
    public function setFieldsAttribute($value): void
    {
        if (is_array($value)) {
            $this->attributes['fields'] = json_encode($value);

            return;
        }

        $fields = [];

        foreach (preg_split('/\r\n|\r|\n/', (string) $value) as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            $parts = array_map('trim', explode('|', $line, 2));
            $key = preg_replace('/[^a-z0-9_]+/', '_', strtolower($parts[0]));
            $key = trim($key, '_');
            if ($key === '') {
                continue;
            }
            $fields[] = ['key' => $key, 'label' => $parts[1] ?: ucwords(str_replace('_', ' ', $key))];
        }

        $this->attributes['fields'] = json_encode($fields);
    }

    public function getFieldsAttribute($value): array
    {
        if (is_array($value)) {
            return $value;
        }

        return $value ? (json_decode($value, true) ?: []) : [];
    }
}
