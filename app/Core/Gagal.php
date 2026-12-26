<?php
declare(strict_types=1);

namespace App\Core;

use RuntimeException;

/** Pelanggaran aturan yang pesannya layak ditampilkan ke pengguna. */
final class Gagal extends RuntimeException
{
}
