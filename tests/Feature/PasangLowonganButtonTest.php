<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PasangLowonganButtonTest extends TestCase
{
    use RefreshDatabase;

    public function test_tamu_diarahkan_ke_login_dari_tombol_pasang_lowongan(): void
    {
        $this->get(route('jobs.freelance'))
            ->assertOk()
            ->assertSee('Pasang lowongan freelance')
            ->assertSee('href="'.route('login').'"', false);

        $this->get(route('jobs.fulltime'))
            ->assertOk()
            ->assertSee('Pasang lowongan full-time')
            ->assertSee('href="'.route('login').'"', false);
    }

    public function test_tombol_freelance_membuka_form_dengan_jenis_freelance(): void
    {
        $user = User::factory()->create();
        $target = route('dashboard.create-job', ['kategori' => 'Freelance']);

        $this->actingAs($user)->get(route('jobs.freelance'))
            ->assertOk()
            ->assertSee('Pasang lowongan freelance')
            ->assertSee('href="'.$target.'"', false);

        $this->actingAs($user)->get($target)
            ->assertOk()
            ->assertSee('<option value="Freelance" selected>', false);
    }

    public function test_tombol_full_time_membuka_form_dengan_jenis_full_time(): void
    {
        $user = User::factory()->create();
        $target = route('dashboard.create-job', ['kategori' => 'Full-Time']);

        $this->actingAs($user)->get(route('jobs.fulltime'))
            ->assertOk()
            ->assertSee('Pasang lowongan full-time')
            ->assertSee('href="'.$target.'"', false);

        $this->actingAs($user)->get($target)
            ->assertOk()
            ->assertSee('<option value="Full-Time" selected>', false);
    }
}
