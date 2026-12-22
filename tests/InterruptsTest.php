<?php

use DeptOfScrapyardRobotics\Sensors\VEML7700\Breakouts\VEML7700Configuration;
use DeptOfScrapyardRobotics\Sensors\VEML7700\Enums\VEML7700Gain;
use DeptOfScrapyardRobotics\Sensors\VEML7700\Enums\VEML7700InterruptFunction;
use DeptOfScrapyardRobotics\Sensors\VEML7700\Enums\VEML7700IntegrationTime;
use DeptOfScrapyardRobotics\Sensors\VEML7700\Enums\VEML7700Persistence;
use DeptOfScrapyardRobotics\Sensors\VEML7700\Tests\Support\FakeVEML7700;
use DeptOfScrapyardRobotics\Sensors\VEML7700\VEML7700InterruptEvent;

/** The names of a list of events or mail. */
function named(array $events): array
{
    return array_map(fn (VEML7700InterruptEvent $event): string => $event->name(), $events);
}

// The fake's 160 lx is 74 counts at gain 1/8 and 25 ms.

it('reads the flags and both channels in one transaction, and hands each handler its event', function (): void {
    [$veml, $chip] = sensor();
    $seen = [];
    $veml->interrupts()->on(VEML7700InterruptFunction::ABOVE, function (VEML7700InterruptEvent $event) use (&$seen): void {
        $seen[] = $event;
    });
    $veml->watch(0, 50);
    $chip->land();

    $events = $veml->interrupts()->poll();

    expect($events)->toHaveCount(1)
        ->and($seen)->toBe($events)
        ->and($events[0]->name())->toBe('veml7700.above')
        ->and($events[0]->reading->light)->toBe(74)
        ->and($events[0]->reading->configuration)->toEqual($veml->configuration())
        ->and($chip->last())->toBe(['r 06', 'r 04', 'r 05'])
        ->and($veml->interrupts()->poll())->toBe([]);
});

it('reports the light falling below the window', function (): void {
    [$veml, $chip] = sensor();
    $veml->watch(100, 0xFFFF);
    $chip->land();

    expect(named($veml->interrupts()->poll()))->toBe(['veml7700.below']);
});

it('delivers once per excursion: again only after a result back inside the window', function (): void {
    [$veml, $chip] = sensor();
    $veml->watch(0, 50);
    $chip->land();

    expect($veml->interrupts()->poll())->toHaveCount(1);

    $chip->land();
    $chip->land();

    expect($veml->interrupts()->poll())->toBe([]);

    $chip->lux = 50;
    $chip->land();
    $chip->lux = 160;
    $chip->land();

    expect(named($veml->interrupts()->poll()))->toBe(['veml7700.above']);
});

it('delivers both sides when the light left on each between two checks', function (): void {
    [$veml, $chip] = sensor();
    $veml->watch(60, 90);
    $chip->lux = 400;
    $chip->land();
    $chip->lux = 160;
    $chip->land();
    $chip->lux = 20;
    $chip->land();

    expect(named($veml->interrupts()->poll()))->toBe(['veml7700.below', 'veml7700.above']);
});

it('waits for the results in a row a persistence asks for', function (): void {
    [$veml, $chip] = sensor();
    $veml->watch(0, 50, VEML7700Persistence::FOUR_TIMES);

    foreach (range(1, 3) as $_) {
        $chip->land();
    }

    expect($veml->interrupts()->poll())->toBe([]);

    $chip->land();

    expect($veml->interrupts()->poll())->toHaveCount(1);
});

it('reads nothing from the bus while no window is watched, or the chip is shut down', function (Closure $arrange): void {
    [$veml, $chip] = sensor();
    $arrange($veml);
    $chip->land();
    $before = count($chip->transactions);

    expect($veml->interrupts()->poll())->toBe([])
        ->and(count($chip->transactions))->toBe($before);
})->with([
    'nothing watched' => [fn () => fn ($veml) => null],
    'watched, then unwatched' => [fn () => function ($veml): void {
        $veml->watch(0, 50);
        $veml->unwatch();
    }],
    'shut down' => [fn () => function ($veml): void {
        $veml->watch(0, 50);
        $veml->shutdown();
    }],
]);

it('gives up waiting on time, and waits no longer than a crossing takes', function (): void {
    [$veml, $chip] = sensor();
    $veml->watch(0, 50);
    $started = hrtime(true);

    expect($veml->interrupts()->wait(20))->toBe([])
        ->and(hrtime(true) - $started)->toBeGreaterThanOrEqual(20_000_000);

    $chip->land();

    expect(named($veml->interrupts()->wait(5_000)))->toBe(['veml7700.above']);
});

it('mails a crossing from a timer on the loop, under the name it was given', function (): void {
    $mail = [];
    $loop = testLoop($mail);
    [$veml, $chip] = sensor();
    $veml->watch(0, 50);
    $veml->interrupts('window')->attach($loop, 0.005);
    $loop->at(0.02, fn () => $chip->land());

    $loop->run();

    expect(named($mail))->toBe(['window.above'])
        ->and(samplerDue($loop))->toBeTrue();

    $veml->close();

    expect(samplerDue($loop))->toBeFalse()
        ->and($veml->interrupts()->samplingInterval())->toBeNull();
});

