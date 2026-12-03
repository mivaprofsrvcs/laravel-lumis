<?php

use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use MVPS\Lumis\Facades\MivaApi;
use Psr\Http\Message\RequestInterface;

it('does not resend a failed request\'s functions on the shared connection', function () {
    $history = [];
    $handler = HandlerStack::create(new MockHandler([
        new ConnectException('Connection refused', new Request('POST', 'https://default.test/mm5/json.mvc')),
        new Response(200, [], '{"success":1,"data":{}}'),
    ]));
    $handler->push(Middleware::history($history));

    config()->set('miva.connections.default.api.http_client', ['handler' => $handler]);

    MivaApi::func('Product_Insert')->add();

    expect(fn () => MivaApi::sendRequest())->toThrow(ConnectException::class);

    MivaApi::func('ProductList_Load_Query')->add();
    MivaApi::sendRequest();

    $lastRequest = end($history)['request'] ?? null;
    assert($lastRequest instanceof RequestInterface);

    $body = (string) $lastRequest->getBody();

    expect($body)->toContain('ProductList_Load_Query');
    expect($body)->not->toContain('Product_Insert');
});
