<?php

declare(strict_types=1);

namespace Tests\Unit\Resources;

use App\Http\Resources\BookResource;
use App\Http\Resources\FineResource;
use App\Http\Resources\TransactionResource;
use App\Http\Resources\UserResource;
use App\Models\Book;
use App\Models\Fine;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

class ResourceTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_resource_excludes_password(): void
    {
        $user = User::factory()->create();
        $array = (new UserResource($user))->toArray(new Request);

        $this->assertArrayNotHasKey('password', $array);
        $this->assertArrayNotHasKey('remember_token', $array);
        $this->assertEquals($user->email, $array['email']);
    }

    public function test_user_resource_includes_role_when_loaded(): void
    {
        $user = User::factory()->create();
        $user->load('role');
        $array = (new UserResource($user))->toArray(new Request);

        $this->assertNotNull($array['role']);
    }

    public function test_user_resource_omits_role_when_not_loaded(): void
    {
        $user = User::factory()->create();
        $array = (new UserResource($user))->toArray(new Request);

        $this->assertInstanceOf(\Illuminate\Http\Resources\MissingValue::class, $array['role']);
    }

    public function test_book_resource_maps_core_fields(): void
    {
        $book = Book::factory()->create();
        $array = (new BookResource($book))->toArray(new Request);

        $this->assertEquals($book->titulo, $array['titulo']);
        $this->assertEquals($book->isbn, $array['isbn']);
    }

    public function test_transaction_resource_nests_user_resource(): void
    {
        $trx = Transaction::factory()->create();
        $trx->load('user');
        $array = (new TransactionResource($trx))->toArray(new Request);

        $this->assertInstanceOf(UserResource::class, $array['user']);
    }

    public function test_fine_resource_maps_suspension_fields(): void
    {
        $fine = Fine::factory()->suspensionTemporal(7)->create();
        $array = (new FineResource($fine))->toArray(new Request);

        $this->assertEquals($fine->tipo, $array['tipo']);
        $this->assertEquals($fine->status, $array['status']);
    }
}
