<?php

declare(strict_types=1);

// Tests of lib/notifications.php and lib/ntfy.php.

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/** Checks the notification settings, and what reaches the ntfy server. */
#[RunTestsInSeparateProcesses]
final class NotificationsTest extends DatabaseTestCase
{
    private const FORM = [
        'server' => 'https://ntfy.example.com/', 'topic' => 'garden', 'token' => 'tk_secret',
        'app_url' => 'http://garden.lan:8080', 'daily' => '1', 'send_at' => '07:30',
    ];
    private ?FakeNtfy $ntfy = null;

    /** Stop the fake server, if the test started one. */
    protected function tearDown(): void
    {
        $this->ntfy?->stop();
    }

    /**
     * Submit the form with some fields changed, and return what was saved.
     *
     * @param array<string, string|null> $changes
     * @return array<string, mixed>
     */
    private static function submit(array $changes = []): array
    {
        $_POST = array_filter($changes + self::FORM, fn ($value) => $value !== null);
        save_notification_settings(posted_notification_settings(notification_settings()));
        return notification_settings() ?? [];
    }

    /** Nothing is set up at first, and the form suggests a topic that cannot be guessed. */
    public function testSuggestsARandomTopic(): void
    {
        self::assertNull(notification_settings());
        $first = new_notification_settings('http://garden.lan');
        $second = new_notification_settings('http://garden.lan');

        self::assertMatchesRegularExpression('/^garden-[0-9a-f]{24}$/', (string) $first['topic']);
        self::assertNotSame($first['topic'], $second['topic']);
        self::assertSame(['https://ntfy.sh', '08:00'], [$first['server'], $first['send_at']]);
    }

    /** The settings come back as they were typed, for a private server and for ntfy.sh. */
    #[DataProvider('servers')]
    public function testSavesTheSettings(string $typed, string $saved): void
    {
        $settings = self::submit(['server' => $typed]);

        self::assertSame(
            [$saved, 'garden', 'tk_secret', 'http://garden.lan:8080', 1, '07:30'],
            array_map(fn ($key) => $settings[$key], ['server', 'topic', 'token', 'app_url', 'daily', 'send_at'])
        );
    }

    /** @return array<string, array{string, string}> */
    public static function servers(): array
    {
        return [
            'ntfy.sh' => ['https://ntfy.sh', 'https://ntfy.sh'],
            'slash at the end' => ['https://ntfy.sh/', 'https://ntfy.sh'],
            'at home' => ['http://192.168.1.20:8090', 'http://192.168.1.20:8090'],
            'one word' => ['http://ntfy', 'http://ntfy'],
        ];
    }

    /** Values that could not work are refused, and nothing is saved. */
    #[DataProvider('badValues')]
    public function testRefusesABadValue(string $field, ?string $value): void
    {
        try
        {
            self::submit([$field => $value]);
            self::fail('The value was accepted.');
        }
        catch (FormError)
        {
            self::assertNull(notification_settings());
        }
    }

    /** @return array<string, array{string, string|null}> */
    public static function badValues(): array
    {
        return [
            'no server' => ['server', null],
            'server without http' => ['server', 'ntfy.sh'],
            'server that is a file' => ['server', 'file:///etc/passwd'],
            'server with the topic' => ['server', 'https://ntfy.sh/garden'],
            'server with a password' => ['server', 'https://me:secret@ntfy.sh'],
            'no topic' => ['topic', null],
            'topic with a space' => ['topic', 'my garden'],
            'topic with a slash' => ['topic', 'my/garden'],
            'topic that is too long' => ['topic', str_repeat('a', 65)],
            'token with a line break' => ['token', "tk\r\nX-Other: 1"],
            'app address that is a script' => ['app_url', 'javascript:alert(1)'],
            'no time' => ['send_at', null],
            'time that does not exist' => ['send_at', '24:00'],
        ];
    }

