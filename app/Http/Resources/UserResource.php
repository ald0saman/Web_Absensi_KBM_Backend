<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    // Define properti
    public $statusCode;
    public $message;
    public $resource;
    public $resourceLength;
    public $accessToken;

    /**
     * __construct
     *
     * @param  mixed $statusCode
     * @param  mixed $message
     * @param  mixed $resource
     * @param  mixed $accessToken
     * @return void
     */
    public function __construct($statusCode, $message, $accessToken = null, $resource = null, $resourceLength = null)
    {
        parent::__construct($resource);
        $this->statusCode       = $statusCode;
        $this->message          = $message;
        $this->resource         = $resource;
        $this->resourceLength   = $resourceLength;
        $this->accessToken      = $accessToken;
    }

    /**
     * toArray
     *
     * @param  mixed $request
     * @return array
     */
    public function toArray(Request $request): array
    {
        $response = [
            'statusCode'  => $this->statusCode,
            'message'     => $this->message,
        ];

        // Tambahkan resource jika ada
        if ($this->resource) {
            $response['data'] = $this->resource;
        }

        // Tambahkan resourceLength jika ada
        if ($this->resourceLength) {
            $response['dataLength'] = $this->resourceLength;
        }

        // Tambahkan accessToken jika ada
        if ($this->accessToken) {
            $response['accessToken'] = $this->accessToken;
        }

        return $response;
    }
}
