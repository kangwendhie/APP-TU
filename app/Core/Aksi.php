<?php
declare(strict_types=1);

namespace App\Core;

use Attribute;

/**
 * Menandai method controller yang boleh dipanggil lewat URL.
 * ubah: butuh hak ubah pada modul. post: hanya menerima POST (dan token CSRF).
 */
#[Attribute(Attribute::TARGET_METHOD)]
final class Aksi
{
    public function __construct(public bool $ubah = false, public bool $post = false)
    {
    }
}
