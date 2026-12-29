<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * A AniList não devolveu capas para a vitrine. O job falha de propósito para
 * que a fila aplique o backoff e tente novamente mais tarde.
 */
class ShowcaseRefreshFailed extends RuntimeException {}
