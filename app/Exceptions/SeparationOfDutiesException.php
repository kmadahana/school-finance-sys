<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Thrown when one user tries to both create and approve the same expense.
 * Separation of duties is a hard rule, enforced in code (not just the UI).
 */
class SeparationOfDutiesException extends RuntimeException {}