    /** A blank token field keeps the saved token, and the tick box removes it. */
    public function testKeepsOrRemovesTheToken(): void
    {
        self::submit();
        self::assertSame('tk_secret', self::submit(['token' => null])['token']);
        self::assertNull(self::submit(['token' => null, 'remove_token' => '1'])['token']);
    }

    /** A token is never sent to a server that it was not entered for. */
    public function testForgetsTheTokenWhenTheServerChanges(): void
    {
        self::submit();

        self::assertNull(self::submit(['token' => null, 'server' => 'https://other.example.com'])['token']);
    }

    /** The daily list can be turned off, and everything else stays. */
    public function testTurnsTheDailyListOff(): void
    {
        self::submit();
        $settings = self::submit(['daily' => null, 'token' => null]);

        self::assertSame([0, 'garden', 'tk_secret'], [$settings['daily'], $settings['topic'], $settings['token']]);
    }

    /** A time that has passed counts from tomorrow, and a later one from today. */
    public function testStartsTomorrowWhenTheTimeHasPassed(): void
    {
        self::assertSame(days_after(date('Y-m-d'), 1), self::submit(['send_at' => '00:00'])['starts_on']);
        if (date('H:i') < '23:58')
        {
            self::assertSame(date('Y-m-d'), self::submit(['send_at' => '23:59'])['starts_on']);
        }
    }

    /** Correcting another setting does not postpone a list that is already on its way. */
    public function testKeepsTheFirstDayWhenTheTimeStays(): void
    {
        self::submit(['send_at' => '00:00']);
        db()->exec("UPDATE notifications SET starts_on = '2026-01-01', failed_at = 5");
        $settings = self::submit(['send_at' => '00:00', 'topic' => 'other']);

        self::assertSame(['2026-01-01', null], [$settings['starts_on'], $settings['failed_at']]);
    }

    /** The test message goes to the topic, with the token and the link. */
    public function testSendsATestMessage(): void
    {
        $this->ntfy = new FakeNtfy();
        send_test_message(self::submit(['server' => $this->ntfy->server]));

        [$request] = $this->ntfy->requests();
        self::assertSame(['/', 'Bearer tk_secret'], [$request['path'], $request['authorization']]);
        self::assertSame('garden', $request['body']['topic']);
        self::assertSame('http://garden.lan:8080', $request['body']['click']);
        self::assertStringContainsString('test', $request['body']['message']);
    }

    /** Without a token or an app address, neither is sent. */
    public function testLeavesOutWhatIsNotSet(): void
    {
        $this->ntfy = new FakeNtfy();
        send_test_message(self::submit(['server' => $this->ntfy->server, 'token' => null, 'app_url' => null]));

        [$request] = $this->ntfy->requests();
        self::assertNull($request['authorization']);
        self::assertArrayNotHasKey('click', $request['body']);
    }

    /** Each way of failing says what went wrong. */
    #[DataProvider('failures')]
    public function testExplainsAFailure(int $status, string $body, string $expected): void
    {
        $this->ntfy = new FakeNtfy();
        $this->ntfy->answer($status, $body);

        $this->expectException(NtfyError::class);
        $this->expectExceptionMessage($expected);
        send_test_message(self::submit(['server' => $this->ntfy->server]));
    }

    /** @return array<string, array{int, string, string}> */
    public static function failures(): array
    {
        return [
            'wrong token' => [401, '{"error":"unauthorized"}', 'did not accept the access token. It said: unauthorized'],
            'not allowed' => [403, '{"error":"forbidden"}', 'does not allow sending to this topic'],
            'too many' => [429, '', 'too many messages'],
            'broken server' => [500, 'oops', 'HTTP 500'],
            'other website' => [200, '<html></html>', 'not an ntfy server'],
            'redirect' => [302, '', 'HTTP 302'],
        ];
    }

    /** A server that is off gives a reason too. */
    public function testExplainsAnUnreachableServer(): void
    {
        $this->expectException(NtfyError::class);
        $this->expectExceptionMessage('could not be reached');
        send_test_message(self::submit(['server' => 'http://127.0.0.1:' . FakeNtfy::freePort()]));
    }
}
