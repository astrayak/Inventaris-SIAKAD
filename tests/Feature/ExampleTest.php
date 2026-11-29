<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * Halaman depan hanya untuk pengguna yang sudah masuk, sehingga tamu
     * harus diarahkan ke halaman masuk.
     */
    public function test_tamu_diarahkan_ke_halaman_masuk(): void
    {
        $response = $this->get('/');

        $response->assertRedirect(route('login'));
    }
}
