<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\{name};
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends AbstractRepository<{name}>
 */
final class {name}Repository extends AbstractRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, {name}::class);
    }
}
