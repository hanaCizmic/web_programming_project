<?php
class ResourceNotFoundException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Resource not found.');
    }
}
