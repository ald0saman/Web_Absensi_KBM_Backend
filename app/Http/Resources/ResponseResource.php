<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ResponseResource extends JsonResource
{
    // Define properti
    public $statusCode;
    public $message;
    public $resource;
    public $redirect;

    /**
     * __construct
     *
     * @param  mixed $statusCode
     * @param  mixed $message
     * @param  mixed $resource
     * @param  mixed $redirect
     * @return void
     */
    public function __construct($statusCode, $message, $resource = null, $redirect = null)
    {
        parent::__construct($resource);
        $this->statusCode       = $statusCode;
        $this->message          = $message;
        $this->resource         = $resource;
        $this->redirect         = $redirect;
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

        // Tambahkan redirect jika ada
        if ($this->redirect) {
            $response['redirect'] = $this->redirect;
        }

        return $response;
    }
}
