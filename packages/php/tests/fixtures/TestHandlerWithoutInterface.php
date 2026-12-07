<?php

namespace ReadMe\Tests\Fixtures;

use Illuminate\Http\Request;

/**
 * A group handler that has `constructGroup()` but doesn't formally implement `ReadMe\Handler`.
 */
class TestHandlerWithoutInterface
{
    public static function constructGroup(Request $request): array
    {
        return [
            'api_key' => '123457890',
            'label' => 'username',
            'email' => 'email@example.com'
        ];
    }
}
