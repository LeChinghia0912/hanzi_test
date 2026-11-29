<?php

namespace Tests\Feature;

use Tests\TestCase;

class PagesTest extends TestCase
{
    /** @test */
    public function home_page_loads_successfully()
    {
        $response = $this->get('/');
        $response->assertStatus(200);
        $response->assertSee('HoaNgữ');
        $response->assertSee('Từ điển Trung - Việt');
    }

    /** @test */
    public function dictionary_index_loads_successfully()
    {
        $response = $this->get('/dictionary');
        $response->assertStatus(200);
        $response->assertSee('Từ Điển');
        $response->assertSee('Trung — Việt');
    }

    /** @test */
    public function dictionary_search_returns_view()
    {
        $response = $this->get('/dictionary?word=' . urlencode('你好'));
        $response->assertStatus(200);
        $response->assertSee('你好');
    }

    /** @test */
    public function hsk_index_loads_successfully()
    {
        $response = $this->get('/hsk');
        $response->assertStatus(200);
        $response->assertSee('HSK Cấp độ 1');
    }

    /** @test */
    public function hsk_level_loads_successfully()
    {
        $response = $this->get('/hsk/1');
        $response->assertStatus(200);
        $response->assertSee('Từ Vựng HSK Cấp Độ 1');
    }

    /** @test */
    public function notebooks_page_loads_successfully()
    {
        $response = $this->get('/notebooks');
        $response->assertStatus(200);
        $response->assertSee('Sổ Tay Từ Vựng');
    }

    /** @test */
    public function flashcards_page_loads_successfully()
    {
        $response = $this->get('/flashcards');
        $response->assertStatus(200);
        $response->assertSee('Ôn Tập Từ Vựng Flashcard');
    }

    /** @test */
    public function practice_page_loads_successfully()
    {
        $response = $this->get('/practice');
        $response->assertStatus(200);
        $response->assertSee('Luyện Tập');
    }

    /** @test */
    public function login_page_loads_successfully()
    {
        $response = $this->get('/login');
        $response->assertStatus(200);
        $response->assertSee('Chào mừng trở lại!');
    }

    /** @test */
    public function register_page_loads_successfully()
    {
        $response = $this->get('/register');
        $response->assertStatus(200);
        $response->assertSee('Tạo tài khoản HoaNgữ');
    }
}
