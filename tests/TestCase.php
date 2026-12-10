<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Auth;

abstract class TestCase extends BaseTestCase
{
    public function call($method, $uri, $parameters = [], $cookies = [], $files = [], $server = [], $content = null)
    {
        // Test client memakai container yang sama untuk semua request. Guard JWT
        // menyimpan Request dan token dari request sebelumnya, jadi mulai bersih.
        Auth::forgetGuards();
        app('tymon.jwt')->unsetToken();

        return parent::call($method, $uri, $parameters, $cookies, $files, $server, $content);
    }
}
