<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Login SSO tidak bisa diselesaikan (konfigurasi, jawaban server SSO, atau token tidak sah).
 * Pesannya aman ditampilkan ke pengguna.
 */
class SsoException extends RuntimeException
{
}
