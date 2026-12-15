<?php

namespace App\Exceptions;

/**
 * O e-mail desejado já pertence a outra conta. A mensagem é genérica o
 * bastante para não revelar dados além do necessário.
 */
class EmailAlreadyInUse extends DomainRuleViolation {}
