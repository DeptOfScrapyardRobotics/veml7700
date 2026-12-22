<?php

namespace DeptOfScrapyardRobotics\Sensors\VEML7700;

use GeneralPurposeIO\Contracts\Core\GPIOLevelException;
use GeneralPurposeIO\Contracts\I2C\I2CTransport;
use GeneralPurposeIO\Contracts\NutsAndBolts\Transaction;
use GeneralPurposeIO\Contracts\NutsAndBolts\TransactionOutcome;
use GeneralPurposeIO\NutsAndBolts\TransactionRunner;
use DeptOfScrapyardRobotics\Sensors\VEML7700\Enums\VEML7700Register;

/**
 * The chip's 16-bit registers, low byte first. A read is the command code, a repeated START and two bytes; a write is
 * the command code and two bytes. Several of either are one checked transaction, with the bus released between them.
 */
class VEML7700Transport
{
    public function __construct(
        protected readonly I2CTransport $bus,
    ) {}

    public function bus(): I2CTransport
    {
        return $this->bus;
    }

    /** @throws VEML7700Exception when the chip does not answer */
    public function read(VEML7700Register $register): int
    {
        return $this->reads($register)[0];
    }

    /**
     * @return list<int> one word per register, in the order asked
     *
     * @throws VEML7700Exception when the chip does not answer
     */
    public function reads(VEML7700Register ...$registers): array
    {
        $transaction = new Transaction;

        foreach ($registers as $register) {
            $this->separate($transaction)->write(chr($register->value))->read(2);
        }

        $what = 'read of '.implode(', ', array_map(fn (VEML7700Register $register): string => $register->name, $registers));

        return array_map(fn (string $bytes): int => unpack('v', $bytes)[1], $this->run($transaction, $what)->reads);
    }

    /**
     * @param  list<array{VEML7700Register, int}>  $words  each register and the word it takes, in order
     *
     * @throws VEML7700Exception when the chip does not acknowledge one
     */
    public function writes(array $words): void
    {
        $transaction = new Transaction;

        foreach ($words as [$register, $word]) {
            $this->separate($transaction)->write(pack('Cv', $register->value, $word));
        }

        $this->run($transaction, 'write of '.implode(', ', array_map(fn (array $word): string => $word[0]->name, $words)));
    }

    /** The bus connection belongs to its driver and stays open. */
    public function close(): void {}

    private function separate(Transaction $transaction): Transaction
    {
        return $transaction->isEmpty() ? $transaction : $transaction->release();
    }

    private function run(Transaction $transaction, string $what): TransactionOutcome
    {
        try {
            $outcome = TransactionRunner::run($this->bus, $transaction);
        } catch (GPIOLevelException $refusal) {
            throw VEML7700Exception::busCannotSend($this->bus::class, $refusal);
        }

        return $outcome->completed ? $outcome : throw VEML7700Exception::refused($what);
    }
}
