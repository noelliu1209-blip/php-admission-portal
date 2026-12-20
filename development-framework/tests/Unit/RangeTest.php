<?php
require_once getcwd().'/src/range.php';
final class RangeTest extends PHPUnit\Framework\TestCase {
    public function testPlayback(): void {
        self::assertSame([1,3],byteRange('bytes=1-3',10));
        self::assertSame([8,9],byteRange('bytes=-2',10));
        self::assertSame([5,9],byteRange('bytes=5-',10));
        self::assertSame([0,9],byteRange('bytes=0-20',10));
    }
    public function testInvalid(): void {
        foreach (['bytes=-','bytes=-0','bytes=10-','bytes=3-1','bytes=0-2,4-5'] as $input)
            self::assertNull(byteRange($input,10));
    }
}
