<?php

namespace DeptOfScrapyardRobotics\Sensors\VEML7700\Tests\Support;

use GeneralPurposeIO\Contracts\NutsAndBolts\SegmentKind;
use GeneralPurposeIO\Contracts\NutsAndBolts\Transaction;
use GeneralPurposeIO\Contracts\NutsAndBolts\TransactionOutcome;
use GeneralPurposeIO\Contracts\NutsAndBolts\Transacts;
use GeneralPurposeIO\I2C\I2CTransport;
use DeptOfScrapyardRobotics\Sensors\VEML7700\Breakouts\VEML7700Configuration;

/**
 * The chip as the one on fnk answers: 16-bit registers, low byte first; ALS_CONF 0x0001 and ID 0xC481 at power-on;
 * ALS_INT's reserved bits set, its flags cleared by a read. ALS holds what $lux makes at the configured sensitivity,
 * up to 65535, and WHITE two and a half times that.
 *
 * land() finishes one result and judges it as the chip does: with ALS_INT_EN set, the result that makes ALS_PERS in a
 * row outside the window raises a flag, once; a result inside lets it be raised again. Shutting down clears the flags.
 */
final class FakeVEML7700 extends I2CTransport implements Transacts
{
    /** @var array<int, int> */
    public array $registers = [0x0001, 0, 0, 0, 0, 0, 0x3E14, 0xC481];

    /** @var list<list<string>> each transaction's conversations: "w 00 1000", "r 04" */
    public array $transactions = [];

    public float $lux = 160.0;

    public bool $present = true;

    /** Whether it keeps what is written to ALS_CONF. */
    public bool $keeps = true;

    /** Results in a row outside the window. */
    private int $outside = 0;

    public function __construct(int $address = 0x10)
    {
        parent::__construct($address);
    }

    public function transact(Transaction $transaction): TransactionOutcome
    {
        $this->transactions[] = [];

        if (! $this->present) {
            return TransactionOutcome::refused(0);
        }

        [$pointer, $reads] = [0, []];

        foreach ($transaction->segments() as $segment) {
            match ($segment->kind) {
                SegmentKind::WRITE => $pointer = $this->written($segment->bytes),
                SegmentKind::READ => $reads[] = pack('v', $this->word($pointer)),
                SegmentKind::RELEASE => null,
            };
        }

        return TransactionOutcome::completed($reads);
    }

    /** One result finishes and is judged against the window. */
    public function land(): void
    {
        $configuration = VEML7700Configuration::fromByte($this->registers[0]);

        if ($configuration->shut_down) {
            return;
        }

        $counts = $this->counts();
        $flag = match (true) {
            $counts > $this->registers[0x01] => 0x4000,
            $counts < $this->registers[0x02] => 0x8000,
            default => 0,
        };
        $this->outside = $flag === 0 ? 0 : $this->outside + 1;

        if ($configuration->interrupts && $this->outside === 1 << $configuration->persistence->value) {
            $this->registers[0x06] |= $flag;
        }
    }

    /** Each conversation of the last transaction. */
    public function last(): array
    {
        return $this->transactions[array_key_last($this->transactions)];
    }

    public function handle(): string
    {
        return 'fake';
    }

    public function probe(): bool
    {
        return $this->present;
    }

    public function read(int $len): array|false
    {
        return false;
    }

    public function write(array|string $data): int
    {
        return -1;
    }

    public function writeRead(array|string $bytes_to_write, int $bytes_to_read): array|false
    {
        return false;
    }

    public function bulkWrite(array|string $messages): array|false
    {
        return false;
    }

    protected function release(): void {}

    private function written(string $bytes): int
    {
        $pointer = ord($bytes[0]);

        if (strlen($bytes) === 3) {
            $word = unpack('v', $bytes, 1)[1];
            $this->log(sprintf('w %02X %04X', $pointer, $word));

            if ($pointer !== 0 || $this->keeps) {
                $this->registers[$pointer] = $word;
            }

            if ($pointer === 0 && ($word & 1) === 1) {
                $this->registers[0x06] &= 0x3FFF;
                $this->outside = 0;
            }
        }

        return $pointer;
    }

    private function word(int $pointer): int
    {
        $this->log(sprintf('r %02X', $pointer));
        $word = match ($pointer) {
            0x04 => $this->counts(),
            0x05 => min(0xFFFF, (int) ($this->counts() * 2.5)),
            default => $this->registers[$pointer],
        };

        if ($pointer === 0x06) {
            $this->registers[0x06] &= 0x3FFF;
        }

        return $word;
    }

    private function counts(): int
    {
        return min(0xFFFF, (int) round($this->lux / VEML7700Configuration::fromByte($this->registers[0])->resolution()));
    }

    private function log(string $conversation): void
    {
        $this->transactions[array_key_last($this->transactions)][] = $conversation;
    }
}