it('mails a flag already raised when it is put on the loop', function (): void {
    $mail = [];
    $loop = testLoop($mail);
    [$veml, $chip] = sensor();
    $veml->watch(0, 50);
    $chip->land();

    $veml->interrupts()->attach($loop);
    $loop->run();

    expect(named($mail))->toBe(['veml7700.above']);
});

it('keeps the timer only while a window is watched, once per integration time', function (): void {
    $mail = [];
    $loop = testLoop($mail);
    [$veml] = sensor();
    $interrupts = $veml->interrupts()->attach($loop);

    expect(samplerDue($loop))->toBeFalse()
        ->and($interrupts->samplingInterval())->toBeNull();

    $veml->watch(0, 0xFFFF);

    expect(samplerDue($loop))->toBeTrue()
        ->and($interrupts->samplingInterval())->toBe(0.025);

    $veml->configure($veml->configuration()->withSensitivity(VEML7700Gain::EIGHTH, VEML7700IntegrationTime::MS_200));

    expect($interrupts->samplingInterval())->toBe(0.2);

    $veml->shutdown();

    expect(samplerDue($loop))->toBeFalse();

    $veml->wake();

    expect($interrupts->samplingInterval())->toBe(0.2);

    $veml->unwatch();

    expect(samplerDue($loop))->toBeFalse()
        ->and($interrupts->samplingInterval())->toBeNull();
});

it('keeps an interval it was given through a change of settings', function (): void {
    $mail = [];
    [$veml] = sensor();
    $veml->watch(0, 0xFFFF);
    $interrupts = $veml->interrupts()->attach(testLoop($mail), 0.5);

    $veml->configure($veml->configuration()->withSensitivity(VEML7700Gain::EIGHTH, VEML7700IntegrationTime::MS_200));

    expect($interrupts->samplingInterval())->toBe(0.5);
});

it('writes the window again at a new sensitivity, so it keeps its light levels', function (): void {
    [$veml, $chip] = sensor();
    $veml->watch(100, 2_000);

    $veml->configure($veml->configuration()->withSensitivity(VEML7700Gain::QUARTER, VEML7700IntegrationTime::MS_25));

    expect($chip->last())->toBe(['w 00 1B03', 'w 01 0FA0', 'w 02 00C8', 'w 00 1B02'])
        ->and($veml->window())->toBe([200, 4_000]);

    $veml->configure($veml->configuration()->withSensitivity(VEML7700Gain::DOUBLE, VEML7700IntegrationTime::MS_800));

    expect($veml->window())->toBe([51_200, 0xFFFF]);

    $veml->configure($veml->configuration()->withSensitivity(VEML7700Gain::EIGHTH, VEML7700IntegrationTime::MS_25));

    expect($veml->window())->toBe([100, 2_000]);
});

it('keeps a high threshold at the top of the counts there, at every sensitivity', function (): void {
    [$veml] = sensor();
    $veml->watch(100, 0xFFFF);

    $veml->configure($veml->configuration()->withSensitivity(VEML7700Gain::EIGHTH, VEML7700IntegrationTime::MS_100));

    expect($veml->window())->toBe([400, 0xFFFF]);
});

it('stops the watch for a configuration with interrupts off', function (): void {
    [$veml, $chip] = sensor();
    $veml->watch(100, 2_000);

    $veml->configure(new VEML7700Configuration);

    expect($veml->window())->toBeNull()
        ->and($veml->watching())->toBeFalse()
        ->and($chip->last())->toBe(['w 00 1001', 'w 00 1000']);
});

it('clears its flags when it is shut down', function (): void {
    [$veml, $chip] = sensor();
    $veml->watch(0, 50);
    $chip->land();

    $veml->shutdown();
    $veml->wake();

    expect($veml->interruptStatus()->crossed())->toBeFalse();
});

it('drops a handler, and carries an event across as data', function (): void {
    [$veml, $chip] = sensor();
    $count = 0;
    $handler = function () use (&$count): void {
        $count++;
    };
    $veml->interrupts()->on(VEML7700InterruptFunction::ABOVE, $handler)->off(VEML7700InterruptFunction::ABOVE, $handler);
    $veml->watch(0, 50);
    $chip->land();

    [$event] = $veml->interrupts()->poll();

    expect($count)->toBe(0)
        ->and($veml->interrupts()->handlers(VEML7700InterruptFunction::ABOVE))->toBe([])
        ->and(VEML7700InterruptEvent::fromData($event->toData()))->toEqual($event)
        ->and(VEML7700InterruptEvent::fromData(json_decode(json_encode($event->toData()), true)))->toEqual($event)
        ->and($event->uuid())->toStartWith('veml7700.above.');
});
