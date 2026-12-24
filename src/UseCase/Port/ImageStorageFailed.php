<?php
declare(strict_types=1);

namespace App\UseCase\Port;

use RuntimeException;

/**
 * The image storage could not store a file (declared by ImageStoragePort::store()).
 */
final class ImageStorageFailed extends RuntimeException
{
}
