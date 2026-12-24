<?php
declare(strict_types=1);

namespace App\Domain\Users;

use RuntimeException;

/**
 * A photo change or removal that was refused. The message is already translated and meant for the
 * user; UseCases throw it, the controller shows it.
 */
final class PhotoRejected extends RuntimeException
{
}
