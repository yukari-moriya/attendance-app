<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Carbon;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->travelTo(Carbon::create(2026, 12, 16, 9, 0, 0));
    }

    /**
     * 申請一覧の HTML を、承認待ちのタブと承認済みのタブに分ける。
     * 2つのタブは同じ HTML に入っているので、区切らないとどちらに出たか分からない。
     *
     * @return array{0: string, 1: string} 承認待ちのタブ、承認済みのタブ
     */
    protected function splitCorrectionRequestTabs(string $html): array
    {
        return explode('tab__content--approved', $html, 2);
    }
}
