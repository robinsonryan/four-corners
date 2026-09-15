<?php

declare(strict_types=1);

namespace RobinsonRyan\FourCorners\Concerns;

/**
 * Configures primary key settings for this package's models, per `four_corners.id_type`.
 *
 * In uuid7 mode the database (PostgreSQL 18+) generates UUID7 values via its
 * native uuidv7() function as the column default — Laravel never generates them.
 *
 * `$keyType = 'string'` tells Eloquent the key is a UUID rather than an integer.
 * `$incrementing = true` does NOT mean "auto-increment"; in Eloquent it means
 * "the database assigns the key on insert", which is exactly what a uuidv7()
 * column default does. It makes Eloquent use `insertGetId()`, so the INSERT is
 * compiled with PostgreSQL's `returning "id"` clause and the generated UUID is
 * hydrated back onto the model. Without it the model would come back from
 * `create()` with a null key.
 *
 * Both modes set it: the incrementing branch is an ordinary bigint sequence,
 * which is database-assigned in exactly the same sense.
 */
trait ConfiguresIdentifiers
{
    public function initializeConfiguresIdentifiers(): void
    {
        $this->incrementing = true;
        $this->keyType = config('four_corners.id_type') === 'uuid7' ? 'string' : 'int';
    }
}
