<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Violação de uma regra de negócio que deve ser apresentada ao usuário,
 * nunca tratada como erro interno do servidor.
 */
class DomainRuleViolation extends RuntimeException {}
