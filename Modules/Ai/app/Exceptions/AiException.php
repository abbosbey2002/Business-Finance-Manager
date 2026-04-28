<?php

declare(strict_types=1);

namespace Modules\Ai\Exceptions;

use RuntimeException;

/**
 * Base for all Ai module exceptions. Callers can catch this single type to
 * present a unified "AI is unavailable right now" message to the user.
 */
abstract class AiException extends RuntimeException {}
