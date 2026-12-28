<?php

use Lettr\Exceptions\InvalidValueException;
use Lettr\Laravel\Exceptions\ApiKeyIsMissing;
use Lettr\Laravel\Facades\Lettr;
use Lettr\Laravel\LettrManager;
use Lettr\Laravel\LettrServiceProvider;
use Lettr\Lettr as LettrClient;

it('can resolve lettr manager from container', function () {
    $manager = app('lettr');

    expect($manager)->toBeInstanceOf(LettrManager::class);
});

it('can resolve raw lettr client from container', function () {
    $client = app(LettrClient::class);

    expect($client)->toBeInstanceOf(LettrClient::class);
});

it('can use lettr facade', function () {
    expect(Lettr::getFacadeRoot())->toBeInstanceOf(LettrManager::class);
});

it('passes the lettr-laravel user-agent suffix to the client', function () {
    /** @var LettrClient $client */
    $client = app(LettrClient::class);

    // The SDK keeps the transporter and its computed User-Agent private, so we
    // reflect in to assert the binding actually forwards the suffix. This guards
    // against the silent no-op where an unsupported argument is dropped.
    $transporter = (function () {
        return $this->client;
    })->call($client);

    $userAgent = (function () {
        return $this->userAgent;
    })->call($transporter);

    expect($userAgent)->toContain('lettr-laravel/'.LettrServiceProvider::VERSION);
});

/**
 * The timeouts the bound SDK client was built with.
 *
 * @return array{timeout: float, connect_timeout: float}
 */
function sdkTimeouts(): array
{
    $transporter = (fn () => $this->client)->call(app(LettrClient::class));
    $guzzle = (fn () => $this->httpClient)->call($transporter);
    $config = (fn () => $this->config)->call($guzzle);

    return ['timeout' => $config['timeout'], 'connect_timeout' => $config['connect_timeout']];
}

it('uses the default timeouts', function () {
    expect(sdkTimeouts())->toBe(['timeout' => 30.0, 'connect_timeout' => 10.0]);
});

it('passes the configured timeouts to the client', function () {
    // Strings, because that is what env() returns.
    config()->set('lettr.timeout', '5');
    config()->set('lettr.connect_timeout', '1.5');

    expect(sdkTimeouts())->toBe(['timeout' => 5.0, 'connect_timeout' => 1.5]);
});

it('falls back to the default timeouts when the config keys are missing', function () {
    config()->set('lettr.timeout', null);
    config()->set('lettr.connect_timeout', null);

    expect(sdkTimeouts())->toBe(['timeout' => 30.0, 'connect_timeout' => 10.0]);
});

it('rejects a zero timeout', function () {
    config()->set('lettr.timeout', 0);

    app('lettr')->sdk();
})->throws(InvalidValueException::class);

it('throws exception when api key is missing', function () {
    config()->set('lettr.api_key', null);
    config()->set('services.lettr.key', null);

    // The exception is thrown when trying to use the SDK, not when resolving the manager
    app('lettr')->sdk();
})->throws(ApiKeyIsMissing::class);
