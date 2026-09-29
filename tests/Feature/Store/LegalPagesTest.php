<?php

declare(strict_types=1);

namespace Tests\Feature\Store;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LegalPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_privacy_and_data_deletion_pages_are_public_and_linked_from_the_footer(): void
    {
        $this->get('/privacy-policy')->assertOk()->assertSee('Chính sách bảo mật')->assertSee('Google hoặc Facebook');
        $this->get('/data-deletion')->assertOk()->assertSee('Yêu cầu xoá dữ liệu');

        $this->get('/')->assertSee(route('privacy'), false)->assertSee(route('data-deletion'), false);
    }
}
