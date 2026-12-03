<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class Referensi extends Model
{
    use Auditable;

    protected $table = 'referensi';

    protected $fillable = ['kode', 'judul', 'penulis', 'tahun', 'penerbit', 'jenis', 'doi', 'url', 'catatan'];

    public const JENIS = ['buku' => 'Buku', 'jurnal' => 'Jurnal', 'sni' => 'SNI', 'database' => 'Database Online', 'lainnya' => 'Lainnya'];

    public function sitasi(): string
    {
        $s = trim(($this->penulis ?: $this->judul).($this->tahun ? " ({$this->tahun})" : ''));
        if ($this->penulis) {
            $s .= '. '.$this->judul;
        }
        if ($this->penerbit) {
            $s .= '. '.$this->penerbit;
        }
        if ($this->doi) {
            $s .= '. https://doi.org/'.$this->doi;
        } elseif ($this->url) {
            $s .= '. '.$this->url;
        }

        return $s.'.';
    }

    public function auditLabel(): string
    {
        return 'Referensi "'.$this->kode.'"';
    }
}
