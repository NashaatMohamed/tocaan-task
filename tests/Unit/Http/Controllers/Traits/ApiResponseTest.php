<?php

declare(strict_types=1);

namespace Tests\Unit\Http\Controllers\Traits;

use App\Http\Controllers\Traits\ApiResponse;
use Illuminate\Http\Resources\Json\JsonResource;
use Tests\TestCase;

class ApiResponseTest extends TestCase
{
    private object $mockController;

    protected function setUp(): void
    {
        parent::setUp();

        // Create an anonymous class using the ApiResponse trait to mock a controller
        $this->mockController = new class {
            use ApiResponse;

            public function success(mixed $data = null, string $message = 'Success', int $statusCode = 200)
            {
                return $this->successResponse($data, $message, $statusCode);
            }

            public function error(string $message, int $statusCode = 400, mixed $errors = null, ?string $errorCode = null)
            {
                return $this->errorResponse($message, $statusCode, $errors, $errorCode);
            }
        };
    }

    /**
     * Test successResponse output format.
     */
    public function test_success_response_structure(): void
    {
        $response = $this->mockController->success(['key' => 'value'], 'Operation complete', 201);
        $data = $response->getData(true);

        $this->assertEquals(201, $response->getStatusCode());
        $this->assertEquals('Operation complete', $data['message']);
        $this->assertEquals(201, $data['status_code']);
        $this->assertEquals(['key' => 'value'], $data['data']);
    }

    /**
     * Test errorResponse output format.
     */
    public function test_error_response_structure(): void
    {
        $response = $this->mockController->error('Invalid parameters', 422, ['email' => ['Required']], 'VALIDATION_FAILED');
        $data = $response->getData(true);

        $this->assertEquals(422, $response->getStatusCode());
        $this->assertEquals('Invalid parameters', $data['message']);
        $this->assertEquals(422, $data['status_code']);
        $this->assertEquals('VALIDATION_FAILED', $data['code']);
        $this->assertEquals(['email' => ['Required']], $data['errors']);
    }

    /**
     * Test successResponse resolves single JsonResource wrapper.
     */
    public function test_success_response_resolves_json_resource(): void
    {
        // Simple mock object representing a model
        $model = (object) ['id' => 123, 'name' => 'Widget'];
        $resource = new class($model) extends JsonResource {
            public function toArray($request): array
            {
                return [
                    'id'   => $this->id,
                    'name' => $this->name,
                ];
            }
        };

        $response = $this->mockController->success($resource, 'Resource ready');
        $data = $response->getData(true);

        $this->assertEquals('Resource ready', $data['message']);
        // Resolves array directly to prevent nested data.data keys
        $this->assertEquals(['id' => 123, 'name' => 'Widget'], $data['data']);
    }
}
