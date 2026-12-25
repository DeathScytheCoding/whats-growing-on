<?php

declare(strict_types=1);

// Runs tests/fake-ntfy-server.php on this computer, so that tests can send real requests without the internet.

/** A stand-in for an ntfy server. Call stop() when the test is over. */
final class FakeNtfy
{
    private const ACCEPTED = '{"id":"abc","event":"message"}';
    private const START_TRIES = 100;
    private const START_WAIT_MICROSECONDS = 50_000;

    /** The address to send to. */
    public readonly string $server;
    private readonly string $folder;
    /** @var resource */
    private $process;

    /** Start the server, and make it accept every message. */
    public function __construct()
    {
        $this->folder = sys_get_temp_dir() . '/fake-ntfy-' . bin2hex(random_bytes(6));
        mkdir($this->folder);
        $this->answer(200, self::ACCEPTED);
        $port = self::freePort();
        $this->server = "http://127.0.0.1:$port";
        $log = ['file', '/dev/null', 'w'];
        $this->process = proc_open(
            [PHP_BINARY, '-S', "127.0.0.1:$port", __DIR__ . '/fake-ntfy-server.php'],
            [1 => $log, 2 => $log],
            $pipes,
            null,
            ['FAKE_NTFY_FOLDER' => $this->folder]
        ) ?: throw new RuntimeException('The fake ntfy server did not start.');
        for ($try = 0; $try < self::START_TRIES; $try++)
        {
            $socket = @fsockopen('127.0.0.1', $port);
            if ($socket)
            {
                fclose($socket);
                return;
            }
            usleep(self::START_WAIT_MICROSECONDS);
        }
        throw new RuntimeException('The fake ntfy server did not answer.');
    }

    /** A port that nothing listens on. */
    public static function freePort(): int
    {
        $socket = stream_socket_server('tcp://127.0.0.1:0') ?: throw new RuntimeException('No free port.');
        $name = (string) stream_socket_get_name($socket, false);
        fclose($socket);
        return (int) substr($name, strrpos($name, ':') + 1);
    }

    /** Choose the answer to every message from now on. */
    public function answer(int $status, string $body = self::ACCEPTED): void
    {
        file_put_contents("$this->folder/answer", json_encode([$status, $body]));
    }

    /**
     * Every request so far.
     *
     * @return list<array<string, mixed>>
     */
    public function requests(): array
    {
        $lines = @file("$this->folder/requests", FILE_IGNORE_NEW_LINES) ?: [];
        return array_map(fn ($line) => json_decode($line, true), $lines);
    }

    /** Stop the server and remove its files. */
    public function stop(): void
    {
        proc_terminate($this->process);
        proc_close($this->process);
        array_map(unlink(...), glob("$this->folder/*") ?: []);
        rmdir($this->folder);
    }
}
