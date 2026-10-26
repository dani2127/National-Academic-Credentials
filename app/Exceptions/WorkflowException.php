<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * A credential workflow step that is not allowed for this user at this stage.
 * Controllers turn it into a flash error; the message is safe to show to users.
 */
class WorkflowException extends RuntimeException
{
}
