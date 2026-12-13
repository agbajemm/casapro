<?php

namespace Database\Seeders\Support;

/**
 * Synthetic phone numbers for seed data. Numbers are built from an index at run
 * time in E.164 form, so no contact number ships in the source. They never
 * belong to a real subscriber in the seeded dataset.
 */
final class DemoPhone
{
    public static function make(int $index): string
    {
        return sprintf('+23480%08d', $index);
    }
}
