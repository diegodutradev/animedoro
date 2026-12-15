<?php

namespace App\Exceptions;

/**
 * A senha informada pelo usuário não confere com a senha atual da conta.
 */
class InvalidCurrentPassword extends DomainRuleViolation {}
