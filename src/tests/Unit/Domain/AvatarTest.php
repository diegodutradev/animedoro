<?php

namespace Tests\Unit\Domain;

use App\Domain\Avatar;
use Tests\TestCase;

class AvatarTest extends TestCase
{
    public function test_the_catalog_has_twenty_one_available_avatars_with_local_assets(): void
    {
        $this->assertCount(21, Avatar::cases());

        foreach (Avatar::cases() as $avatar) {
            $this->assertMatchesRegularExpression('/^\d+$/', $avatar->value);
            $this->assertSame('avatares/'.$avatar->value.'.jpg', $avatar->path());
            $this->assertFileExists(public_path($avatar->path()));
            $this->assertStringEndsWith('/avatares/'.$avatar->value.'.jpg', $avatar->url());
            $this->assertNotSame('', $avatar->label());
        }
    }

    public function test_invalid_keys_are_not_part_of_the_catalog(): void
    {
        $this->assertNull(Avatar::tryFrom('0'));
        $this->assertNull(Avatar::tryFrom('22'));
        $this->assertNull(Avatar::tryFrom('../etc/passwd'));
        $this->assertNull(Avatar::tryFrom(''));
    }

    public function test_random_always_returns_a_catalog_case(): void
    {
        for ($i = 0; $i < 50; $i++) {
            $this->assertInstanceOf(Avatar::class, Avatar::random());
        }
    }
}
