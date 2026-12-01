<?php
namespace DNAPayments\Util;

class RequestException extends \Exception {
    private $status;
    private $data;

    public function __construct($data = null, $code_field = 'code')
    {
        $data     = is_array($data) ? $data : [];
        $response = isset($data['response']) && is_array($data['response']) ? $data['response'] : [];

        $this->data   = $data;
        $this->status = $data['status'] ?? null;

        $message = isset($response['message']) && is_string($response['message']) ? $response['message'] : 'Server Error';
        // Exception::__construct() requires an int code; DNA error codes may be strings.
        $code    = isset($response[$code_field]) ? (int) $response[$code_field] : 400;

        parent::__construct($message, $code);
    }

    public function getStatus() {
        return $this->status;
    }

    public function getData() {
        return $this->data;
    }
}